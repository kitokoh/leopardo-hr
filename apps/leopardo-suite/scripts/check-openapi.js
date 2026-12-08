'use strict';
/**
 * Vérifie que `openapi.json` décrit EXACTEMENT les routes implémentées.
 *
 * Une documentation d'API qui dérive du code est pire qu'aucune documentation :
 * un intégrateur code contre une route qui n'existe pas. Ce script compare les
 * deux sources et échoue au moindre écart, dans les deux sens.
 *
 * Usage : node scripts/check-openapi.js
 */
const fs = require('fs');
const path = require('path');

const ROOT = path.join(__dirname, '..');
const spec = JSON.parse(fs.readFileSync(path.join(ROOT, 'openapi.json'), 'utf8'));
const apiSource = fs.readFileSync(path.join(ROOT, 'server', 'api.js'), 'utf8');
const indexSource = fs.readFileSync(path.join(ROOT, 'server', 'index.js'), 'utf8');

/* --- Routes déclarées dans le code --- */
// Express écrit `:id`, OpenAPI écrit `{id}` : on normalise avant de comparer.
const normalize = (route) => route.replace(/:([A-Za-z0-9_]+)/g, '{$1}');

const implemented = new Set();
const routeRe = /router\.(get|post|put|patch|delete)\(\s*'([^']+)'/g;
let m;
while ((m = routeRe.exec(apiSource))) {
  implemented.add(normalize(`${m[1].toUpperCase()} /api${m[2]}`));
}
// Routes déclarées directement sur l'application (hors routeur /api).
const appRouteRe = /app\.(get|post|put|patch|delete)\(\s*'([^']+)'/g;
while ((m = appRouteRe.exec(indexSource))) {
  implemented.add(normalize(`${m[1].toUpperCase()} ${m[2]}`));
}

/* --- Routes documentées --- */
const documented = new Set();
for (const [p, methods] of Object.entries(spec.paths)) {
  for (const method of Object.keys(methods)) {
    if (['get', 'post', 'put', 'patch', 'delete'].includes(method)) {
      documented.add(`${method.toUpperCase()} ${p}`);
    }
  }
}

const missingDocs = [...implemented].filter((r) => !documented.has(r)).sort();
const phantomDocs = [...documented].filter((r) => !implemented.has(r)).sort();

let failed = false;

if (missingDocs.length) {
  failed = true;
  console.error(`\n✗ ${missingDocs.length} route(s) implémentée(s) mais absente(s) de openapi.json :`);
  for (const r of missingDocs) console.error(`    ${r}`);
}

if (phantomDocs.length) {
  failed = true;
  console.error(`\n✗ ${phantomDocs.length} route(s) documentée(s) mais inexistante(s) dans le code :`);
  for (const r of phantomDocs) console.error(`    ${r}`);
}

/* --- Cohérence des références internes --- */
const refs = new Set();
const collectRefs = (node) => {
  if (!node || typeof node !== 'object') return;
  if (typeof node.$ref === 'string') refs.add(node.$ref);
  for (const v of Object.values(node)) collectRefs(v);
};
collectRefs(spec);

const brokenRefs = [];
for (const ref of refs) {
  if (!ref.startsWith('#/')) continue;
  const parts = ref.slice(2).split('/');
  let node = spec;
  for (const part of parts) {
    node = node && node[part];
    if (node === undefined) break;
  }
  if (node === undefined) brokenRefs.push(ref);
}
if (brokenRefs.length) {
  failed = true;
  console.error(`\n✗ ${brokenRefs.length} référence(s) $ref cassée(s) :`);
  for (const r of brokenRefs) console.error(`    ${r}`);
}

if (failed) {
  console.error('\nLa documentation OpenAPI ne correspond pas au code.\n');
  process.exit(1);
}

console.log(`  ✓ openapi.json couvre les ${implemented.size} routes implémentées`);
console.log(`  ✓ ${refs.size} références internes résolues`);
console.log(`\nDocumentation OpenAPI cohérente.\n`);
