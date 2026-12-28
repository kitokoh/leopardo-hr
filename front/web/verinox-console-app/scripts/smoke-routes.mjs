import { spawn } from 'node:child_process';
import path from 'node:path';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { createRequire } from 'node:module';
import { runInNewContext } from 'node:vm';
import './smoke-workspace.mjs';

const appDir = path.dirname(fileURLToPath(new URL('../package.json', import.meta.url)));
const nextBin = createRequire(import.meta.url).resolve('next/dist/bin/next');
const port = Number(process.env.VERINOX_CONSOLE_SMOKE_PORT ?? 3021);
const origin = `http://127.0.0.1:${port}`;
const typescript = createRequire(import.meta.url)('typescript');
const legacyHelper = typescript.transpileModule(readFileSync(new URL('../src/lib/legacy-panel.ts', import.meta.url), 'utf8'), {
  compilerOptions: { module: typescript.ModuleKind.CommonJS, target: typescript.ScriptTarget.ES2022 },
}).outputText;
const legacyModule = { exports: {} };
runInNewContext(legacyHelper, { module: legacyModule, exports: legacyModule.exports, URL, URLSearchParams });
const { sanitizeConsoleReturnTo, safeLegacyReturnTo } = legacyModule.exports;
const legacyFeatureRoutes = [
  ['services', null], ['invoices', null],
  ['services', 'service-123'], ['invoices', 'invoice-123'], ['official-invoices', 'invoice-123'],
  ['transactions', 'transaction-123'], ['payment-methods', 'method-123'], ['quotes', 'quote-123'],
  ['domains', 'domain-123'], ['balance', null], ['notifications', null], ['support', 'ticket-123'],
  ['comments', 'comment-123'], ['comment-reward', 'reward-123'], ['rewards-wheel', 'round-123'],
  ['domain-market', 'domain-123'],
];
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port), '-H', '127.0.0.1'], {
  cwd: appDir,
  env: {
    ...process.env,
    VERINOX_CONSOLE_ORIGIN: 'https://customer.example.test',
    VERINOX_PUBLIC_URL: 'https://public.example.test/',
    VERINOX_API_URL: 'https://api.example.test/api/v1',
  },
  stdio: 'ignore',
  windowsHide: true,
});

