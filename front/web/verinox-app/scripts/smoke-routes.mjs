import { spawn } from 'node:child_process';
import { setTimeout as delay } from 'node:timers/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const appDir = path.dirname(fileURLToPath(new URL('../package.json', import.meta.url)));
const nextBin = createRequire(import.meta.url).resolve('next/dist/bin/next');
const port = Number(process.env.VERINOX_SMOKE_PORT ?? 3020);
const baseUrl = `http://127.0.0.1:${port}`;
const consoleUrl = (process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr').replace(/\/+$/, '');
const routes = [
  '/', '/alan-adi', '/domain-sorgulama', '/domain/domain-fiyatlari', '/hosting/web-hosting', '/sunucu/vds-sunucu', '/e-posta/kurumsal-e-posta', '/yedekleme', '/destek', '/hakkimizda',
  '/blog', '/blog/kvm-nedir-sanallastirma', '/blog/yazar/atacan-cengiz',
  '/bilgi-bankasi', '/bilgi-bankasi/dns-yayilma-suresi', '/bilgi-bankasi/destek-talebi-acma', '/duyurular', '/duyurular/planli-altyapi-bakimi-7-kasim-2026',
  '/kurumsal', '/kurumsal/hakkimizda', '/kurumsal/ticari-bilgiler', '/kurumsal/iletisim', '/kurumsal/altyapimiz',
];
const server = spawn(process.execPath, [nextBin, 'start', '-p', String(port), '-H', '127.0.0.1'], {
  cwd: appDir,
  env: { ...process.env, VERINOX_PUBLIC_URL: baseUrl, VERINOX_PUBLIC_ORIGIN: baseUrl, VERINOX_CONSOLE_URL: consoleUrl },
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

    const headerCount = html.match(/data-verinox-site-header="true"/g)?.length ?? 0;
    const footerCount = html.match(/data-verinox-site-footer="true"/g)?.length ?? 0;
    if ((html.match(/href="\/panel"/g)?.length ?? 0) < 2) throw new Error(`${route}: missing /panel links in site navigation`);
    const mainCount = html.match(/<main(?:\s|>)/g)?.length ?? 0;
    if (headerCount !== 1 || footerCount !== 1 || mainCount !== 1) {
      throw new Error(`${route}: expected one site header, one main region and one site footer; got ${headerCount}/${mainCount}/${footerCount}`);
    }
  }

  const catalogPlans = [
    ['/hosting/web-hosting', ['Web Maximum', '₺129', 'KDV hariç referans değerleri', 'Paket kapsamı sağlayıcı']],
    ['/sunucu/vds-sunucu', ['TR-VDS 7', '₺1.180', 'TR-VDS 8', '₺1.875', 'KDV hariç referans değerleri', 'Paket kapsamı sağlayıcı']],
    ['/e-posta/kurumsal-e-posta', ['Mail 50', '₺699', 'KDV hariç referans değerleri', 'Paket kapsamı sağlayıcı']],
  ];
  for (const [route, expected] of catalogPlans) {
    const response = await fetch(new URL(route, baseUrl));
    const html = await response.text();
    for (const value of expected) {
      if (!html.includes(value)) throw new Error(`${route}: missing observed reference offer ${value}`);
    }
  }

  const sitemapResponse = await fetch(`${baseUrl}/sitemap.xml`);
  const sitemap = await sitemapResponse.text();
  if (!sitemapResponse.ok || !sitemap.includes('https://www.verinox.com.tr/alan-adi') || !sitemap.includes('https://www.verinox.com.tr/hosting/web-hosting') || !sitemap.includes('https://www.verinox.com.tr/sunucu/vds-sunucu') || !sitemap.includes('https://www.verinox.com.tr/blog/kvm-nedir-sanallastirma') || !sitemap.includes('https://www.verinox.com.tr/bilgi-bankasi/dns-yayilma-suresi') || !sitemap.includes('https://www.verinox.com.tr/kurumsal/ticari-bilgiler')) throw new Error('sitemap does not contain canonical public service and editorial URLs');
  if (sitemap.includes('/gizlilik') || sitemap.includes('/kullanim-kosullari')) throw new Error('unreviewed legal copy must not be indexed');
  if (sitemap.includes('/duyurular/planli-altyapi-bakimi-7-kasim-2026')) throw new Error('archived notice must not be indexed as current information');

  const legacyRedirects = [
    ['/domain/whois-sorgulama', '/alan-adi'],
    ['/domain/dns-yonetimi', '/alan-adi'],
    ['/domain/com-domain', '/domain-sorgulama'],
    ['/domain/alan-adi-pazari', '/domain-sorgulama'],
    ['/domain/domain-prosedurleri', '/alan-adi'],
    ['/domain/domain-transfer', '/alan-adi'],
    ['/domain/indirimli-uzantilar', '/domain-sorgulama'],
    ['/hosting/linux-hosting', '/hosting/web-hosting'],
    ['/hosting/ekonomik-hosting', '/hosting/web-hosting'],
    ['/hosting/kurumsal-hosting', '/hosting/web-hosting'],
    ['/hosting/wordpress-hosting', '/hosting/web-hosting'],
    ['/hosting/reseller-hosting', '/hosting/web-hosting'],
    ['/hosting/windows-hosting', '/kurumsal/iletisim'],
    ['/hosting/windows-reseller-hosting', '/kurumsal/iletisim'],
    ['/sunucu/yonetilen-sunucu', '/sunucu/vds-sunucu'],
    ['/sunucu/vps-sunucu', '/sunucu/vds-sunucu'],
    ['/sunucu/ddos-korumasi', '/sunucu/vds-sunucu'],
    ['/sunucu/yedekleme-alani', '/yedekleme'],
    ['/sunucu/amd-ryzen-sunucu', '/kurumsal/iletisim'],
    ['/sunucu/colocation', '/kurumsal/iletisim'],
    ['/sunucu/almanya-colocation', '/kurumsal/iletisim'],
    ['/sunucu/sunucu-barindirma', '/kurumsal/iletisim'],
    ['/web-hosting', '/hosting/web-hosting'],
    ['/vds-sunucu', '/sunucu/vds-sunucu'],
    ['/kurumsal-e-posta', '/e-posta/kurumsal-e-posta'],
    ['/e-posta', '/e-posta/kurumsal-e-posta'],
    ['/e-posta/mail-hosting', '/e-posta/kurumsal-e-posta'],
    ['/e-posta/e-posta-tasima', '/e-posta/kurumsal-e-posta'],
    ['/ssl/standart-ssl', '/kurumsal/iletisim'],
    ['/ssl/kurumsal-ssl', '/kurumsal/iletisim'],
    ['/ssl/wildcard-ssl', '/kurumsal/iletisim'],
    ['/ssl/ssl-nedir', '/kurumsal/iletisim'],
    ['/ssl/ssl-kurulumu', '/kurumsal/iletisim'],
  ];
  for (const [legacy, destination] of legacyRedirects) {
    const response = await fetch(new URL(legacy, baseUrl), { redirect: 'manual' });
    if (response.status !== 308 || response.headers.get('location') !== destination) throw new Error(`${legacy}: expected permanent redirect to ${destination}`);
  }
  const legacyPanel = await fetch(new URL('/panel', baseUrl), { redirect: 'manual' });
  for (const section of ['constructor', 'toString', '__proto__']) {
    const unknown = await fetch(new URL(`/panel/${section}`, baseUrl), { redirect: 'manual' });
    if (unknown.status !== 404 || unknown.headers.has('location')) throw new Error('Unknown sections must stay on the public site');
  }
  if (legacyPanel.status !== 308 || legacyPanel.headers.get('location') !== `${consoleUrl}/`) throw new Error('/panel must redirect to the independent customer console');
  const legacyLogin = await fetch(new URL('/panel/giris', baseUrl), { redirect: 'manual' });
  if (legacyLogin.status !== 308 || legacyLogin.headers.get('location') !== `${consoleUrl}/giris`) throw new Error('/panel/giris must redirect to the customer portal');
  const legacyPanelRoutes = [
    ['/panel/hizmetler', '/legacy/services'],
    ['/panel/hizmetler/service-123', '/legacy/services/service-123'],
    ['/panel/hizmetler?tur=sanal-sunucu', '/legacy/services?tur=sanal-sunucu'],
    ['/panel/faturalar', '/legacy/invoices'],
    ['/panel/faturalar/invoice-123', '/legacy/invoices/invoice-123'],
    ['/panel/resmi-faturalar', '/legacy/official-invoices'],
    ['/panel/hesap-hareketleri', '/legacy/transactions'],
    ['/panel/kartlarim', '/legacy/payment-methods'],
    ['/panel/fiyat-teklifleri', '/legacy/quotes'],
    ['/panel/alan-adlari', '/legacy/domains'],
    ['/panel/alan-adlari/domain-123', '/legacy/domains/domain-123'],
    ['/panel/bakiye', '/legacy/balance'],
    ['/panel/bildirimler', '/legacy/notifications'],
    ['/panel/destek', '/legacy/support'],
    ['/panel/destek/yeni', '/legacy/support/new'],
    ['/panel/destek/ticket-123', '/legacy/support/ticket-123'],
    ['/panel/yorumlar', '/legacy/comments'],
    ['/panel/yorum-odul', '/legacy/comment-reward'],
    ['/panel/carkifelek', '/legacy/rewards-wheel'],
    ['/panel/alan-adi-pazari', '/legacy/domain-market'],
  ];
  for (const [legacy, destination] of legacyPanelRoutes) {
    const response = await fetch(new URL(legacy, baseUrl), { redirect: 'manual' });
    if (response.status !== 308 || response.headers.get('location') !== `${consoleUrl}${destination}`) throw new Error(`${legacy}: expected permanent redirect to the independent customer panel`);
  }
  const legacySupportContext = await fetch(new URL('/panel/destek/yeni?hizmet=11111111-1111-4111-8111-111111111111', baseUrl), { redirect: 'manual' });
  if (legacySupportContext.status !== 308 || legacySupportContext.headers.get('location') !== `${consoleUrl}/legacy/support/new?hizmet=11111111-1111-4111-8111-111111111111`) throw new Error('Legacy support links must retain only a valid service UUID context');
  const unsafeLegacyQuery = await fetch(new URL('/panel/destek/yeni?hizmet=private&tur=unrelated', baseUrl), { redirect: 'manual' });
  if (unsafeLegacyQuery.status !== 308 || unsafeLegacyQuery.headers.get('location') !== `${consoleUrl}/legacy/support/new`) throw new Error('Legacy redirects must reject malformed or unrelated query context');
  const legacyQuery = await fetch(new URL('/panel/faturalar/invoice-123?page=2&tab=open&search=private', baseUrl), { redirect: 'manual' });
  if (legacyQuery.status !== 308 || legacyQuery.headers.get('location') !== `${consoleUrl}/legacy/invoices/invoice-123?page=2&tab=open`) throw new Error('Legacy panel redirects must preserve route parameters and query context');
  const foreignContact = await fetch(`${baseUrl}/api/contact`, { method: 'POST', headers: { 'Content-Type': 'application/json', Origin: 'https://attacker.invalid' }, body: JSON.stringify({ name: 'Test User', email: 'test@example.com', subject: 'other', message: 'Foreign origin probe', consent: true }) });
  if (foreignContact.status !== 403) throw new Error('Contact BFF must reject a foreign Origin');

  const robotsResponse = await fetch(`${baseUrl}/robots.txt`);
  const robots = await robotsResponse.text();
  if (!robotsResponse.ok || !robots.includes('Sitemap:') || !robots.includes('/siparis/')) throw new Error('robots.txt is missing sitemap or private-route rules');
  console.log(`Verinox public smoke passed: ${routes.length} routes, ${legacyRedirects.length + legacyPanelRoutes.length + 3} legacy redirects, contact origin guard, sitemap, robots`);
} finally {
  if (server.exitCode === null) {
    await new Promise((resolve) => {
      server.once('exit', resolve);
      server.kill('SIGTERM');
    });
  }
}
