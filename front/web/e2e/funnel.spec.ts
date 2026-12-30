import { expect, test, type APIRequestContext, type BrowserContext, type Page } from '@playwright/test';
import { MIN_FILL_DURATION_MS } from '../src/modules/vitrine/domain/antispam-fields';

/**
 * Issue #5146 — E2E funnel prospect automatisé
 * (vitrine → signup → trial → dashboard).
 *
 * Sous-ensemble de #4101 : les 10 parcours admin sont suivis séparément
 * (e2e-isolated.yml), aucun E2E mobile ici — cf.
 * `.specify/features/e2e-funnel-prospect/spec.md` (§Non-objectifs).
 *
 * Les scénarios de ce fichier créent des comptes et employés. Ils ne sont
 * activés que dans `e2e-isolated.yml`, sur une vitrine/API loopback et une
 * boîte Mailpit éphémère. Le workflow de smokes publics reste en lecture seule.
 *   - BASE_URL        = vitrine Next.js loopback ;
 *   - E2E_DASHBOARD_URL = app dashboard Next.js loopback ;
 *   - E2E_API_URL     = API Laravel loopback ;
 *   - E2E_MAILCATCHER_URL = Mailpit loopback.
 *
 * Dépendances backend documentées (spec §Dépendances) :
 *   - #5161 (guided trial → `failed`) : FIXÉ sur main (merge 595fbd5,
 *     2026-08-20) → US1.2 verrouille le contrat guidé API.
 *   - #5162 (signup OTP → 503) : l'issue est close. US2 est exécuté par le
 *     workflow isolé uniquement (`E2E_ENABLE_ISOLATED_FUNNEL=true`) afin de
 *     prouver la livraison réelle de l'OTP sans écrire dans un service public.
 *   - #4947 (`password_hash` NOT NULL, création employé/import) : fixé sur
 *     main → US3 verrouille le contrat (201 + listable + rapport d'import).
 *
 * Ce fichier échoue sans `E2E_ENABLE_ISOLATED_FUNNEL=true`. Avec l'opt-in,
 * vitrine, API et Mailpit doivent tous être loopback ; l'OTP et l'email d'accès
 * sont lus dans Mailpit, jamais envoyés à une adresse réelle.
 *
 * Budget API : `/trial/signup` est sous `throttle:5,15` (5 signups / 15 min
 * / IP, AppServiceProvider). La suite consomme exactement 5 signups : US1,
 * US1.2, deux cas US2 et un tenant partagé pour US3. Playwright garde un
 * worker et zéro retry ; ne pas dépasser cette borne ni relever le throttle.
 */

// #7963/#10645 : aucune cible API par défaut ; l'environnement isolé doit
// fournir explicitement son URL loopback. À défaut, échec explicite.
if (!process.env.E2E_API_URL) {
  throw new Error(
    'E2E_API_URL absente : la suite funnel exige une cible API explicite ' +
      '(repli en dur vers le backend dev retiré, #7963).',
  );
}
const API_BASE_URL = process.env.E2E_API_URL.replace(/\/+$/, '');
const API_V1_URL = API_BASE_URL.endsWith('/api/v1') ? API_BASE_URL : `${API_BASE_URL}/api/v1`;
const MAILCATCHER_URL = (process.env.E2E_MAILCATCHER_URL || '').replace(/\/+$/, '');
const DASHBOARD_URL = process.env.E2E_DASHBOARD_URL ?? 'http://127.0.0.1:3015';
const isolatedFunnelEnabled = process.env.E2E_ENABLE_ISOLATED_FUNNEL === 'true';

function isLoopbackUrl(value: string): boolean {
  const hostname = new URL(value).hostname.toLowerCase();
  return hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]' || hostname === '::1';
}

