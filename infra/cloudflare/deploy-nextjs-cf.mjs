#!/usr/bin/env node
/**
 * deploy-nextjs-cf.mjs — Build & déploiement d'une app Next.js 16 sur Cloudflare Workers
 * via @opennextjs/cloudflare + wrangler, sans altérer les fichiers du dépôt.
 *
 * Usage :
 *   node infra/cloudflare/deploy-nextjs-cf.mjs \
 *     --app-dir front/web \
 *     --worker-name leopardo-web-prod \
 *     --api-base-url https://api.leopardo-rh.com/api/v1 \
 *     --site-url https://leopardo-web-prod.<sub >.workers.dev \
 *     [--install-dir front/web] \
 *     [--portal-url https://leopardo-web-prod.leopardo-prod.workers.dev] \
 *     [--dashboard-url https://app.leopardo-rh.com] \
 *     [--pre-build-script scripts/sync-public-assets.mjs] \
 *     [--skip-install] \
 *     [--dry-run]
 */

import { existsSync, readFileSync, renameSync, rmSync, writeFileSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import path from 'node:path';

const workerVersionPattern = /^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i;

function parseArgs(argv) {
  const args = {};
  for (let i = 0; i < argv.length; i += 1) {
    const key = argv[i];
    if (!key.startsWith('--')) continue;
    const name = key.slice(2);
    if (name === 'dry-run' || name === 'skip-install') {
      args[name] = true;
    } else {
      args[name] = argv[i + 1];
      i += 1;
    }
  }
  return args;
}

const args = parseArgs(process.argv.slice(2));
const required = ['app-dir', 'worker-name', 'api-base-url', 'site-url'];
for (const req of required) {
  if (!args[req]) {
    console.error(`::error::Argument requis manquant : --${req}`);
    process.exit(1);
  }
}

const repoRoot = path.resolve(import.meta.dirname, '..', '..');
const appDir = path.resolve(repoRoot, args['app-dir']);
const installDir = path.resolve(repoRoot, args['install-dir'] ?? args['app-dir']);
const workerName = args['worker-name'];
const apiBaseUrl = args['api-base-url'].replace(/\/+$/, '');
const siteUrl = args['site-url'].replace(/\/+$/, '');
const dashboardUrl = args['dashboard-url'] ? args['dashboard-url'].replace(/\/+$/, '') : '';
const portalUrl = args['portal-url'] ? args['portal-url'].replace(/\/+$/, '') : '';
const preBuildScript = args['pre-build-script'] || '';
const dryRun = Boolean(args['dry-run']);
const skipInstall = Boolean(args['skip-install']);

if (!existsSync(appDir)) {
  console.error(`::error::Répertoire d'application introuvable : ${appDir}`);
  process.exit(1);
}

const npmCmd = process.platform === 'win32' ? 'npm.cmd' : 'npm';
const npxCmd = process.platform === 'win32' ? 'npx.cmd' : 'npx';

function run(cmd, cmdArgs, cwd, envOverrides = {}) {
  console.log(`[cf-nextjs] (${path.relative(repoRoot, cwd) || '.'}) $ ${cmd} ${cmdArgs.join(' ')}`);
  const res = spawnSync(cmd, cmdArgs, {
    cwd,
    env: { ...process.env, ...envOverrides },
    stdio: 'pipe',
    encoding: 'utf8',
    shell: process.platform === 'win32',
  });
  if (res.stdout) process.stdout.write(res.stdout);
  if (res.stderr) process.stderr.write(res.stderr);
  return res;
}

const buildEnv = {
  NODE_ENV: 'production',
  NEXT_TELEMETRY_DISABLED: '1',
  API_PROXY_TARGET: apiBaseUrl,
  BACKEND_API_URL: apiBaseUrl,
  NEXT_PUBLIC_API_URL: apiBaseUrl,
  NEXT_PUBLIC_SITE_URL: siteUrl,
  ...(dashboardUrl ? { NEXT_PUBLIC_DASHBOARD_APP_URL: dashboardUrl } : {}),
  ...(portalUrl ? { NEXT_PUBLIC_PORTAL_APP_URL: portalUrl } : {}),
};

const openNextConfigPath = path.join(appDir, 'open-next.config.ts');
const wranglerConfigPath = path.join(appDir, 'wrangler.jsonc');
const nextConfigPath = path.join(appDir, 'next.config.ts');
const nextConfigBackupPath = path.join(appDir, 'next.config.orig.ts');

const createdFiles = [];
let backedUpNextConfig = false;

try {
  // 1. Dépendances de l'application + outillage Cloudflare éphémère (--no-save)
  if (!skipInstall) {
    let r = run(npmCmd, ['ci', '--include=dev', '--no-audit', '--no-fund'], installDir, buildEnv);
    if (r.status !== 0) process.exit(r.status ?? 1);

    r = run(
      npmCmd,
      ['install', '--no-save', '--include=dev', '--legacy-peer-deps', '--no-audit', '--no-fund', '@opennextjs/cloudflare@1.21.2', 'wrangler@4.160.1'],
      installDir,
      buildEnv,
    );
    if (r.status !== 0) process.exit(r.status ?? 1);
  }

  // 1bis. Correctif esbuild : Next 16.5.x inline les polices Google (next/font)
  // dans les chunks serveur CSS ; le bundle OpenNext échoue avec
  // « No loader is configured for ".woff2" files ». On ajoute les loaders de
  // polices à l'appel esbuild de @opennextjs/cloudflare (patch local node_modules).
  {
    const bundleServerPath = path.join(
      installDir,
      'node_modules',
      '@opennextjs',
      'cloudflare',
      'dist',
      'cli',
      'build',
      'bundle-server.js',
    );
    if (existsSync(bundleServerPath)) {
      const src = readFileSync(bundleServerPath, 'utf8');
      if (!src.includes('".woff2": "file"')) {
        const patched = src.replace(
          'platform: "node",',
          'loader: { ".woff2": "file", ".woff": "file", ".ttf": "file", ".otf": "file", ".eot": "file" },\n        platform: "node",',
        );
        if (patched !== src) {
          writeFileSync(bundleServerPath, patched, 'utf8');
          console.log('[cf-nextjs] patch esbuild loaders polices appliqué');
        }
      }
    }
  }

  // 2. Pré-build éventuel (ex: sync-public-assets.mjs pour les surfaces)
  if (preBuildScript) {
    const r = run('node', [preBuildScript], appDir, buildEnv);
    if (r.status !== 0) process.exit(r.status ?? 1);
  }

  // 3. Wrapper next.config.ts temporaire pour images.unoptimized = true sur Workers
  if (existsSync(nextConfigPath) && !existsSync(nextConfigBackupPath)) {
    renameSync(nextConfigPath, nextConfigBackupPath);
    backedUpNextConfig = true;
    const wrapper = [
      "import baseConfig from './next.config.orig';",
      'const cfConfig = {',
      '  ...baseConfig,',
      '  images: {',
      '    ...(baseConfig.images ?? {}),',
      '    unoptimized: true,',
      '  },',
      '};',
      'export default cfConfig;',
      '',
    ].join('\n');
    writeFileSync(nextConfigPath, wrapper, 'utf8');
  }

  // 4. open-next.config.ts & wrangler.jsonc temporaires si absents
  if (!existsSync(openNextConfigPath)) {
    writeFileSync(
      openNextConfigPath,
      'import { defineCloudflareConfig } from "@opennextjs/cloudflare";\nexport default defineCloudflareConfig();\n',
      'utf8',
    );
    createdFiles.push(openNextConfigPath);
  }

  if (!existsSync(wranglerConfigPath)) {
    const wranglerCfg = {
      $schema: 'node_modules/wrangler/config-schema.json',
      main: '.open-next/worker.js',
      name: workerName,
      compatibility_date: '2025-05-05',
      compatibility_flags: ['nodejs_compat'],
      assets: {
        directory: '.open-next/assets',
        binding: 'ASSETS',
      },
      vars: {
        NODE_ENV: 'production',
        API_PROXY_TARGET: apiBaseUrl,
        BACKEND_API_URL: apiBaseUrl,
        NEXT_PUBLIC_API_URL: apiBaseUrl,
        NEXT_PUBLIC_SITE_URL: siteUrl,
        ...(dashboardUrl ? { NEXT_PUBLIC_DASHBOARD_APP_URL: dashboardUrl } : {}),
        ...(portalUrl ? { NEXT_PUBLIC_PORTAL_APP_URL: portalUrl } : {}),
      },
    };
    writeFileSync(wranglerConfigPath, `${JSON.stringify(wranglerCfg, null, 2)}\n`, 'utf8');
    createdFiles.push(wranglerConfigPath);
  }

  // 5. Build OpenNext pour Cloudflare Workers
  const buildRes = run(npxCmd, ['opennextjs-cloudflare', 'build'], appDir, buildEnv);
  if (buildRes.status !== 0) {
    process.exit(buildRes.status ?? 1);
  }

  // 6. Déploiement (ou dry-run) via Wrangler
  const deployArgs = dryRun
    ? ['wrangler', 'deploy', '--dry-run', '--outdir', '.open-next/dry-run']
    : ['wrangler', 'deploy'];

  const deployRes = run(npxCmd, deployArgs, appDir, buildEnv);
  if (deployRes.status !== 0) {
    const combined = `${deployRes.stdout ?? ''}\n${deployRes.stderr ?? ''}`;
    if (combined.includes('10027') || combined.toLowerCase().includes('size limit')) {
      console.error(
        `::error::Le Worker '${workerName}' dépasse la limite de taille du plan Cloudflare Workers Free (3 MiB compressés). Passez le compte Cloudflare Fronts au plan Workers Paid (5 $/mois → 10 MiB) ou servez cette app via le profil Docker du VDS.`,
      );
    }
    process.exit(deployRes.status ?? 1);
  }

  if (!dryRun) {
    const output = `${deployRes.stdout ?? ''}\n${deployRes.stderr ?? ''}`;
    const versionId = output.match(/Current Version ID:\s*([0-9a-f-]{36})/i)?.[1];
    if (!versionId || !workerVersionPattern.test(versionId)) {
      console.error('::error::Wrangler did not return a valid Current Version ID; publication receipt refused.');
      throw new Error('Wrangler Current Version ID missing or invalid.');
    }
    if (process.env.GITHUB_OUTPUT) {
      writeFileSync(process.env.GITHUB_OUTPUT, `worker_version_id=${versionId}\n`, { flag: 'a' });
    }
  }

  // Extraire l'URL déployée si disponible
  const match = (deployRes.stdout ?? '').match(/https:\/\/[a-zA-Z0-9.-]+\.workers\.dev/);
  if (match && process.env.GITHUB_OUTPUT) {
    writeFileSync(process.env.GITHUB_OUTPUT, `worker_url=${match[0]}\n`, { flag: 'a' });
  }
  console.log(`[cf-nextjs] OK — ${workerName} ${dryRun ? '(dry-run)' : 'déployé'}.`);
} finally {
  if (backedUpNextConfig && existsSync(nextConfigBackupPath)) {
    rmSync(nextConfigPath, { force: true });
    renameSync(nextConfigBackupPath, nextConfigPath);
  }
  for (const file of createdFiles) {
    rmSync(file, { force: true });
  }
}
