import { cp, mkdir, stat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const scriptDir = path.dirname(fileURLToPath(import.meta.url));
const appRoot = path.resolve(scriptDir, '..');
const sharedPublicRoot = path.resolve(appRoot, '..', 'public');
const appPublicRoot = path.join(appRoot, 'public');

const assets = [
  ['surfaces/restaurant', 'surfaces/restaurant'],
  ['og/surfaces/restaurant.png', 'og/surfaces/restaurant.png'],
];

for (const [sourceRelative, destinationRelative] of assets) {
  const source = path.join(sharedPublicRoot, sourceRelative);
  const destination = path.join(appPublicRoot, destinationRelative);

  try {
    await stat(source);
  } catch {
    throw new Error(`Asset Restaurant partagé introuvable : ${sourceRelative}`);
  }

  await mkdir(path.dirname(destination), { recursive: true });
  await cp(source, destination, { recursive: true, force: true });
}

process.stdout.write('Assets Restaurant synchronisés depuis front/web/public.\n');