// #10645 : tout ce fichier crée des comptes, demandes ou employés. Échec
// fermé : l'opt-in ne permet jamais une écriture vers une cible distante.
if (!isolatedFunnelEnabled) {
  throw new Error('[funnel E2E] opt-in requis : E2E_ENABLE_ISOLATED_FUNNEL=true');
}
if (isolatedFunnelEnabled) {
  for (const [label, target] of [
    ['BASE_URL', process.env.BASE_URL || 'http://localhost:3000'],
    ['E2E_DASHBOARD_URL', DASHBOARD_URL],
    ['E2E_API_URL', API_V1_URL],
    ['E2E_MAILCATCHER_URL', MAILCATCHER_URL],
  ] as const) {
    if (!target || !isLoopbackUrl(target)) {
      throw new Error(`[funnel E2E] ${label} doit être loopback pour les scénarios avec écriture`);
    }
  }
}

// Cible produit : `ready` en < 2 min (120 s) ; tolérance CI : 3 min (180 s).
const TRIAL_READY_TARGET_MS = 120_000;
const TRIAL_READY_TOLERANCE_MS = 180_000;
// Cadence de polling documentée (~1 req / 5 s, throttle `trial-status` 60/min).
const TRIAL_POLL_INTERVAL_MS = 5_000;

/** Email unique (FR-5 : déterminisme, pas de collision entre runs). */
function uniqueEmail(prefix: string): string {
  const stamp = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
  return `e2e.${prefix}.${stamp}@test.leopardo-rh.dev`;
}

/** Raison sociale unique (slug de company unique, FR-5). */
function uniqueCompany(label: string): string {
  return `${label} ${Date.now() % 100_000_000}`;
}

interface TrialStatusPayload {
  status: string;
  login_url?: string;
  message?: string;
}

async function fetchTrialStatus(
  request: APIRequestContext,
  token: string,
): Promise<TrialStatusPayload | null> {
  try {
    const res = await request.get(`${API_V1_URL}/trial/status`, {
      // #4931 : le provisioning_token voyage en header X-Token, plus jamais
      // en query string (la vitrine utilise le même contrat via son proxy).
      headers: { 'X-Token': token, Accept: 'application/json' },
      timeout: 15_000,
    });
    if (!res.ok()) return null;
    const payload = (await res.json().catch(() => null)) as {
      success?: boolean;
      data?: { status?: unknown; login_url?: unknown; message?: unknown };
    } | null;
    if (!payload?.success || !payload.data) return null;
    return {
      status: String(payload.data.status ?? 'pending'),
      login_url: typeof payload.data.login_url === 'string' ? payload.data.login_url : undefined,
      message: typeof payload.data.message === 'string' ? payload.data.message : undefined,
    };
  } catch {
    // Réseau/cold start : le cycle de polling suivant réessaie.
    return null;
  }
}

/**
 * Poll `GET /trial/status` jusqu'à `ready` (login_url) ou `failed`.
 * Spec US1.2 scénario 3 — « pas de faux vert » : un statut `failed` fait
 * échouer le test avec le message API dans les logs.
 */
async function pollTrialUntilReady(
  request: APIRequestContext,
  token: string,
  timeoutMs = TRIAL_READY_TOLERANCE_MS,
): Promise<{ loginUrl?: string; elapsedMs: number }> {
  const startedAt = Date.now();
  let lastStatus = 'inconnu';
  while (Date.now() - startedAt < timeoutMs) {
    const status = await fetchTrialStatus(request, token);
    if (status) {
      lastStatus = status.status;
      if (status.status === 'ready') {
        return { loginUrl: status.login_url, elapsedMs: Date.now() - startedAt };
      }
      if (status.status === 'failed') {
        throw new Error(
          `[US1.2] provisioning trial FAILED (issue #5161) : ${status.message ?? 'statut failed sans message API'}`,
        );
      }
    }
    await new Promise((resolve) => setTimeout(resolve, TRIAL_POLL_INTERVAL_MS));
  }
  throw new Error(
    `[US1.2] provisioning ni ready ni failed après ${Math.round(timeoutMs / 1000)} s ` +
      `(dernier statut : ${lastStatus}) — consulter les logs API (trial.provisioning*)`,
  );
}

