import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { createRequire } from 'node:module';

const appDir = path.dirname(fileURLToPath(new URL('../package.json', import.meta.url)));
const nextBin = createRequire(import.meta.url).resolve('next/dist/bin/next');
const port = Number(process.env.VERINOX_CONSOLE_SMOKE_PORT ?? 3021);
const origin = `http://127.0.0.1:${port}`;
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port), '-H', '127.0.0.1'], {
  cwd: appDir,
  env: { ...process.env, VERINOX_CONSOLE_ORIGIN: origin },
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
  const robots = await fetch(`${origin}/robots.txt`).then((response) => response.text());
  if (!robots.includes('Disallow: /')) throw new Error('robots.txt must block the private customer portal');
  const privateAccount = await fetch(`${origin}/hesap/00000000-0000-4000-8000-000000000000`, { redirect: 'manual' });
  if (privateAccount.status !== 307 || privateAccount.headers.get('location') !== '/giris') throw new Error('Customer account detail must require an authenticated session');
  const login = await fetch(`${origin}/api/session`, { method: 'POST', headers: { 'Content-Type': 'application/json', Origin: 'https://attacker.invalid' }, body: JSON.stringify({ email: 'a@example.com', password: 'invalid' }) });
  if (login.status !== 403) throw new Error('BFF login must reject a foreign Origin');
  console.log('Verinox console smoke passed: login noindex, robots, private account authentication, cross-origin mutation blocked');
} finally {
  if (server.exitCode === null) {
    await new Promise((resolve) => {
      server.once('exit', resolve);
      server.kill('SIGTERM');
    });
  }
}
