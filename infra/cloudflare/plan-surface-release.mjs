import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const manifest = JSON.parse(readFileSync(new URL('./surfaces-manifest.json', import.meta.url), 'utf8'));
const selections = {
  'zeat-only': ['restaurant'],
  'gvoyage-only': ['travel'],
  'zeat-gvoyage': ['restaurant', 'travel'],
  'tijaroq-only': ['retail'],
  'daryli-only': ['trade'],
  'tijaroq-daryli': ['retail', 'trade'],
  'rouvana-pharmax-rimaya': ['hospitality', 'pharmacy', 'vtc'],
};
const targetByVertical = {
  restaurant: 'zeat-only', travel: 'gvoyage-only', retail: 'tijaroq-only', trade: 'daryli-only',
  hospitality: 'rouvana-pharmax-rimaya', pharmacy: 'rouvana-pharmax-rimaya', vtc: 'rouvana-pharmax-rimaya',
};
const canonical = {
  restaurant: 'https://restaurants.leopardo.app',
  retail: 'https://marche.leopardo.app',
  hospitality: 'https://sejours.leopardo.app',
  trade: 'https://entreprises.leopardo.app',
  travel: 'https://voyages.leopardo.app',
  pharmacy: 'https://pharmax.leopardo.app',
  vtc: 'https://mobilite.leopardo.app',
  careers: 'https://carrieres.leopardo.app',
};

export function httpsOrigin(raw) {
  const url = new URL(raw);
  if (url.protocol !== 'https:' || url.username || url.password || url.pathname !== '/' ||
      url.search || url.hash || url.port || /[\r\n]/.test(raw)) {
    throw new Error('Une origine HTTPS sans port, identifiants ou chemin est requise.');
  }
  return url.origin;
}

export function surfacePlan(target, env = {}) {
  const selected = Object.hasOwn(selections, target) ? selections[target] : null;
  if (!selected && !['all', 'fronts-only', 'surfaces-only', 'api-only', 'preflight'].includes(target)) {
    throw new Error('Périmètre Cloudflare inconnu.');
  }
  const candidates = manifest.nextjs_workers.filter(({ kind }) => kind === 'surface');
  if (new Set(candidates.map(({ id }) => id)).size !== candidates.length) throw new Error('Vitrine dupliquée.');
  const workers = selected
    ? selected.map((id) => candidates.find((entry) => entry.id === id))
    : ['all', 'fronts-only', 'surfaces-only'].includes(target) ? candidates : [];
  if (workers.some((entry) => !entry)) throw new Error('Worker demandé absent du manifeste.');
  return { include: workers.map(({ id, app_dir, worker_name }) => {
    if (!canonical[id]) throw new Error('URL canonique de vitrine manquante.');
    const overrides = { restaurant: env.ZEAT_SITE_URL, travel: env.GVOYAGE_SITE_URL };
    const override = Object.hasOwn(overrides, id) ? overrides[id] : undefined;
    return {
      vertical: id,
      app_dir,
      worker_name,
      site_url: httpsOrigin(selected ? (override || `https://${worker_name}.leopardo-prod.workers.dev`) : canonical[id]),
      portal_url: selected ? httpsOrigin(env.PORTAL_URL || 'https://leopardo-web-prod.leopardo-prod.workers.dev') : '',
      dashboard_url: selected ? httpsOrigin(env.DASHBOARD_URL || 'https://leopardo-dashboard-prod.leopardo-prod.workers.dev') : '',
    };
  }) };
}

export function surfaceConfig(vertical, env = {}) {
  const target = targetByVertical[vertical];
  if (!target) throw new Error('Vitrine inconnue pour la réconciliation.');
  const matches = surfacePlan(target, env).include.filter((entry) => entry.vertical === vertical);
  if (matches.length !== 1) throw new Error('Vitrine absente ou dupliquée dans le manifeste.');
  return matches[0];
}
if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  console.log(JSON.stringify(surfacePlan(process.argv[2], process.env)));
}
