import assert from 'node:assert/strict';
import test from 'node:test';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { surfaceConfig, surfacePlan, httpsOrigin, verifySurfaceCandidate } from './plan-surface-release.mjs';
import { smokeSurface, smokeSurfaceWithRetry } from './smoke-professional-surface.mjs';
import { smokeCareersSurface } from './smoke-careers-surface.mjs';
import { requireExpectedWorkerVersion, requireSingleVersionFullTraffic, selectActiveWorkerDeployment } from './read-active-worker-deployment.mjs';
import { appendVerifiedWorkerOutput, readActiveWorkerDeployment, verifyPublishedSurface } from './verify-published-surface.mjs';
import {
  createWorkerPublicationReceipt,
  requireReceiptWorkerActive,
  selectWorkerPublicationReceipt,
  verifyPublicationRunMetadata,
} from './worker-publication-receipt.mjs';

test('all public plans have complete smoke contracts, including the dedicated Khedma candidate flow', () => {
  const expected = {
    'zeat-only': ['restaurant'],
    'gvoyage-only': ['travel'],
    'zeat-gvoyage': ['restaurant', 'travel'],
    'tijaroq-only': ['retail'],
    'daryli-only': ['trade'],
    'tijaroq-daryli': ['retail', 'trade'],
    'rouvana-pharmax-rimaya': ['hospitality', 'pharmacy', 'vtc'],
    'khedma-only': ['careers'],
  };
  for (const [target, verticals] of Object.entries(expected)) {
    const plan = surfacePlan(target).include;
    assert.deepEqual(plan.map(({ vertical }) => vertical), verticals);
    for (const entry of plan) {
      assert.equal(entry.portal_url, 'https://leopardo-web-prod.leopardo-prod.workers.dev');
      assert.equal(entry.dashboard_url, 'https://leopardo-dashboard-prod.leopardo-prod.workers.dev');
      assert.ok(entry.site_url.startsWith('https://'));
    }
  }
  const allVerticals = ['restaurant', 'retail', 'hospitality', 'trade', 'travel', 'pharmacy', 'vtc', 'careers'];
  for (const target of ['all', 'fronts-only', 'surfaces-only']) {
    const plan = surfacePlan(target).include;
    assert.deepEqual(plan.map(({ vertical }) => vertical), allVerticals);
    for (const entry of plan) {
      assert.equal(entry.site_url, `https://${entry.worker_name}.leopardo-prod.workers.dev`);
      assert.deepEqual(entry, surfaceConfig(entry.vertical));
    }
  }
  assert.deepEqual(surfacePlan('api-only').include, []);
  assert.deepEqual(surfacePlan('preflight').include, []);
  assert.throws(() => surfacePlan('constructor'), /Périmètre Cloudflare inconnu/);
  assert.throws(() => surfaceConfig('unknown'), /Vitrine inconnue/);
});

test('Khedma checks one public navigation, main and global footer while allowing content landmarks', async () => {
  const careers = { vertical: 'careers', site: 'https://careers.example' };
  const directory = '<title>Khedma</title><header data-public-portal-nav><nav>Accueil</nav></header><main><header class="hero"><h1>Offres</h1></header><footer class="results-note">Mises à jour quotidiennes</footer></main><footer data-public-portal-footer>Mentions</footer>';
  const candidate = '<title>Khedma</title><header data-public-portal-nav><nav>Accueil</nav></header><main><header class="hero"><h1>Khedma</h1></header><form><label for="track-email">E-mail</label><input id="track-email" type="email"><button type="submit">Consulter</button></form></main><footer data-public-portal-footer>Mentions</footer>';
  const calls = [];
  const result = await smokeCareersSurface(careers, async (url, options) => {
    calls.push({ href: url.href, method: options.method ?? 'GET', redirect: options.redirect });
    return htmlResponse(url.pathname === '/emploi' ? directory : candidate);
  });
  assert.deepEqual(calls, [
    { href: 'https://careers.example/emploi?lang=fr', method: 'GET', redirect: 'manual' },
    { href: 'https://careers.example/emploi/suivi?company=smoke-check&lang=fr', method: 'GET', redirect: 'manual' },
  ]);
  assert.equal(result.label, 'Khedma');
  assert.equal(result.directory, calls[0].href);
  assert.equal(result.candidate, calls[1].href);

  for (const [path, invalid] of [
    ['/emploi', directory.replace('<main>', '<header data-public-portal-nav>Duplication</header><main>')],
    ['/emploi', directory.replace('</main>', '<main>Un second repère</main></main>')],
    ['/emploi', directory.replace(
      '<footer data-public-portal-footer>Mentions</footer>',
      '<footer data-public-portal-footer>Mentions</footer><footer data-public-portal-footer>Second pied de page</footer>',
    )],
    ['/emploi', directory.replace('data-public-portal-nav', 'data-old-portal-nav')],
    ['/emploi', directory.replace('data-public-portal-footer', 'data-old-portal-footer')],
    ['/emploi/suivi', candidate.replace('id="track-email"', 'id="wrong-email"')],
    ['/emploi/suivi', candidate.replace('</footer>', '<a href="/business/signup">Créer mon espace</a></footer>')],
  ]) {
    await assert.rejects(smokeCareersSurface(careers, async (url) => htmlResponse(
      url.pathname === path ? invalid : url.pathname === '/emploi' ? directory : candidate,
    )));
  }
  await assert.rejects(smokeCareersSurface({ ...careers, vertical: 'travel' }, async () => {
    assert.fail('La verticale doit être refusée avant toute requête.');
  }), /verticale careers/);
});

