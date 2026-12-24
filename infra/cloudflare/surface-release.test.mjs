import assert from 'node:assert/strict';
import test from 'node:test';
import { surfacePlan, httpsOrigin } from './plan-surface-release.mjs';
import { smokeSurface } from './smoke-professional-surface.mjs';
import { selectActiveWorkerDeployment } from './read-active-worker-deployment.mjs';

test('targeted plan only selects requested Workers, never shared apps or API', () => {
  assert.deepEqual(surfacePlan('zeat-only').include.map(x => x.vertical), ['restaurant']);
  assert.deepEqual(surfacePlan('gvoyage-only').include.map(x => x.vertical), ['travel']);
  const both = surfacePlan('zeat-gvoyage').include;
  assert.deepEqual(both.map(x => x.vertical), ['restaurant', 'travel']);
  assert.equal(both[0].site_url, 'https://leopardo-resto-prod.leopardo-prod.workers.dev');
  assert.equal(both[1].site_url, 'https://leopardo-travel-prod.leopardo-prod.workers.dev');
  assert.equal(surfacePlan('surfaces-only').include.length, 8);
  assert.equal(surfacePlan('surfaces-only').include[0].portal_url, '');
  assert.deepEqual(surfacePlan('api-only').include, []);
  assert.throws(() => surfacePlan('constructor'));
});
test('domain overrides are isolated and validated', () => {
  const env = { ZEAT_SITE_URL: 'https://zeat.example/', PORTAL_URL: 'https://portal.example' };
  const [zeat, travel] = surfacePlan('zeat-gvoyage', env).include;
  assert.equal(zeat.site_url, 'https://zeat.example');
  assert.equal(travel.site_url, 'https://leopardo-travel-prod.leopardo-prod.workers.dev');
  assert.equal(zeat.portal_url, 'https://portal.example');
  for (const raw of ['http://a.example', 'https://u@a.example', 'https://a.example/path', 'https://a.example#x', 'https://a.example/?q=1']) {
    assert.throws(() => httpsOrigin(raw));
  }
});
const cfg = { vertical:'restaurant', site:'https://zeat.example', portal:'https://portal.example', dashboard:'https://dashboard.example' };
const signup = cfg.portal + '/business/signup?pack=restaurant&amp;sector=restaurant&amp;lang=fr';
const login = cfg.dashboard + '/auth/login?vertical=restaurant&amp;profil=principal&amp;lang=fr';
const fixture = (s=signup,l=login,title='Zeat') => `<title>${title}</title><a href="${s}" data-surface-tenant-cta="">Créer</a><a data-surface-tenant-login="" href="${l}">Connexion</a>`;
const signupForm = '<form><input name="email" type="email"><input type="checkbox" name="agreeToTerms"></form>';
const loginForm = '<h1>Espace Direction</h1><form><input name="email" type="email"><input type="password" name="password"></form>';
const htmlResponse = (text, status=200) => new Response(text, { status, headers:{'Content-Type':'text/html'} });
const smokeOnce = (config, fetcher) => smokeSurface(config, fetcher, {
  attempts: 1,
  delayMs: 0,
  sleep: async () => {},
});
test('reads only verified URLs from rendered HTML, with redirects disabled', async () => {
  const calls=[];
  const result=await smokeOnce(cfg, async (url, opt) => {
    assert.equal(opt.redirect, 'manual'); calls.push(url.href);
    return htmlResponse([fixture(), signupForm, loginForm][calls.length - 1]);
  });
  assert.deepEqual(calls, [cfg.site+'/', signup.replaceAll('&amp;', '&'), login.replaceAll('&amp;', '&')]);
  assert.equal(result.label,'Zeat');
});
test('retries stale public links after a bounded wait and succeeds only after the current contract is proved', async () => {
  const stale = fixture(signup.replace('pack=restaurant', 'pack=agence-de-voyage'));
  const calls = [];
  const waits = [];
  const events = [];
  let homeReads = 0;
  const result = await smokeSurface(cfg, async (url, options) => {
    assert.equal(options.redirect, 'manual');
    calls.push(url.href);
    if (url.origin === cfg.site) {
      homeReads += 1;
      return htmlResponse(homeReads === 1 ? stale : fixture());
    }
    return htmlResponse(url.origin === cfg.portal ? signupForm : loginForm);
  }, {
    attempts: 3,
    delayMs: 5_000,
    sleep: async ms => waits.push(ms),
    onAttempt: event => events.push(event.type),
  });

  assert.equal(result.attempts, 2);
  assert.deepEqual(waits, [5_000]);
  assert.deepEqual(calls, [cfg.site + '/', cfg.site + '/', signup.replaceAll('&amp;', '&'), login.replaceAll('&amp;', '&')]);
  assert.deepEqual(events, ['started', 'retry', 'started', 'verified']);
  assert.ok(calls.every(url => !url.includes('api.cloudflare.com')));
});
test('persistent stale links fail after the attempt limit without calling deployment APIs', async () => {
  const stale = fixture(signup.replace('pack=restaurant', 'pack=agence-de-voyage'));
  const calls = [];
  const waits = [];

  await assert.rejects(smokeSurface(cfg, async url => {
    calls.push(url.href);
    assert.equal(url.origin, cfg.site);
    return htmlResponse(stale);
  }, { attempts: 3, delayMs: 5_000, sleep: async ms => waits.push(ms) }), /Destination inattendue/);

  assert.deepEqual(calls, [cfg.site + '/', cfg.site + '/', cfg.site + '/']);
  assert.deepEqual(waits, [5_000, 5_000]);
  assert.ok(calls.every(url => !url.includes('api.cloudflare.com')));
});
test('fails closed on metadata, missing CTA, wrong pack, legacy host, duplicate parameters, redirect or 404', async () => {
  for (const body of [
    fixture(signup,login,'Restaurants'), '<title>Zeat</title>',
    fixture(signup.replace('pack=restaurant','pack=agence-de-voyage')),
    fixture(signup.replace(cfg.portal,'')), fixture(signup,login.replace(cfg.dashboard,'https://app.leopardo-rh.com')),
    fixture(signup+'&amp;pack=restaurant'), fixture(signup,login.replace('profil=principal','profil=mobile')),
  ]) {
    await assert.rejects(smokeOnce(cfg, async url => {
      assert.equal(url.origin,cfg.site);
      return htmlResponse(body);
    }));
  }
  for (const status of [302,404]) {
    await assert.rejects(smokeOnce(cfg, async url => url.origin===cfg.site ? htmlResponse(fixture()) : htmlResponse('error',status)), new RegExp(String(status)));
  }
});

