import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { resolveProductionDeploymentScope } from './production-deployment-scope.mjs';

const mainRef = 'refs/heads/main';

test('dry-run is preview for every manual publishing target, including defaults', () => {
  for (const target of ['all', 'fronts-only', 'api-only', 'surfaces-only', 'zeat-only', 'khedma-only']) {
    const scope = resolveProductionDeploymentScope({
      eventName: 'workflow_dispatch', inputTarget: target, dryRun: 'true', ref: mainRef,
    });
    assert.equal(scope.preview, true, `${target} must stay in preview`);
  }

  const defaults = resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'all', dryRun: 'true', ref: mainRef,
  });
  assert.deepEqual(defaults, {
    target: 'all', targeted: false, preview: true,
    deploy_api: true, deploy_fronts: true, deploy_surfaces: true,
  });
});

test('only explicit non-preview main dispatch and a tag push can publish', () => {
  assert.equal(resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'all', dryRun: 'false', ref: mainRef,
  }).preview, false);
  assert.throws(() => resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'all', dryRun: 'false', ref: 'refs/heads/feature',
  }), /doit partir de main/);

  assert.deepEqual(resolveProductionDeploymentScope({
    eventName: 'push', inputTarget: 'all', dryRun: '', ref: 'refs/tags/v4.35.9',
  }), {
    target: 'api-only', targeted: false, preview: false,
    deploy_api: true, deploy_fronts: false, deploy_surfaces: false,
  });
});

test('preflight remains read-only and targeted surface mappings stay isolated', () => {
  assert.deepEqual(resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'preflight', dryRun: 'false', ref: 'refs/heads/feature',
  }), {
    target: 'preflight', targeted: false, preview: false,
    deploy_api: false, deploy_fronts: false, deploy_surfaces: false,
  });
  assert.equal(resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'preflight', dryRun: 'true', ref: 'refs/heads/main',
  }).preview, false, 'read-only preflight remains distinct from deployment preview');
  const targeted = resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'rouvana-pharmax-rimaya', dryRun: 'false', ref: mainRef,
  });
  assert.equal(targeted.targeted, true);
  assert.equal(targeted.deploy_api, false);
  assert.equal(targeted.deploy_fronts, false);
  assert.equal(targeted.deploy_surfaces, true);
  const khedma = resolveProductionDeploymentScope({
    eventName: 'workflow_dispatch', inputTarget: 'khedma-only', dryRun: 'false', ref: mainRef,
  });
  assert.equal(khedma.targeted, true);
  assert.equal(khedma.deploy_api, false);
  assert.equal(khedma.deploy_fronts, false);
  assert.equal(khedma.deploy_surfaces, true);
});

test('every publishing job in deploy-prod is gated off in preview', () => {
  const workflow = readFileSync(new URL('../../.github/workflows/deploy-prod.yml', import.meta.url), 'utf8');
  const publishingJobs = [
    'resolve-api-image',
    'deploy-api-vps',
    'deploy-admin-prod',
    'deploy-kiosk-prod',
    'deploy-web-prod',
    'deploy-dashboard-prod',
    'deploy-surfaces-prod',
  ];

  for (const job of publishingJobs) {
    const start = workflow.indexOf(`  ${job}:`);
    assert.notEqual(start, -1, `missing ${job} job`);
    const nextJob = workflow.slice(start + 1).search(/^  [a-z][a-z0-9-]*:\s*$/m);
    const section = workflow.slice(start, nextJob === -1 ? undefined : start + 1 + nextJob);
    assert.match(section, /needs\.verify\.outputs\.preview != 'true'/, `${job} must be skipped in preview`);
  }
});