/** US1 — inscription réelle du formulaire public, OTP Mailpit, session dashboard. */
async function verifiedSignupViaVitrine(
  page: Page,
  request: APIRequestContext,
  email: string,
): Promise<number> {
  const startedAt = Date.now();
  await page.goto('/signup?plan=pilot', { waitUntil: 'domcontentloaded' });
  await page
    .getByRole('dialog')
    .getByRole('button', { name: /tout refuser|refuse all/i })
    .click();
  // Respect the same human-fill floor enforced by the public form. Without
  // this pause Playwright can submit in under three seconds and correctly get
  // the silent anti-spam response instead of provisioning an account.
  await page.waitForTimeout(MIN_FILL_DURATION_MS + 100);

  // #7249 — le tunnel s'ouvre directement sur le formulaire (l'écran
  // interstitiel « profil » a été remplacé par deux pastilles).
  // #7853 — inscription par e-mail SEUL : le nom d'entreprise n'est plus
  // demandé (nom provisoire dérivé de l'e-mail côté serveur, nom définitif
  // posé dans l'entretien de préparation #7493). Il ne reste que l'e-mail
  // et les CGU : le rôle (le créateur EST le fondateur), la taille d'équipe
  // et le pays (résolu côté serveur par géolocalisation — le champ
  // n'apparaît qu'en repli, si elle échoue) ont été retirés du parcours.
  await expect(page.locator('input[name="email"]')).toBeVisible({ timeout: 15_000 });
  await page.locator('input[name="email"]').fill(email);
  await page.locator('#agreeToTerms').check();

  // Capture de la réponse AVANT le clic (waitForResponse concurrent) :
  // le proxy peut prendre 30-60 s si le backend est en cold start (#1725).
  const signupResponse = page.waitForResponse(
    (res) => res.url().includes('/api/forms/signup') && res.request().method() === 'POST',
    { timeout: 90_000 },
  );

  // Le footer contient aussi un formulaire (newsletter) avec un bouton
  // submit : on cible le formulaire de signup via son champ email (:has).
  await page.locator('form:has(input[name="email"]) button[type="submit"]').click();

  const signup = await signupResponse;
  if (signup.status() === 429) {
    throw new Error(
      '[US1] /api/forms/signup → 429 RATE_LIMIT_EXCEEDED (limiteur proxy 5/15 min par IP)',
    );
  }
  if (signup.status() !== 200) {
    throw new Error(`[US1] /api/forms/signup → ${signup.status()} : ${(await signup.text()).slice(0, 300)}`);
  }
  const payload = (await signup.json()) as {
    success?: boolean;
    data?: { status?: string };
  };
  expect(payload.success).toBe(true);
  expect(payload.data?.status, 'le formulaire public doit lancer le vrai parcours OTP').toBe('pending_verification');
  await expect(page.getByRole('group').locator('input')).toHaveCount(6);

  const messages = await waitForInbox(request, email, 90_000);
  const candidates = collectOtpCandidates(messages);
  expect(candidates.length, `un OTP réel doit être reçu (emails : ${messages.length})`).toBeGreaterThan(0);

  let verified = false;
  for (const code of candidates) {
    const inputs = page.getByRole('group').locator('input');
    // The UI supports pasting the complete code. One paste avoids racing six
    // successive React state updates while focus moves between the inputs.
    await inputs.first().evaluate((input, pastedCode) => {
      const clipboardData = new DataTransfer();
      clipboardData.setData('text', pastedCode);
      input.dispatchEvent(new ClipboardEvent('paste', { clipboardData, bubbles: true, cancelable: true }));
    }, code);
    for (let index = 0; index < code.length; index += 1) {
      await expect(inputs.nth(index)).toHaveValue(code[index]);
    }
    const verifyButton = page.getByRole('button', { name: /vérifier|verify/i });
    await expect(verifyButton).toBeEnabled();
    const isVerification = (url: string) => url.includes('/api/forms/verify');
    const verification = page.waitForResponse(
      (response) => response.request().method() === 'POST' && isVerification(response.url()),
      { timeout: 90_000 },
    ).catch((error: unknown) => (error instanceof Error ? error : new Error(String(error))));
    const verificationRequest = page.waitForRequest(
      (request) => request.method() === 'POST' && isVerification(request.url()),
      { timeout: 15_000 },
    );
    await verifyButton.click();
    await verificationRequest;
    const verificationResult = await verification;
    if (verificationResult instanceof Error) throw verificationResult;
    const response = verificationResult;
    if (response.status() === 201) {
      const verifiedPayload = (await response.json()) as {
        success?: boolean;
        data?: { sessionEstablished?: boolean };
      };
      expect(verifiedPayload.success).toBe(true);
      expect(verifiedPayload.data?.sessionEstablished).toBe(true);
      verified = true;
      break;
    }
    if (response.status() >= 500) {
      throw new Error(`[US1] /api/forms/verify → ${response.status()} : ${(await response.text()).slice(0, 300)}`);
    }
  }
  expect(verified, 'le code reçu doit créer le compte et établir la session').toBe(true);
  await page.waitForURL(
    (url) => url.origin === new URL(DASHBOARD_URL).origin && url.pathname === '/dashboard',
    { timeout: 30_000 },
  );
  await expect(page.locator('body')).toBeVisible();
  return Date.now() - startedAt;
}

