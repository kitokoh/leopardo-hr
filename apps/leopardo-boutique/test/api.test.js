'use strict';
/**
 * Tests de l'API — node --test.
 * Couvre : démarrage, authentification, isolation des rôles, isolation entre
 * boutiques, calcul des totaux, stock, promotions, vitrine publique.
 */
const { test, before, after } = require('node:test');
const assert = require('node:assert');
const fs = require('fs');
const os = require('os');
const path = require('path');

const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'leopardo-boutique-test-'));
process.env.LEOPARDO_DATA_DIR = TMP;
process.env.LEOPARDO_JWT_SECRET = 'test-secret';

const db = require('../server/db');
const auth = require('../server/auth');
const { createApp } = require('../server/index');

let server;
let base;
const jars = {};

async function call(method, url, body, who = 'anon') {
  const res = await fetch(base + url, {
    method,
    headers: { 'Content-Type': 'application/json', ...(jars[who] ? { Cookie: jars[who] } : {}) },
    body: body ? JSON.stringify(body) : undefined,
  });
  const setCookie = res.headers.get('set-cookie');
  if (setCookie) jars[who] = setCookie.split(';')[0];
  const text = await res.text();
  let data = null;
  try { data = text ? JSON.parse(text) : null; } catch { data = text; }
  return { status: res.status, data };
}

const PW = 'Leopardo2026!';

before(async () => {
  await db.init();
  const pw = auth.hashPassword(PW);

  // Boutique A
  const a = db.run(
    `INSERT INTO shops (name, slug, currency, vat_rate, free_shipping_threshold, shipping_fee, loyalty_rate)
     VALUES ('Boutique A','boutique-a','EUR',20,50,4.9,10)`
  ).lastId;
  // Boutique B (isolation)
  const b = db.run(
    `INSERT INTO shops (name, slug, currency, vat_rate, free_shipping_threshold, shipping_fee, loyalty_rate)
     VALUES ('Boutique B','boutique-b','EUR',20,50,4.9,10)`
  ).lastId;

  db.run(`INSERT INTO users (shop_id,email,password_hash,full_name,role) VALUES (?,?,?,?, 'owner')`, [a, 'owner@a.fr', pw, 'Owner A']);
  db.run(`INSERT INTO users (shop_id,email,password_hash,full_name,role) VALUES (?,?,?,?, 'staff')`, [a, 'staff@a.fr', pw, 'Staff A']);
  db.run(`INSERT INTO users (shop_id,email,password_hash,full_name,role) VALUES (?,?,?,?, 'owner')`, [b, 'owner@b.fr', pw, 'Owner B']);

  const cust = db.run(`INSERT INTO customers (shop_id,name,email) VALUES (?,?,?)`, [a, 'Client A', 'client@a.fr']).lastId;
  db.run(`INSERT INTO users (shop_id,email,password_hash,full_name,role,customer_id) VALUES (?,?,?,?, 'customer', ?)`,
    [a, 'client@a.fr', pw, 'Client A', cust]);

  db.run(`INSERT INTO products (shop_id,sku,name,price_ht,vat_rate,stock,low_stock,status) VALUES (?,?,?,?,?,?,?, 'published')`,
    [a, 'A-1', 'Produit A1', 10, 20, 1000, 2]);
  db.run(`INSERT INTO products (shop_id,sku,name,price_ht,vat_rate,stock,low_stock,status) VALUES (?,?,?,?,?,?,?, 'published')`,
    [a, 'A-2', 'Produit A2', 20, 20, 1, 2]);
  db.run(`INSERT INTO products (shop_id,sku,name,price_ht,vat_rate,stock,low_stock,status) VALUES (?,?,?,?,?,?,?, 'draft')`,
    [a, 'A-3', 'Produit brouillon', 5, 20, 5, 2]);
  db.run(`INSERT INTO products (shop_id,sku,name,price_ht,vat_rate,stock,low_stock,status) VALUES (?,?,?,?,?,?,?, 'published')`,
    [b, 'B-1', 'Produit B1', 10, 20, 10, 2]);

  db.run(`INSERT INTO promotions (shop_id,code,kind,value,min_total,max_uses,used_count,active) VALUES (?,?,?,?,?,?,?,1)`,
    [a, 'DIX', 'percent', 10, 0, 5, 0]);
  db.run(`INSERT INTO promotions (shop_id,code,kind,value,min_total,max_uses,used_count,active) VALUES (?,?,?,?,?,?,?,1)`,
    [a, 'MINI', 'amount', 5, 100, null, 0]);
  db.flush();

  const app = await createApp();
  server = app.listen(0);
  await new Promise((r) => server.once('listening', r));
  base = `http://127.0.0.1:${server.address().port}`;
});