test('Khedma publication proof keeps the exact Worker stable while its two public routes are read', async () => {
  const config = { vertical: 'careers', site: 'https://careers.example' };
  const version = '91000000-0000-4000-b000-000000000041';
  const deployment = { id: '91000000-0000-4000-b000-000000000042', versions: [{ version_id: version, percentage: 100 }] };
  const directory = '<title>Khedma</title><header data-public-portal-nav>Nav</header><main><header class="hero"><h1>Offres</h1></header></main><footer data-public-portal-footer>Footer</footer>';
  const candidate = '<title>Khedma</title><header data-public-portal-nav>Nav</header><main><h1>Khedma</h1><form><input id="track-email" type="email"><button type="submit">Consulter</button></form></main><footer data-public-portal-footer>Footer</footer>';
  const calls = [];
  const result = await verifyPublishedSurface(config, {
    workerName: 'leopardo-careers-prod',
    expectedWorkerVersionId: version,
    maxAttempts: 1,
    retryDelayMs: 0,
    wait: async () => {},
    readSnapshot: async () => deployment,
    fetcher: async (url, options) => {
      calls.push({ path: url.pathname, method: options.method ?? 'GET' });
      return htmlResponse(url.pathname === '/emploi' ? directory : candidate);
    },
  });
  assert.equal(result.label, 'Khedma');
  assert.equal(result.workerName, 'leopardo-careers-prod');
  assert.equal(result.deployment.id, deployment.id);
  assert.equal(result.attempts, 1);
  assert.deepEqual(calls, [
    { path: '/emploi', method: 'GET' },
    { path: '/emploi/suivi', method: 'GET' },
  ]);
});
test('the production plan checks the selected candidate and rejects crossed or missing contracts', () => {
  const read = path => readFileSync(new URL('../../' + path, import.meta.url), 'utf8');
  const all = surfacePlan('fronts-only');
  verifySurfaceCandidate(all, read);
  assert.throws(() => verifySurfaceCandidate(all,
    path => read(path).replace("pack: 'agence-de-voyage'", "pack: 'restaurant'")), /travel/);
  assert.throws(() => verifySurfaceCandidate(all,
    path => read(path).replaceAll('CAREERS_SURFACE', 'UNKNOWN')), /Khedma/);
  assert.throws(() => verifySurfaceCandidate(all,
    path => read(path).replaceAll('@web/app/emploi/suivi/page', 'unknown')), /Khedma/);
  assert.throws(() => verifySurfaceCandidate(all,
    path => read(path).replaceAll('NEXT_PUBLIC_PORTAL_APP_URL', 'UNKNOWN')), /professionnels/);
  verifySurfaceCandidate(surfacePlan('zeat-gvoyage'), path => {
    assert.doesNotMatch(path, /careers-app/);
    return read(path);
  });
});

test('authorized HTTPS origins reject malformed and unapproved overrides before a matrix is returned', () => {
  assert.equal(surfaceConfig('pharmacy').worker_name, 'leopardo-pharmacy-prod');
  const env = {
    ZEAT_SITE_URL: 'https://restaurants.leopardo.app',
    GVOYAGE_SITE_URL: 'https://voyages.leopardo.app',
  };
  const [zeat, travel] = surfacePlan('zeat-gvoyage', env).include;
  assert.equal(zeat.site_url, 'https://restaurants.leopardo.app');
  assert.equal(travel.site_url, 'https://voyages.leopardo.app');
  for (const target of ['all', 'fronts-only', 'surfaces-only']) {
    const plan = surfacePlan(target, env).include;
    assert.deepEqual(plan.find(entry => entry.vertical === 'restaurant'), zeat);
    assert.deepEqual(plan.find(entry => entry.vertical === 'travel'), travel);
    assert.throws(() => surfacePlan(target, { ZEAT_SITE_URL: env.GVOYAGE_SITE_URL }), /non autorisée/);
  }
  for (const raw of [
    'http://a.example', 'https://u@a.example', 'https://a.example/path',
    'https://a.example#x', 'https://a.example/?q=1', 'not a URL',
  ]) assert.throws(() => httpsOrigin(raw));
  assert.throws(() => surfacePlan('zeat-only', { ZEAT_SITE_URL: 'https://attacker.invalid' }), /non autorisée/);
  assert.throws(() => surfacePlan('zeat-only', { PORTAL_URL: 'https://attacker.invalid' }), /non autorisée/);
  assert.throws(() => surfacePlan('zeat-only', { DASHBOARD_URL: 'https://attacker.invalid' }), /non autorisée/);
});