/** US1.2/US3 — signup guided direct API (contourne le formulaire vitrine). */
async function guidedSignupViaApi(
  request: APIRequestContext,
  email: string,
  company: string,
): Promise<string> {
  const res = await request.post(`${API_V1_URL}/trial/signup`, {
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    data: {
      email,
      company,
      country: 'DZ',
      role: 'manager',
      employees: '11-50',
      source: 'e2e-funnel-5146',
      requestedWorkflow: 'guided_trial',
    },
    timeout: 20_000,
  });
  if (res.status() !== 200) {
    throw new Error(`[US1.2] POST /trial/signup (guided) → ${res.status()} : ${await res.text()}`);
  }
  const payload = (await res.json()) as { success?: boolean; data?: { provisioning_token?: unknown } };
  const token = payload.data?.provisioning_token;
  expect(payload.success, `signup guided doit répondre success=true (réponse : ${JSON.stringify(payload).slice(0, 300)})`).toBe(true);
  expect(typeof token).toBe('string');
  return token as string;
}

// ── Boîte de test (Mailpit/MailHog) ──────────────────────────────────────────

interface MailCatcherMessage {
  id: string;
  to: string[];
  subject: string;
  text: string;
  html: string;
}

function stripHtml(html: string): string {
  return html.replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ');
}

/** Liste les messages reçus pour `toEmail` (API compatible Mailpit & MailHog). */
async function fetchMailcatcherMessages(
  request: APIRequestContext,
  toEmail: string,
): Promise<MailCatcherMessage[]> {
  const res = await request.get(`${MAILCATCHER_URL}/api/v1/messages`, { timeout: 15_000 });
  expect(res.ok(), `mail catcher injoignable (${MAILCATCHER_URL})`).toBeTruthy();
  const payload = (await res.json()) as {
    messages?: Array<Record<string, unknown>>;
    items?: Array<Record<string, unknown>>;
  };
  const raw = payload.messages ?? payload.items ?? [];
  const messages: MailCatcherMessage[] = [];
  for (const msg of raw) {
    const to = ((msg.To ?? msg.to ?? []) as Array<Record<string, unknown>>).map((recipient) => {
      const address = recipient.Address ?? recipient.address;
      if (typeof address === 'string' && address !== '') return address;
      return `${String(recipient.Mailbox ?? recipient.mailbox ?? '')}@${String(recipient.Domain ?? recipient.domain ?? '')}`;
    });
    if (!to.some((address) => address.toLowerCase() === toEmail.toLowerCase())) continue;
    const id = String(msg.ID ?? msg.id ?? '');
    if (!id) throw new Error(`[mail catcher] message sans ID pour ${toEmail}`);
    // Mailpit's `/api/v1/messages` contains summaries only. Fetch the actual
    // message before searching its OTP or access email in Text/HTML.
    const detailResponse = await request.get(
      `${MAILCATCHER_URL}/api/v1/message/${encodeURIComponent(id)}`,
      { timeout: 15_000 },
    );
    expect(detailResponse.ok(), `[mail catcher] détail du message ${id} indisponible`).toBeTruthy();
    const detail = (await detailResponse.json()) as Record<string, unknown>;
    messages.push({
      id,
      to,
      subject: String(detail.Subject ?? detail.subject ?? msg.Subject ?? msg.subject ?? ''),
      text: String(detail.Text ?? detail.text ?? ''),
      html: String(detail.HTML ?? detail.html ?? ''),
    });
  }
  return messages;
}

