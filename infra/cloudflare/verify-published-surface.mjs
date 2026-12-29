import { appendFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { requireExpectedWorkerVersion, selectActiveWorkerDeployment } from './read-active-worker-deployment.mjs';
import { smokeSurfaceWithRetry } from './smoke-professional-surface.mjs';

const accountIdPattern = /^[a-f0-9]{32}$/i;
const workerPattern = /^[a-z0-9-]+$/;

export async function readActiveWorkerDeployment({ accountId, workerName, token, fetcher = fetch }) {
  if (!accountIdPattern.test(accountId) || !workerPattern.test(workerName) || !token) {
    throw new Error('Identifiants Cloudflare invalides ou incomplets.');
  }
  const endpoint = `https://api.cloudflare.com/client/v4/accounts/${accountId}/workers/scripts/${workerName}/deployments`;
  const response = await fetcher(endpoint, {
    headers: { authorization: `Bearer ${token}`, accept: 'application/json' },
    signal: AbortSignal.timeout(20_000),
  });
  if (!response.ok) throw new Error(`Lecture Cloudflare refusée (HTTP ${response.status}).`);
  return selectActiveWorkerDeployment(await response.json());
}

export async function verifyPublishedSurface(config, {
  workerName,
  expectedWorkerVersionId,
  readSnapshot,
  fetcher = fetch,
  maxAttempts = 3,
  retryDelayMs = 5_000,
  wait,
  onAttempt,
  onSnapshot = () => {},
} = {}) {
  if (typeof readSnapshot !== 'function') throw new Error('Lecteur du snapshot Worker obligatoire.');
  const before = requireExpectedWorkerVersion(await readSnapshot(), expectedWorkerVersionId);
  onSnapshot({ phase: 'before-smoke', workerName, attempt: 0, deployment: before });

  const snapshots = [];
  const smoke = await smokeSurfaceWithRetry(config, {
    fetcher,
    maxAttempts,
    retryDelayMs,
    wait,
    onAttempt,
    afterAttempt: async ({ attempt }) => {
      const deployment = requireExpectedWorkerVersion(await readSnapshot(), expectedWorkerVersionId);
      if (deployment.id !== before.id || JSON.stringify(deployment.versions) !== JSON.stringify(before.versions)) {
        throw new Error('Le Worker actif a changé pendant le smoke ; preuve non stable.');
      }
      snapshots.push(deployment);
      onSnapshot({ phase: 'after-attempt', workerName, attempt, deployment });
    },
  });

  return { ...smoke, workerName, deployment: before, snapshots };
}

/** Append only the exact Worker proof that survived every public smoke attempt. */
export function appendVerifiedWorkerOutput(outputPath, expectedWorkerVersionId, verification) {
  if (typeof outputPath !== 'string' || outputPath.trim() === '') {
    throw new Error('Chemin GITHUB_OUTPUT obligatoire.');
  }

  const deployment = requireExpectedWorkerVersion(verification?.deployment, expectedWorkerVersionId);
  if (!Number.isSafeInteger(verification?.attempts) || verification.attempts < 1 ||
      !Array.isArray(verification.snapshots) || verification.snapshots.length !== verification.attempts) {
    throw new Error('Preuve smoke incomplète ; aucune sortie GitHub écrite.');
  }

  for (const snapshot of verification.snapshots) {
    const stable = requireExpectedWorkerVersion(snapshot, expectedWorkerVersionId);
    if (stable.id !== deployment.id || JSON.stringify(stable.versions) !== JSON.stringify(deployment.versions)) {
      throw new Error('Le Worker actif a changé pendant la preuve ; aucune sortie GitHub écrite.');
    }
  }

  appendFileSync(outputPath, `worker_version_id=${expectedWorkerVersionId}\ndeployment_id=${deployment.id}\n`);
}
if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [vertical, site, portal, dashboard, workerName] = process.argv.slice(2);
  const token = process.env.CLOUDFLARE_API_TOKEN;
  const accountId = process.env.CLOUDFLARE_ACCOUNT_ID;
  const expectedWorkerVersionId = process.env.EXPECTED_WORKER_VERSION_ID;
  const maxAttempts = Number(process.env.SURFACE_SMOKE_MAX_ATTEMPTS ?? 3);
  const retryDelayMs = Number(process.env.SURFACE_SMOKE_RETRY_DELAY_MS ?? 5_000);
  const verified = await verifyPublishedSurface({ vertical, site, portal, dashboard }, {
    workerName,
    expectedWorkerVersionId,
    maxAttempts,
    retryDelayMs,
    readSnapshot: () => readActiveWorkerDeployment({ accountId, workerName, token }),
    onSnapshot: ({ phase, attempt, deployment }) => {
      console.log(`Cloudflare ${phase}${attempt ? ` #${attempt}` : ''}: ${deployment.id}`);
      for (const version of deployment.versions) console.log(`- version ${version.version_id}: ${version.percentage}% du trafic`);
    },
  });
  if (vertical === 'careers') {
    console.log(`${verified.label}: annuaire et suivi candidat vérifiés en GET sans soumission (${verified.attempts} tentative(s)); une version Worker stable à 100 % (${verified.deployment.id}).`);
    for (const key of ['directory', 'candidate']) console.log(`${key}: ${verified[key]}`);
  } else {
    console.log(`${verified.label}: accueil, formulaires et profil de connexion vérifiés en GET sans soumission (${verified.attempts} tentative(s)); une version Worker stable à 100 % (${verified.deployment.id}).`);
    for (const key of ['home', 'signup', 'login']) console.log(`${key}: ${verified[key]}`);
  }
  if (process.env.GITHUB_OUTPUT) {
    appendVerifiedWorkerOutput(process.env.GITHUB_OUTPUT, expectedWorkerVersionId, verified);
  }
}
