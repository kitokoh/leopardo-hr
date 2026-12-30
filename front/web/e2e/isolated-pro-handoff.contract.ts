import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

import { expect, test, type APIRequestContext, type BrowserContext, type Locator, type Page } from '@playwright/test';
import { MIN_FILL_DURATION_MS } from '../src/modules/vitrine/domain/antispam-fields';

function localOrigin(name: string): string {
  const raw = process.env[name];
  if (!raw) throw new Error(`${name} est obligatoire : aucun hôte par défaut.`);
  const url = new URL(raw);
  if (url.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(url.hostname) || !url.port ||
      url.username || url.password || url.pathname !== '/' || url.search || url.hash) {
    throw new Error(`${name} doit être une origine HTTP loopback avec port explicite.`);
  }
  return url.origin;
}

const endpoints = {
  restaurant: localOrigin('E2E_HANDOFF_RESTAURANT_ORIGIN'),
  travel: localOrigin('E2E_HANDOFF_TRAVEL_ORIGIN'),
  signup: localOrigin('E2E_HANDOFF_PORTAL_ORIGIN'),
  login: localOrigin('E2E_HANDOFF_DASHBOARD_ORIGIN'),
  api: localOrigin('E2E_HANDOFF_API_ORIGIN'),
  mailpit: localOrigin('E2E_HANDOFF_MAILPIT_ORIGIN'),
};
const origins = new Set(Object.values(endpoints));
if (origins.size !== 6) {
  throw new Error('Six origines locales distinctes sont requises (deux vitrines, portail, dashboard, API, Mailpit).');
}

const travelTripId = Number(process.env.E2E_GVOYAGE_TRIP_ID);
if (!Number.isSafeInteger(travelTripId) || travelTripId <= 0) {
  throw new Error('E2E_GVOYAGE_TRIP_ID doit désigner le trajet synthétique semé dans la base isolée.');
}
const bookingReportPath = resolve(
  process.env.E2E_GVOYAGE_BOOKING_REPORT ?? 'test-results/gvoyage-booking.json',
);

function checkTarget(url: URL, origin: string, path: string, expected: Record<string, string>) {
  expect(url.origin).toBe(origin);
  expect(url.pathname).toBe(path);
  for (const [name, value] of Object.entries(expected)) {
    expect(url.searchParams.getAll(name), `paramètre ${name}`).toEqual([value]);
  }
}

async function waitForSignupOtp(
  request: APIRequestContext,
  email: string,
): Promise<string> {
  const deadline = Date.now() + 90_000;

  while (Date.now() < deadline) {
    const response = await request.get(`${endpoints.mailpit}/api/v1/messages`, {
      timeout: 10_000,
      maxRedirects: 0,
    });
    expect(response.ok(), 'Mailpit isolé doit rester joignable').toBeTruthy();
    const payload = (await response.json()) as {
      messages?: Array<Record<string, unknown>>;
      items?: Array<Record<string, unknown>>;
    };

    for (const message of payload.messages ?? payload.items ?? []) {
      const rawRecipients = message.To ?? message.to;
      const recipients = Array.isArray(rawRecipients)
        ? rawRecipients.map((recipient) => {
          if (typeof recipient === 'string') return recipient;
          if (typeof recipient !== 'object' || recipient === null) return '';
          const record = recipient as Record<string, unknown>;
          if (typeof record.Address === 'string') return record.Address;
          if (typeof record.address === 'string') return record.address;
          const mailbox = record.Mailbox ?? record.mailbox;
          const domain = record.Domain ?? record.domain;
          return typeof mailbox === 'string' && typeof domain === 'string' ? `${mailbox}@${domain}` : '';
        })
        : [];
      if (!recipients.some((recipient) => recipient.toLowerCase() === email.toLowerCase())) continue;

      // Mailpit ne fournit qu'un résumé dans la liste. Ne lire que le message
      // du compte de ce scénario, jamais le dernier code de la boîte entière.
      const id = message.ID ?? message.id;
      if (typeof id !== 'string' || !id) throw new Error('Message Mailpit sans identifiant.');
      const detailResponse = await request.get(`${endpoints.mailpit}/api/v1/message/${encodeURIComponent(id)}`, {
        timeout: 10_000,
        maxRedirects: 0,
      });
      expect(detailResponse.status(), 'lecture du message Mailpit isolé').toBe(200);
      const detail = (await detailResponse.json()) as Record<string, unknown>;
      const body = [detail.Subject, detail.subject, detail.Text, detail.text, detail.HTML, detail.html]
        .filter((part): part is string => typeof part === 'string')
        .join('\n')
        .replace(/<[^>]+>/g, ' ');
      const code = body.match(/\b\d{6}\b/)?.[0];
      if (code) return code;
    }

    await new Promise((resolve) => setTimeout(resolve, 1_000));
  }

  throw new Error('Le vrai code OTP du compte de recette n’est pas arrivé dans Mailpit en 90 s.');
}