/** Attends (jusqu'à `timeoutMs`) qu'au moins un email soit reçu pour `toEmail`. */
async function waitForInbox(
  request: APIRequestContext,
  toEmail: string,
  timeoutMs: number,
): Promise<MailCatcherMessage[]> {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    const messages = await fetchMailcatcherMessages(request, toEmail);
    if (messages.length > 0) return messages;
    await new Promise((resolve) => setTimeout(resolve, 3_000));
  }
  throw new Error(
    `[mail catcher] aucun email reçu pour ${toEmail} en ${Math.round(timeoutMs / 1000)} s (${MAILCATCHER_URL})`,
  );
}

/** Extraits candidats OTP 6 chiffres (le code peut commencer par 0). */
function collectOtpCandidates(messages: MailCatcherMessage[]): string[] {
  const codes: string[] = [];
  for (const message of messages) {
    const haystack = `${message.subject}\n${message.text}\n${stripHtml(message.html)}`;
    for (const match of haystack.matchAll(/\b\d{6}\b/g)) {
      if (!codes.includes(match[0])) codes.push(match[0]);
    }
  }
  return codes;
}

// ── Session tenant (US3) ─────────────────────────────────────────────────────

/**
 * Provisionne un tenant guided, pose le mot de passe via l'écran public, puis
 * ouvre une vraie session par le formulaire de connexion. Le mail d'accès
 * renvoie vers `/auth/login`; le provisioning_token détenu par le navigateur
 * sert à choisir le mot de passe via `/auth/set-password`.
 */
async function establishTenantSession(
  page: Page,
  context: BrowserContext,
  email: string,
  company: string,
): Promise<void> {
  const token = await guidedSignupViaApi(context.request, email, company);
  await pollTrialUntilReady(context.request, token);
  const messages = await waitForInbox(context.request, email, 90_000);
  expect(
    messages.some((message) => `${message.text}\n${message.html}`.includes('/auth/login')),
    'le mail d’accès doit renvoyer vers la connexion produit',
  ).toBe(true);

  await page.goto(`/auth/set-password?token=${encodeURIComponent(token)}`, { waitUntil: 'domcontentloaded' });
  await page
    .getByRole('dialog')
    .getByRole('button', { name: /tout refuser|refuse all/i })
    .click();
  await expect(page.locator('#set-password')).toBeVisible({ timeout: 15_000 });
  const password = `E2e-Guided-${Date.now()}-2026!`;
  await page.locator('#set-password').fill(password);
  await page.locator('#set-password-confirmation').fill(password);
  const passwordResponse = page.waitForResponse(
    (response) => response.request().method() === 'POST' && response.url().includes('/api/forms/trial-password'),
    { timeout: 30_000 },
  );
  await page.locator('form button[type="submit"]').click();
  const savedPassword = await passwordResponse;
  expect(savedPassword.status(), `définition du mot de passe → ${savedPassword.status()}`).toBe(200);
  await expect(page.locator('a[href="/auth/login"]')).toBeVisible({ timeout: 10_000 });

  await page.goto(`${DASHBOARD_URL}/auth/login`, { waitUntil: 'networkidle' });
  await page.locator('#login-email').fill(email);
  await page.locator('#login-password').fill(password);
  const loginResponse = page.waitForResponse(
    (response) => response.request().method() === 'POST' && response.url().includes('/api/v1/auth/login'),
    { timeout: 30_000 },
  );
  await page.locator('form:has(#login-email) button[type="submit"]').click();
  const authenticated = await loginResponse;
  expect(authenticated.status(), `connexion dashboard → ${authenticated.status()}`).toBe(200);
  await page.waitForURL(
    (url) =>
      url.origin === new URL(DASHBOARD_URL).origin &&
      ['/dashboard', '/restaurant'].includes(url.pathname),
    { timeout: 30_000 },
  );
  await expect(page.locator('body')).toBeVisible();
}