const cfg = { vertical:'restaurant', site:'https://zeat.example', portal:'https://portal.example', dashboard:'https://dashboard.example' };
const signup = cfg.portal + '/business/signup?pack=restaurant&amp;sector=restaurant&amp;lang=fr';
const login = cfg.dashboard + '/auth/login?vertical=restaurant&amp;profil=principal&amp;lang=fr';
const fixture = (s=signup,l=login,title='Zeat') => `<title>${title}</title><header data-public-portal-nav><nav>Navigation</nav></header><main><a href="${s}" data-surface-tenant-cta="">Créer</a><a data-surface-tenant-login="" href="${l}">Connexion</a></main><footer data-public-portal-footer>Mentions</footer>`;
const signupForm = '<form><input name="email" type="email"><input type="checkbox" name="agreeToTerms"></form>';
const loginForm = '<h1>Espace Direction</h1><form><input name="email" type="email"><input type="password" name="password"></form>';
const htmlResponse = (text, status=200) => new Response(text, { status, headers:{'Content-Type':'text/html'} });
test('reads only verified URLs from rendered HTML, with redirects disabled', async () => {
  const calls=[];
  const result=await smokeSurface(cfg, async (url, opt) => {
    assert.equal(opt.redirect, 'manual'); calls.push(url.href);
    return htmlResponse([fixture(), signupForm, loginForm][calls.length - 1]);
  });
  assert.deepEqual(calls, [cfg.site+'/', signup.replaceAll('&amp;', '&'), login.replaceAll('&amp;', '&')]);
  assert.equal(result.label,'Zeat');
});
test('Gvoyage rejects duplicate global navigation, content landmark or global footer', async () => {
  const travel = { ...cfg, vertical: 'travel', site: 'https://voyages.example' };
  const html = fixture().replace('<title>Zeat</title>', '<title>Gvoyage</title>');
  const invalid = [
    html.replace('</header>', '</header><header data-public-portal-nav>Deuxième navigation</header>'),
    html.replace('</main>', '</main><main>Deuxième contenu principal</main>'),
    html.replace('</footer>', '</footer><footer data-public-portal-footer>Deuxième pied</footer>'),
    html.replace('data-public-portal-nav', 'data-old-portal-nav'),
    html.replace('data-public-portal-footer', 'data-old-portal-footer'),
  ];

  for (const body of invalid) {
    let requests = 0;
    await assert.rejects(smokeSurface(travel, async () => {
      requests += 1;
      return htmlResponse(body);
    }), /shell public/);
    assert.equal(requests, 1);
  }
});
test('fails closed on metadata, missing CTA, wrong pack, legacy host, duplicate parameters, redirect or 404', async () => {
  for (const body of [
    fixture(signup,login,'Restaurants'), '<title>Zeat</title>',
    fixture(signup.replace('pack=restaurant','pack=agence-de-voyage')),
    fixture(signup.replace(cfg.portal,'')), fixture(signup,login.replace(cfg.dashboard,'https://app.leopardo-rh.com')),
    fixture(signup+'&amp;pack=restaurant'), fixture(signup,login.replace('profil=principal','profil=mobile')),
  ]) {
    await assert.rejects(smokeSurface(cfg, async url => {
      assert.equal(url.origin,cfg.site);
      return htmlResponse(body);
    }));
  }
  for (const status of [302,404]) {
    await assert.rejects(smokeSurface(cfg, async url => url.origin===cfg.site ? htmlResponse(fixture()) : htmlResponse('error',status)), new RegExp(String(status)));
  }
});

test('bounded smoke retry succeeds only after the complete public surface is proven', async () => {
  const calls = [];
  const waits = [];
  const phases = [];
  let attempt = 0;
  const result = await smokeSurfaceWithRetry(cfg, {
    maxAttempts: 3,
    retryDelayMs: 250,
    wait: async (milliseconds) => waits.push(milliseconds),
    onAttempt: ({ phase, attempt: number }) => phases.push(`${phase}:${number}`),
    fetcher: async (url, options) => {
      assert.equal(options.redirect, 'manual');
      assert.equal(options.method, undefined);
      calls.push(url.href);
      if (url.href === cfg.site + '/') {
        attempt += 1;
        return htmlResponse(attempt === 1
          ? fixture(signup.replace('pack=restaurant', 'pack=trade'))
          : fixture());
      }
      return htmlResponse(url.origin === cfg.portal ? signupForm : loginForm);
    },
  });
  assert.equal(result.attempts, 2);
  assert.deepEqual(waits, [250]);
  assert.deepEqual(calls, [cfg.site + '/', cfg.site + '/', signup.replaceAll('&amp;', '&'), login.replaceAll('&amp;', '&')]);
  assert.deepEqual(phases, ['start:1', 'failure:1', 'wait:1', 'start:2', 'success:2']);
  assert.ok(calls.every((url) => !url.startsWith('https://api.cloudflare.com/')));
});

