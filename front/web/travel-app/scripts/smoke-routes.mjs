import { spawn } from 'node:child_process';
import { createRequire } from 'node:module';
import net from 'node:net';
import { setTimeout as delay } from 'node:timers/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const appRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const require = createRequire(import.meta.url);
const nextBin = require.resolve('next/dist/bin/next');
const portProbe = net.createServer();
await new Promise((resolve, reject) => {
  portProbe.once('error', reject);
  portProbe.listen(0, '127.0.0.1', resolve);
});
const port = portProbe.address().port;
await new Promise((resolve) => portProbe.close(resolve));

const baseUrl = `http://127.0.0.1:${port}`;
const apiUrl = 'http://127.0.0.1:8000/api/v1';
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port)], {
  cwd: appRoot,
  env: {
    ...process.env,
    NEXT_PUBLIC_API_URL: process.env.NEXT_PUBLIC_API_URL ?? apiUrl,
    BACKEND_API_URL: process.env.BACKEND_API_URL ?? apiUrl,
  },
  stdio: 'inherit',
});

function assertSinglePublicChrome(html, route) {
  const renderedHtml = html.replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>|<!--[\s\S]*?-->/gi, '');
  const markedCount = (tag, marker) => [...renderedHtml.matchAll(
    new RegExp(`<${tag}\\b(?=[^>]*\\b${marker}(?:\\s|=|>))[^>]*>`, 'gi'),
  )].length;
  const navigationCount = markedCount('header', 'data-public-portal-nav');
  const footerCount = markedCount('footer', 'data-public-portal-footer');
  const mainCount = [...renderedHtml.matchAll(/<main\b/gi)].length;

  if (navigationCount !== 1 || footerCount !== 1 || mainCount !== 1) {
    throw new Error(`${route}: expected one public navigation, main and footer; got ${navigationCount}/${mainCount}/${footerCount}`);
  }
}

async function getHtml(route) {
  const response = await fetch(new URL(route, baseUrl), {
    redirect: 'manual',
    signal: AbortSignal.timeout(10_000),
  });
  if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) {
    throw new Error(`${route}: expected HTTP 200 HTML, got ${response.status}`);
  }
  return response.text();
}

try {
  let ready = false;
  for (let attempt = 0; attempt < 100; attempt += 1) {
    try {
      const response = await fetch(new URL('/robots.txt', baseUrl), {
        signal: AbortSignal.timeout(1_200),
      });
      if (response.status === 200) {
        ready = true;
        break;
      }
    } catch {
      // Next is still starting.
    }
    await delay(300);
  }
  if (!ready) throw new Error('Travel app did not become ready');

  for (const route of ['/', '/billets']) {
    assertSinglePublicChrome(await getHtml(route), route);
    console.log(`OK ${route}: one public navigation, main and footer`);
  }

  for (const [route, expectedStatus] of [
    ['/billets/manifest.webmanifest', 200],
    ['/business', 404],
    ['/pharmacies', 404],
  ]) {
    const response = await fetch(new URL(route, baseUrl), {
      redirect: 'manual',
      signal: AbortSignal.timeout(10_000),
    });
    if (response.status !== expectedStatus) {
      throw new Error(`${route}: expected HTTP ${expectedStatus}, got ${response.status}`);
    }
    console.log(`OK ${route} → HTTP ${response.status}`);
  }
} finally {
  if (server.exitCode === null) server.kill('SIGTERM');
}