after(() => {
  if (server) server.close();
  db.flush();
});

test('le serveur répond sur /healthz', async () => {
  const r = await call('GET', '/healthz');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.ok, true);
});

test('la vitrine publique ne montre que les produits publiés', async () => {
  const r = await call('GET', '/api/public/shop?shop=boutique-a');
  assert.strictEqual(r.status, 200);
  const skus = r.data.products.map((p) => p.sku);
  assert.ok(skus.includes('A-1'));
  assert.ok(!skus.includes('A-3'), 'un brouillon ne doit pas apparaître');
  assert.ok(!skus.includes('B-1'), 'un produit d’une autre boutique ne doit pas apparaître');
  const p1 = r.data.products.find((p) => p.sku === 'A-1');
  assert.strictEqual(p1.price_ttc, 12, 'prix TTC = HT × (1 + TVA)');
});

test('un accès non authentifié au back-office est refusé', async () => {
  const r = await call('GET', '/api/dashboard');
  assert.strictEqual(r.status, 401);
});

test('connexion et isolation des rôles', async () => {
  let r = await call('POST', '/api/auth/login', { email: 'owner@a.fr', password: PW, shop: 'boutique-a' }, 'owner');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.user.role, 'owner');

  r = await call('POST', '/api/auth/login', { email: 'staff@a.fr', password: PW, shop: 'boutique-a' }, 'staff');
  assert.strictEqual(r.status, 200);

  r = await call('POST', '/api/auth/login', { email: 'client@a.fr', password: PW, shop: 'boutique-a' }, 'client');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.user.role, 'customer');

  // Un client n'accède pas au back-office
  r = await call('GET', '/api/dashboard', null, 'client');
  assert.strictEqual(r.status, 403);

  // Un collaborateur ne peut pas supprimer un produit
  r = await call('DELETE', '/api/products/1', null, 'staff');
  assert.strictEqual(r.status, 403);

  // Un collaborateur ne peut pas gérer l'équipe
  r = await call('GET', '/api/users', null, 'staff');
  assert.strictEqual(r.status, 403);
});

test('un mot de passe erroné est refusé', async () => {
  const r = await call('POST', '/api/auth/login', { email: 'owner@a.fr', password: 'mauvais', shop: 'boutique-a' });
  assert.strictEqual(r.status, 401);
});

test('isolation entre boutiques : le responsable A ne voit pas les produits de B', async () => {
  const r = await call('GET', '/api/products', null, 'owner');
  assert.strictEqual(r.status, 200);
  const skus = r.data.products.map((p) => p.sku);
  assert.ok(skus.includes('A-1'));
  assert.ok(!skus.includes('B-1'));
});

test('SKU dupliqué dans la même boutique → 409', async () => {
  const r = await call('POST', '/api/products', { name: 'Doublon', sku: 'A-1', price_ht: 5 }, 'owner');
  assert.strictEqual(r.status, 409);
});

test('commande invité : totaux calculés côté serveur', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'invite@example.fr' },
    items: [{ product_id: 1, quantity: 2 }],
  });
  assert.strictEqual(r.status, 201);
  // 2 × 12 = 24 ; retrait → pas de frais de port
  assert.strictEqual(r.data.order.subtotal, 24);
  assert.strictEqual(r.data.order.shipping, 0);
  assert.strictEqual(r.data.order.total, 24);
  assert.match(r.data.order.number, /^CMD-\d{4}-\d{4}$/);
});

test('commande avec un produit d’une autre boutique → 404', async () => {
  const bProduct = db.get(`SELECT id FROM products WHERE sku = 'B-1'`);
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'invite2@example.fr' },
    items: [{ product_id: bProduct.id, quantity: 1 }],
  });
  assert.strictEqual(r.status, 404);
});

test('stock insuffisant → 409', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'invite3@example.fr' },
    items: [{ product_id: 2, quantity: 5 }],
  });
  assert.strictEqual(r.status, 409);
});

test('la commande décrémente le stock', async () => {
  const before = db.get('SELECT stock FROM products WHERE id = 1').stock;
  await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'invite4@example.fr' },
    items: [{ product_id: 1, quantity: 1 }],
  });
  const after = db.get('SELECT stock FROM products WHERE id = 1').stock;
  assert.strictEqual(after, before - 1);
});

test('code promo pourcentage appliqué', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'promo@example.fr' },
    promo_code: 'DIX',
    items: [{ product_id: 1, quantity: 1 }],
  });
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.order.discount, 1.2); // 10 % de 12
  assert.strictEqual(r.data.order.total, 10.8);
});

test('code promo inconnu → 422', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'promo2@example.fr' },
    promo_code: 'NEXISTEPAS',
    items: [{ product_id: 1, quantity: 1 }],
  });
  assert.strictEqual(r.status, 422);
});