/** Headers API héritant de la session navigateur (cookie Sanctum + CSRF). */
async function sessionApiHeaders(context: BrowserContext): Promise<Record<string, string>> {
  const headers: Record<string, string> = { Accept: 'application/json' };
  const cookies = await context.cookies();
  const xsrf = cookies.find((cookie) => cookie.name === 'XSRF-TOKEN');
  if (xsrf) {
    headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf.value);
  }
  // Browser requests go through the dashboard same-origin proxy, which reads
  // this httpOnly cookie. The E2E APIRequestContext talks to Laravel directly,
  // so it must forward the same session as a Bearer token explicitly.
  const session = cookies.find(
    (cookie) => cookie.name === 'leopardo_dashboard_token' || cookie.name === 'leopardo_token',
  );
  if (session) {
    headers.Authorization = `Bearer ${decodeURIComponent(session.value)}`;
  }
  return headers;
}

// ═════════════════════════════════════════════════════════════════════════════
// US1 — Inscription publique vérifiée (P0)
// ═════════════════════════════════════════════════════════════════════════════
test.describe('US1 — Inscription publique vérifiée (P0)', () => {
  test('signup vitrine → OTP Mailpit → session dashboard (cible < 2 min, tolérance CI 3 min)', async ({
    page,
    request,
  }) => {
    // Inscription (≤ 90 s cold start) + OTP Mailpit + provision : budget 300 s.
    test.setTimeout(300_000);

    const email = uniqueEmail('public');

    // Le runtime isolé ne dispose pas d’une géolocalisation de bordure. Le
    // test injecte l’en-tête Cloudflare que l’hébergement fournit en réel,
    // afin de vérifier le formulaire et le provisioning sans faux 422 pays.
    await page.route('**/api/forms/signup', async (route) => {
      const headers = await route.request().allHeaders();
      await route.continue({ headers: { ...headers, 'cf-ipcountry': 'CM' } });
    });

    // Le formulaire livré est self-service : il soumet l’adresse, lit le vrai
    // OTP de Mailpit, le valide et attend la session créée par l’API.
    const elapsedMs = await verifiedSignupViaVitrine(page, request, email);

    // Assertion du contrat produit : compte prêt en < 2 min, tolérance CI 3 min.
    console.log(
      `[US1] compte et session prêts en ${Math.round(elapsedMs / 1000)} s ` +
        `(cible < ${TRIAL_READY_TARGET_MS / 1000} s, tolérance CI ${TRIAL_READY_TOLERANCE_MS / 1000} s)`,
    );
    expect(elapsedMs, 'le compte vérifié doit être prêt dans la tolérance CI (180 s)').toBeLessThan(
      TRIAL_READY_TOLERANCE_MS,
    );
  });

  test('signup guidé → mot de passe → connexion → dashboard (boîte de test requise)', async ({ page, context }) => {
    test.setTimeout(300_000);

    await establishTenantSession(
      page,
      context,
      uniqueEmail('guided-login'),
      uniqueCompany('E2E Prospect Guided'),
    );
    await expect(page).toHaveURL(/\/dashboard/);
  });
});

