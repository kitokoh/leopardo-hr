const targetedSurfaceTargets = new Set([
  'zeat-only',
  'gvoyage-only',
  'zeat-gvoyage',
  'tijaroq-only',
  'daryli-only',
  'tijaroq-daryli',
  'rouvana-pharmax-rimaya',
  'khedma-only',
]);

const validTargets = new Set([
  'all', 'api-only', 'fronts-only', 'surfaces-only', ...targetedSurfaceTargets, 'preflight',
]);

/** Resolve a production workflow request and fail closed for non-main dispatches. */
export function resolveProductionDeploymentScope({ eventName, inputTarget, dryRun, ref }) {
  if (eventName !== 'workflow_dispatch' && eventName !== 'push') {
    throw new Error(`Événement de déploiement non pris en charge : ${eventName}.`);
  }

  const target = eventName === 'push' ? 'api-only' : (inputTarget || 'all');
  if (!validTargets.has(target)) throw new Error(`Cible de déploiement invalide : ${target}.`);

  const isDryRun = dryRun === true || dryRun === 'true';
  const preview = eventName === 'workflow_dispatch' && isDryRun && target !== 'preflight';
  if (eventName === 'workflow_dispatch' && !isDryRun && target !== 'preflight' && ref !== 'refs/heads/main') {
    throw new Error('Une publication réelle lancée manuellement doit partir de main.');
  }

  const deployApi = target === 'all' || target === 'api-only';
  const deployFronts = target === 'all' || target === 'fronts-only';
  const deploySurfaces = deployFronts || target === 'surfaces-only' || targetedSurfaceTargets.has(target);

  return {
    target,
    targeted: targetedSurfaceTargets.has(target),
    preview,
    deploy_api: deployApi,
    deploy_fronts: deployFronts,
    deploy_surfaces: deploySurfaces,
  };
}
