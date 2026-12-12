import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { createRequire } from 'node:module';

const appDir = path.dirname(fileURLToPath(new URL('../package.json', import.meta.url)));
const nextBin = createRequire(import.meta.url).resolve('next/dist/bin/next');
const port = Number(process.env.VERINOX_ADMIN_SMOKE_PORT ?? 3022);
const origin = `http://127.0.0.1:${port}`;
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port), '-H', '127.0.0.1'], {
  cwd: appDir,
  env: { ...process.env, VERINOX_ADMIN_ORIGIN: origin },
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
  if (!ready) throw new Error('Operator console did not become ready within 45 seconds');
  const response = await fetch(`${origin}/giris`);
  const html = await response.text();
  if (!response.ok || !html.includes('OPÉRATIONS PRIVÉES') || !html.includes('name="robots"')) throw new Error('Operator login route or noindex metadata is missing');
  const robots = await fetch(`${origin}/robots.txt`).then((result) => result.text());
  if (!robots.includes('Disallow: /')) throw new Error('robots.txt must block the operator console');
  const mutation = await fetch(`${origin}/api/session`, { method: 'POST', headers: { 'Content-Type': 'application/json', Origin: 'https://attacker.invalid' }, body: JSON.stringify({ email: 'a@example.com', password: 'invalid', two_fa_code: '123456' }) });
  if (mutation.status !== 403) throw new Error('BFF login must reject a foreign Origin');
  console.log('Verinox admin smoke passed: login noindex, robots, cross-origin mutation blocked');
} finally {
  if (server.exitCode === null) {
    await new Promise((resolve) => {
      server.once('exit', resolve);
      server.kill('SIGTERM');
    });
  }
}