try {
  let ready = false;
  for (let attempt = 0; attempt < 45; attempt += 1) {
    if (server.exitCode !== null) throw new Error(`Next server exited with code ${server.exitCode}`);
    try { if ((await fetch(`${origin}/giris`)).ok) { ready = true; break; } } catch { /* server starting */ }
    await delay(1000);
  }
  if (!ready) throw new Error('Customer portal did not become ready within 45 seconds');

  const page = await fetch(`${origin}/giris`);
  const html = await page.text();
  if (!page.ok || !html.includes('Güvenli müşteri paneli') || !html.includes('name="robots"')) throw new Error('Login route or noindex metadata is missing');
  if (!html.includes('href="/site"') || !html.includes('customer.example.test')) throw new Error('Wrong login navigation for configured environment');
  const home = await fetch(`${origin}/site?returnTo=ignored`, { redirect: 'manual' });
  if (home.status !== 307 || home.headers.get('location') !== 'https://public.example.test/' || home.headers.has('set-cookie')) {
    throw new Error('Public link must use the configured site without cookies or query parameters');
  }
  const contact = await fetch(`${origin}/site/contact?account=ignored`, { redirect: 'manual' });
  if (contact.status !== 307 || contact.headers.get('location') !== 'https://public.example.test/kurumsal/iletisim') throw new Error('Wrong contact route');
  const unknownSite = await fetch(`${origin}/site/other`, { redirect: 'manual' });
  if (unknownSite.status !== 404) throw new Error('Unknown public target must be rejected');
  const own = await fetch(`${origin}/api/session`, { method: 'POST', headers: { Origin: 'https://customer.example.test' }, body: '{}' });
  if (own.status !== 400) throw new Error('Configured origin should reach local input validation');
  const robots = await fetch(`${origin}/robots.txt`).then((response) => response.text());
  if (!robots.includes('Disallow: /')) throw new Error('robots.txt must block the private customer portal');
  if (sanitizeConsoleReturnTo('/legacy/invoices/invoice-123?page=2&tab=open&search=private') !== '/legacy/invoices/invoice-123?page=2&tab=open') throw new Error('Legacy return destinations must retain only allowlisted query context');
  if (safeLegacyReturnTo('/legacy/invoices/invoice-123', { page: '2', tab: 'open', search: 'private' }) !== '/legacy/invoices/invoice-123?page=2&tab=open') throw new Error('Legacy route context must drop unapproved query values');
  if (sanitizeConsoleReturnTo('/legacy/services?tur=sanal-sunucu&hizmet=private') !== '/legacy/services?tur=sanal-sunucu') throw new Error('Legacy service filters must survive while unrelated query values are dropped');
  if (sanitizeConsoleReturnTo('/legacy/support/new?hizmet=11111111-1111-4111-8111-111111111111') !== '/legacy/support/new?hizmet=11111111-1111-4111-8111-111111111111') throw new Error('Legacy support return must retain a valid service UUID');
  if (sanitizeConsoleReturnTo('/legacy/support/new?hizmet=private') !== '/legacy/support/new') throw new Error('Legacy support return must discard an invalid service identifier');
    for (const [feature, segment] of legacyFeatureRoutes) {
    const path = `/legacy/${feature}${segment ? `/${segment}` : ''}`;
    if (sanitizeConsoleReturnTo(path) !== path) throw new Error(`Known legacy route was rejected: ${path}`);
  }  for (const value of ['https://attacker.invalid', '//attacker.invalid', '/legacy/unknown', '/legacy/invoices/../hesap']) {
    if (sanitizeConsoleReturnTo(value) !== null) throw new Error(`Unsafe login return destination was accepted: ${value}`);
  }
  const privateAccount = await fetch(`${origin}/hesap/00000000-0000-4000-8000-000000000000`, { redirect: 'manual' });
  if (privateAccount.status !== 307 || privateAccount.headers.get('location') !== '/giris') throw new Error('Customer account detail must require an authenticated session');
  const legacyInvoice = await fetch(`${origin}/legacy/invoices/invoice-123?page=2&tab=open&search=private`, { redirect: 'manual' });
  const legacyLocation = legacyInvoice.headers.get('location');
  if (legacyInvoice.status !== 307 || !legacyLocation?.startsWith('/giris?returnTo=')) throw new Error('Legacy account route must require a session and preserve a safe return destination');
  const safeReturnTo = new URLSearchParams(legacyLocation.slice('/giris?'.length)).get('returnTo');
  if (safeReturnTo !== '/legacy/invoices/invoice-123?page=2&tab=open' || safeReturnTo.includes('private')) throw new Error('Legacy login return destination must keep only allowlisted query context');
    for (const [feature, segment] of legacyFeatureRoutes) {
    const route = `/legacy/${feature}${segment ? `/${segment}` : ''}`;
    const response = await fetch(`${origin}${route}`, { redirect: 'manual' });
    if (response.status !== 307 || !response.headers.get('location')?.startsWith('/giris?returnTo=')) throw new Error(`Legacy route ${route} must require a customer session`);
    const returnTo = new URLSearchParams(response.headers.get('location').slice('/giris?'.length)).get('returnTo');
    if (returnTo !== route) throw new Error(`Legacy route ${route} must preserve its destination after login`);
  }  const unsafeReturn = await fetch(`${origin}/giris?returnTo=https%3A%2F%2Fattacker.invalid`, { redirect: 'manual' });
  if (!unsafeReturn.ok) throw new Error('Login page must safely ignore external return destinations');
  for (const path of ['/legacy/not-a-feature', '/legacy/notifications/notice-123', '/legacy/balance/transaction-123']) {
    const response = await fetch(`${origin}${path}`, { redirect: 'manual' });
    if (response.status !== 404) throw new Error(`Unknown or invalid legacy route must return not found: ${path}`);
  }  const login = await fetch(`${origin}/api/session`, { method: 'POST', headers: { 'Content-Type': 'application/json', Origin: 'https://attacker.invalid' }, body: JSON.stringify({ email: 'a@example.com', password: 'invalid' }) });
  if (login.status !== 403) throw new Error('BFF login must reject a foreign Origin');
  console.log('Verinox console smoke passed: login noindex, robots, private account authentication, safe legacy return, all legacy route authentication and unknown route rejection, cross-origin mutation blocked');
} finally {
  if (server.exitCode === null) {
    await new Promise((resolve) => {
      server.once('exit', resolve);
      server.kill('SIGTERM');
    });
  }
}
