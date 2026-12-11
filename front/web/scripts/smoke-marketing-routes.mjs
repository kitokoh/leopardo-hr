import { spawn } from 'node:child_process';
import { createRequire } from 'node:module';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const webRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const require = createRequire(import.meta.url);
const nextBin = require.resolve('next/dist/bin/next');
const port = Number(process.env.MARKETING_SMOKE_PORT ?? 3000);
const baseUrl = `http://127.0.0.1:${port}`;
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port)], {
  cwd: webRoot,
  env: { ...process.env, HOSTNAME: '127.0.0.1' },
  stdio: 'inherit',
});

const routes = ['/business?lang=fr', '/decouvrir?lang=fr'];

async function waitForNext() {
  const deadline = Date.now() + 30_000;

  while (Date.now() < deadline) {
    if (server.exitCode !== null) {
      throw new Error(`Next.js exited before becoming ready (code ${server.exitCode})`);
    }

    try {
      const response = await fetch(`${baseUrl}/robots.txt`, {
        signal: AbortSignal.timeout(1_500),
      });
      if (response.ok) return;
    } catch {
      // The server may still be starting; retry until the bounded deadline.
    }

    await delay(300);
  }

  throw new Error(`Global web app did not become ready at ${baseUrl}`);
}

async function checkRoute(route) {
  const response = await fetch(`${baseUrl}${route}`, {
    headers: { 'accept-language': 'fr-FR,fr;q=0.9' },
    redirect: 'manual',
    signal: AbortSignal.timeout(30_000),
  });
  const html = await response.text();

  if (response.status !== 200) {
    throw new Error(`${route}: expected HTTP 200, got HTTP ${response.status}`);
  }
  if (!/<title\b[^>]*>.*?<\/title>/is.test(html)) {
    throw new Error(`${route}: rendered response has no document title`);
  }
  if (!/<h1\b/i.test(html)) {
    throw new Error(`${route}: rendered response has no main heading`);
  }
  if (html.includes('__next_error__')) {
    throw new Error(`${route}: Next.js returned an error document`);
  }

  process.stdout.write(`OK ${route.split('?')[0]} → HTTP 200, title and H1 rendered\n`);
}

async function stopNext() {
  if (server.exitCode !== null) return;

  const exited = new Promise((resolve) => server.once('exit', resolve));
  server.kill('SIGTERM');
  await Promise.race([exited, delay(5_000)]);
}

try {
  await waitForNext();
  for (const route of routes) await checkRoute(route);
} finally {
  await stopNext();
}