test('persistent invalid links, redirects, 404s and timeouts remain red after the retry bound', async () => {
  for (const failure of [
    async (url) => url.href === cfg.site + '/'
      ? htmlResponse(fixture(signup.replace('pack=restaurant', 'pack=trade'))) : htmlResponse(signupForm),
    async (url) => url.origin === cfg.site ? htmlResponse(fixture()) : htmlResponse('redirect', 302),
    async (url) => url.origin === cfg.site ? htmlResponse(fixture()) : htmlResponse('missing', 404),
    async () => { throw new Error('timeout'); },
  ]) {
    let attempts = 0;
    await assert.rejects(smokeSurfaceWithRetry(cfg, {
      maxAttempts: 2,
      retryDelayMs: 0,
      wait: async () => {},
      fetcher: async (...args) => {
        if (args[0].href === cfg.site + '/') attempts += 1;
        return failure(...args);
      },
    }), /2 tentative\(s\)/);
    assert.equal(attempts, 2);
  }
  await assert.rejects(smokeSurfaceWithRetry(cfg, { maxAttempts: 6 }), /entre 1 et 5/);
});

test('published proof reads Worker traffic after every bounded GET attempt and requires a stable 100% version', async () => {
  const id = '91000000-0000-4000-b000-000000000011';
  const version = '91000000-0000-4000-b000-000000000012';
  const snapshots = [];
  const publicCalls = [];
  let homeCount = 0;
  const result = await verifyPublishedSurface(cfg, {
    workerName: 'leopardo-resto-prod',
    expectedWorkerVersionId: version,
    maxAttempts: 3,
    retryDelayMs: 0,
    wait: async () => {},
    readSnapshot: async () => ({ id, versions: [{ version_id: version, percentage: 100 }] }),
    onSnapshot: (snapshot) => snapshots.push(snapshot),
    fetcher: async (url, options) => {
      publicCalls.push({ href: url.href, method: options.method ?? 'GET' });
      if (url.href === cfg.site + '/') {
        homeCount += 1;
        return htmlResponse(homeCount === 1 ? fixture(signup.replace('pack=restaurant', 'pack=trade')) : fixture());
      }
      return htmlResponse(url.origin === cfg.portal ? signupForm : loginForm);
    },
  });
  assert.equal(result.attempts, 2);
  assert.equal(snapshots.length, 3);
  assert.deepEqual(snapshots.map(({ phase, attempt }) => [phase, attempt]), [
    ['before-smoke', 0], ['after-attempt', 1], ['after-attempt', 2],
  ]);
  assert.ok(publicCalls.every(({ method, href }) => method === 'GET' && !href.startsWith('https://api.cloudflare.com/')));
  await assert.rejects(verifyPublishedSurface(cfg, {
    workerName: 'leopardo-resto-prod',
    expectedWorkerVersionId: version,
    readSnapshot: async () => ({ id, versions: [{ version_id: version, percentage: 99 }] }),
    fetcher: async () => { assert.fail('Le smoke doit être bloqué avant toute requête publique.'); },
  }), /100 %/);

  let snapshotRead = 0;
  await assert.rejects(verifyPublishedSurface(cfg, {
    workerName: 'leopardo-resto-prod',
    expectedWorkerVersionId: version,
    maxAttempts: 1,
    readSnapshot: async () => ({
      id: snapshotRead++ === 0 ? id : '91000000-0000-4000-b000-000000000099',
      versions: [{ version_id: version, percentage: 100 }],
    }),
    fetcher: async (url) => htmlResponse(
      url.origin === cfg.site ? fixture() : url.origin === cfg.portal ? signupForm : loginForm,
    ),
  }), /Worker actif a changé/);
});

test('published proof fails closed unless the receipt version is active before and after smoke', async () => {
  const id = '91000000-0000-4000-b000-000000000031';
  const expected = '91000000-0000-4000-b000-000000000032';
  const other = '91000000-0000-4000-b000-000000000033';
  await assert.rejects(verifyPublishedSurface(cfg, {
    workerName: 'leopardo-resto-prod',
    expectedWorkerVersionId: expected,
    readSnapshot: async () => ({ id, versions: [{ version_id: other, percentage: 100 }] }),
    fetcher: async () => { assert.fail('Aucune requête publique ne doit partir avant le contrôle du reçu.'); },
  }), /ne correspond pas au reçu/);

  let reads = 0;
  await assert.rejects(verifyPublishedSurface(cfg, {
    workerName: 'leopardo-resto-prod',
    expectedWorkerVersionId: expected,
    maxAttempts: 1,
    readSnapshot: async () => ({ id, versions: [{ version_id: reads++ === 0 ? expected : other, percentage: 100 }] }),
    fetcher: async (url) => htmlResponse(
      url.origin === cfg.site ? fixture() : url.origin === cfg.portal ? signupForm : loginForm,
    ),
  }), /ne correspond pas au reçu/);
});

