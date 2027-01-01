import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import ts from 'typescript';

function load(name, context = {}) {
  const source = readFileSync(new URL(`../src/lib/${name}.ts`, import.meta.url), 'utf8');
  const { outputText } = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
  });
  const exports = {};
  runInNewContext(outputText, { exports, URL, AbortSignal, ...context });
  return exports;
}

const workspace = load('workspace');
const fixtures = JSON.parse(readFileSync(new URL('../../../fixtures/verinox-workspace.json', import.meta.url), 'utf8'));
for (const [input, expected] of fixtures.dates) {
  const zone = typeof input === 'string' && input.includes('T') ? ' (UTC)' : '';
  const { invoices, services } = workspace.parseWorkspace({ data: {
    services: { status: 'available', items: [{ name: 'Domain', status: 'active', renewal_at: input }] },
    invoices: { status: 'available', items: [{
      number: 'VX', status: 'paid', currency: 'TRY', total_minor: 0, due_at: input, paid_at: input,
    }] },
  } });
  assert.equal(services.items[0].detail.join(''), expected ? `Yenileme${zone}: ${expected}` : 'Yenileme tarihi belirtilmedi.');
  assert.equal(invoices.items[0].detail.join('/'), expected ? `Son ödeme tarihi${zone}: ${expected}/Ödeme tarihi${zone}: ${expected}` : '');
}
for (const [total_minor, expected] of fixtures.totals) {
  const { invoices } = workspace.parseWorkspace({ data: {
    invoices: { status: 'available', items: [{ number: 'VX', status: 'open', currency: 'TRY', total_minor }] },
  } });
  assert.equal(invoices.items[0].amount ?? null, expected);
}
const owner = { id: '11111111-1111-4111-8111-111111111111', role: 'owner' };
let calls = 0;
let token = null;
let responseStatus = 200;
let request;
const payload = {
  data: {
    services: { status: 'available', items: [] },
    mailboxes: { status: 'unavailable', reason_code: 'provider_not_configured', items: [] },
    invoices: { status: 'available', items: [
      { number: 'VX-41', status: 'open', total_minor: 123456, currency: 'TRY',
        due_at: '2027-01-05', paid_at: '2026-12-31', private_note: 'excluded' },
    ] },
  },
};
const session = load('session', {
  process: { env: { NODE_ENV: 'production', VERINOX_API_URL: 'https://example.invalid/api/v1' } },
  require(name) {
    if (name === './workspace') return workspace;
    if (name === 'next/headers') return { cookies: async () => ({ get: () => ({ value: token }) }) };
    throw new Error(`Unexpected dependency: ${name}`);
  },
  fetch: async (url, options) => {
    calls++;
    request = { url, options };
    return new Response(JSON.stringify(payload), { status: responseStatus });
  },
});
assert.equal(await session.getOwnerWorkspace(owner), null);
token = 'local-fixture';
assert.equal(await session.getOwnerWorkspace({ ...owner, role: 'member' }), null);
assert.equal(await session.getOwnerWorkspace({ ...owner, id: '..' }), null);
assert.equal(calls, 0);
const data = await session.getOwnerWorkspace(owner);
assert.equal(calls, 1);
assert.equal(request.url.href, `https://example.invalid/api/v1/verinox/customer-accounts/${owner.id}/workspace`);
assert.equal(request.options.headers.Authorization, `Bearer ${token}`);
assert.equal(request.options.cache, 'no-store');
assert.equal(request.options.redirect, 'error');
assert.equal(data.services.state, 'available');
assert.equal(data.services.items.length, 0);
assert.equal(data.mailboxes.state, 'unavailable');
assert.equal(data.invoices.items[0].amount, '1.234,56 TRY');
assert.equal(data.invoices.items[0].detail.join(''), 'Son ödeme tarihi: 05.01.2027');
assert.doesNotMatch(JSON.stringify(data), /excluded|local-fixture/);
payload.data.mailboxes.items.push({ address: 'hidden@example.test' });
payload.data.invoices.items[0].currency = 'XYZ';
const partial = workspace.parseWorkspace(payload);
assert.equal(partial.mailboxes.state, 'error');
assert.equal(partial.invoices.items[0].amount, undefined);
assert.doesNotMatch(JSON.stringify(partial), /hidden@example/);
for (responseStatus of [401, 403, 404, 503]) {
  assert.equal(await session.getOwnerWorkspace(owner), null);
}
console.log('Verinox owner workspace checks passed');
