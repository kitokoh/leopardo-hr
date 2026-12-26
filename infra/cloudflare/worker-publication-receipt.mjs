const shaPattern = /^[0-9a-f]{40}$/;
const uuidPattern = /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i;
const verticals = new Set(['restaurant', 'travel', 'retail', 'trade', 'hospitality', 'pharmacy', 'vtc', 'careers']);
const workflowPath = '.github/workflows/deploy-prod.yml';

function requireText(value, label, pattern) {
  if (typeof value !== 'string' || !pattern.test(value)) throw new Error(`Reçu Worker invalide : ${label}.`);
  return value;
}

function requireRunNumber(value, label) {
  if (!Number.isSafeInteger(value) || value < 1) throw new Error(`Reçu Worker invalide : ${label}.`);
  return value;
}

/** Build the immutable, non-secret receipt emitted only after an exact Worker smoke. */
export function createWorkerPublicationReceipt({
  sourceRunId,
  sourceRunAttempt,
  workflowRunHeadSha,
  sourceSha,
  vertical,
  workerName,
  workerVersionId,
  deploymentId,
}) {
  if (!verticals.has(vertical)) throw new Error('Reçu Worker invalide : verticale inconnue.');
  if (typeof workerName !== 'string' || !/^[a-z0-9-]+$/.test(workerName)) throw new Error('Reçu Worker invalide : nom du Worker.');

  return {
    schema_version: 1,
    source_run_id: requireRunNumber(sourceRunId, 'source_run_id'),
    source_run_attempt: requireRunNumber(sourceRunAttempt, 'source_run_attempt'),
    workflow_path: workflowPath,
    workflow_run_head_sha: requireText(workflowRunHeadSha, 'workflow_run_head_sha', shaPattern),
    source_sha: requireText(sourceSha, 'source_sha', shaPattern),
    vertical,
    worker_name: workerName,
    worker_version_id: requireText(workerVersionId, 'worker_version_id', uuidPattern),
    deployment_id: requireText(deploymentId, 'deployment_id', uuidPattern),
  };
}

/** Select exactly one receipt for the requested publication run and surface. */
export function selectWorkerPublicationReceipt(payload, expected) {
  const records = Array.isArray(payload?.receipts) ? payload.receipts : [payload];
  const matches = records.filter((receipt) => receipt?.source_run_id === expected.runId &&
    receipt?.source_run_attempt === expected.runAttempt && receipt?.vertical === expected.vertical);
  if (matches.length !== 1) throw new Error(`Reçu Worker absent ou ambigu pour le run ${expected.runId}, tentative ${expected.runAttempt}, verticale ${expected.vertical}.`);

  const receipt = matches[0];
  if (receipt.schema_version !== 1 || receipt.workflow_path !== workflowPath ||
      receipt.source_run_id !== expected.runId || receipt.source_run_attempt !== expected.runAttempt ||
      receipt.vertical !== expected.vertical || receipt.worker_name !== expected.workerName) {
    throw new Error('Le reçu Worker ne correspond pas à la publication demandée.');
  }
  requireText(receipt.workflow_run_head_sha, 'workflow_run_head_sha', shaPattern);
  requireText(receipt.source_sha, 'source_sha', shaPattern);
  requireText(receipt.worker_version_id, 'worker_version_id', uuidPattern);
  requireText(receipt.deployment_id, 'deployment_id', uuidPattern);
  return receipt;
}

/** Bind a receipt to the exact GitHub Actions run attempt that produced it. */
export function verifyPublicationRunMetadata(run, receipt) {
  if (!run || run.id !== receipt.source_run_id || run.run_attempt !== receipt.source_run_attempt ||
      run.path !== workflowPath || run.head_sha !== receipt.workflow_run_head_sha ||
      !['workflow_dispatch', 'push'].includes(run.event) ||
      (run.event === 'workflow_dispatch' && run.head_branch !== 'main') || run.status !== 'completed') {
    throw new Error('Les métadonnées GitHub ne prouvent pas le run et la tentative du reçu Worker.');
  }
  if (run.event === 'push' && !/^v\d+\.\d+\.\d+$/.test(run.head_branch ?? '')) {
    throw new Error('Le run push source n’est pas une publication déclenchée par un tag de release.');
  }
  return receipt;
}

/** Fail closed unless the current traffic is still the exact version in the receipt. */
export function requireReceiptWorkerActive(deployment, receipt) {
  if (!deployment || typeof deployment.id !== 'string' || deployment.versions?.length !== 1 ||
      deployment.versions[0].percentage !== 100 ||
      deployment.versions[0].version_id !== receipt.worker_version_id) {
    throw new Error('La version Worker du reçu ne reçoit pas 100 % du trafic.');
  }
  return deployment;
}
