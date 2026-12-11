import { cp, mkdir, readFile, readdir, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const webRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const appRoot = path.join(webRoot, 'restaurant-app');
const routesRoot = path.join(webRoot, 'src', 'app');
const identities = [
  { id: 'retail', folder: 'retail-app', constant: 'RETAIL_SURFACE', module: '@/modules/public-surfaces/retail', base: '/boutiques', foreign: '/restaurants', prefixes: ['/boutiques', '/produits', '/panier', '/commande', '/confirmation', '/suivi', '/paiement', '/compte'] },
  { id: 'hospitality', folder: 'hospitality-app', constant: 'HOSPITALITY_SURFACE', module: '@/modules/public-surfaces/hospitality', base: '/stay', foreign: '/entreprises', prefixes: ['/stay'] },
  { id: 'trade', folder: 'trade-app', constant: 'TRADE_SURFACE', module: '@/modules/public-surfaces/trade', base: '/entreprises', foreign: '/stay', prefixes: ['/entreprises'] },
  { id: 'travel', folder: 'travel-app', constant: 'TRAVEL_SURFACE', module: '@/modules/public-surfaces/travel', base: '/billets', foreign: '/pharmacies', prefixes: ['/billets', '/travel/contact'] },
  { id: 'pharmacy', folder: 'pharmacy-app', constant: 'PHARMACY_SURFACE', module: '@/modules/public-surfaces/pharmacy', base: '/pharmacies', foreign: '/operateurs', prefixes: ['/pharmacies'] },
  { id: 'vtc', folder: 'vtc-app', constant: 'MOBILITY_SURFACE', module: '@/modules/public-surfaces/vtc', base: '/operateurs', foreign: '/emploi', prefixes: ['/operateurs'] },
  { id: 'careers', folder: 'careers-app', constant: 'CAREERS_SURFACE', module: '@/modules/public-surfaces/careers', base: '/emploi', foreign: '/billets', prefixes: ['/emploi'] },
];
identities.forEach((identity, index) => { identity.port = 3011 + index; });
const sharedPrefixes = ['/privacy', '/terms', '/mentions-legales'];

async function routeFiles(dir, relative = '') {
  const files = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const rel = path.posix.join(relative, entry.name);
    if (entry.isDirectory()) files.push(...await routeFiles(path.join(dir, entry.name), rel));
    else if (/^(page|layout|route)\.(tsx?|jsx?)$/.test(entry.name)) files.push(rel);
  }
  return files;
}

function isAllowed(routePath, prefixes) {
  return prefixes.some((prefix) => routePath === prefix || routePath.startsWith(`${prefix}/`));
}