test('Cloudflare deployment evidence is fetched with GET and never emits the bearer token', async () => {
  const requests = [];
  const token = 'fixture-secret-never-print';
  const id = '91000000-0000-4000-b000-000000000021';
  const version = '91000000-0000-4000-b000-000000000022';
  const deployment = await readActiveWorkerDeployment({
    accountId: 'a'.repeat(32), workerName: 'leopardo-resto-prod', token,
    fetcher: async (url, options) => {
      requests.push({ url, method: options.method ?? 'GET', authorization: options.headers.authorization });
      return new Response(JSON.stringify({ success: true, result: { deployments: [{
        id, versions: [{ version_id: version, percentage: 100 }],
      }] } }), { status: 200, headers: { 'content-type': 'application/json' } });
    },
  });
  assert.deepEqual(deployment, { id, versions: [{ version_id: version, percentage: 100 }] });
  assert.equal(requests.length, 1);
  assert.equal(requests[0].method, 'GET');
  assert.match(requests[0].url, /\/workers\/scripts\/leopardo-resto-prod\/deployments$/);
  assert.equal(requests[0].authorization, `Bearer ${token}`);
});

test('rejects empty HTML, script fixtures, separate inputs or wrong login profile', async () => {
  for (const [signupBody, loginBody] of [
    ['<html></html>', loginForm],
    ['<script>' + signupForm + '</script>', loginForm],
    [signupForm.replace('<input type="checkbox"', '</form><form><input type="checkbox"'), loginForm],
    [signupForm, '<html></html>'],
    [signupForm, loginForm.replace('Espace Direction', 'Espace Voyages')],
  ]) {
    await assert.rejects(smokeSurface(cfg, async (url) => htmlResponse(
      url.origin === cfg.site ? fixture() : url.origin === cfg.portal ? signupBody : loginBody,
    )), /formulaire/i);
  }
});
test('Gvoyage keeps its own travel pack, visible login profile and no restaurant profile param', async () => {
  const travelCfg = { ...cfg, vertical: 'travel' };
  const html = fixture(
    cfg.portal + '/business/signup?pack=agence-de-voyage&amp;sector=travel&amp;lang=fr',
    cfg.dashboard + '/auth/login?vertical=travel&amp;lang=fr',
    'Gvoyage',
  );
  const result = await smokeSurface(travelCfg, async (url) => htmlResponse(
    url.origin === cfg.site ? html : url.origin === cfg.portal ? signupForm
      : loginForm.replace('Espace Direction', 'Espace Voyages'),
  ));
  assert.equal(result.label, 'Gvoyage');
});

test('captures active Worker history without emitting author metadata', () => {
  const id='91000000-0000-4000-b000-000000000001';
  const a='91000000-0000-4000-b000-000000000002';
  const b='91000000-0000-4000-b000-000000000003';
  const versions=[{version_id:a,percentage:75},{version_id:b,percentage:25}];
  const envelope = {success:true,result:{deployments:[{id,versions,author_email:'sample@example.invalid'},{id:b, versions:[]}]}};
  assert.deepEqual(selectActiveWorkerDeployment(envelope), {id,versions});
  assert.throws(() => selectActiveWorkerDeployment({...envelope,success:false}));
  assert.throws(() => selectActiveWorkerDeployment({success:true,result:{deployments:[]}}));
  assert.deepEqual(requireSingleVersionFullTraffic({ id, versions: [{ version_id: a, percentage: 100 }] }), {
    id, versions: [{ version_id: a, percentage: 100 }],
  });
  assert.deepEqual(requireExpectedWorkerVersion({ id, versions: [{ version_id: a, percentage: 100 }] }, a), {
    id, versions: [{ version_id: a, percentage: 100 }],
  });
  assert.throws(() => requireExpectedWorkerVersion({ id, versions: [{ version_id: b, percentage: 100 }] }, a), /ne correspond pas au reçu/);
  assert.throws(() => requireSingleVersionFullTraffic({ id, versions: [{ version_id: a, percentage: 75 }, { version_id: b, percentage: 25 }] }));
  assert.throws(() => requireSingleVersionFullTraffic({ id, versions: [{ version_id: a, percentage: 99 }] }));
  for (const bad of [
    [{version_id:a,percentage:99}],
    [{version_id:a,percentage:60},{version_id:a,percentage:40}],
    [{version_id:'bad',percentage:100}]
  ]) assert.throws(() => selectActiveWorkerDeployment({success:true,result:{deployments:[{id,versions:bad}]}}));
});

