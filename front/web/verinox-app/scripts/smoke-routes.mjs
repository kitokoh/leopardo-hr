import { spawn } from 'node:child_process';
import { setTimeout as delay } from 'node:timers/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const appDir = path.dirname(fileURLToPath(new URL('../package.json', import.meta.url)));
const nextBin = createRequire(import.meta.url).resolve('next/dist/bin/next');
const port = Number(process.env.VERINOX_SMOKE_PORT ?? 3020);
const baseUrl = `http://127.0.0.1:${port}`;
const routes = ['/', '/alan-adi', '/web-hosting', '/vds-sunucu', '/kurumsal-e-posta', '/yedekleme', '/destek', '/hakkimizda'];
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port), '-H', '127.0.0.1'], {
  cwd: appDir,
  env: { ...process.env, VERINOX_PUBLIC_URL: baseUrl },
  stdio: 'ignore',
  windowsHide: true,
});

try {
  let ready = false;
  for (let attempt = 0; attempt < 45; attempt += 1) {
    if (server.exitCode !== null) throw new Error(`Next server exited with code ${server.exitCode}`);
    try {
      const response = await fetch(baseUrl);
      if (response.ok) { ready = true; break; }
    } catch { /* server is still starting */ }
    await delay(1000);
  }
  if (!ready) throw new Error('Next server did not become ready within 45 seconds');

  for (const route of routes) {
    const response = await fetch(new URL(route, baseUrl));
    const html = await response.text();
    if (!response.ok) throw new Error(`${route}: unexpected HTTP ${response.status}`);
    if (!html.includes('<h1')) throw new Error(`${route}: missing primary heading in server-rendered HTML`);
    if (!html.includes('<title>')) throw new Error(`${route}: missing title metadata`);
    if (!html.includes('rel="canonical"')) throw new Error(`${route}: missing canonical URL`);
  }

  const sitemapResponse = await fetch(`${baseUrl}/sitemap.xml`);
  const sitemap = await sitemapResponse.text();
  if (!sitemapResponse.ok || !sitemap.includes('https://www.verinox.com.tr/alan-adi')) throw new Error('sitemap does not contain canonical public service URLs');
  if (sitemap.includes('/gizlilik') || sitemap.includes('/kullanim-kosullari')) throw new Error('unreviewed legal copy must not be indexed');

  const legacyRedirects = [
    ['/domain-sorgulama', '/alan-adi'],
    ['/domain/domain-fiyatlari', '/alan-adi'],
    ['/domain/whois-sorgulama', '/alan-adi'],
    ['/domain/dns-yonetimi', '/alan-adi'],
    ['/domain/com-domain', '/alan-adi'],
    ['/domain/alan-adi-pazari', '/alan-adi'],
    ['/hosting/web-hosting', '/web-hosting'],
    ['/hosting/linux-hosting', '/web-hosting'],
    ['/sunucu/vds-sunucu', '/vds-sunucu'],
    ['/sunucu/yonetilen-sunucu', '/vds-sunucu'],
    ['/sunucu/vps-sunucu', '/vds-sunucu'],
    ['/sunucu/ddos-korumasi', '/vds-sunucu'],
    ['/sunucu/yedekleme-alani', '/yedekleme'],
    ['/e-posta', '/kurumsal-e-posta'],
    ['/e-posta/kurumsal-e-posta', '/kurumsal-e-posta'],
    ['/e-posta/mail-hosting', '/kurumsal-e-posta'],
    ['/e-posta/e-posta-tasima', '/kurumsal-e-posta'],
    ['/kurumsal', '/hakkimizda'],
    ['/kurumsal/altyapimiz', '/hakkimizda'],
    ['/kurumsal/iletisim', '/destek'],
    ['/bilgi-bankasi', '/destek'],
    ['/bilgi-bankasi/vds-root-sifresi-sifirlama', '/destek'],
    ['/bilgi-bankasi/destek-talebi-acma', '/destek'],
    ['/duyurular', '/destek'],
    ['/duyurular/planli-altyapi-bakimi-7-kasim-2026', '/destek'],
  ];
  for (const [legacy, destination] of legacyRedirects) {
    const response = await fetch(new URL(legacy, baseUrl), { redirect: 'manual' });
    if (response.status !== 308 || response.headers.get('location') !== destination) throw new Error(`${legacy}: expected permanent redirect to ${destination}`);
  }
  const legacyLogin = await fetch(new URL('/panel/giris', baseUrl), { redirect: 'manual' });
  if (legacyLogin.status !== 308 || legacyLogin.headers.get('location') !== 'https://panel.verinox.com.tr/giris') throw new Error('/panel/giris must redirect to the customer portal');

  const robotsResponse = await fetch(`${baseUrl}/robots.txt`);
  const robots = await robotsResponse.text();
  if (!robotsResponse.ok || !robots.includes('Sitemap:') || !robots.includes('/siparis/')) throw new Error('robots.txt is missing sitemap or private-route rules');
  console.log(`Verinox public smoke passed: ${routes.length} routes, ${legacyRedirects.length + 1} legacy redirects, sitemap, robots`);
} finally {
  if (server.exitCode === null) {
    await new Promise((resolve) => {
      server.once('exit', resolve);
      server.kill('SIGTERM');
    });
  }
}