// ═════════════════════════════════════════════════════════════════════════════
// US2 — Parcours self-service OTP (P1)
// ═════════════════════════════════════════════════════════════════════════════
test.describe('US2 — Parcours self-service OTP (P1)', () => {
  test('signup self_service → pas de 503 ; OTP récupéré en boîte de test → verify 201', async ({ request }) => {
    test.setTimeout(120_000);

    const email = uniqueEmail('selfservice');
    const company = uniqueCompany('E2E Prospect OTP');

    // Scénario 1 : signup `self_service` → 200 `pending_verification` (jamais
    // 503 TRIAL_SIGNUP_UNAVAILABLE, fix #5162) — code émis dans la boîte.
    const signupRes = await request.post(`${API_V1_URL}/trial/signup`, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      data: {
        email,
        company,
        country: 'DZ',
        role: 'manager',
        requestedWorkflow: 'self_service',
        source: 'e2e-funnel-5146',
      },
      timeout: 20_000,
    });
    if (signupRes.status() === 503) {
      throw new Error('[US2] signup self_service → 503 — contrat OTP violé');
    }
    expect(signupRes.status()).toBe(200);
    const signupPayload = (await signupRes.json()) as { data?: { status?: string } };
    expect(signupPayload.data?.status, 'statut `pending_verification` attendu après signup self_service').toBe(
      'pending_verification',
    );

    // Récupération du code dans la boîte de test (6 chiffres, zéro-padding).
    const messages = await waitForInbox(request, email, 90_000);
    const candidates = collectOtpCandidates(messages);
    expect(candidates.length, `OTP 6 chiffres attendu dans l'email (reçu : ${messages.length})`).toBeGreaterThan(0);

    // `verify` avec le bon code → 201 (accès + données du tenant).
    let verified = false;
    for (const candidate of candidates) {
      const verifyRes = await request.post(`${API_V1_URL}/trial/verify`, {
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        data: { email, code: candidate },
        timeout: 30_000,
      });
      if (verifyRes.status() === 201) {
        const verifyPayload = (await verifyRes.json()) as {
          data?: { company?: { name?: string }; manager?: { email?: string } };
        };
        expect(verifyPayload.data?.manager?.email, 'verify 201 doit exposer le manager').toBe(email);
        verified = true;
        break;
      }
      if (verifyRes.status() === 429) {
        // Throttle `5,15` partagé par IP : on attend puis on réessaie le
        // même candidat au lieu de faire échouer le test sur du bruit.
        await new Promise((resolve) => setTimeout(resolve, 10_000));
        continue;
      }
      expect(verifyRes.status(), 'un code invalide ne doit JAMAIS produire un 500 (spec US2 scénario 2)').toBeLessThan(
        500,
      );
    }
    expect(verified, `aucun candidat OTP n'a abouti (${candidates.length} candidat(s) testé(s))`).toBe(true);
  });

  test('code invalide → 4xx localisée, jamais 500', async ({ request }) => {
    test.setTimeout(60_000);

    const email = uniqueEmail('otp-invalid');
    const company = uniqueCompany('E2E Prospect OTP Bad');

    const signupRes = await request.post(`${API_V1_URL}/trial/signup`, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      data: {
        email,
        company,
        country: 'DZ',
        role: 'manager',
        requestedWorkflow: 'self_service',
        source: 'e2e-funnel-5146',
      },
      timeout: 20_000,
    });
    expect(signupRes.status(), `signup self_service → ${signupRes.status()} (attendu 200, #5162)`).toBe(200);

    const messages = await waitForInbox(request, email, 90_000);
    const candidates = collectOtpCandidates(messages);
    expect(candidates.length, 'un OTP réel doit avoir été livré avant de tester le code invalide').toBeGreaterThan(0);
    const invalidCode = candidates[0] === '000000' ? '000001' : '000000';

    // Scénario 2 : code erroné → erreur 4xx structurée et localisée, jamais 500.
    const verifyRes = await request.post(`${API_V1_URL}/trial/verify`, {
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      data: { email, code: invalidCode },
      timeout: 30_000,
    });
    expect(verifyRes.status(), `verify code invalide → ${verifyRes.status()} (attendu 4xx, jamais 500)`).toBeLessThan(500);
    expect(verifyRes.status()).toBeGreaterThanOrEqual(400);
    const payload = (await verifyRes.json()) as { success?: boolean; error?: string; message?: string };
    expect(payload.success).toBe(false);
    expect(payload.error, 'erreur structurée attendue (INVALID_OR_EXPIRED_CODE…)').toBeTruthy();
    expect(payload.message, 'message localisé attendu').toBeTruthy();
  });
});