const historicalReceipts = JSON.parse(readFileSync(new URL('./historical-worker-publication-receipts.json', import.meta.url), 'utf8'));
test('historical Daryli and Rimaya receipts bind the original run, attempt, source commit and Worker version', () => {
  const expectedSourceSha = '4c1c71611821904e450834601694abf8ae67e8ae';
  const daryli = selectWorkerPublicationReceipt(historicalReceipts, {
    runId: 51313755891, runAttempt: 1, vertical: 'trade', workerName: 'leopardo-trade-prod',
  });
  const rimaya = selectWorkerPublicationReceipt(historicalReceipts, {
    runId: 51313761416, runAttempt: 1, vertical: 'vtc', workerName: 'leopardo-vtc-prod',
  });
  assert.equal(daryli.source_sha, expectedSourceSha);
  assert.equal(daryli.worker_version_id, '7a5319d2-9691-43f9-ab5b-8fe592695959');
  assert.equal(rimaya.source_sha, expectedSourceSha);
  assert.equal(rimaya.worker_version_id, 'a8e3653e-6572-4d25-9238-b10ff413e6a7');
  assert.equal(daryli.source_job_conclusion, 'failure');
  assert.equal(rimaya.source_job_conclusion, 'failure');
  verifyPublicationRunMetadata({
    id: daryli.source_run_id, run_attempt: daryli.source_run_attempt, path: daryli.workflow_path,
    head_sha: daryli.workflow_run_head_sha, event: 'workflow_dispatch', head_branch: 'main', status: 'completed',
  }, daryli);
  assert.throws(() => selectWorkerPublicationReceipt(historicalReceipts, {
    runId: 51313755891, runAttempt: 2, vertical: 'trade', workerName: 'leopardo-trade-prod',
  }), /absent ou ambigu/);
  assert.throws(() => verifyPublicationRunMetadata({
    id: daryli.source_run_id, run_attempt: 2, path: daryli.workflow_path,
    head_sha: daryli.workflow_run_head_sha, event: 'workflow_dispatch', head_branch: 'main', status: 'completed',
  }, daryli), /ne prouvent pas/);
});

test('publication receipts reject incorrect run, attempt, source, Worker or active version', () => {
  const receipt = createWorkerPublicationReceipt({
    sourceRunId: 90000000001,
    sourceRunAttempt: 2,
    workflowRunHeadSha: '9100000000000000000000000000000000000001',
    sourceSha: '9100000000000000000000000000000000000002',
    vertical: 'trade',
    workerName: 'leopardo-trade-prod',
    workerVersionId: '91000000-0000-4000-b000-000000000041',
    deploymentId: '91000000-0000-4000-b000-000000000042',
  });
  assert.equal(selectWorkerPublicationReceipt(receipt, {
    runId: receipt.source_run_id, runAttempt: receipt.source_run_attempt,
    vertical: receipt.vertical, workerName: receipt.worker_name,
  }).worker_version_id, receipt.worker_version_id);
  assert.throws(() => selectWorkerPublicationReceipt(receipt, {
    runId: receipt.source_run_id + 1, runAttempt: receipt.source_run_attempt,
    vertical: receipt.vertical, workerName: receipt.worker_name,
  }), /absent ou ambigu/);
  assert.throws(() => selectWorkerPublicationReceipt(receipt, {
    runId: receipt.source_run_id, runAttempt: receipt.source_run_attempt + 1,
    vertical: receipt.vertical, workerName: receipt.worker_name,
  }), /absent ou ambigu/);
  assert.throws(() => selectWorkerPublicationReceipt({ ...receipt, worker_name: 'another-worker' }, {
    runId: receipt.source_run_id, runAttempt: receipt.source_run_attempt,
    vertical: receipt.vertical, workerName: receipt.worker_name,
  }), /ne correspond pas/);
  assert.deepEqual(requireReceiptWorkerActive({
    id: receipt.deployment_id, versions: [{ version_id: receipt.worker_version_id, percentage: 100 }],
  }, receipt), { id: receipt.deployment_id, versions: [{ version_id: receipt.worker_version_id, percentage: 100 }] });
  for (const deployment of [
    { id: receipt.deployment_id, versions: [{ version_id: '91000000-0000-4000-b000-000000000043', percentage: 100 }] },
    { id: receipt.deployment_id, versions: [{ version_id: receipt.worker_version_id, percentage: 99 }] },
    { id: receipt.deployment_id, versions: [{ version_id: receipt.worker_version_id, percentage: 50 }, { version_id: '91000000-0000-4000-b000-000000000043', percentage: 50 }] },
  ]) assert.throws(() => requireReceiptWorkerActive(deployment, receipt), /ne reçoit pas 100 %/);
});