async function createAccountFromRealCta(page: Page, context: BrowserContext, solution: string) {
  const email = `e2e.${solution}.${Date.now()}.${Math.random().toString(36).slice(2, 7)}@example.test`;
  const signupEmail = page.locator('main form input[name="email"]');
  await expect(signupEmail).toBeEnabled();
  const earliestSubmit = Date.now() + MIN_FILL_DURATION_MS;
  await page.getByRole('dialog').getByRole('button', { name: /tout refuser/i }).click();
  await signupEmail.fill(email);
  await page.locator('#agreeToTerms').check();
  // Le portail répond 201 sans créer de compte aux envois trop rapides.
  // Respecter le délai réel à partir de l'activation, sans falsifier l'horodatage.
  const remaining = earliestSubmit - Date.now();
  if (remaining > 0) await new Promise((resolve) => setTimeout(resolve, remaining));

  const submitSignup = async () => {
    const [response] = await Promise.all([
      page.waitForResponse((response) =>
        response.request().method() === 'POST' &&
        new URL(response.url()).origin === endpoints.signup &&
        new URL(response.url()).pathname === '/api/forms/signup',
        { timeout: 90_000 },
      ),
      page.locator('main form:has(input[name="email"]) button[type="submit"]').click(),
    ]);
    return response;
  };

  let signupResponse = await submitSignup();
  if (signupResponse.status() === 422) {
    const countryPayload = (await signupResponse.json()) as { error?: string };
    expect(countryPayload.error, 'le formulaire doit demander le pays si la cible loopback ne peut pas le détecter')
      .toBe('COUNTRY_REQUIRED');
    const country = page.locator('main form select[name="country"]');
    await expect(country).toBeVisible();
    await country.selectOption('CM');
    signupResponse = await submitSignup();
  }
  expect(signupResponse.status(), 'le formulaire du CTA doit soumettre l’inscription réelle').toBe(200);
  const signupPayload = (await signupResponse.json()) as {
    success?: boolean;
    data?: { status?: string };
  };
  expect(signupPayload.success).toBe(true);
  expect(signupPayload.data?.status, 'le parcours doit réellement demander le code e-mail').toBe('pending_verification');
  const inputs = page.getByRole('group', { name: /vérifiez votre email/i }).locator('input');
  await expect(inputs).toHaveCount(6);

  const otp = await waitForSignupOtp(context.request, email);
  await inputs.first().evaluate((input, code) => {
    const clipboardData = new DataTransfer();
    clipboardData.setData('text', code);
    input.dispatchEvent(new ClipboardEvent('paste', { clipboardData, bubbles: true, cancelable: true }));
  }, otp);
  for (let index = 0; index < otp.length; index += 1) {
    await expect(inputs.nth(index)).toHaveValue(otp[index]);
  }

  const [verifyResponse] = await Promise.all([
    page.waitForResponse((response) =>
      response.request().method() === 'POST' &&
      new URL(response.url()).origin === endpoints.signup &&
      new URL(response.url()).pathname === '/api/forms/verify',
      { timeout: 90_000 },
    ),
    page.getByRole('button', { name: 'Vérifier et créer mon espace' }).click(),
  ]);
  expect(verifyResponse.status(), 'la vraie vérification OTP doit créer le compte').toBe(201);
  const verifyPayload = (await verifyResponse.json()) as {
    success?: boolean;
    data?: { sessionEstablished?: boolean };
  };
  expect(verifyPayload.success).toBe(true);
  expect(verifyPayload.data?.sessionEstablished, 'le compte créé doit établir sa session').toBe(true);
  await page.waitForURL((url) => url.origin === endpoints.login && url.pathname === '/dashboard');
  await expect(page.getByTestId('user-menu-toggle'), 'le dashboard doit restaurer le profil du compte créé').toBeVisible();
  await expect(page.getByTestId('feature-locked-panel')).toHaveCount(0);
  await expect(page).toHaveURL((url) => url.origin === endpoints.login && url.pathname === '/dashboard');
  const cookies = await context.cookies(endpoints.login);
  expect(cookies.some((cookie) => cookie.name === 'leopardo_dashboard_token' && cookie.httpOnly && cookie.value.length > 0),
    'la session doit parvenir au tableau de bord').toBe(true);
  console.log(`[${solution}] compte neuf créé par le CTA puis vérifié avec le code Mailpit réel.`);
}