// ═════════════════════════════════════════════════════════════════════════════
// US3 — Création d'employé sur le tenant provisionné (P1, régression #4947)
// ═════════════════════════════════════════════════════════════════════════════
test.describe('US3 — Création d\'employé sur le tenant provisionné (P1)', () => {
  // Session du tenant provisionné obtenue par définition du mot de passe et login.

  test('créer, inviter et importer des employés sur un tenant partagé (régression #4947)', async ({ page, context }) => {
    test.setTimeout(300_000);

    await establishTenantSession(page, context, uniqueEmail('us3-tenant'), uniqueCompany('E2E Tenant US3'));
    const headers = await sessionApiHeaders(context);

    await test.step('créer un employé avec mot de passe et le relire', async () => {
      const employeeEmail = uniqueEmail('employee');
      const createRes = await context.request.post(`${API_V1_URL}/employees`, {
        headers,
        data: {
          first_name: 'Amine',
          last_name: 'Benali',
          email: employeeEmail,
          password: 'E2e-Password-2026!',
          role: 'employee',
          contract_type: 'CDI',
        },
        timeout: 30_000,
      });
      if (createRes.status() !== 201) {
        throw new Error(`[US3] POST /employees → ${createRes.status()} : ${await createRes.text()}`);
      }
      const created = (await createRes.json()) as { data?: { id?: unknown; email?: string } };
      expect(created.data?.id, 'l\'employé créé doit exposer un id').toBeTruthy();
      expect(created.data?.email).toBe(employeeEmail);

      const listRes = await context.request.get(`${API_V1_URL}/employees?per_page=100`, { headers });
      expect(listRes.status()).toBe(200);
      const listPayload = (await listRes.json()) as { data?: Array<{ email?: string }> };
      expect((listPayload.data ?? []).map((employee) => employee.email)).toContain(employeeEmail);
    });

    await test.step('créer un employé par invitation sans mot de passe', async () => {
      const employeeEmail = uniqueEmail('employee-invite');
      const createRes = await context.request.post(`${API_V1_URL}/employees`, {
        headers,
        data: {
          first_name: 'Kenza',
          last_name: 'Meziane',
          email: employeeEmail,
          send_invitation: true,
          contract_type: 'CDI',
        },
        timeout: 30_000,
      });
      if (createRes.status() !== 201) {
        throw new Error(`[US3] POST /employees (invitation) → ${createRes.status()} : ${await createRes.text()}`);
      }
      const created = (await createRes.json()) as { data?: { id?: unknown } };
      expect(created.data?.id, 'l\'employé invité doit être créé (201)').toBeTruthy();
    });

    await test.step('importer deux employés et vérifier le rapport ligne par ligne', async () => {
      const firstEmail = uniqueEmail('import-a');
      const secondEmail = uniqueEmail('import-b');
      const csv = [
        'first_name,last_name,email',
        `Sofia,Benkhelifa,${firstEmail}`,
        `Riad,Boumediene,${secondEmail}`,
      ].join('\n');

      const importRes = await context.request.post(`${API_V1_URL}/employees/import`, {
        headers: { Accept: 'application/json' },
        multipart: {
          file: { name: 'employes.csv', mimeType: 'text/csv', buffer: Buffer.from(csv, 'utf8') },
        },
        timeout: 30_000,
      });
      if (importRes.status() !== 201) {
        throw new Error(`[US3] POST /employees/import → ${importRes.status()} : ${await importRes.text()}`);
      }
      const report = (await importRes.json()) as {
        data?: { imported?: number; skipped?: number; errors?: unknown[] };
      };
      expect(report.data?.imported, 'les 2 lignes valides doivent être importées').toBe(2);
      expect(report.data?.skipped).toBe(0);
      expect(report.data?.errors).toHaveLength(0);
    });
  });
});
