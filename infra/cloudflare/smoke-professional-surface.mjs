import { pathToFileURL } from 'node:url';
import { httpsOrigin } from './plan-surface-release.mjs';

const specs = {
  restaurant: { label: 'Zeat', pack: 'restaurant', sector: 'restaurant', profil: 'principal' },
  travel: { label: 'Gvoyage', pack: 'agence-de-voyage', sector: 'travel', profil: null },
};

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

export async function smokeSurface({ vertical, site, portal, dashboard }, fetcher = fetch) {
  const spec = Object.hasOwn(specs, vertical) && specs[vertical];
  if (!spec) throw new Error('Recette disponible uniquement pour Zeat et Gvoyage.');
  const siteOrigin = httpsOrigin(site);
  const portalOrigin = httpsOrigin(portal);
  const dashboardOrigin = httpsOrigin(dashboard);
  const home = new URL('/', siteOrigin);
  const body = await getHtml(home, fetcher);
  if (!new RegExp(`<title[^>]*>[^<]*\\b${spec.label}\\b[^<]*</title>`, 'i').test(body)) {
    throw new Error(`Identité ${spec.label} absente du titre de ${home}.`);
  }
  const signup = target(body, 'data-surface-tenant-cta', siteOrigin);
  const login = target(body, 'data-surface-tenant-login', siteOrigin);
  assertUrl(signup, portalOrigin, '/business/signup', { pack: spec.pack, sector: spec.sector, lang: 'fr' });
  assertUrl(login, dashboardOrigin, '/auth/login', { vertical, profil: spec.profil, lang: 'fr' });
  await getHtml(signup, fetcher);
  await getHtml(login, fetcher);
  return { label: spec.label, home: home.href, signup: signup.href, login: login.href };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [vertical, site, portal, dashboard] = process.argv.slice(2);
  const verified = await smokeSurface({ vertical, site, portal, dashboard });
  console.log(`${verified.label}: accueil et deux destinations HTML 200 (lecture seule)`);
  for (const key of ['home', 'signup', 'login']) console.log(`${key}: ${verified[key]}`);
}
