import { pathToFileURL } from 'node:url';
import { httpsOrigin } from './plan-surface-release.mjs';

const specs = {
  restaurant: { label: 'Zeat', pack: 'restaurant', sector: 'restaurant', profil: 'principal', loginHeading: 'Espace Direction' },
  travel: { label: 'Gvoyage', pack: 'agence-de-voyage', sector: 'travel', profil: null, loginHeading: 'Espace Voyages' },
  retail: { homePath: '/boutiques', label: 'Tijaroq', pack: 'retail', sector: 'commerce', profil: null, loginHeading: 'Espace Marché' },
  trade: { homePath: '/entreprises', label: 'Daryli', pack: 'trade', sector: 'commerce', profil: null, loginHeading: 'Espace Entreprises' },
  hospitality: { homePath: '/stay', label: 'Rouvana', pack: 'hospitality', sector: 'hospitality', profil: null, loginHeading: 'Espace Hébergement' },
  pharmacy: { homePath: '/pharmacies', label: 'Pharmax', pack: 'pharmacy', sector: 'pharmacy', profil: null, loginHeading: 'Espace Pharmacie' },
  vtc: { homePath: '/operateurs', label: 'Rimaya', pack: 'vtc', sector: 'mobility', profil: null, loginHeading: 'Espace Mobilité' },
};

const maxAttempts = 4;
const defaultRetryDelayMs = 5_000;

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
    signal: AbortSignal.timeout(10_000),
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

async function verifySurface({ vertical, site, portal, dashboard }, fetcher = fetch) {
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

export async function smokeSurface(
  config,
  fetcher = fetch,
  { attempts = maxAttempts, delayMs = defaultRetryDelayMs, sleep = ms => new Promise(resolve => setTimeout(resolve, ms)), onAttempt = () => {} } = {},
) {
  if (!Number.isInteger(attempts) || attempts < 1 || attempts > maxAttempts ||
      !Number.isInteger(delayMs) || delayMs < 0 || delayMs > 30_000 || typeof sleep !== 'function' || typeof onAttempt !== 'function') {
    throw new Error('Politique de tentative du smoke invalide ou non bornée.');
  }

  const spec = Object.hasOwn(specs, config.vertical) && specs[config.vertical];
  if (!spec) throw new Error('Recette indisponible pour cette vitrine.');
  httpsOrigin(config.site);
  httpsOrigin(config.portal);
  httpsOrigin(config.dashboard);

  for (let attempt = 1; attempt <= attempts; attempt += 1) {
    onAttempt({ type: 'started', attempt, attempts, label: spec.label });
    try {
      const result = await verifySurface(config, fetcher);
      onAttempt({ type: 'verified', attempt, attempts, label: spec.label });

      return { ...result, attempts: attempt };
    } catch (error) {
      const message = error instanceof Error ? error.message : 'Échec HTTP non détaillé.';
      if (attempt === attempts) {
        onAttempt({ type: 'failed', attempt, attempts, label: spec.label, message });
        throw error;
      }

      onAttempt({ type: 'retry', attempt, attempts, label: spec.label, delayMs, message });
      await sleep(delayMs);
    }
  }

  throw new Error('Aucune tentative de smoke exécutée.');
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [vertical, site, portal, dashboard] = process.argv.slice(2);
  const verified = await smokeSurface({ vertical, site, portal, dashboard }, fetch, {
    onAttempt: event => {
      if (event.type === 'started') {
        console.log(`Tentative smoke ${event.attempt}/${event.attempts} — ${event.label}: lecture des points d’entrée publics.`);
      } else if (event.type === 'retry') {
        console.warn(`Tentative ${event.attempt}/${event.attempts} non vérifiée: ${event.message} Nouvelle lecture dans ${event.delayMs} ms.`);
      } else if (event.type === 'failed') {
        console.error(`Smoke ${event.label} en échec après ${event.attempts} tentative(s): ${event.message}`);
      } else {
        console.log(`Tentative ${event.attempt}/${event.attempts} vérifiée.`);
      }
    },
  });
  console.log(`${verified.label}: accueil, formulaires et profil de connexion vérifiés en ${verified.attempts} tentative(s) (GET, aucune soumission)`);
  for (const key of ['home', 'signup', 'login']) console.log(`${key}: ${verified[key]}`);
}
