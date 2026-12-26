import { pathToFileURL } from 'node:url';
import { httpsOrigin } from './plan-surface-release.mjs';
import { professionalSurfaceSmokeContracts } from './surface-smoke-contracts.mjs';
import { smokeCareersSurface } from './smoke-careers-surface.mjs';

const specs = professionalSurfaceSmokeContracts;

function target(html, marker, origin) {
  const tags = [...html.matchAll(/<a\b[^>]*>/gi)].map(([tag]) => tag);
  const matching = tags.filter((tag) => new RegExp(`\\s${marker}(?==|\\s|>)`, 'i').test(tag));
  if (matching.length !== 1) throw new Error(`${marker}: attendu exactement un lien, trouvé ${matching.length}`);
  const href = /\shref=(?:"([^"]*)"|'([^']*)')/i.exec(matching[0]);
  if (!href) throw new Error(`${marker}: href absent`);
  return new URL((href[1] ?? href[2]).replace(/&(?:amp|#38);/g, '&'), origin);
}

function assertUrl(url, origin, path, expected) {
  if (url.origin !== origin || url.pathname !== path || url.username || url.password ||
      Object.entries(expected).some(([key, value]) =>
        value === null ? url.searchParams.has(key)
          : url.searchParams.getAll(key).length !== 1 || url.searchParams.get(key) !== value)) {
    throw new Error(`Destination inattendue : ${url.origin}${url.pathname} ; attendu ${origin}${path} avec les bons paramètres.`);
  }
}

async function getHtml(url, fetcher) {
  const response = await fetcher(url, {
    headers: { 'accept-language': 'fr', accept: 'text/html' },
    redirect: 'manual',
    signal: AbortSignal.timeout(15_000),
  });
  if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) {
    throw new Error(`${url} : attendu HTTP 200 HTML, reçu ${response.status}`);
  }
  return response.text();
}

export function hasFormInputs(body, fields) {
  const page = body.replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>|<!--[\s\S]*?-->/gi, '');
  return [...page.matchAll(/<form\b[^>]*>([\s\S]*?)<\/form\s*>/gi)].some(([, form]) => {
    const inputs = [...form.matchAll(/<input\b[^>]*>/gi)].map(([tag]) => {
      const attributes = new Map([...tag.matchAll(/\s(name|type)\s*=\s*["']([^"']+)["']/gi)]
        .map(([, key, value]) => [key.toLowerCase(), value.toLowerCase()]));
      return [attributes.get('name'), attributes.get('type')];
    });
    return fields.every(([name, type]) => inputs.some(([n, t]) => n === name.toLowerCase() && t === type.toLowerCase()));
  });
}

function requireSinglePublicChrome(html, page) {
  const renderedHtml = html.replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>|<!--[\s\S]*?-->/gi, '');
  const countMarked = (tag, marker) => [...renderedHtml.matchAll(
    new RegExp(`<${tag}\\b(?=[^>]*\\b${marker}(?:\\s|=|>))[^>]*>`, 'gi'),
  )].length;
  const navigationCount = countMarked('header', 'data-public-portal-nav');
  const footerCount = countMarked('footer', 'data-public-portal-footer');
  const mainCount = [...renderedHtml.matchAll(/<main\b/gi)].length;
  if (navigationCount !== 1 || footerCount !== 1 || mainCount !== 1) {
    throw new Error(`${page}: attendu un shell public (navigation, main, pied de page); reçu ${navigationCount}/${mainCount}/${footerCount}.`);
  }
}

export async function smokeSurface({ vertical, site, portal, dashboard }, fetcher = fetch) {
  const spec = Object.hasOwn(specs, vertical) && specs[vertical];
  if (!spec) throw new Error('Recette indisponible pour cette vitrine.');
  const siteOrigin = httpsOrigin(site);
  const portalOrigin = httpsOrigin(portal);
  const dashboardOrigin = httpsOrigin(dashboard);
  const home = new URL(spec.homePath ?? '/', siteOrigin);
  const body = await getHtml(home, fetcher);
  if (!new RegExp(`<title[^>]*>[^<]*\\b${spec.label}\\b[^<]*</title>`, 'i').test(body)) {
    throw new Error(`Identité ${spec.label} absente du titre de ${home}.`);
  }
  requireSinglePublicChrome(body, spec.label);
  const signup = target(body, 'data-surface-tenant-cta', siteOrigin);
  const login = target(body, 'data-surface-tenant-login', siteOrigin);
  assertUrl(signup, portalOrigin, '/business/signup', { pack: spec.pack, sector: spec.sector, lang: 'fr' });
  assertUrl(login, dashboardOrigin, '/auth/login', { vertical, profil: spec.profil, lang: 'fr' });
  const signupPage = await getHtml(signup, fetcher);
  const loginPage = await getHtml(login, fetcher);
  if (!hasFormInputs(signupPage, [['email', 'email'], ['agreeToTerms', 'checkbox']])) {
    throw new Error('Formulaire d’inscription attendu absent du HTML.');
  }
  const headings = [...loginPage.matchAll(/<h1\b[^>]*>([^<]*)<\/h1>/gi)];
  if (!hasFormInputs(loginPage, [['email', 'email'], ['password', 'password']]) ||
      !headings.some(([, label]) => label.trim() === spec.loginHeading)) {
    throw new Error('Formulaire ou profil de connexion attendu absent du HTML.');
  }
  return { label: spec.label, home: home.href, signup: signup.href, login: login.href };
}

