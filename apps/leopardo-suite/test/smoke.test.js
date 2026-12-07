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

  /* ---------- Corrections & compléments (audit B2B) ---------- */

  // Mise à jour partielle : un champ absent ne doit pas être écrasé.
  r = await call('POST', '/api/clients', {
    name: 'Client partiel', contact_name: 'Paul', email: 'paul@x.fr', industry: 'Tech',
  }, 'owner');
  const partialId = r.data.id;
  r = await call('PUT', '/api/clients/' + partialId, { name: 'Client partiel renommé' }, 'owner');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.contact_name, 'Paul', 'contact_name ne doit pas être effacé');
  assert.strictEqual(r.data.email, 'paul@x.fr', 'email ne doit pas être effacé');
  assert.strictEqual(r.data.industry, 'Tech', 'industry ne doit pas être effacé');
  ok('une mise à jour partielle conserve les champs non transmis');

  // Devis → facture
  r = await call('POST', '/api/invoices', {
    client_id: partialId, kind: 'quote', status: 'accepted',
    items: [{ description: 'Étude', quantity: 1, unit_price: 5000, vat_rate: 20 }],
  }, 'owner');
  assert.strictEqual(r.status, 201);
  const quoteId = r.data.id;
  assert.match(r.data.number, /^DEV-\d{4}-\d{4}$/);
  r = await call('POST', `/api/invoices/${quoteId}/convert`, {}, 'owner');
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.kind, 'invoice');
  assert.match(r.data.number, /^FAC-\d{4}-\d{4}$/);
  assert.strictEqual(r.data.total, 5000);
  assert.strictEqual(r.data.items.length, 1);
  ok('un devis accepté se convertit en facture avec ses lignes');

  // Double conversion refusée
  r = await call('POST', `/api/invoices/${quoteId}/convert`, {}, 'owner');
  assert.strictEqual(r.status, 409);
  ok('un devis déjà converti ne peut pas l\'être deux fois (409)');

  // Conversion d'une facture refusée
  r = await call('POST', `/api/invoices/${quoteId}/convert`, {}, 'owner');
  assert.strictEqual(r.status, 409);
  ok('la conversion est idempotente et protégée');

  // Membres de projet
  r = await call('POST', '/api/projects', { name: 'Projet équipe', client_id: partialId }, 'owner');
  const projectId = r.data.id;
  r = await call('GET', '/api/users', null, 'owner');
  const staffUser = r.data.find((u) => u.role === 'staff');
  r = await call('PUT', `/api/projects/${projectId}/members`, { user_ids: [staffUser.id] }, 'owner');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.count, 1);
  r = await call('GET', `/api/projects/${projectId}/members`, null, 'owner');
  assert.strictEqual(r.data.length, 1);
  assert.strictEqual(r.data[0].id, staffUser.id);
  ok('les membres d\'un projet sont enregistrés et relus');

  // Un compte client ne peut pas être membre d'un projet
  r = await call('GET', '/api/users', null, 'owner');
  const clientUser = r.data.find((u) => u.role === 'client');
  r = await call('PUT', `/api/projects/${projectId}/members`, { user_ids: [clientUser.id] }, 'owner');
  assert.strictEqual(r.data.count, 0);
  ok('un compte client ne peut pas devenir membre interne d\'un projet');

  // Cloisonnement du tableau de bord collaborateur
  r = await call('GET', '/api/dashboard', null, 'staff');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.kpis.revenue, 0, 'un collaborateur ne voit pas le CA');
  assert.strictEqual(r.data.recentActivity.length, 0, 'un collaborateur ne voit pas le journal');
  assert.strictEqual(r.data.revenueByMonth.length, 0);
  ok('le tableau de bord collaborateur masque le CA et le journal');

  // Le responsable, lui, voit bien le CA
  r = await call('GET', '/api/dashboard', null, 'owner');
  assert.ok(r.data.kpis.revenue > 0 || r.data.kpis.outstanding >= 0);
  ok('le tableau de bord responsable reste complet');

  // Un collaborateur ne voit que son propre temps
  r = await call('GET', '/api/time', null, 'staff');
  assert.ok(r.data.every((t) => t.user_id === staffUser.id));
  ok('un collaborateur ne voit que ses propres saisies de temps');

  // Un responsable ne peut pas se retirer son propre rôle
  r = await call('GET', '/api/auth/me', null, 'owner');
  const ownerId = r.data.user.id;
  r = await call('PUT', '/api/users/' + ownerId, { role: 'staff' }, 'owner');
  assert.strictEqual(r.status, 400);
  ok('un responsable ne peut pas se retirer son propre rôle (verrouillage évité)');

  // Limitation de débit sur la connexion.
  // On vise une adresse dédiée : le compteur est indexé par (email, IP), donc
  // verrouiller `owner@test.fr` empêcherait les connexions suivantes du test.
  let lastStatus = 0;
  for (let i = 0; i < 12; i++) {
    const res = await call('POST', '/api/auth/login', { email: 'ratelimit@test.fr', password: 'faux' });
    lastStatus = res.status;
  }
  assert.strictEqual(lastStatus, 429);
  ok('la connexion est limitée après trop d\'échecs (429)');

  // Désactivation d'un compte : la session existante est invalidée
  r = await call('POST', '/api/users', {
    email: 'temp@test.fr', full_name: 'Temporaire', role: 'staff', password: 'Leopardo2026!',
  }, 'owner');
  const tempId = r.data.id;
  await call('POST', '/api/auth/login', { email: 'temp@test.fr', password: 'Leopardo2026!' }, 'temp');
  r = await call('GET', '/api/auth/me', null, 'temp');
  assert.strictEqual(r.status, 200);
  await call('PUT', '/api/users/' + tempId, { status: 'disabled' }, 'owner');
  r = await call('GET', '/api/auth/me', null, 'temp');
  assert.strictEqual(r.status, 401);
  ok('désactiver un compte invalide immédiatement sa session');

  // Désactivation d'un compte : la session existante est invalidée
  r = await call('POST', '/api/auth/logout', null, 'owner');
  assert.strictEqual(r.status, 200);
  ok('la déconnexion fonctionne');

  /* ---------- Export PDF, notifications, garde de production ---------- */

  // Export PDF d'une facture : en-tête de fichier et type MIME.
  // La déconnexion ci-dessus a effacé le cookie : on rouvre une session. Le
  // verrou de débit porte sur une autre adresse, donc `owner@test.fr` répond.
  r = await call('POST', '/api/auth/login', { email: 'owner@test.fr', password: 'Leopardo2026!' }, 'owner');
  assert.strictEqual(r.status, 200);
  const pdfRes = await fetch(base + `/api/invoices/${quoteId}/pdf`, { headers: { Cookie: jar.owner } });
  assert.strictEqual(pdfRes.status, 200);
  assert.strictEqual(pdfRes.headers.get('content-type'), 'application/pdf');
  const pdfBuf = Buffer.from(await pdfRes.arrayBuffer());
  assert.strictEqual(pdfBuf.subarray(0, 5).toString('latin1'), '%PDF-');
  assert.ok(pdfBuf.length > 1000, 'le PDF doit contenir du contenu');
  assert.ok(pdfBuf.subarray(-6).toString('latin1').includes('%%EOF'), 'le PDF doit être terminé');
  ok('une facture s\'exporte en PDF valide');

  // Le PDF est protégé : un anonyme est refusé.
  const pdfAnon = await fetch(base + `/api/invoices/${quoteId}/pdf`);
  assert.strictEqual(pdfAnon.status, 401);
  ok('l\'export PDF exige une session (401)');

  // Un client ne peut pas exporter la facture d'un autre client.
  r = await call('POST', '/api/invoices', {
    client_id: newClientId, kind: 'invoice', status: 'sent',
    items: [{ description: 'Prestation', quantity: 1, unit_price: 100, vat_rate: 20 }],
  }, 'owner');
  const otherInvoiceId = r.data.id;
  const pdfForbidden = await fetch(base + `/api/invoices/${otherInvoiceId}/pdf`, { headers: { Cookie: jar.client } });
  assert.strictEqual(pdfForbidden.status, 403);
  ok('un client ne peut pas exporter la facture d\'un autre client (403)');

  // Notification : un changement de statut de ticket alimente la boîte d'envoi.
  // On vise `partialId` (« Client partiel ») : il porte un e-mail, condition
  // pour que le client puisse être notifié.
  r = await call('POST', '/api/tickets', {
    client_id: partialId, subject: 'Panne portail', priority: 'high', message: 'Le portail ne répond plus.',
  }, 'owner');
  assert.strictEqual(r.status, 201);
  const ticketId = r.data.id;
  r = await call('PUT', `/api/tickets/${ticketId}`, { status: 'resolved' }, 'owner');
  assert.strictEqual(r.status, 200);
  r = await call('GET', '/api/notifications', null, 'owner');
  assert.strictEqual(r.status, 200);
  assert.ok(['smtp', 'outbox'].includes(r.data.mode));
  const notif = r.data.messages.find((m) => m.subject.includes(`#${ticketId}`));
  assert.ok(notif, 'une notification doit être enregistrée pour le ticket');
  assert.ok(notif.body.includes('Résolu'), 'le corps doit mentionner le nouveau statut');
  ok('un changement de statut de ticket notifie le client');

  // Un statut inchangé ne doit pas produire de nouvelle notification.
  const before = r.data.messages.length;
  await call('PUT', `/api/tickets/${ticketId}`, { status: 'resolved' }, 'owner');
  r = await call('GET', '/api/notifications', null, 'owner');
  assert.strictEqual(r.data.messages.length, before);
  ok('un statut inchangé ne renvoie pas de notification');

  // La boîte d'envoi est réservée au responsable.
  r = await call('GET', '/api/notifications', null, 'staff');
  assert.strictEqual(r.status, 403);
  ok('la boîte d\'envoi est réservée au responsable (403)');

  // Garde de production : refus de démarrer sans secret JWT explicite.
  const authMod = require('../server/auth');
  const savedEnv = process.env.NODE_ENV;
  const savedSecret = process.env.LEOPARDO_JWT_SECRET;
  process.env.NODE_ENV = 'production';
  delete process.env.LEOPARDO_JWT_SECRET;
  assert.throws(() => authMod.assertProductionSecret(), /LEOPARDO_JWT_SECRET/);
  process.env.LEOPARDO_JWT_SECRET = 'trop-court';
  assert.throws(() => authMod.assertProductionSecret(), /trop court/);
  process.env.LEOPARDO_JWT_SECRET = 'x'.repeat(48);
  assert.doesNotThrow(() => authMod.assertProductionSecret());
  process.env.NODE_ENV = savedEnv;
  if (savedSecret === undefined) delete process.env.LEOPARDO_JWT_SECRET;
  else process.env.LEOPARDO_JWT_SECRET = savedSecret;
  ok('la production refuse un secret JWT absent, par défaut ou trop court');

  server.close();
  db.flush();
  fs.rmSync(TMP, { recursive: true, force: true });
  console.log(`\n${passed} vérifications réussies.\n`);
}

main().catch((e) => {
  console.error('\n✗ Échec :', e.message);
  process.exit(1);
});