for (const identity of identities) {
  const root = path.join(webRoot, identity.folder);
  // Only recreate generated route wrappers; preserve .next build output and
  // developer-local state when the generator is run again.
  await rm(path.join(root, 'src', 'app', '(surface)'), { recursive: true, force: true });
  const app = path.join(root, 'src', 'app');
  const grouped = path.join(app, '(surface)');
  await mkdir(grouped, { recursive: true });
  await mkdir(path.join(root, 'scripts'), { recursive: true });
  await cp(path.join(appRoot, 'src', 'app', 'globals.css'), path.join(app, 'globals.css'));

  const manifest = await readFile(path.join(webRoot, 'package.json'), 'utf8');
  const workspacePackage = JSON.parse(manifest);
  const pkg = {
    name: `leopardo-${identity.id}-web`, version: '1.0.0', private: true,
    description: `Application web indépendante de la vitrine ${identity.id}`,
    scripts: { dev: `node scripts/sync-public-assets.mjs && next dev -p ${identity.port}`, build: 'node scripts/sync-public-assets.mjs && next build', smoke: 'node scripts/smoke-routes.mjs', start: `next start -p ${identity.port}`, typecheck: 'tsc --noEmit' },
    dependencies: workspacePackage.dependencies, devDependencies: workspacePackage.devDependencies,
  };
  await writeFile(path.join(root, 'package.json'), `${JSON.stringify(pkg, null, 2)}\n`);
  await writeFile(path.join(root, 'next.config.ts'), (await readFile(path.join(appRoot, 'next.config.ts'), 'utf8')).replaceAll("'127.0.0.1'", "'127.0.0.1'"));
  const tsconfig = JSON.parse(await readFile(path.join(appRoot, 'tsconfig.json'), 'utf8'));
  tsconfig.compilerOptions.allowImportingTsExtensions = true;
  await writeFile(path.join(root, 'tsconfig.json'), `${JSON.stringify(tsconfig, null, 2)}\n`);
  const vercelConfig = JSON.parse(await readFile(path.join(appRoot, 'vercel.json'), 'utf8'));
  // The lockfile and workspace root live one level above each Vercel root.
  vercelConfig.installCommand = 'cd .. && npm ci';
  await writeFile(path.join(root, 'vercel.json'), `${JSON.stringify(vercelConfig, null, 2)}\n`);
  await writeFile(path.join(root, 'src', 'app', 'layout.tsx'), `import type { Metadata } from 'next';\nimport { headers } from 'next/headers';\nimport { normalizeLocale } from '@/lib/locale-core';\nimport { getLocaleDirection } from '@/lib/i18n';\nimport { surfaceUrl } from '@/modules/public-surfaces/kernel';\nimport { ${identity.constant} } from '${identity.module}';\nimport './globals.css';\n\nexport const metadata: Metadata = { metadataBase: new URL(surfaceUrl(${identity.constant})) };\nexport default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {\n  const h = await headers();\n  const locale = normalizeLocale(h.get('x-vitrine-lang') ?? h.get('accept-language'));\n  return <html lang={locale} dir={getLocaleDirection(locale)} suppressHydrationWarning><body><div id="main-content">{children}</div></body></html>;\n}\n`);
  await writeFile(path.join(grouped, 'layout.tsx'), `import type { Metadata } from 'next';\nimport PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';\nimport { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';\nimport { ${identity.constant} } from '${identity.module}';\nexport async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(${identity.constant}); }\nexport default PublicPortalLayout;\n`);
  await writeFile(path.join(grouped, 'page.tsx'), `import { redirect } from 'next/navigation';\nexport default function SurfaceHome() { redirect('${identity.base}'); }\n`);

  for (const file of await routeFiles(routesRoot)) {
    if (file === 'layout.tsx' || file === 'page.tsx') continue;
    const sourcePath = `/${path.posix.dirname(file) === '.' ? '' : path.posix.dirname(file)}`.replace(/\/$/, '');
    if (!isAllowed(sourcePath, [...identity.prefixes, ...sharedPrefixes])) continue;
    const destination = path.join(grouped, file);
    await mkdir(path.dirname(destination), { recursive: true });
    const modulePath = `@web/app/${file.replace(/\\/g, '/')}`;
    const hasDefault = /^(page|layout)\./.test(path.posix.basename(file));
    await writeFile(destination, `export * from '${modulePath}';\n${hasDefault ? `export { default } from '${modulePath}';\n` : ''}`);
  }
  await mkdir(path.join(app, 'api', 'v1', '[...path]'), { recursive: true });
  await writeFile(path.join(app, 'api', 'v1', '[...path]', 'route.ts'), `export { GET, POST, PUT, PATCH, DELETE, OPTIONS } from '@web/app/api/v1/[...path]/route';\n`);
  await writeFile(path.join(app, 'robots.ts'), `import type { MetadataRoute } from 'next';\nimport { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';\nimport { surfaceUrl } from '@/modules/public-surfaces/kernel';\nimport { ${identity.constant} } from '${identity.module}';\nexport default function robots(): MetadataRoute.Robots { return { rules: { userAgent: '*', allow: ['/', ...${JSON.stringify(identity.prefixes)}], disallow: [...PROTECTED_PREFIXES, '/api', '/auth', '/admin', '/business', '/signup'] }, sitemap: \`${'${surfaceUrl(' + identity.constant + ')}/sitemap.xml'}\` }; }\n`);
  await writeFile(path.join(app, 'sitemap.ts'), `import surfaceSitemap from '@web/app/sitemap';\nexport const dynamic = 'force-dynamic';\nexport default surfaceSitemap;\n`);
  await writeFile(path.join(root, 'src', 'proxy.ts'), (await readFile(path.join(appRoot, 'src', 'proxy.ts'), 'utf8')).replaceAll('RESTAURANT_SURFACE', identity.constant).replace("'@/modules/public-surfaces/restaurants'", `'${identity.module}'`));
  await writeFile(path.join(root, 'scripts', 'sync-public-assets.mjs'), `import { cp, mkdir, stat } from 'node:fs/promises';\nimport path from 'node:path';\nimport { fileURLToPath } from 'node:url';\nconst root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');\nconst source = path.resolve(root, '..', 'public');\nconst id = '${identity.id}';\nfor (const asset of [\`surfaces/\${id}\`, \`og/surfaces/\${id}.png\`]) { const from = path.join(source, asset); await stat(from); const to = path.join(root, 'public', asset); await mkdir(path.dirname(to), { recursive: true }); await cp(from, to, { recursive: true, force: true }); }\n`);
  await writeFile(path.join(root, 'scripts', 'smoke-routes.mjs'), `import { spawn } from 'node:child_process';\nimport { createRequire } from 'node:module';\nimport net from 'node:net';\nimport { setTimeout as delay } from 'node:timers/promises';\nimport path from 'node:path';\nimport { fileURLToPath } from 'node:url';\nconst root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..'); const require=createRequire(import.meta.url); const bin=require.resolve('next/dist/bin/next'); const probe=net.createServer(); await new Promise((r,j)=>{probe.once('error',j);probe.listen(0,'127.0.0.1',r)}); const port=probe.address().port; await new Promise(r=>probe.close(r)); const base=\`http://127.0.0.1:\${port}\`; const api='http://127.0.0.1:8000/api/v1'; const server=spawn(process.execPath,[bin,'start','-p',String(port)],{cwd:root,env:{...process.env,NEXT_PUBLIC_API_URL:process.env.NEXT_PUBLIC_API_URL??api,BACKEND_API_URL:process.env.BACKEND_API_URL??api},stdio:'inherit'});\ntry { let ready=false; for(let i=0;i<100;i++){try{const r=await fetch(base+'/robots.txt',{signal:AbortSignal.timeout(1200)});if(r.status===200){ready=true;break}}catch{} await delay(300)} if(!ready)throw Error('App ${identity.id} did not become ready'); for(const [route,status] of [['${identity.base}/manifest.webmanifest',200],['/business',404],['${identity.foreign}',404]]){const r=await fetch(base+route,{redirect:'manual',signal:AbortSignal.timeout(10000)});if(r.status!==status)throw Error(\`\${route}: expected \${status}, got \${r.status}\`);console.log(\`OK \${route} → HTTP \${r.status}\`)} } finally {server.kill('SIGTERM')}\n`);
  await writeFile(path.join(root, 'README.md'), `# Leopardo ${identity.id} web\n\nApplication Next.js autonome pour la surface **${identity.id}**.\n\n- Racine de déploiement : \`front/web/${identity.folder}\`\n- Routes métier : \`${identity.prefixes.join('`, `')}\`\n- Sources et logique partagées depuis \`front/web/src\` jusqu’à la migration complète.\n- Installation commune : \`npm ci\` dans \`front/web\`; build depuis ce dossier.\n- Vérification : \`npm run build --workspace=leopardo-${identity.id}-web\` puis \`npm run smoke --workspace=leopardo-${identity.id}-web\`.\n\nPour démarrer en local : copie \`.env.example\` vers \`.env.local\`, lance \`npm ci\` depuis \`front/web\`, puis \`npm run dev\` dans ce dossier.\n\nLe projet Vercel, ses variables, son domaine et ses secrets restent à configurer avant le déploiement.\n`);
  await writeFile(path.join(root, '.env.example'), `NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1\nBACKEND_API_URL=http://localhost:8000/api/v1\nNEXT_PUBLIC_SITE_URL=https://${identity.id === 'retail' ? 'marche' : identity.id === 'hospitality' ? 'sejours' : identity.id === 'trade' ? 'entreprises' : identity.id === 'travel' ? 'billets' : identity.id === 'pharmacy' ? 'pharmacies' : identity.id === 'vtc' ? 'mobilite' : identity.id === 'careers' ? 'emploi' : identity.id}.leopardo.app\n`);
  process.stdout.write(`Created ${identity.folder}\n`);
}
