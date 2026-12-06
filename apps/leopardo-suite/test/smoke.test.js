'use strict';
/**
 * Test de fumée — démarre l'application sur un port libre et vérifie
 * l'authentification, l'isolation des rôles et les écritures.
 * Usage : npm test
 */
const assert = require('assert');
const fs = require('fs');
const os = require('os');
const path = require('path');

const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'leopardo-test-'));
process.env.LEOPARDO_DATA_DIR = TMP;
process.env.PORT = '0';

const db = require('../server/db');
const { createApp } = require('../server/index');

let passed = 0;
function ok(name) { passed++; console.log(`  ✓ ${name}`); }

async function main() {
  // Base de test isolée + données de démonstration
  await db.init();
  const auth = require('../server/auth');
  const pw = auth.hashPassword('Leopardo2026!');
  db.run(`INSERT INTO tenants (name,slug,currency) VALUES ('Test','test','EUR')`);
  db.run(`INSERT INTO users (tenant_id,email,password_hash,full_name,role) VALUES (1,'owner@test.fr',?,'Owner','owner')`, [pw]);
  db.run(`INSERT INTO users (tenant_id,email,password_hash,full_name,role) VALUES (1,'staff@test.fr',?,'Staff','staff')`, [pw]);
  db.run(`INSERT INTO clients (tenant_id,name) VALUES (1,'Client A')`);
  db.run(`INSERT INTO clients (tenant_id,name) VALUES (1,'Client B')`);
  db.run(`INSERT INTO users (tenant_id,email,password_hash,full_name,role,client_id) VALUES (1,'client@test.fr',?,'Client','client',1)`, [pw]);
  db.flush();

  const app = await createApp();
  const server = app.listen(0);
  await new Promise((r) => server.once('listening', r));
  const base = `http://127.0.0.1:${server.address().port}`;

  const jar = {};
  async function call(method, url, body, who = 'anon') {
    const res = await fetch(base + url, {
      method,
      headers: { 'Content-Type': 'application/json', ...(jar[who] ? { Cookie: jar[who] } : {}) },
      body: body ? JSON.stringify(body) : undefined,
    });
    const setCookie = res.headers.get('set-cookie');
    if (setCookie) jar[who] = setCookie.split(';')[0];
    const text = await res.text();
    let data = null;
    try { data = JSON.parse(text); } catch { data = text; }
    return { status: res.status, data };
  }

  // Santé
  let r = await call('GET', '/healthz');
  assert.strictEqual(r.status, 200);
  ok('le serveur répond sur /healthz');

  // Non authentifié
  r = await call('GET', '/api/dashboard');
  assert.strictEqual(r.status, 401);
  ok('les routes protégées refusent les anonymes (401)');

  // Mauvais mot de passe
  r = await call('POST', '/api/auth/login', { email: 'owner@test.fr', password: 'nope' });
  assert.strictEqual(r.status, 401);
  ok('un mot de passe incorrect est rejeté (401)');

  // Connexion responsable
  r = await call('POST', '/api/auth/login', { email: 'owner@test.fr', password: 'Leopardo2026!' }, 'owner');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.user.role, 'owner');
  ok('le responsable se connecte');

  // Création d'un client
  r = await call('POST', '/api/clients', { name: 'Nouveau client' }, 'owner');
  assert.strictEqual(r.status, 201);
  const newClientId = r.data.id;
  ok('le responsable crée un client');

  // Création d'une facture avec calcul des totaux
  r = await call('POST', '/api/invoices', {
    client_id: newClientId, kind: 'invoice', status: 'sent',
    items: [{ description: 'Prestation', quantity: 2, unit_price: 1000, vat_rate: 20 }],
  }, 'owner');
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.total, 2000);
  assert.strictEqual(r.data.totalWithVat, 2400);
  assert.match(r.data.number, /^FAC-\d{4}-\d{4}$/);
  ok('la facture est créée avec totaux et numérotation corrects');

  // Connexion client
  r = await call('POST', '/api/auth/login', { email: 'client@test.fr', password: 'Leopardo2026!' }, 'client');
  assert.strictEqual(r.status, 200);
  ok('le client se connecte');

  // Isolation : le client ne voit que son propre compte
  r = await call('GET', '/api/clients', null, 'client');
  assert.strictEqual(r.data.length, 1);
  assert.strictEqual(r.data[0].name, 'Client A');
  ok('le client ne voit que son propre compte (isolation)');

  // Le client ne peut pas créer de client
  r = await call('POST', '/api/clients', { name: 'Intrusion' }, 'client');
  assert.strictEqual(r.status, 403);
  ok('le client ne peut pas créer de client (403)');

  // Le collaborateur ne peut pas gérer les utilisateurs
  await call('POST', '/api/auth/login', { email: 'staff@test.fr', password: 'Leopardo2026!' }, 'staff');
  r = await call('POST', '/api/users', { email: 'x@test.fr', full_name: 'X' }, 'staff');
  assert.strictEqual(r.status, 403);
  ok('le collaborateur ne peut pas créer d\'utilisateur (403)');

  // Le collaborateur peut saisir du temps
  r = await call('POST', '/api/time', { hours: 3.5, entry_date: '2026-01-05' }, 'staff');
  assert.strictEqual(r.status, 201);
  ok('le collaborateur saisit du temps');

  // Validation : heures invalides
  r = await call('POST', '/api/time', { hours: 0 }, 'staff');
  assert.strictEqual(r.status, 400);
  ok('les heures invalides sont rejetées (400)');

  // Déconnexion
  r = await call('POST', '/api/auth/logout', null, 'owner');
  assert.strictEqual(r.status, 200);
  ok('la déconnexion fonctionne');

  server.close();
  db.flush();
  fs.rmSync(TMP, { recursive: true, force: true });
  console.log(`\n${passed} vérifications réussies.\n`);
}

main().catch((e) => {
  console.error('\n✗ Échec :', e.message);
  process.exit(1);
});
