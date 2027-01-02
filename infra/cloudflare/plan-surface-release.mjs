import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import {
  careersSurfaceSmokeContract,
  professionalSurfaceSmokeContracts,
} from './surface-smoke-contracts.mjs';

const manifest = JSON.parse(readFileSync(new URL('./surfaces-manifest.json', import.meta.url), 'utf8'));
const selections = {
  'zeat-only': ['restaurant'],
  'gvoyage-only': ['travel'],
  'zeat-gvoyage': ['restaurant', 'travel'],
  'tijaroq-only': ['retail'],
  'daryli-only': ['trade'],
  'tijaroq-daryli': ['retail', 'trade'],
  'rouvana-pharmax-rimaya': ['hospitality', 'pharmacy', 'vtc'],
  'khedma-only': ['careers'],
};
const targetByVertical = {
  restaurant: 'zeat-only', travel: 'gvoyage-only', retail: 'tijaroq-only', trade: 'daryli-only',
  hospitality: 'rouvana-pharmax-rimaya', pharmacy: 'rouvana-pharmax-rimaya', vtc: 'rouvana-pharmax-rimaya',
  careers: 'khedma-only',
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
const portalDefault = 'https://leopardo-web-prod.leopardo-prod.workers.dev';
const dashboardDefault = 'https://leopardo-dashboard-prod.leopardo-prod.workers.dev';
const authorizedPortalOrigins = new Set([portalDefault]);
const authorizedDashboardOrigins = new Set([dashboardDefault]);

export function httpsOrigin(raw) {
  if (typeof raw !== 'string' || raw.trim() === '') {
    throw new Error('Une origine HTTPS sans port, identifiants ou chemin est requise.');
  }
  let url;
  try {
    url = new URL(raw);
  } catch {
    throw new Error('Une origine HTTPS sans port, identifiants ou chemin est requise.');
  }
  if (url.protocol !== 'https:' || url.username || url.password || url.pathname !== '/' ||
      url.search || url.hash || url.port || /[\r\n]/.test(raw)) {
    throw new Error('Une origine HTTPS sans port, identifiants ou chemin est requise.');
  }
  return url.origin;
}

function authorizedOrigin(raw, allowed, label) {
  const origin = httpsOrigin(raw);
  if (!allowed.has(origin)) throw new Error(`Origine ${label} non autorisée par le manifeste de production.`);
  return origin;
}

export function surfacePlan(target, env = {}) {
  const selected = Object.hasOwn(selections, target) ? selections[target] : null;
  if (!selected && !['all', 'fronts-only', 'surfaces-only', 'api-only', 'preflight'].includes(target)) {
    throw new Error('Périmètre Cloudflare inconnu.');
  }
  const candidates = manifest.nextjs_workers.filter(({ kind }) => kind === 'surface');
  const ids = candidates.map(({ id }) => id);
  const names = candidates.map(({ worker_name }) => worker_name);
  if (new Set(ids).size !== ids.length || new Set(names).size !== names.length) {
    throw new Error('Vitrine ou nom de Worker dupliqué.');
  }
  const workers = selected
    ? selected.map((id) => candidates.find((entry) => entry.id === id))
    : ['all', 'fronts-only', 'surfaces-only'].includes(target) ? candidates : [];
  if (workers.some((entry) => !entry)) throw new Error('Worker demandé absent du manifeste.');
  if (workers.length === 0) return { include: [] };

  const portalUrl = authorizedOrigin(env.PORTAL_URL || portalDefault, authorizedPortalOrigins, 'portail');
  const dashboardUrl = authorizedOrigin(env.DASHBOARD_URL || dashboardDefault, authorizedDashboardOrigins, 'dashboard');
  const include = workers.map(({ id, app_dir, worker_name }) => {
    if (!canonical[id]) throw new Error('URL canonique de vitrine manquante.');
    if (id === 'careers') {
      if (!careersSurfaceSmokeContract.candidatePath || !careersSurfaceSmokeContract.candidateCompany) {
        throw new Error('Plan Cloudflare refusé avant publication : contrat GET candidat Khedma incomplet.');
      }
    } else if (!Object.hasOwn(professionalSurfaceSmokeContracts, id)) {
      throw new Error(`Plan Cloudflare refusé avant publication : contrat GET strict absent pour ${id}.`);
    }

    const overrides = { restaurant: env.ZEAT_SITE_URL, travel: env.GVOYAGE_SITE_URL };
    const override = Object.hasOwn(overrides, id) ? overrides[id] : undefined;
    const workerOrigin = `https://${worker_name}.leopardo-prod.workers.dev`;
    const allowedSiteOrigins = new Set([canonical[id], workerOrigin]);
    const siteUrl = authorizedOrigin(
      override || workerOrigin,
      allowedSiteOrigins,
      `vitrine ${id}`,
    );
    return {
      vertical: id,
      app_dir,
      worker_name,
      site_url: siteUrl,
      portal_url: portalUrl,
      dashboard_url: dashboardUrl,
    };
  });
  return { include };
}

export function surfaceConfig(vertical, env = {}) {
  const target = targetByVertical[vertical];
  if (!target) throw new Error('Vitrine inconnue pour la réconciliation.');
  const matches = surfacePlan(target, env).include.filter((entry) => entry.vertical === vertical);
  if (matches.length !== 1) throw new Error('Vitrine absente ou dupliquée dans le manifeste.');
  return matches[0];
}

// Read the selected Git tree as data. Never import code from a candidate tag.
export function verifySurfaceCandidate(plan, read) {
  if (!plan.include.length) throw new Error('Aucune vitrine à valider.');
  if (!read('front/web/src/lib/dashboard-app-url.ts').includes('NEXT_PUBLIC_PORTAL_APP_URL') ||
      !read('infra/cloudflare/smoke-professional-surface.mjs').includes('professionalSurfaceSmokeContracts')) {
    throw new Error('Le candidat ne contient pas le contrôle des liens professionnels.');
  }
  const contracts = read('infra/cloudflare/surface-smoke-contracts.mjs');
  for (const { vertical, app_dir: dir } of plan.include) {
    if (vertical === 'careers') {
      if (!read(`${dir}/src/proxy.ts`).includes('CAREERS_SURFACE') ||
          !read(`${dir}/src/app/(surface)/emploi/suivi/page.tsx`).includes('@web/app/emploi/suivi/page') ||
          !contracts.includes("candidatePath: '/emploi/suivi'") ||
          !read('infra/cloudflare/smoke-careers-surface.mjs').includes('smokeCareersSurface')) {
        throw new Error('Contrat GET Khedma incomplet.');
      }
      continue;
    }
    const pack = vertical === 'travel' ? 'agence-de-voyage' : vertical;
    const entry = contracts.split('\n').find(line => line.trimStart().startsWith(`${vertical}:`));
    const config = read(`${dir}/next.config.ts`);
    if (!entry?.includes(`pack: '${pack}'`) ||
        !config.replaceAll('"', "'").includes(`NEXT_PUBLIC_STANDALONE_TENANT_SURFACE: '${vertical}'`)) {
      throw new Error(`Raccordement incomplet pour ${vertical}.`);
    }
  }
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const plan = surfacePlan(process.argv[2], process.env);
  if (process.argv.length > 3) {
    const sha = process.argv[4] ?? '';
    if (process.argv[3] !== '--candidate' || !/^[0-9a-f]{40}$/.test(sha)) {
      throw new Error('SHA complet du candidat requis.');
    }
    verifySurfaceCandidate(plan, path => execFileSync('git', ['show', `${sha}:${path}`], { encoding: 'utf8' }));
  }
  console.log(JSON.stringify(plan));
}
