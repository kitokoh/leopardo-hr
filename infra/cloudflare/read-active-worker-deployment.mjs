import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const uuid = /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i;

/** Cloudflare lists the deployment currently serving traffic first. */
export function selectActiveWorkerDeployment(response) {
  const active = response?.success === true && response.result?.deployments?.[0];
  if (!active || typeof active.id !== 'string' || !uuid.test(active.id) ||
      !Array.isArray(active.versions) || !active.versions.length) {
    throw new Error('Version Cloudflare active non établie ; ne pas publier.');
  }

  const versions = active.versions.map(({ version_id, percentage }) => {
    if (typeof version_id !== 'string' || !uuid.test(version_id) ||
        typeof percentage !== 'number' || !Number.isFinite(percentage) || percentage < 0 || percentage > 100) {
      throw new Error('Répartition Cloudflare non valide ; ne pas publier.');
    }
    return { version_id, percentage };
  });
  if (new Set(versions.map(({ version_id }) => version_id)).size !== versions.length ||
      Math.abs(versions.reduce((sum, { percentage }) => sum + percentage, 0) - 100) >= 1e-6) {
    throw new Error('Répartition Cloudflare incomplète ou dupliquée ; ne pas publier.');
  }
  return { id: active.id, versions };
}

/** Require one immutable Worker version to receive all production traffic. */
export function requireSingleVersionFullTraffic(deployment) {
  if (!deployment || typeof deployment.id !== 'string' || deployment.versions?.length !== 1 ||
      deployment.versions[0].percentage !== 100) {
    throw new Error('Le Worker ne sert pas une version unique à 100 % du trafic.');
  }
  return deployment;
}

/** Require the exact immutable version reported by the publication receipt. */
export function requireExpectedWorkerVersion(deployment, expectedVersionId) {
  if (typeof expectedVersionId !== 'string' || !uuid.test(expectedVersionId)) {
    throw new Error('Identifiant de version Worker attendu invalide ou absent.');
  }
  requireSingleVersionFullTraffic(deployment);
  if (deployment.versions[0].version_id !== expectedVersionId) {
    throw new Error('La version Worker active ne correspond pas au reçu de publication.');
  }
  return deployment;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  let active = selectActiveWorkerDeployment(JSON.parse(readFileSync(0, 'utf8')));
  if (process.env.EXPECTED_WORKER_VERSION_ID) {
    active = requireExpectedWorkerVersion(active, process.env.EXPECTED_WORKER_VERSION_ID);
  }
  console.log(`Deployment: ${active.id}`);
  for (const version of active.versions) console.log(`- Version ${version.version_id}: ${version.percentage}%`);
}
