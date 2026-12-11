import { cp, mkdir, stat } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const source = path.resolve(root, '..', 'public');
const id = 'hospitality';
for (const asset of [`surfaces/${id}`, `og/surfaces/${id}.png`]) { const from = path.join(source, asset); await stat(from); const to = path.join(root, 'public', asset); await mkdir(path.dirname(to), { recursive: true }); await cp(from, to, { recursive: true, force: true }); }
