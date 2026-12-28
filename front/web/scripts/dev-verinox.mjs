import { spawn } from 'node:child_process';
import { existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const webRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const nextCli = resolve(webRoot, 'node_modules/next/dist/bin/next');
const apiUrl = process.env.VERINOX_API_URL?.trim() || 'http://localhost:8000/api/v1';
const publicUrl = process.env.VERINOX_PUBLIC_URL || 'http://localhost:3020';
const consoleUrl = process.env.VERINOX_CONSOLE_ORIGIN || process.env.VERINOX_CONSOLE_URL || 'http://localhost:3021';

if (process.env.VERINOX_CONSOLE_URL && new URL(process.env.VERINOX_CONSOLE_URL).origin !== new URL(consoleUrl).origin) {
  throw new Error('VERINOX_CONSOLE_URL et VERINOX_CONSOLE_ORIGIN doivent viser la même console.');
}

const surfaces = [
  {
    name: 'public',
    directory: 'verinox-app',
    port: 3020,
    env: {
      VERINOX_PUBLIC_URL: publicUrl,
      VERINOX_PUBLIC_ORIGIN: process.env.VERINOX_PUBLIC_ORIGIN || publicUrl,
      VERINOX_CONSOLE_URL: consoleUrl,
      VERINOX_API_URL: apiUrl,
      VERINOX_CONTACT_FORM_ENABLED: process.env.VERINOX_CONTACT_FORM_ENABLED || 'false',
    },
  },
  {
    name: 'client',
    directory: 'verinox-console-app',
    port: 3021,
    env: {
      VERINOX_API_URL: apiUrl,
      VERINOX_CONSOLE_ORIGIN: consoleUrl,
      VERINOX_PUBLIC_URL: publicUrl,
      VERINOX_EMAIL_CHANGE_ENABLED: process.env.VERINOX_EMAIL_CHANGE_ENABLED || 'false',
      VERINOX_ACCOUNT_INVITATIONS_ENABLED: process.env.VERINOX_ACCOUNT_INVITATIONS_ENABLED || 'false',
    },
  },
  {
    name: 'opérateur',
    directory: 'verinox-admin-app',
    port: 3022,
    env: {
      VERINOX_API_URL: apiUrl,
      VERINOX_ADMIN_ORIGIN: process.env.VERINOX_ADMIN_ORIGIN || 'http://localhost:3022',
      VERINOX_PUBLIC_URL: publicUrl,
    },
  },
];

if (!existsSync(nextCli)) {
  console.error('Next.js est absent. Depuis front/web, lancez d’abord « npm ci ».');
  process.exit(1);
}

for (const surface of surfaces) {
  if (!existsSync(resolve(webRoot, surface.directory, 'package.json'))) {
    console.error(`Workspace Verinox introuvable : ${surface.directory}`);
    process.exit(1);
  }
}

console.log('Surfaces Verinox locales :');
console.log('  Vitrine    http://localhost:3020');
console.log('  Client     http://localhost:3021');
console.log('  Opérateur  http://localhost:3022');
console.log(`  API        ${apiUrl}`);
console.log('Le contact, les invitations et le changement d’e-mail restent fermés par défaut. Ctrl+C arrête les trois serveurs.');

const children = new Map();
let stopping = false;
let finalExitCode = 0;
let forceStopTimer;

function stopAll(exitCode) {
  if (stopping) return;
  stopping = true;
  finalExitCode = exitCode;

  for (const child of children.keys()) {
    if (child.exitCode === null) child.kill('SIGTERM');
  }

  forceStopTimer = setTimeout(() => {
    for (const child of children.keys()) {
      if (child.exitCode === null) child.kill('SIGKILL');
    }
  }, 5000);
  forceStopTimer.unref();
}

process.on('SIGINT', () => stopAll(130));
process.on('SIGTERM', () => stopAll(143));

for (const surface of surfaces) {
  if (stopping) break;

  const child = spawn(process.execPath, [nextCli, 'dev', '--webpack', '-H', '127.0.0.1', '-p', String(surface.port)], {
    cwd: resolve(webRoot, surface.directory),
    env: { ...process.env, ...surface.env },
    stdio: ['ignore', 'pipe', 'pipe'],
    windowsHide: true,
  });
  children.set(child, surface.name);

  child.stdout.on('data', (chunk) => process.stdout.write(`[${surface.name}] ${chunk}`));
  child.stderr.on('data', (chunk) => process.stderr.write(`[${surface.name}] ${chunk}`));
  child.once('error', (error) => {
    console.error(`[${surface.name}] Démarrage impossible : ${error.message}`);
    stopAll(1);
  });
  child.once('close', (code, signal) => {
    children.delete(child);
    if (!stopping) {
      console.error(`[${surface.name}] Serveur arrêté (${signal || `code ${code ?? 1}`}); arrêt des autres surfaces.`);
      stopAll(code === 0 ? 0 : (code ?? 1));
    }
    if (stopping && children.size === 0) {
      clearTimeout(forceStopTimer);
      process.exitCode = finalExitCode;
    }
  });
}