async function clickAndVerify(
  page: Page, anchor: Locator, origin: string, path: string, expected: Record<string, string>,
) {
  await expect(anchor).toBeVisible();
  const href = await anchor.getAttribute('href');
  expect(href).toBeTruthy();
  const target = new URL(href!, page.url());
  checkTarget(target, origin, path, expected);
  const [landing] = await Promise.all([
    page.waitForResponse((response) => response.request().isNavigationRequest() &&
      new URL(response.url()).origin === origin && new URL(response.url()).pathname === path),
    anchor.click(),
  ]);
  expect(landing.status(), 'statut du document réellement servi après le clic').toBe(200);
  await page.waitForURL((url) => url.origin === origin && url.pathname === path);
  checkTarget(new URL(page.url()), origin, path, expected);
  const emailInput = page.locator('main form input[name="email"], form #login-email').first();
  await expect(emailInput).toBeVisible();
  try {
    await expect(emailInput).toBeEnabled({ timeout: 15_000 });
  } catch (error) {
    const hydration = await page.evaluate(() => {
      const input = document.querySelector('main form input[name="email"], form #login-email');
      const inputKeys = input ? Object.getOwnPropertyNames(input) : [];
      const loadedChunks = performance.getEntriesByType('resource')
        .filter((entry) => entry.name.includes('/_next/static/chunks/')).length;
      const runtime = window as Window & {
        __e2ePolicyViolations?: string[];
        __e2eRuntimeErrors?: string[];
        __next_f?: unknown[];
      };
      const reactAttachedNodeCount = [...document.querySelectorAll('*')].filter((node) =>
        Object.getOwnPropertyNames(node).some((key) => key.startsWith('__reactFiber$')),
      ).length;
      let localStorageWritable = true;
      try {
        window.localStorage.setItem('__e2e_storage_probe', '1');
        window.localStorage.removeItem('__e2e_storage_probe');
      } catch {
        localStorageWritable = false;
      }
      return {
        readyState: document.readyState,
        scriptCount: document.querySelectorAll('script[src]').length,
        loadedChunks,
        reactKeyNames: inputKeys.filter((key) => key.startsWith('__react')),
        reactAttachedNodeCount,
        nextFlightQueueLength: Array.isArray(runtime.__next_f) ? runtime.__next_f.length : null,
        policyViolations: runtime.__e2ePolicyViolations ?? [],
        runtimeErrors: runtime.__e2eRuntimeErrors ?? [],
        consentDialogVisible: Boolean(document.querySelector('[role="dialog"]')),
        localStorageWritable,
        inputDisabled: input instanceof HTMLInputElement ? input.disabled : null,
      };
    });
    console.log(`[handoff hydration] ${JSON.stringify(hydration)}`);
    throw error;
  }
}

const scenarios = [
  {
    title: 'Zeat — vitrine, caisse et cuisine isolées',
    brand: 'Zeat',
    vertical: 'restaurant',
    pack: 'restaurant',
    solution: 'restaurant',
    startPath: '/restaurants',
  },
  {
    title: 'Gvoyage — vitrine et liens pro',
    brand: 'Gvoyage',
    vertical: 'travel',
    pack: 'agence-de-voyage',
    solution: 'travelagency',
    startPath: '/billets',
  },
] as const;