test('rejects empty HTML, script fixtures, separate inputs or wrong login profile', async () => {
  for (const [signupBody, loginBody] of [
    ['<html></html>', loginForm],
    ['<script>' + signupForm + '</script>', loginForm],
    [signupForm.replace('<input type="checkbox"', '</form><form><input type="checkbox"'), loginForm],
    [signupForm, '<html></html>'],
    [signupForm, loginForm.replace('Espace Direction', 'Espace Voyages')],
  ]) {
    await assert.rejects(smokeOnce(cfg, async (url) => htmlResponse(
      url.origin === cfg.site ? fixture() : url.origin === cfg.portal ? signupBody : loginBody,
    )), /formulaire/i);
  }
});
test('times out after the bounded number of HTTP attempts', async () => {
  const calls = [];
  const waits = [];
  await assert.rejects(smokeSurface(cfg, async url => {
    calls.push(url.href);
    throw new Error('request timed out');
  }, { attempts: 3, delayMs: 2_000, sleep: async ms => waits.push(ms) }), /timed out/);
  assert.deepEqual(calls, [cfg.site + '/', cfg.site + '/', cfg.site + '/']);
  assert.deepEqual(waits, [2_000, 2_000]);
  assert.ok(calls.every(url => !url.includes('api.cloudflare.com')));
});
test('rejects a smoke policy that exceeds the attempt or delay bounds', async () => {
  let calls = 0;
  const fetcher = async () => {
    calls += 1;
    return htmlResponse(fixture());
  };
  await assert.rejects(smokeSurface(cfg, fetcher, { attempts: 5, delayMs: 0 }), /non bornée/);
  await assert.rejects(smokeSurface(cfg, fetcher, { attempts: 1, delayMs: 30_001 }), /non bornée/);
  assert.equal(calls, 0);
});
test('Gvoyage keeps its own travel pack, visible login profile and no restaurant profile param', async () => {
  const travelCfg = { ...cfg, vertical: 'travel' };
  const html = fixture(
    cfg.portal + '/business/signup?pack=agence-de-voyage&amp;sector=travel&amp;lang=fr',
    cfg.dashboard + '/auth/login?vertical=travel&amp;lang=fr',
    'Gvoyage',
  );
  const result = await smokeOnce(travelCfg, async (url) => htmlResponse(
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
  for (const bad of [
    [{version_id:a,percentage:99}],
    [{version_id:a,percentage:60},{version_id:a,percentage:40}],
    [{version_id:'bad',percentage:100}]
  ]) assert.throws(() => selectActiveWorkerDeployment({success:true,result:{deployments:[{id,versions:bad}]}}));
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
    const result = await smokeOnce(current, async (url, options) => {
      assert.equal(options.redirect, 'manual');
      return htmlResponse(url.origin === cfg.site ? fixture(commerceSignup, commerceLogin, name)
        : url.origin === cfg.portal ? signupForm : loginForm.replace('Espace Direction', heading));
    });
    assert.equal(result.label, name);
    assert.equal(result.home, cfg.site + homePath);
    await assert.rejects(smokeOnce(current, async (url) => {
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
    const result = await smokeOnce(config, async (url) => {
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
      await assert.rejects(smokeOnce(config, async url => {
        assert.equal(url.href, home);
        return htmlResponse(body);
      }), /Destination inattendue/);
    }
  });
}