const sleep = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

function logAttempt({ attempt, maxAttempts, phase, error, delayMs }) {
  if (phase === 'start') {
    console.log(`Smoke strict : tentative ${attempt}/${maxAttempts}.`);
  } else if (phase === 'failure') {
    console.log(`Smoke strict : échec de la tentative ${attempt}/${maxAttempts} : ${error}`);
  } else if (phase === 'wait') {
    console.log(`Smoke strict : attente bornée de ${delayMs} ms avant une nouvelle lecture GET.`);
  } else if (phase === 'success') {
    console.log(`Smoke strict : succès à la tentative ${attempt}/${maxAttempts}.`);
  }
}

/**
 * Retry only the read-only public smoke. It never invokes a build or a deploy.
 * Every attempt must pass the complete origin, pack, redirect and form checks.
 */
export async function smokeSurfaceWithRetry(config, {
  fetcher = fetch,
  maxAttempts = 3,
  retryDelayMs = 5_000,
  wait = sleep,
  onAttempt = logAttempt,
  afterAttempt = async () => {},
} = {}) {
  if (!Number.isInteger(maxAttempts) || maxAttempts < 1 || maxAttempts > 5) {
    throw new Error('Le nombre de tentatives du smoke doit rester entre 1 et 5.');
  }
  if (!Number.isInteger(retryDelayMs) || retryDelayMs < 0 || retryDelayMs > 10_000) {
    throw new Error('Le délai de reprise du smoke doit rester entre 0 et 10000 ms.');
  }

  let lastError;
  const smoke = config.vertical === 'careers' ? smokeCareersSurface : smokeSurface;
  for (let attempt = 1; attempt <= maxAttempts; attempt += 1) {
    onAttempt({ attempt, maxAttempts, phase: 'start' });
    let result;
    let attemptError;
    try {
      result = await smoke(config, fetcher);
    } catch (error) {
      attemptError = error;
    }
    try {
      await afterAttempt({ attempt, maxAttempts, result, error: attemptError });
    } catch (error) {
      if (attemptError) {
        const previous = attemptError instanceof Error ? attemptError.message : String(attemptError);
        const current = error instanceof Error ? error.message : String(error);
        attemptError = new Error(`Smoke et preuve Worker en échec : ${previous}; ${current}`, { cause: error });
      } else {
        attemptError = error;
      }
    }
    if (!attemptError) {
      onAttempt({ attempt, maxAttempts, phase: 'success' });
      return { ...result, attempts: attempt };
    }

    lastError = attemptError;
    const message = attemptError instanceof Error ? attemptError.message : String(attemptError);
    onAttempt({ attempt, maxAttempts, phase: 'failure', error: message });
    if (attempt < maxAttempts) {
      onAttempt({ attempt, maxAttempts, phase: 'wait', delayMs: retryDelayMs });
      await wait(retryDelayMs);
    }
  }

  const reason = lastError instanceof Error ? lastError.message : String(lastError);
  throw new Error(`Smoke strict échoué après ${maxAttempts} tentative(s) : ${reason}`, { cause: lastError });
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [vertical, site, portal, dashboard] = process.argv.slice(2);
  const maxAttempts = Number(process.env.SURFACE_SMOKE_MAX_ATTEMPTS ?? 3);
  const retryDelayMs = Number(process.env.SURFACE_SMOKE_RETRY_DELAY_MS ?? 5_000);
  const verified = await smokeSurfaceWithRetry({ vertical, site, portal, dashboard }, { maxAttempts, retryDelayMs });
  if (vertical === 'careers') {
    console.log(`${verified.label}: annuaire et suivi candidat vérifiés en GET sans soumission (${verified.attempts} tentative(s)).`);
    for (const key of ['directory', 'candidate']) console.log(`${key}: ${verified[key]}`);
  } else {
    console.log(`${verified.label}: accueil, formulaires et profil de connexion vérifiés (GET, aucune soumission, ${verified.attempts} tentative(s))`);
    for (const key of ['home', 'signup', 'login']) console.log(`${key}: ${verified[key]}`);
  }
}