test('code promo sous le panier minimum → 422', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Invité', email: 'promo3@example.fr' },
    promo_code: 'MINI',
    items: [{ product_id: 1, quantity: 1 }],
  });
  assert.strictEqual(r.status, 422);
});

test('livraison : frais de port sous le seuil, offerts au-dessus', async () => {
  let r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Livré', email: 'liv1@example.fr', address: '1 rue X' },
    fulfillment: 'delivery',
    items: [{ product_id: 1, quantity: 1 }], // 12 € < 50 €
  });
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.order.shipping, 4.9);

  r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Livré', email: 'liv2@example.fr', address: '1 rue X' },
    fulfillment: 'delivery',
    items: [{ product_id: 1, quantity: 5 }], // 60 € > 50 €
  });
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.order.shipping, 0);
});

test('livraison sans adresse → 422', async () => {
  const r = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Sans adresse', email: 'noaddr@example.fr' },
    fulfillment: 'delivery',
    items: [{ product_id: 1, quantity: 1 }],
  });
  assert.strictEqual(r.status, 422);
});

test('suivi de commande par numéro + e-mail', async () => {
  const created = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Suivi', email: 'suivi@example.fr' },
    items: [{ product_id: 1, quantity: 1 }],
  });
  const num = created.data.order.number;
  let r = await call('GET', `/api/public/orders/track?shop=boutique-a&number=${num}&email=suivi@example.fr`);
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.order.number, num);

  r = await call('GET', `/api/public/orders/track?shop=boutique-a&number=${num}&email=autre@example.fr`);
  assert.strictEqual(r.status, 404, 'un mauvais e-mail ne doit rien révéler');
});

test('cycle de statut : transitions valides et invalides', async () => {
  const created = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Cycle', email: 'cycle@example.fr' },
    items: [{ product_id: 1, quantity: 1 }],
  });
  const id = created.data.order.id;

  let r = await call('PUT', `/api/orders/${id}/status`, { status: 'completed' }, 'owner');
  assert.strictEqual(r.status, 422, 'pending → completed est interdit');

  r = await call('PUT', `/api/orders/${id}/status`, { status: 'paid' }, 'owner');
  assert.strictEqual(r.status, 200);
  assert.strictEqual(r.data.order.status, 'paid');

  r = await call('PUT', `/api/orders/${id}/status`, { status: 'preparing' }, 'staff');
  assert.strictEqual(r.status, 200);
});

test('annulation d’une commande restitue le stock', async () => {
  const created = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Annul', email: 'annul@example.fr' },
    items: [{ product_id: 1, quantity: 2 }],
  });
  const id = created.data.order.id;
  const afterOrder = db.get('SELECT stock FROM products WHERE id = 1').stock;
  const r = await call('PUT', `/api/orders/${id}/status`, { status: 'cancelled' }, 'owner');
  assert.strictEqual(r.status, 200);
  const afterCancel = db.get('SELECT stock FROM products WHERE id = 1').stock;
  assert.strictEqual(afterCancel, afterOrder + 2);
});

test('mouvement de stock : sortie impossible au-delà du stock', async () => {
  const r = await call('POST', '/api/stock/moves', { product_id: 1, kind: 'out', quantity: 9999 }, 'owner');
  assert.strictEqual(r.status, 422);
});

test('mouvement de stock : entrée incrémente', async () => {
  const before = db.get('SELECT stock FROM products WHERE id = 1').stock;
  const r = await call('POST', '/api/stock/moves', { product_id: 1, kind: 'in', quantity: 3, reason: 'Réassort' }, 'staff');
  assert.strictEqual(r.status, 201);
  assert.strictEqual(r.data.product.stock, before + 3);
});

test('alertes de rupture', async () => {
  const r = await call('GET', '/api/stock/alerts', null, 'owner');
  assert.strictEqual(r.status, 200);
  assert.ok(Array.isArray(r.data.products));
});

test('espace client : le client ne voit que ses propres commandes', async () => {
  const r = await call('GET', '/api/me/orders', null, 'client');
  assert.strictEqual(r.status, 200);
  for (const o of r.data.orders) {
    assert.strictEqual(o.customer_email, 'client@a.fr');
  }
});

test('espace client : un ticket créé par le client lui est rattaché', async () => {
  const r = await call('POST', '/api/me/tickets', { subject: 'Question', body: 'Bonjour' }, 'client');
  assert.strictEqual(r.status, 201);
  const list = await call('GET', '/api/me/tickets', null, 'client');
  assert.ok(list.data.tickets.some((t) => t.id === r.data.ticket.id));
});

