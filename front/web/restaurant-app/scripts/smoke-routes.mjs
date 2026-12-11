import { spawn } from 'node:child_process';
import { createRequire } from 'node:module';
import net from 'node:net';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const appRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const require = createRequire(import.meta.url);
const nextBin = require.resolve('next/dist/bin/next');
async function findAvailablePort() {
  const requestedPort = Number(process.env.RESTAURANT_SMOKE_PORT ?? 0);
  const probe = net.createServer();

  await new Promise((resolve, reject) => {
    probe.once('error', reject);
    probe.listen(requestedPort, '127.0.0.1', resolve);
  });

  const { port } = probe.address();
  await new Promise((resolve, reject) => {
    probe.close((error) => (error ? reject(error) : resolve()));
  });

  return port;
}

const port = await findAvailablePort();
const baseUrl = `http://127.0.0.1:${port}`;
const apiBase = process.env.NEXT_PUBLIC_API_URL ?? 'http://127.0.0.1:8000/api/v1';
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port)], {
  cwd: appRoot,
  env: {
    ...process.env,
    HOSTNAME: '127.0.0.1',
    NEXT_PUBLIC_API_URL: apiBase,
    BACKEND_API_URL: process.env.BACKEND_API_URL ?? apiBase,
  },
  stdio: 'inherit',
});

const expectedStatuses = new Map([
  ['/restaurants/manifest.webmanifest', 200],
  ['/business', 404],
  ['/boutiques', 404],
]);

async function waitForServer() {
  const deadline = Date.now() + 30_000;

  while (Date.now() < deadline) {
    if (server.exitCode !== null) {
      throw new Error(`Next.js exited before becoming ready (code ${server.exitCode})`);
    }

    try {
      const response = await fetch(`${baseUrl}/robots.txt`, {
        redirect: 'manual',
        signal: AbortSignal.timeout(1_500),
      });
      if (response.status === 200) return;
    } catch {
      // Next may still be starting; retry until the bounded deadline.
    }

    await delay(300);
  }

  throw new Error(`Restaurant app did not become ready at ${baseUrl}`);
}

async function checkRoutes() {
  for (const [route, expected] of expectedStatuses) {
    const response = await fetch(`${baseUrl}${route}`, {
      redirect: 'manual',
      signal: AbortSignal.timeout(5_000),
    });

    if (response.status !== expected) {
      throw new Error(`${route}: expected HTTP ${expected}, got HTTP ${response.status}`);
    }

    if (route === '/restaurants/manifest.webmanifest') {
      const vertical = response.headers.get('x-surface-vertical');
      if (vertical !== 'restaurant') {
        throw new Error(`${route}: expected Restaurant surface header, got ${vertical ?? 'none'}`);
      }
    }

    process.stdout.write(`OK ${route} → HTTP ${response.status}\n`);
  }
}

try {
  process.stdout.write(`Smoke test Restaurant sur ${baseUrl}\n`);
  await waitForServer();
  await checkRoutes();
} finally {
  server.kill('SIGTERM');
}