for (const item of scenarios) {
  test(item.title, async ({ page, context, request: cashier }) => {
    await page.addInitScript(() => {
      const policyViolations: string[] = [];
      const runtimeErrors: string[] = [];
      Object.assign(window, { __e2ePolicyViolations: policyViolations });
      Object.assign(window, { __e2eRuntimeErrors: runtimeErrors });
      window.addEventListener('securitypolicyviolation', (event) => {
        policyViolations.push(`${event.violatedDirective}: ${event.blockedURI}`);
      });
      window.addEventListener('error', (event) => {
        runtimeErrors.push(`error: ${event.message}`);
      });
      window.addEventListener('unhandledrejection', (event) => {
        const reason = event.reason instanceof Error ? event.reason.message : String(event.reason);
        runtimeErrors.push(`unhandledrejection: ${reason}`);
      });
    });
    page.on('pageerror', (error) => {
      console.log(`[handoff browser pageerror] ${error.stack ?? error.message}`);
    });
    page.on('console', (message) => {
      if (message.type() === 'error') {
        console.log(`[handoff browser console] ${message.text()}`);
      }
    });
    page.on('requestfailed', (request) => {
      console.log(`[handoff browser requestfailed] ${request.method()} ${request.url()} :: ${request.failure()?.errorText ?? 'unknown'}`);
    });
    page.on('websocket', (socket) => {
      console.log(`[handoff browser websocket] ${socket.url()}`);
    });
    const unsafe: string[] = [];
    const allowedWrites: string[] = [];
    // Après vérification le proxy du portail passe /dashboard à l'app pro
    // (307, y compris pour la lecture RSC). Aucune autre redirection n'est prévue.
    const isDashboardTransfer = (from: string, to: string, method: string) => {
      const source = new URL(from);
      const target = new URL(to);
      return allowedWrites.includes('POST /api/forms/verify') && method === 'GET' &&
        source.origin === endpoints.signup && source.pathname === '/dashboard' &&
        target.origin === endpoints.login && target.pathname === source.pathname &&
        target.search === source.search;
    };
    context.on('request', (request) => {
      const previous = request.redirectedFrom();
      if (previous && !isDashboardTransfer(previous.url(), request.url(), request.method())) {
        unsafe.push(`redirection navigateur non permise : ${previous.url()} -> ${request.url()}`);
      }
    });
    // Chaque requête navigateur doit viser une origine loopback autorisée.
    // Les mutations sont envoyées sans suivi de redirection.
    await context.route('**/*', async (route) => {
      const request = route.request();
      const url = new URL(request.url());
      const previous = request.redirectedFrom();
      if (previous && !isDashboardTransfer(previous.url(), request.url(), request.method())) {
        unsafe.push(`redirection navigateur non permise : ${previous.url()} -> ${request.url()}`);
        return route.abort();
      }
      const readOnly = origins.has(url.origin) && ['GET', 'HEAD'].includes(request.method());
      const signupSubmission = item.vertical === 'restaurant' || item.vertical === 'travel'
        ? url.origin === endpoints.signup && url.pathname === '/api/forms/signup' && request.method() === 'POST'
        : false;
      const signupVerification = item.vertical === 'restaurant' || item.vertical === 'travel'
        ? url.origin === endpoints.signup && url.pathname === '/api/forms/verify' && request.method() === 'POST'
        : false;
      const gvoyageBooking = item.vertical === 'travel' &&
        url.origin === endpoints.travel &&
        url.pathname === '/api/v1/public/travel/marketplace/bookings' &&
        request.method() === 'POST';

      // Le serveur de développement résout les piles lors du transfert
      // inter-origines. Le dashboard mesure ensuite son propre chargement.
      // Limiter ces POST techniques à leur application et à cette transition.
      const afterVerify = allowedWrites.includes('POST /api/forms/verify');
      const nextDiagnostics = afterVerify && request.method() === 'POST' &&
        url.origin === endpoints.signup && url.pathname === '/__nextjs_original-stack-frames';
      const dashboardEvent = afterVerify && request.method() === 'POST' &&
        url.origin === endpoints.login && url.pathname === '/api/v1/client-events' &&
        request.postDataJSON()?.name === 'dashboard_loaded';
      if (!readOnly && !signupSubmission && !signupVerification && !gvoyageBooking &&
          !nextDiagnostics && !dashboardEvent) {
        unsafe.push(`${request.method()} ${url.origin}${url.pathname}`);
        return route.abort();
      }
      if (signupSubmission) {
        const body = request.postDataJSON() as { requestedWorkflow?: unknown; solutions?: unknown };
        expect(body.requestedWorkflow, 'le formulaire du CTA doit conserver le parcours OTP réel').toBe('self_service');
        expect(body.solutions, 'le pack du CTA doit parvenir au provisioning du nouveau compte').toEqual([item.solution]);
      }
      if (gvoyageBooking) {
        allowedWrites.push(`${request.method()} ${url.pathname}`);
      }
      if (signupSubmission || signupVerification) {
        allowedWrites.push(`${request.method()} ${url.pathname}`);
      }
      if (readOnly) {
        // Browser-native loopback reads preserve Next streaming and hydration.
        return route.continue();
      }
      const response = await route.fetch({
        maxRedirects: 0,
        timeout: signupVerification || signupSubmission ? 90_000 : 15_000,
        ...(signupSubmission ? {
          // Simule l’en-tête pays qu’un hébergeur de bordure fournit en CI.
          // Cela laisse tourner l’OTP réel sans limiter la recette au fallback pays local.
          headers: { ...request.headers(), 'cf-ipcountry': 'CM' },
        } : {}),
      });
      if (response.status() >= 300 && response.status() < 400 && response.headers().location) {
        unsafe.push(`redirection non suivie depuis ${url.origin}${url.pathname}`);
        return route.abort();
      }
      await route.fulfill({ response });
    });
    await context.routeWebSocket('**/*', (socket) => {
      const url = new URL(socket.url());
      const localNextHmr =
        url.protocol === 'ws:' &&
        ['127.0.0.1', 'localhost'].includes(url.hostname) &&
        ['3000', '3010', '3014', '3015'].includes(url.port) &&
        // Next 16's Turbopack uses `/_next/hmr`; webpack uses the older path.
        // Keep both explicit so a blocked dev socket cannot silently prevent
        // React from hydrating the signup form in the isolated browser.
        ['/_next/hmr', '/_next/webpack-hmr'].includes(url.pathname);
      if (localNextHmr) {
        socket.connectToServer();
      } else {
        socket.close();
      }
    });

    const surface = endpoints[item.vertical];
    const goHome = async () => {
      const target = surface + item.startPath;
      const response = await page.goto(target, { waitUntil: 'domcontentloaded' });
      expect(response?.status()).toBe(200);
      expect(new URL(page.url()).origin).toBe(surface);
      await expect(page.getByText(item.brand, { exact: true }).first()).toBeVisible();
    };
    const invitation = page.locator(`[data-surface-tenant-invitation="${item.vertical}"]`);

    // Le lien de connexion s'adresse au visiteur encore anonyme.
    await goHome();
    await clickAndVerify(page, invitation.locator('[data-surface-tenant-login]'),
      endpoints.login, '/auth/login', {
        vertical: item.vertical, lang: 'fr',
        ...(item.vertical === 'restaurant' ? { profil: 'principal' } : {}),
      });
    await goHome();
    await clickAndVerify(page, invitation.locator('[data-surface-tenant-cta]'),
      endpoints.signup, '/business/signup', {
        pack: item.pack, sector: item.vertical, lang: 'fr',
      });
    await createAccountFromRealCta(page, context, item.solution);
    // La navigation interne de l'app pro continue après le chargement.
    // Fermer son onglet avant la recette métier évite de couper celle-ci.
    await page.close();

    expect([1, 2], 'le formulaire fait une soumission, avec un second essai seulement si le pays est demandé')
      .toContain(allowedWrites.filter((write) => write === 'POST /api/forms/signup').length);
    expect(allowedWrites.filter((write) => write === 'POST /api/forms/verify')).toHaveLength(1);

    if (item.vertical === 'restaurant') {
      // La caisse UAT a sa propre session, sans les cookies du nouveau compte.
      const loginResponse = await cashier.post(`${endpoints.api}/api/v1/auth/login`, {
        headers: { Accept: 'application/json' },
        data: {
          email: 'principal@example.com',
          password: 'recette123',
          device_name: 'zeat-isolated-e2e',
        },
        maxRedirects: 0,
      });
      allowedWrites.push('POST /api/v1/auth/login');
      expect(loginResponse.status(), 'connexion au tenant de recette Zeat isolé').toBe(200);
      const loginPayload = (await loginResponse.json()) as {
        token?: unknown;
        data?: { token?: unknown };
      };
      const token = loginPayload.token ?? loginPayload.data?.token;
      expect(typeof token, 'le login doit délivrer un jeton de session').toBe('string');
      const apiHeaders = { Accept: 'application/json', Authorization: `Bearer ${String(token)}` };
      const postRestaurant = async (path: string, data?: Record<string, unknown>) => {
        allowedWrites.push(`POST /api/v1${path}`);
        return cashier.post(`${endpoints.api}/api/v1${path}`, {
          headers: apiHeaders,
          maxRedirects: 0,
          ...(data === undefined ? {} : { data }),
        });
      };

      const branchResponse = await cashier.get(`${endpoints.api}/api/v1/restaurant/branches?per_page=100`, {
        headers: apiHeaders,
        maxRedirects: 0,
      });
      expect(branchResponse.status()).toBe(200);
      const branchPayload = (await branchResponse.json()) as {
        data?: Array<{ id?: number; code?: string }>;
      };
      const publicBranch = branchPayload.data?.find((branch) => branch.code === 'BR-CENTRE');
      const privateBranch = branchPayload.data?.find((branch) => branch.code === 'BR-NORD');
      expect(publicBranch?.id, 'établissement public de caisse semé').toBeTruthy();
      expect(privateBranch?.id, 'second établissement isolé semé').toBeTruthy();

      const sessionResponse = await cashier.get(
        `${endpoints.api}/api/v1/restaurant/pos-sessions/current?branch_id=${publicBranch!.id}`,
        { headers: apiHeaders, maxRedirects: 0 },
      );
      expect(sessionResponse.status()).toBe(200);
      const sessionPayload = (await sessionResponse.json()) as { data?: { id?: number } | null };
      let sessionId = sessionPayload.data?.id;
      if (!sessionId) {
        const opened = await postRestaurant('/restaurant/pos-sessions', {
          branch_id: publicBranch!.id,
          opening_cash_minor: 0,
        });
        expect(opened.status(), 'ouverture de la caisse du premier établissement').toBe(201);
        const openedPayload = (await opened.json()) as { data?: { id?: number } };
        sessionId = openedPayload.data?.id;
      }
      expect(sessionId, 'session de caisse ouverte').toBeTruthy();

      const productsResponse = await cashier.get(
        `${endpoints.api}/api/v1/restaurant/products?per_page=1000`,
        { headers: apiHeaders, maxRedirects: 0 },
      );
      expect(productsResponse.status()).toBe(200);
      const productsPayload = (await productsResponse.json()) as {
        data?: Array<{ id?: number; branch_id?: number; is_available?: boolean }>;
      };
      const product = productsPayload.data?.find(
        (candidate) => candidate.branch_id === publicBranch!.id && candidate.is_available === true,
      );
      expect(product?.id, 'produit disponible du premier établissement').toBeTruthy();

      const orderResponse = await postRestaurant('/restaurant/orders', {
        branch_id: publicBranch!.id,
        order_type: 'takeaway',
        pos_session_id: sessionId,
        source: 'pos',
        idempotency_key: crypto.randomUUID(),
      });
      expect(orderResponse.status(), 'création réelle de la commande en caisse').toBe(201);
      const orderPayload = (await orderResponse.json()) as { data?: { id?: number; status?: string } };
      expect(orderPayload.data?.id).toBeTruthy();
      const orderId = Number(orderPayload.data?.id);

      const itemResponse = await postRestaurant(`/restaurant/orders/${orderId}/items`, {
        product_id: product!.id,
        quantity: 1,
      });
      expect(itemResponse.status(), 'ajout du produit au ticket').toBe(201);
      const submitted = await postRestaurant(`/restaurant/orders/${orderId}/submit`);
      expect(submitted.status(), 'envoi du ticket en cuisine').toBe(200);
      const confirmed = await postRestaurant(`/restaurant/orders/${orderId}/confirm`);
      expect(confirmed.status(), 'prise en charge par la cuisine').toBe(200);
      const confirmedPayload = (await confirmed.json()) as { data?: { status?: string } };
      expect(confirmedPayload.data?.status).toBe('in_preparation');

      const publicKitchen = await cashier.get(
        `${endpoints.api}/api/v1/restaurant/kitchen/orders?branch_id=${publicBranch!.id}`,
        { headers: apiHeaders, maxRedirects: 0 },
      );
      expect(publicKitchen.status(), 'la commande arrive dans la cuisine de sa branche').toBe(200);
      const publicKitchenPayload = (await publicKitchen.json()) as { data?: Array<{ id?: number }> };
      expect(publicKitchenPayload.data?.some((order) => order.id === orderId)).toBe(true);

      const otherKitchen = await cashier.get(
        `${endpoints.api}/api/v1/restaurant/kitchen/orders?branch_id=${privateBranch!.id}`,
        { headers: apiHeaders, maxRedirects: 0 },
      );
      expect([200, 403], 'l’autre établissement doit rester séparé ou inaccessible').toContain(otherKitchen.status());
      if (otherKitchen.status() === 200) {
        const otherKitchenPayload = (await otherKitchen.json()) as { data?: Array<{ id?: number }> };
        expect(otherKitchenPayload.data?.some((order) => order.id === orderId)).toBe(false);
      }
      expect(allowedWrites).toContain('POST /api/v1/restaurant/orders');
      expect(allowedWrites).toContain(`POST /api/v1/restaurant/orders/${orderId}/submit`);
      expect(allowedWrites).toContain(`POST /api/v1/restaurant/orders/${orderId}/confirm`);
    } else if (item.vertical === 'travel') {
      const traveler = await context.newPage();
      const tripResponse = await traveler.goto(`${surface}/billets/${travelTripId}`, {
        waitUntil: 'domcontentloaded',
      });
      expect(tripResponse?.status(), 'la fiche du trajet synthétique doit être servie réellement').toBe(200);
      const bookingLink = traveler.locator(`a[href="/billets/reservation?trip=${travelTripId}"]`);
      await expect(bookingLink).toBeVisible();
      await bookingLink.click();
      await traveler.waitForURL(`${surface}/billets/reservation?trip=${travelTripId}`);
      const bookingForm = traveler.locator('form').filter({ has: traveler.getByLabel('Nom complet') });
      await bookingForm.getByLabel('Nom complet').fill('Voyageur E2E Isolé');
      await bookingForm.getByRole('textbox', { name: 'E-mail', exact: true })
        .fill(`gvoyage-${Date.now()}@example.test`);

      const [bookingResponse] = await Promise.all([
        traveler.waitForResponse((response) =>
          response.request().method() === 'POST' &&
          new URL(response.url()).origin === endpoints.travel &&
          new URL(response.url()).pathname === '/api/v1/public/travel/marketplace/bookings',
        ),
        bookingForm.locator('button[type="submit"]').click(),
      ]);
      expect(bookingResponse.status(), 'la vraie API marketplace doit créer la réservation').toBe(201);
      await expect(traveler.getByRole('heading', { name: 'Réservation confirmée' })).toBeVisible();

      const reference = (await traveler.locator('p').filter({ hasText: /^Référence / }).locator('strong').innerText()).trim();
      expect(reference).toMatch(/^[A-Z0-9-]{3,255}$/);
      mkdirSync(dirname(bookingReportPath), { recursive: true });
      writeFileSync(bookingReportPath, JSON.stringify({ tripId: travelTripId, reference }), 'utf8');
      expect(allowedWrites.filter((write) => write === 'POST /api/v1/public/travel/marketplace/bookings'),
        'une seule réservation Gvoyage doit être créée').toHaveLength(1);
    }

    expect(unsafe, 'aucune mutation ni navigation inattendue').toEqual([]);
  });
}
