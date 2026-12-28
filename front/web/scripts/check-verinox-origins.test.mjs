import assert from 'node:assert/strict';
import test from 'node:test';
import { inspect, targets } from './check-verinox-origins.mjs';

const env = {
  VERINOX_PUBLIC_URL: 'https://public.example.test',
  VERINOX_CONSOLE_ORIGIN: 'https://customer.example.test',
  VERINOX_ADMIN_ORIGIN: 'https://operator.example.test',
  VERINOX_API_URL: 'https://api.example.test/api/v1',
};

test('local cannot accidentally call deployment targets', () => {
  assert.deepEqual(targets(true, env), {
    site: 'http://localhost:3020', customer: 'http://localhost:3021',
    operator: 'http://localhost:3022', api: 'http://localhost:8000', local: true,
  });
});

test('reject incomplete, insecure, ambiguous or mismatched configuration before any requests', () => {
  assert.throws(() => targets(false, {}));
  const withUser = new URL(env.VERINOX_CONSOLE_ORIGIN);
  withUser.username = 'private-fixture';
  const withPassword = new URL(env.VERINOX_CONSOLE_ORIGIN);
  withPassword.password = 'private-fixture';
  for (const bad of [
    { VERINOX_PUBLIC_URL: 'http://public.example.test' },
    { VERINOX_ADMIN_ORIGIN: env.VERINOX_CONSOLE_ORIGIN },
    { VERINOX_CONSOLE_ORIGIN: 'https://customer.example.test/path' },
    { VERINOX_CONSOLE_ORIGIN: withUser.href },
    { VERINOX_CONSOLE_ORIGIN: withPassword.href },
    { VERINOX_CONSOLE_URL: 'https://other.example.test' },
    { VERINOX_API_URL: 'https://api.example.test/api/v1?query=private-fixture' },
    { VERINOX_API_URL: 'https://api.example.test//api/v1' },
  ]) {
    assert.throws(() => targets(false, { ...env, ...bad }), error => !error.message.includes('private-fixture'));
  }
});

function fixture(config, driver = 'redis') {
  const { site, customer, operator, api } = config;
  const html = value => new Response(value, { headers: { 'Content-Type': 'text/html' } });
  const go = (location, status = 307) => new Response(null, { status, headers: { Location: location } });
  return new Map([
    [site + '/', html('data-verinox-site-header="true" href="/panel"')],
    [customer + '/giris', html('Güvenli müşteri paneli ' + new URL(customer).host + ' href="/site" noindex')],
    [operator + '/giris', html('OPÉRATIONS PRIVÉES MFA href="/site" noindex')],
    [site + '/panel', go(customer + '/', 308)],
    [site + '/panel/faturalar', go(customer + '/legacy/invoices', 308)],
    [customer + '/legacy/invoices', go('/giris?returnTo=%2Flegacy%2Finvoices')],
    [customer + '/hesap', go('/giris')],
    [operator + '/operations', go('/giris')],
    [customer + '/site', go(site + '/')],
    [operator + '/site', go(site + '/')],
    [customer + '/site/contact', go(site + '/kurumsal/iletisim')],
    [api + '/up', new Response('ok')],
    [api + '/api/v1/health/ready', Response.json({
      status: 'ok', failed_checks: [], degraded_checks: [],
      checks: { database: { ok: true }, redis: { ok: true, status: 'pong' }, queue: { ok: true, driver }, mail: { ok: true } },
    })],
  ]);
}

test('read-only checks accept the three intended sites and a healthy API', async () => {
  const config = targets(false, env);
  const responses = fixture(config, 'database');
  const results = await inspect(config, async (url, options) => {
    assert.equal(options.method, 'GET');
    assert.equal(options.redirect, 'manual');
    assert.equal(options.credentials, 'omit');
    assert.equal(options.headers, undefined);
    return responses.get(url);
  });
  assert.equal(results.length, 13);
  assert.ok(results.every(result => result.ok));
});

test('reject an incorrect local worker driver, wrong console and private data without printing it', async () => {
  const config = targets(true, {});
  const responses = fixture(config, 'database');
  responses.set(config.site + '/panel', Response.redirect(config.operator, 308));
  responses.set(config.customer + '/hesap', new Response('private value'));
  const results = await inspect(config, async url => {
    if (url.endsWith('/up')) throw new Error('private value');
    return responses.get(url);
  });
  assert.deepEqual(results.filter(result => !result.ok).map(result => result.name), [
    'Ancien panel', 'Compte privé', 'Réponse API', 'Base, cache, file et messagerie',
  ]);
  assert.doesNotMatch(JSON.stringify(results), /private value/);
});