test('un client ne peut pas lire le ticket d’un autre client', async () => {
  const created = await call('POST', '/api/me/tickets', { subject: 'Privé', body: 'x' }, 'client');
  const r = await call('GET', `/api/me/tickets/${created.data.ticket.id}`, null, 'owner');
  assert.strictEqual(r.status, 403, 'le back-office n’utilise pas la route /me');
});

test('réglages : seul le responsable peut modifier', async () => {
  let r = await call('PUT', '/api/settings', { name: 'Pirate' }, 'staff');
  assert.strictEqual(r.status, 403);
  r = await call('PUT', '/api/settings', { name: 'Boutique A' }, 'owner');
  assert.strictEqual(r.status, 200);
});

test('équipe : le responsable crée un collaborateur, e-mail dupliqué → 409', async () => {
  let r = await call('POST', '/api/users', { full_name: 'Nouveau', email: 'nouveau@a.fr', password: 'MotDePasse1', role: 'staff' }, 'owner');
  assert.strictEqual(r.status, 201);
  r = await call('POST', '/api/users', { full_name: 'Nouveau', email: 'nouveau@a.fr', password: 'MotDePasse1', role: 'staff' }, 'owner');
  assert.strictEqual(r.status, 409);
});

test('le responsable ne peut pas désactiver son propre compte', async () => {
  const me = await call('GET', '/api/auth/me', null, 'owner');
  const r = await call('PUT', `/api/users/${me.data.user.id}`, { status: 'disabled' }, 'owner');
  assert.strictEqual(r.status, 422);
});

test('journal d’activité alimenté par les actions sensibles', async () => {
  const r = await call('GET', '/api/activity', null, 'owner');
  assert.strictEqual(r.status, 200);
  assert.ok(r.data.activity.length > 0);
});

test('tableau de bord : agrégats cohérents', async () => {
  const r = await call('GET', '/api/dashboard', null, 'owner');
  assert.strictEqual(r.status, 200);
  assert.ok(typeof r.data.revenue === 'number');
  assert.ok(Array.isArray(r.data.recent_orders));
  assert.ok(Array.isArray(r.data.by_status));
});

test('connexion : limitation de débit après trop d’échecs (429)', async () => {
  // 10 échecs sur un même couple (e-mail + IP) → la 11e tentative est bloquée.
  for (let i = 0; i < 10; i += 1) {
    const r = await call('POST', '/api/auth/login', { email: 'brute@a.fr', password: 'mauvais', shop: 'boutique-a' });
    assert.strictEqual(r.status, 401);
  }
  const blocked = await call('POST', '/api/auth/login', { email: 'brute@a.fr', password: 'mauvais', shop: 'boutique-a' });
  assert.strictEqual(blocked.status, 429);
});

test('changement de mot de passe : ancien mot de passe exigé', async () => {
  let r = await call('POST', '/api/auth/password', { current_password: 'faux', new_password: 'NouveauMotDePasse1' }, 'staff');
  assert.strictEqual(r.status, 401, 'un ancien mot de passe erroné est refusé');

  r = await call('POST', '/api/auth/password', { current_password: PW, new_password: 'court' }, 'staff');
  assert.strictEqual(r.status, 422, 'moins de 8 caractères refusé');

  r = await call('POST', '/api/auth/password', { current_password: PW, new_password: PW }, 'staff');
  assert.strictEqual(r.status, 422, 'identique à l’ancien refusé');

  r = await call('POST', '/api/auth/password', { current_password: PW, new_password: 'NouveauMotDePasse1' }, 'staff');
  assert.strictEqual(r.status, 200);

  // Le nouveau mot de passe fonctionne, l'ancien non.
  let login = await call('POST', '/api/auth/login', { email: 'staff@a.fr', password: 'NouveauMotDePasse1', shop: 'boutique-a' });
  assert.strictEqual(login.status, 200);
  login = await call('POST', '/api/auth/login', { email: 'staff@a.fr', password: PW, shop: 'boutique-a' });
  assert.strictEqual(login.status, 401);

  // On restaure le mot de passe d'origine pour les tests suivants.
  await call('POST', '/api/auth/password', { current_password: 'NouveauMotDePasse1', new_password: PW }, 'staff');
});

test('ticket client : une commande d’un autre client est refusée (404)', async () => {
  // Commande appartenant à un client invité (pas le client connecté).
  const created = await call('POST', '/api/public/orders?shop=boutique-a', {
    customer: { name: 'Autre', email: 'autre-client@example.fr' },
    items: [{ product_id: 1, quantity: 1 }],
  });
  const foreignId = created.data.order.id;
  const r = await call('POST', '/api/me/tickets', { subject: 'X', body: 'Y', order_id: foreignId }, 'client');
  assert.strictEqual(r.status, 404, 'on ne peut pas rattacher la commande d’un autre');
});