test('GitHub output is written only after the exact Worker version stays stable through smoke', () => {
  const directory = mkdtempSync(join(tmpdir(), 'cloudflare-reconcile-output-'));
  const outputPath = join(directory, 'github-output.txt');
  const deployment = {
    id: '91000000-0000-4000-b000-000000000051',
    versions: [{ version_id: '91000000-0000-4000-b000-000000000052', percentage: 100 }],
  };
  const snapshot = { id: deployment.id, versions: deployment.versions.map((version) => ({ ...version })) };
  const verification = { attempts: 2, deployment, snapshots: [snapshot, snapshot] };
  const expected = `worker_version_id=${deployment.versions[0].version_id}\ndeployment_id=${deployment.id}\n`;

  try {
    appendVerifiedWorkerOutput(outputPath, deployment.versions[0].version_id, verification);
    assert.equal(readFileSync(outputPath, 'utf8'), expected);

    assert.throws(() => appendVerifiedWorkerOutput(
      outputPath, '91000000-0000-4000-b000-000000000053', verification,
    ), /ne correspond pas au reçu/);
    const changedDeployment = {
      id: '91000000-0000-4000-b000-000000000054',
      versions: deployment.versions.map((version) => ({ ...version })),
    };
    assert.throws(() => appendVerifiedWorkerOutput(outputPath, deployment.versions[0].version_id, {
      ...verification,
      snapshots: [snapshot, changedDeployment],
    }), /a changé pendant la preuve/);
    assert.throws(() => appendVerifiedWorkerOutput(outputPath, deployment.versions[0].version_id, {
      ...verification,
      attempts: 3,
    }), /Preuve smoke incomplète/);
    assert.equal(readFileSync(outputPath, 'utf8'), expected, 'un rejet ne doit ajouter aucune sortie');
  } finally {
    rmSync(directory, { recursive: true, force: true });
  }
});
test('GitHub Deployment registration is ordered after exact publication proof and smoke', () => {
  const deployWorkflow = readFileSync(new URL('../../.github/workflows/deploy-prod.yml', import.meta.url), 'utf8');
  const reconcileWorkflow = readFileSync(new URL('../../.github/workflows/reconcile-cloudflare-surface.yml', import.meta.url), 'utf8');
  const reconcileCheckoutStart = reconcileWorkflow.indexOf('sparse-checkout: |');
  const reconcileCheckoutEnd = reconcileWorkflow.indexOf('- name: Set up Node.js', reconcileCheckoutStart);
  assert.ok(reconcileCheckoutStart >= 0 && reconcileCheckoutEnd > reconcileCheckoutStart);
  assert.match(
    reconcileWorkflow.slice(reconcileCheckoutStart, reconcileCheckoutEnd),
    /infra\/cloudflare\/surface-smoke-contracts\.mjs/,
  );
  const planStep = deployWorkflow.indexOf('- name: Plan Cloudflare surfaces (read-only)');
  const publishStep = deployWorkflow.indexOf('- name: Build & deploy ${{ matrix.vertical }} to Cloudflare Workers');
  assert.ok(planStep >= 0 && publishStep > planStep);
  assert.match(deployWorkflow.slice(planStep, publishStep), /node --test infra\/cloudflare\/surface-release\.test\.mjs/);
  const planSource = deployWorkflow.slice(planStep, deployWorkflow.indexOf('  vps-preflight:', planStep));
  assert.ok(planSource.includes('node infra/cloudflare/plan-surface-release.mjs "${TARGET}" --candidate "${CANDIDATE_SHA}"'));
  assert.ok(planSource.includes('CANDIDATE_SHA: ${{ steps.verify.outputs.tag_commit }}'));
  const surfaceJobStart = deployWorkflow.indexOf('  deploy-surfaces-prod:');
  const surfaceJob = deployWorkflow.slice(surfaceJobStart, deployWorkflow.indexOf('    concurrency:', surfaceJobStart));
  assert.match(surfaceJob, /needs: \[verify,/);
  assert.match(surfaceJob, /needs: \[.*deploy-web-prod, deploy-dashboard-prod/);
  assert.ok(surfaceJob.includes("needs.verify.outputs.deploy_fronts == 'false' ||"));
  assert.ok(surfaceJob.includes("needs.deploy-web-prod.result == 'success' && needs.deploy-dashboard-prod.result == 'success'"));
  assert.match(deployWorkflow, /needs\.verify\.outputs\.deploy_surfaces }}".*== "true".*preview }}".*!= "true" &&\s+"\${{ needs\.deploy-surfaces-prod\.result }}" != "success"/);
  assert.match(surfaceJob, /needs\.verify\.result == 'success'/);
  assert.match(surfaceJob, /fromJSON\(needs\.verify\.outputs\.matrix/);
  const deployProof = deployWorkflow.indexOf('- name: Verify professional entrypoints');
  const deployReceipt = deployWorkflow.indexOf('- name: Create exact Cloudflare publication receipt');
  const deployUpload = deployWorkflow.indexOf('- name: Upload exact Cloudflare publication receipt');
  const deployRegister = deployWorkflow.indexOf('- name: Register GitHub Deployment (surface-${{ matrix.vertical }})');
  assert.ok(deployProof >= 0 && deployProof < deployReceipt && deployReceipt < deployUpload && deployUpload < deployRegister);
  assert.match(deployWorkflow.slice(deployRegister, deployRegister + 220), /if: success\(\)/);

  const reconcileProof = reconcileWorkflow.indexOf('- name: Read Worker deployment and run strict public GET smoke');
  const reconcileRegister = reconcileWorkflow.indexOf('- name: Register the proved GitHub Deployment');
  assert.ok(reconcileProof >= 0 && reconcileProof < reconcileRegister);
  assert.doesNotMatch(reconcileWorkflow.slice(reconcileRegister), /^\s+if:\s*always\(\)/m);
  assert.match(reconcileWorkflow.slice(reconcileProof, reconcileRegister), /EXPECTED_WORKER_VERSION_ID:/);
});

test('Tijaroq and Daryli select exactly their separate Workers, ignoring unrelated overrides', () => {
  const both = surfacePlan('tijaroq-daryli', {
    ZEAT_SITE_URL: 'https://zeat.example', GVOYAGE_SITE_URL: 'https://voyage.example',
  }).include;
  assert.deepEqual(both.map(({ vertical, worker_name, site_url }) => [vertical, worker_name, site_url]), [
    ['retail', 'leopardo-retail-prod', 'https://leopardo-retail-prod.leopardo-prod.workers.dev'],
    ['trade', 'leopardo-trade-prod', 'https://leopardo-trade-prod.leopardo-prod.workers.dev'],
  ]);
  assert.deepEqual(surfacePlan('tijaroq-only').include.map(({ vertical }) => vertical), ['retail']);
  assert.deepEqual(surfacePlan('daryli-only').include.map(({ vertical }) => vertical), ['trade']);
});

for (const [vertical, other, name, heading, homePath] of [
  ['retail', 'trade', 'Tijaroq', 'Espace Marché', '/boutiques'],
  ['trade', 'retail', 'Daryli', 'Espace Entreprises', '/entreprises'],
]) {
  test(name + ' verifies its own commerce pack and rejects the other pack before following links', async () => {
    const current = { ...cfg, vertical };
    const commerceSignup = cfg.portal + '/business/signup?pack=' + vertical + '&amp;sector=commerce&amp;lang=fr';
    const commerceLogin = cfg.dashboard + '/auth/login?vertical=' + vertical + '&amp;lang=fr';
    const result = await smokeSurface(current, async (url, options) => {
      assert.equal(options.redirect, 'manual');
      return htmlResponse(url.origin === cfg.site ? fixture(commerceSignup, commerceLogin, name)
        : url.origin === cfg.portal ? signupForm : loginForm.replace('Espace Direction', heading));
    });
    assert.equal(result.label, name);
    assert.equal(result.home, cfg.site + homePath);
    await assert.rejects(smokeSurface(current, async (url) => {
      assert.equal(url.origin, cfg.site);
      return htmlResponse(fixture(commerceSignup.replace('pack=' + vertical, 'pack=' + other), commerceLogin, name));
    }), /Destination inattendue/);
  });
}

test('Rouvana, Pharmax and Rimaya target exactly three Workers without legacy overrides', () => {
  const plan = surfacePlan('rouvana-pharmax-rimaya', { ZEAT_SITE_URL: 'https://zeat.example' }).include;
  assert.deepEqual(plan.map(x => x.vertical), ['hospitality', 'pharmacy', 'vtc']);
  for (const x of plan) {
    assert.equal(x.worker_name, `leopardo-${x.vertical}-prod`);
    assert.equal(x.site_url, `https://${x.worker_name}.leopardo-prod.workers.dev`);
  }
});

for (const [vertical, brand, path, sector, heading] of [
  ['hospitality', 'Rouvana', '/stay', 'hospitality', 'Espace Hébergement'],
  ['pharmacy', 'Pharmax', '/pharmacies', 'pharmacy', 'Espace Pharmacie'],
  ['vtc', 'Rimaya', '/operateurs', 'mobility', 'Espace Mobilité'],
]) {
  test(`${brand} validates its distinct URLs and rejects swapped pack, sector or login vertical`, async () => {
    const config = { ...cfg, vertical };
    const s = config.portal + `/business/signup?pack=${vertical}&amp;sector=${sector}&amp;lang=fr`;
    const l = config.dashboard + `/auth/login?vertical=${vertical}&amp;lang=fr`;
    const home = config.site + path;
    const seen = [];
    const result = await smokeSurface(config, async (url) => {
      seen.push(url.href);
      if (url.href === home) return htmlResponse(fixture(s, l, brand));
      if (url.href === s.replaceAll('&amp;', '&')) return htmlResponse(signupForm);
      if (url.href === l.replaceAll('&amp;', '&')) return htmlResponse(loginForm.replace('Espace Direction', heading));
      assert.fail('URL inattendue : ' + url.href);
    });
    assert.equal(seen.length, 3);
    assert.equal(result.home, home);
    for (const body of [
      fixture(s.replace('pack=' + vertical, 'pack=retail'), l, brand),
      fixture(s.replace('sector=' + sector, 'sector=commerce'), l, brand),
      fixture(s, l.replace('vertical=' + vertical, 'vertical=retail'), brand),
    ]) {
      await assert.rejects(smokeSurface(config, async url => {
        assert.equal(url.href, home);
        return htmlResponse(body);
      }), /Destination inattendue/);
    }
  });
}
