'use strict';
/**
 * API REST de Leopardo Boutique.
 *
 * Trois surfaces :
 *  - /public/*  : vitrine, catalogue, commande invité, suivi — sans session.
 *  - /me/*      : espace client consommateur (rôle `customer`).
 *  - le reste   : back-office (rôles `owner` et `staff`).
 *
 * Toute lecture/écriture du back-office est filtrée par `shop_id` : une
 * ressource d'une autre boutique est indistinguable d'une ressource absente.
 */
const express = require('express');
const db = require('./db');
const auth = require('./auth');

const router = express.Router();

const round2 = (n) => Math.round((Number(n) + Number.EPSILON) * 100) / 100;
const nowIso = () => new Date().toISOString().slice(0, 19).replace('T', ' ');

function logActivity(shopId, user, action, detail) {
  db.run(
    `INSERT INTO activity (shop_id, user_id, actor, action, detail) VALUES (?,?,?,?,?)`,
    [shopId, user ? user.id : null, user ? user.full_name : 'système', action, detail || null]
  );
}

function badRequest(res, message) {
  return res.status(422).json({ error: message });
}

/* ------------------------------------------------------------------ */
/* Authentification                                                    */
/* ------------------------------------------------------------------ */

/*
 * Limitation de débit sur la connexion : sans elle, un attaquant peut essayer
 * des milliers de mots de passe. Compteur en mémoire par (e-mail + IP),
 * fenêtre glissante de 15 min, 10 échecs maximum. Volontairement simple : le
 * processus est unique et l'objectif est de casser le bourrage d'identifiants.
 */
const LOGIN_WINDOW_MS = 15 * 60 * 1000;
const LOGIN_MAX_FAILURES = 10;
const loginFailures = new Map();

function loginKey(req, email) {
  return `${String(email || '').toLowerCase()}|${req.ip || ''}`;
}

function tooManyFailures(key) {
  const entry = loginFailures.get(key);
  if (!entry) return false;
  if (Date.now() - entry.first > LOGIN_WINDOW_MS) {
    loginFailures.delete(key);
    return false;
  }
  return entry.count >= LOGIN_MAX_FAILURES;
}

function recordFailure(key) {
  const entry = loginFailures.get(key);
  if (!entry || Date.now() - entry.first > LOGIN_WINDOW_MS) {
    loginFailures.set(key, { count: 1, first: Date.now() });
  } else {
    entry.count += 1;
  }
}

router.post('/auth/login', (req, res) => {
  const { email, password, shop } = req.body || {};
  if (!email || !password) return badRequest(res, 'E-mail et mot de passe requis');
  const key = loginKey(req, email);
  if (tooManyFailures(key)) {
    return res.status(429).json({ error: 'Trop de tentatives échouées. Réessayez dans quelques minutes.' });
  }
  const shopRow = shop
    ? db.get('SELECT * FROM shops WHERE slug = ?', [shop])
    : db.get('SELECT * FROM shops ORDER BY id LIMIT 1');
  if (!shopRow) return res.status(404).json({ error: 'Boutique introuvable' });
  const user = db.get(
    'SELECT * FROM users WHERE shop_id = ? AND email = ? AND status = ?',
    [shopRow.id, String(email).toLowerCase().trim(), 'active']
  );
  if (!user || !auth.verifyPassword(password, user.password_hash)) {
    recordFailure(key);
    return res.status(401).json({ error: 'Identifiants invalides' });
  }
  loginFailures.delete(key);
  auth.setSession(res, user);
  delete user.password_hash;
  res.json({ user });
});

router.post('/auth/register', (req, res) => {
  const { name, email, password, phone, shop } = req.body || {};
  if (!name || !email || !password) return badRequest(res, 'Nom, e-mail et mot de passe requis');
  if (String(password).length < 8) return badRequest(res, 'Mot de passe : 8 caractères minimum');
  const shopRow = shop
    ? db.get('SELECT * FROM shops WHERE slug = ?', [shop])
    : db.get('SELECT * FROM shops ORDER BY id LIMIT 1');
  if (!shopRow) return res.status(404).json({ error: 'Boutique introuvable' });
  const mail = String(email).toLowerCase().trim();
  if (db.get('SELECT id FROM users WHERE shop_id = ? AND email = ?', [shopRow.id, mail])) {
    return res.status(409).json({ error: 'Un compte existe déjà pour cet e-mail' });
  }
  const out = db.transaction(() => {
    let customer = db.get('SELECT * FROM customers WHERE shop_id = ? AND email = ?', [shopRow.id, mail]);
    if (!customer) {
      const c = db.run(
        'INSERT INTO customers (shop_id, name, email, phone) VALUES (?,?,?,?)',
        [shopRow.id, name, mail, phone || null]
      );
      customer = db.get('SELECT * FROM customers WHERE id = ?', [c.lastId]);
    }
    const u = db.run(
      `INSERT INTO users (shop_id, email, password_hash, full_name, role, customer_id)
       VALUES (?,?,?,?, 'customer', ?)`,
      [shopRow.id, mail, auth.hashPassword(password), name, customer.id]
    );
    return db.get('SELECT * FROM users WHERE id = ?', [u.lastId]);
  });
  auth.setSession(res, out);
  delete out.password_hash;
  res.status(201).json({ user: out });
});

router.post('/auth/logout', (req, res) => {
  auth.clearSession(res);
  res.json({ ok: true });
});

router.get('/auth/me', auth.requireAuth, (req, res) => {
  res.json({ user: req.user });
});

/**
 * Changement de mot de passe : exige l'ancien mot de passe (une session volée
 * ne suffit donc pas à verrouiller le compte), impose 8 caractères minimum et
 * refuse un mot de passe identique à l'ancien.
 */
router.post('/auth/password', auth.requireAuth, (req, res) => {
  const { current_password, new_password } = req.body || {};
  if (!current_password || !new_password) {
    return badRequest(res, 'Mot de passe actuel et nouveau mot de passe requis');
  }
  if (String(new_password).length < 8) {
    return badRequest(res, 'Nouveau mot de passe : 8 caractères minimum');
  }
  const row = db.get('SELECT password_hash FROM users WHERE id = ? AND shop_id = ?',
    [req.user.id, req.user.shop_id]);
  if (!row || !auth.verifyPassword(current_password, row.password_hash)) {
    return res.status(401).json({ error: 'Mot de passe actuel incorrect' });
  }
  if (auth.verifyPassword(new_password, row.password_hash)) {
    return badRequest(res, 'Le nouveau mot de passe doit être différent de l’ancien');
  }
  db.run('UPDATE users SET password_hash = ? WHERE id = ? AND shop_id = ?',
    [auth.hashPassword(new_password), req.user.id, req.user.shop_id]);
  logActivity(req.user.shop_id, req.user, 'user.password', req.user.email);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Vitrine publique                                                    */
/* ------------------------------------------------------------------ */

function resolveShop(req) {
  const slug = req.query.shop || (req.body && req.body.shop);
  if (slug) return db.get('SELECT * FROM shops WHERE slug = ?', [slug]);
  return db.get('SELECT * FROM shops ORDER BY id LIMIT 1');
}

router.get('/public/shop', (req, res) => {
  const shop = resolveShop(req);
  if (!shop) return res.status(404).json({ error: 'Boutique introuvable' });
  const categories = db.all('SELECT id, name, slug FROM categories WHERE shop_id = ? ORDER BY name', [shop.id]);
  const products = db.all(
    `SELECT id, sku, name, description, price_ht, vat_rate, stock, image_url, category_id
       FROM products WHERE shop_id = ? AND status = 'published' ORDER BY name`,
    [shop.id]
  );
  res.json({
    shop: {
      id: shop.id, name: shop.name, slug: shop.slug, currency: shop.currency,
      vat_rate: shop.vat_rate, free_shipping_threshold: shop.free_shipping_threshold,
      shipping_fee: shop.shipping_fee, email: shop.email, phone: shop.phone, address: shop.address,
    },
    categories,
    products: products.map((p) => ({ ...p, price_ttc: round2(p.price_ht * (1 + p.vat_rate / 100)) })),
  });
});

router.get('/public/products/:id', (req, res) => {
  const shop = resolveShop(req);
  if (!shop) return res.status(404).json({ error: 'Boutique introuvable' });
  const p = db.get(
    `SELECT id, sku, name, description, price_ht, vat_rate, stock, image_url, category_id
       FROM products WHERE id = ? AND shop_id = ? AND status = 'published'`,
    [req.params.id, shop.id]
  );
  if (!p) return res.status(404).json({ error: 'Produit introuvable' });
  res.json({ product: { ...p, price_ttc: round2(p.price_ht * (1 + p.vat_rate / 100)) } });
});

/** Valide un code promo et renvoie la remise calculée. */
function applyPromo(shop, code, subtotal) {
  if (!code) return { discount: 0, promo: null };
  const promo = db.get(
    'SELECT * FROM promotions WHERE shop_id = ? AND code = ? AND active = 1',
    [shop.id, String(code).toUpperCase().trim()]
  );
  if (!promo) throw Object.assign(new Error('Code promo inconnu'), { status: 422 });
  const today = nowIso().slice(0, 10);
  if (promo.starts_at && today < promo.starts_at) throw Object.assign(new Error('Code promo pas encore actif'), { status: 422 });
  if (promo.ends_at && today > promo.ends_at) throw Object.assign(new Error('Code promo expiré'), { status: 422 });
  if (promo.max_uses != null && promo.used_count >= promo.max_uses) {
    throw Object.assign(new Error('Code promo épuisé'), { status: 422 });
  }
  if (subtotal < promo.min_total) {
    throw Object.assign(new Error(`Panier minimum de ${promo.min_total} ${shop.currency} requis`), { status: 422 });
  }
  const discount = promo.kind === 'percent'
    ? round2(subtotal * (promo.value / 100))
    : round2(Math.min(promo.value, subtotal));
  return { discount, promo };
}

/** Crée une commande : totaux calculés côté serveur, stock décrémenté. */
function createOrder(shop, payload, customerUser) {
  const items = Array.isArray(payload.items) ? payload.items : [];
  if (!items.length) throw Object.assign(new Error('Panier vide'), { status: 422 });

  const name = (payload.customer && payload.customer.name) || (customerUser && customerUser.full_name);
  const email = (payload.customer && payload.customer.email) || (customerUser && customerUser.email);
  if (!name || !email) throw Object.assign(new Error('Nom et e-mail requis'), { status: 422 });

  const fulfillment = payload.fulfillment === 'delivery' ? 'delivery' : 'pickup';
  if (fulfillment === 'delivery' && !(payload.customer && payload.customer.address)) {
    throw Object.assign(new Error('Adresse requise pour une livraison'), { status: 422 });
  }

  return db.transaction(() => {
    const lines = [];
    let subtotal = 0;
    let vatTotal = 0;
    for (const raw of items) {
      const qty = Math.max(1, parseInt(raw.quantity, 10) || 1);
      const product = db.get(
        `SELECT * FROM products WHERE id = ? AND shop_id = ? AND status = 'published'`,
        [raw.product_id, shop.id]
      );
      if (!product) throw Object.assign(new Error('Produit introuvable dans cette boutique'), { status: 404 });
      if (product.stock < qty) {
        throw Object.assign(new Error(`Stock insuffisant pour « ${product.name} »`), { status: 409 });
      }
      const unit = round2(product.price_ht * (1 + product.vat_rate / 100));
      const lineTotal = round2(unit * qty);
      const lineVat = round2(lineTotal - lineTotal / (1 + product.vat_rate / 100));
      subtotal = round2(subtotal + lineTotal);
      vatTotal = round2(vatTotal + lineVat);
      lines.push({ product, qty, unit, lineTotal });
    }

    const { discount, promo } = applyPromo(shop, payload.promo_code, subtotal);
    const shipping = fulfillment === 'delivery' && round2(subtotal - discount) < shop.free_shipping_threshold
      ? round2(shop.shipping_fee)
      : 0;
    const total = round2(subtotal - discount + shipping);

    // Client : rattachement par e-mail, création si absent.
    let customer = customerUser && customerUser.customer_id
      ? db.get('SELECT * FROM customers WHERE id = ? AND shop_id = ?', [customerUser.customer_id, shop.id])
      : db.get('SELECT * FROM customers WHERE shop_id = ? AND email = ?', [shop.id, String(email).toLowerCase().trim()]);
    if (!customer) {
      const c = db.run(
        'INSERT INTO customers (shop_id, name, email, phone, address) VALUES (?,?,?,?,?)',
        [shop.id, name, String(email).toLowerCase().trim(), (payload.customer && payload.customer.phone) || null,
          (payload.customer && payload.customer.address) || null]
      );
      customer = db.get('SELECT * FROM customers WHERE id = ?', [c.lastId]);
    }

    const year = new Date().getFullYear();
    const seq = db.get('SELECT COUNT(*) AS n FROM orders WHERE shop_id = ?', [shop.id]).n + 1;
    const number = `CMD-${year}-${String(seq).padStart(4, '0')}`;

    const o = db.run(
      `INSERT INTO orders (shop_id, number, customer_id, customer_name, customer_email, customer_phone,
                           fulfillment, address, promo_code, subtotal, discount, vat_total, shipping, total, status, note)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending', ?)`,
      [shop.id, number, customer.id, name, String(email).toLowerCase().trim(),
        (payload.customer && payload.customer.phone) || null, fulfillment,
        (payload.customer && payload.customer.address) || null, promo ? promo.code : null,
        subtotal, discount, vatTotal, shipping, total, payload.note || null]
    );

    for (const l of lines) {
      db.run(
        `INSERT INTO order_items (order_id, product_id, sku, name, unit_price, vat_rate, quantity, line_total)
         VALUES (?,?,?,?,?,?,?,?)`,
        [o.lastId, l.product.id, l.product.sku, l.product.name, l.unit, l.product.vat_rate, l.qty, l.lineTotal]
      );
      db.run('UPDATE products SET stock = stock - ? WHERE id = ?', [l.qty, l.product.id]);
      db.run(
        `INSERT INTO stock_moves (shop_id, product_id, kind, quantity, reason, user_id)
         VALUES (?,?, 'out', ?, ?, ?)`,
        [shop.id, l.product.id, l.qty, `Commande ${number}`, customerUser ? customerUser.id : null]
      );
    }
    if (promo) db.run('UPDATE promotions SET used_count = used_count + 1 WHERE id = ?', [promo.id]);

    return db.get('SELECT * FROM orders WHERE id = ?', [o.lastId]);
  });
}

router.post('/public/orders', (req, res, next) => {
  try {
    const shop = resolveShop(req);
    if (!shop) return res.status(404).json({ error: 'Boutique introuvable' });
    const order = createOrder(shop, req.body || {}, null);
    res.status(201).json({ order });
  } catch (e) { next(e); }
});

router.get('/public/orders/track', (req, res) => {
  const shop = resolveShop(req);
  if (!shop) return res.status(404).json({ error: 'Boutique introuvable' });
  const { number, email } = req.query;
  if (!number || !email) return badRequest(res, 'Numéro de commande et e-mail requis');
  const order = db.get(
    'SELECT * FROM orders WHERE shop_id = ? AND number = ? AND customer_email = ?',
    [shop.id, number, String(email).toLowerCase().trim()]
  );
  if (!order) return res.status(404).json({ error: 'Commande introuvable' });
  const items = db.all('SELECT sku, name, unit_price, quantity, line_total FROM order_items WHERE order_id = ?', [order.id]);
  res.json({ order, items });
});

/* ------------------------------------------------------------------ */
/* Espace client consommateur                                          */
/* ------------------------------------------------------------------ */

router.get('/me/orders', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const orders = db.all(
    'SELECT * FROM orders WHERE shop_id = ? AND customer_id = ? ORDER BY id DESC',
    [req.user.shop_id, req.user.customer_id]
  );
  res.json({ orders });
});

router.get('/me/points', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const c = db.get('SELECT loyalty_points FROM customers WHERE id = ? AND shop_id = ?',
    [req.user.customer_id, req.user.shop_id]);
  res.json({ points: c ? c.loyalty_points : 0 });
});

router.get('/me/tickets', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const tickets = db.all(
    'SELECT * FROM tickets WHERE shop_id = ? AND customer_id = ? ORDER BY id DESC',
    [req.user.shop_id, req.user.customer_id]
  );
  res.json({ tickets });
});

router.post('/me/tickets', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const { subject, body, order_id } = req.body || {};
  if (!subject || !body) return badRequest(res, 'Sujet et message requis');
  // Une commande rattachée à un ticket doit appartenir au client : sinon un
  // client pourrait référencer la commande d'un autre (fuite d'information).
  if (order_id != null) {
    const owned = db.get('SELECT id FROM orders WHERE id = ? AND shop_id = ? AND customer_id = ?',
      [order_id, req.user.shop_id, req.user.customer_id]);
    if (!owned) return res.status(404).json({ error: 'Commande introuvable' });
  }
  const out = db.transaction(() => {
    const t = db.run(
      'INSERT INTO tickets (shop_id, customer_id, order_id, subject) VALUES (?,?,?,?)',
      [req.user.shop_id, req.user.customer_id, order_id || null, subject]
    );
    db.run(
      'INSERT INTO ticket_messages (ticket_id, author, author_role, body) VALUES (?,?,?,?)',
      [t.lastId, req.user.full_name, 'customer', body]
    );
    return db.get('SELECT * FROM tickets WHERE id = ?', [t.lastId]);
  });
  res.status(201).json({ ticket: out });
});

router.get('/me/tickets/:id', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const t = db.get('SELECT * FROM tickets WHERE id = ? AND shop_id = ? AND customer_id = ?',
    [req.params.id, req.user.shop_id, req.user.customer_id]);
  if (!t) return res.status(404).json({ error: 'Ticket introuvable' });
  const messages = db.all('SELECT * FROM ticket_messages WHERE ticket_id = ? ORDER BY id', [t.id]);
  res.json({ ticket: t, messages });
});

router.post('/me/tickets/:id/messages', auth.requireAuth, auth.requireRole('customer'), (req, res) => {
  const t = db.get('SELECT * FROM tickets WHERE id = ? AND shop_id = ? AND customer_id = ?',
    [req.params.id, req.user.shop_id, req.user.customer_id]);
  if (!t) return res.status(404).json({ error: 'Ticket introuvable' });
  if (!req.body || !req.body.body) return badRequest(res, 'Message requis');
  db.run('INSERT INTO ticket_messages (ticket_id, author, author_role, body) VALUES (?,?,?,?)',
    [t.id, req.user.full_name, 'customer', req.body.body]);
  res.status(201).json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Back-office : tableau de bord                                       */
/* ------------------------------------------------------------------ */

const staff = [auth.requireAuth, auth.requireRole('owner', 'staff')];

router.get('/dashboard', ...staff, (req, res) => {
  const sid = req.user.shop_id;
  const revenue = db.get(
    `SELECT COALESCE(SUM(total),0) AS v FROM orders WHERE shop_id = ? AND status IN ('paid','preparing','ready','shipped','completed')`,
    [sid]
  ).v;
  const openOrders = db.get(
    `SELECT COUNT(*) AS n FROM orders WHERE shop_id = ? AND status IN ('pending','paid','preparing','ready')`, [sid]
  ).n;
  const customers = db.get('SELECT COUNT(*) AS n FROM customers WHERE shop_id = ?', [sid]).n;
  const lowStock = db.get('SELECT COUNT(*) AS n FROM products WHERE shop_id = ? AND stock <= low_stock', [sid]).n;
  const byStatus = db.all('SELECT status, COUNT(*) AS n FROM orders WHERE shop_id = ? GROUP BY status', [sid]);
  const recent = db.all('SELECT id, number, customer_name, total, status, created_at FROM orders WHERE shop_id = ? ORDER BY id DESC LIMIT 8', [sid]);
  const topProducts = db.all(
    `SELECT oi.name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
       FROM order_items oi JOIN orders o ON o.id = oi.order_id
      WHERE o.shop_id = ? AND o.status != 'cancelled'
      GROUP BY oi.name ORDER BY qty DESC LIMIT 5`, [sid]
  );
  res.json({ revenue: round2(revenue), open_orders: openOrders, customers, low_stock: lowStock, by_status: byStatus, recent_orders: recent, top_products: topProducts });
});

/* ------------------------------------------------------------------ */
/* Back-office : catalogue                                             */
/* ------------------------------------------------------------------ */

router.get('/products', ...staff, (req, res) => {
  const { q, category, status } = req.query;
  let sql = 'SELECT * FROM products WHERE shop_id = ?';
  const params = [req.user.shop_id];
  if (q) { sql += ' AND (name LIKE ? OR sku LIKE ?)'; params.push(`%${q}%`, `%${q}%`); }
  if (category) { sql += ' AND category_id = ?'; params.push(category); }
  if (status) { sql += ' AND status = ?'; params.push(status); }
  sql += ' ORDER BY name';
  res.json({ products: db.all(sql, params) });
});

router.post('/products', ...staff, (req, res) => {
  const b = req.body || {};
  if (!b.name || !b.sku) return badRequest(res, 'Nom et SKU requis');
  if (db.get('SELECT id FROM products WHERE shop_id = ? AND sku = ?', [req.user.shop_id, b.sku])) {
    return res.status(409).json({ error: 'Ce SKU existe déjà dans la boutique' });
  }
  const out = db.run(
    `INSERT INTO products (shop_id, category_id, sku, name, description, price_ht, vat_rate, stock, low_stock, status, image_url)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)`,
    [req.user.shop_id, b.category_id || null, b.sku, b.name, b.description || null,
      Number(b.price_ht) || 0, b.vat_rate != null ? Number(b.vat_rate) : 20,
      parseInt(b.stock, 10) || 0, b.low_stock != null ? parseInt(b.low_stock, 10) : 5,
      b.status === 'published' ? 'published' : 'draft', b.image_url || null]
  );
  logActivity(req.user.shop_id, req.user, 'product.create', b.name);
  res.status(201).json({ product: db.get('SELECT * FROM products WHERE id = ?', [out.lastId]) });
});

router.put('/products/:id', ...staff, (req, res) => {
  const p = db.get('SELECT * FROM products WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!p) return res.status(404).json({ error: 'Produit introuvable' });
  const b = req.body || {};
  if (b.sku && b.sku !== p.sku &&
      db.get('SELECT id FROM products WHERE shop_id = ? AND sku = ? AND id != ?', [req.user.shop_id, b.sku, p.id])) {
    return res.status(409).json({ error: 'Ce SKU existe déjà dans la boutique' });
  }
  db.run(
    `UPDATE products SET category_id=?, sku=?, name=?, description=?, price_ht=?, vat_rate=?,
            stock=?, low_stock=?, status=?, image_url=? WHERE id=? AND shop_id=?`,
    [b.category_id !== undefined ? b.category_id : p.category_id,
      b.sku || p.sku, b.name || p.name, b.description !== undefined ? b.description : p.description,
      b.price_ht != null ? Number(b.price_ht) : p.price_ht,
      b.vat_rate != null ? Number(b.vat_rate) : p.vat_rate,
      b.stock != null ? parseInt(b.stock, 10) : p.stock,
      b.low_stock != null ? parseInt(b.low_stock, 10) : p.low_stock,
      b.status || p.status, b.image_url !== undefined ? b.image_url : p.image_url,
      p.id, req.user.shop_id]
  );
  logActivity(req.user.shop_id, req.user, 'product.update', p.name);
  res.json({ product: db.get('SELECT * FROM products WHERE id = ?', [p.id]) });
});

router.delete('/products/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const p = db.get('SELECT * FROM products WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!p) return res.status(404).json({ error: 'Produit introuvable' });
  db.run('DELETE FROM products WHERE id = ? AND shop_id = ?', [p.id, req.user.shop_id]);
  logActivity(req.user.shop_id, req.user, 'product.delete', p.name);
  res.json({ ok: true });
});

router.get('/categories', ...staff, (req, res) => {
  res.json({ categories: db.all('SELECT * FROM categories WHERE shop_id = ? ORDER BY name', [req.user.shop_id]) });
});

router.post('/categories', ...staff, (req, res) => {
  const { name } = req.body || {};
  if (!name) return badRequest(res, 'Nom requis');
  const slug = String(name).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  if (db.get('SELECT id FROM categories WHERE shop_id = ? AND slug = ?', [req.user.shop_id, slug])) {
    return res.status(409).json({ error: 'Cette catégorie existe déjà' });
  }
  const out = db.run('INSERT INTO categories (shop_id, name, slug) VALUES (?,?,?)', [req.user.shop_id, name, slug]);
  res.status(201).json({ category: db.get('SELECT * FROM categories WHERE id = ?', [out.lastId]) });
});

/* ------------------------------------------------------------------ */
/* Back-office : commandes                                             */
/* ------------------------------------------------------------------ */

const ORDER_FLOW = {
  pending: ['paid', 'cancelled'],
  paid: ['preparing', 'cancelled'],
  preparing: ['ready', 'shipped', 'cancelled'],
  ready: ['completed', 'cancelled'],
  shipped: ['completed'],
  completed: [],
  cancelled: [],
};

router.get('/orders', ...staff, (req, res) => {
  const { status, q } = req.query;
  let sql = 'SELECT * FROM orders WHERE shop_id = ?';
  const params = [req.user.shop_id];
  if (status) { sql += ' AND status = ?'; params.push(status); }
  if (q) { sql += ' AND (number LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)'; params.push(`%${q}%`, `%${q}%`, `%${q}%`); }
  sql += ' ORDER BY id DESC';
  res.json({ orders: db.all(sql, params) });
});

router.get('/orders/:id', ...staff, (req, res) => {
  const o = db.get('SELECT * FROM orders WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!o) return res.status(404).json({ error: 'Commande introuvable' });
  const items = db.all('SELECT * FROM order_items WHERE order_id = ?', [o.id]);
  res.json({ order: o, items });
});

router.put('/orders/:id/status', ...staff, (req, res) => {
  const o = db.get('SELECT * FROM orders WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!o) return res.status(404).json({ error: 'Commande introuvable' });
  const next = (req.body || {}).status;
  if (!ORDER_FLOW[o.status] || !ORDER_FLOW[o.status].includes(next)) {
    return badRequest(res, `Transition ${o.status} → ${next} interdite`);
  }
  db.transaction(() => {
    db.run('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?', [next, nowIso(), o.id]);
    if (next === 'completed' && o.customer_id) {
      const shop = db.get('SELECT loyalty_rate FROM shops WHERE id = ?', [o.shop_id]);
      const points = Math.floor(o.total / (shop.loyalty_rate || 10));
      if (points > 0) {
        db.run('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE id = ?', [points, o.customer_id]);
      }
    }
    if (next === 'cancelled') {
      const items = db.all('SELECT * FROM order_items WHERE order_id = ?', [o.id]);
      for (const it of items) {
        if (it.product_id) {
          db.run('UPDATE products SET stock = stock + ? WHERE id = ?', [it.quantity, it.product_id]);
          db.run(`INSERT INTO stock_moves (shop_id, product_id, kind, quantity, reason, user_id)
                  VALUES (?,?, 'in', ?, ?, ?)`,
            [o.shop_id, it.product_id, it.quantity, `Annulation ${o.number}`, req.user.id]);
        }
      }
    }
  });
  logActivity(req.user.shop_id, req.user, 'order.status', `${o.number} → ${next}`);
  res.json({ order: db.get('SELECT * FROM orders WHERE id = ?', [o.id]) });
});

/* ------------------------------------------------------------------ */
/* Back-office : clients                                               */
/* ------------------------------------------------------------------ */

router.get('/customers', ...staff, (req, res) => {
  const { q } = req.query;
  let sql = `SELECT c.*,
               (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS orders_count,
               (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.customer_id = c.id AND o.status != 'cancelled') AS spent
             FROM customers c WHERE c.shop_id = ?`;
  const params = [req.user.shop_id];
  if (q) { sql += ' AND (c.name LIKE ? OR c.email LIKE ?)'; params.push(`%${q}%`, `%${q}%`); }
  sql += ' ORDER BY c.name';
  res.json({ customers: db.all(sql, params) });
});

router.post('/customers', ...staff, (req, res) => {
  const b = req.body || {};
  if (!b.name || !b.email) return badRequest(res, 'Nom et e-mail requis');
  const mail = String(b.email).toLowerCase().trim();
  if (db.get('SELECT id FROM customers WHERE shop_id = ? AND email = ?', [req.user.shop_id, mail])) {
    return res.status(409).json({ error: 'Ce client existe déjà' });
  }
  const out = db.run(
    'INSERT INTO customers (shop_id, name, email, phone, address, marketing_ok) VALUES (?,?,?,?,?,?)',
    [req.user.shop_id, b.name, mail, b.phone || null, b.address || null, b.marketing_ok ? 1 : 0]
  );
  res.status(201).json({ customer: db.get('SELECT * FROM customers WHERE id = ?', [out.lastId]) });
});

router.put('/customers/:id', ...staff, (req, res) => {
  const c = db.get('SELECT * FROM customers WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!c) return res.status(404).json({ error: 'Client introuvable' });
  const b = req.body || {};
  db.run('UPDATE customers SET name=?, phone=?, address=?, marketing_ok=? WHERE id=? AND shop_id=?',
    [b.name || c.name, b.phone !== undefined ? b.phone : c.phone,
      b.address !== undefined ? b.address : c.address,
      b.marketing_ok != null ? (b.marketing_ok ? 1 : 0) : c.marketing_ok, c.id, req.user.shop_id]);
  res.json({ customer: db.get('SELECT * FROM customers WHERE id = ?', [c.id]) });
});

/* ------------------------------------------------------------------ */
/* Back-office : promotions                                            */
/* ------------------------------------------------------------------ */

router.get('/promotions', ...staff, (req, res) => {
  res.json({ promotions: db.all('SELECT * FROM promotions WHERE shop_id = ? ORDER BY id DESC', [req.user.shop_id]) });
});

router.post('/promotions', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const b = req.body || {};
  if (!b.code || !b.kind || b.value == null) return badRequest(res, 'Code, type et valeur requis');
  if (!['percent', 'amount'].includes(b.kind)) return badRequest(res, 'Type invalide (percent ou amount)');
  const code = String(b.code).toUpperCase().trim();
  if (db.get('SELECT id FROM promotions WHERE shop_id = ? AND code = ?', [req.user.shop_id, code])) {
    return res.status(409).json({ error: 'Ce code existe déjà' });
  }
  const out = db.run(
    `INSERT INTO promotions (shop_id, code, kind, value, min_total, starts_at, ends_at, max_uses, active)
     VALUES (?,?,?,?,?,?,?,?,?)`,
    [req.user.shop_id, code, b.kind, Number(b.value), Number(b.min_total) || 0,
      b.starts_at || null, b.ends_at || null, b.max_uses != null ? parseInt(b.max_uses, 10) : null,
      b.active === false ? 0 : 1]
  );
  logActivity(req.user.shop_id, req.user, 'promotion.create', code);
  res.status(201).json({ promotion: db.get('SELECT * FROM promotions WHERE id = ?', [out.lastId]) });
});

router.put('/promotions/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const p = db.get('SELECT * FROM promotions WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!p) return res.status(404).json({ error: 'Promotion introuvable' });
  const b = req.body || {};
  db.run('UPDATE promotions SET active=?, min_total=?, ends_at=? WHERE id=? AND shop_id=?',
    [b.active != null ? (b.active ? 1 : 0) : p.active,
      b.min_total != null ? Number(b.min_total) : p.min_total,
      b.ends_at !== undefined ? b.ends_at : p.ends_at, p.id, req.user.shop_id]);
  res.json({ promotion: db.get('SELECT * FROM promotions WHERE id = ?', [p.id]) });
});

router.delete('/promotions/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const p = db.get('SELECT * FROM promotions WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!p) return res.status(404).json({ error: 'Promotion introuvable' });
  db.run('DELETE FROM promotions WHERE id = ? AND shop_id = ?', [p.id, req.user.shop_id]);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Back-office : stock                                                 */
/* ------------------------------------------------------------------ */

router.get('/stock/alerts', ...staff, (req, res) => {
  res.json({
    products: db.all(
      'SELECT id, sku, name, stock, low_stock FROM products WHERE shop_id = ? AND stock <= low_stock ORDER BY stock',
      [req.user.shop_id]
    ),
  });
});

router.get('/stock/moves', ...staff, (req, res) => {
  res.json({
    moves: db.all(
      `SELECT m.*, p.name AS product_name FROM stock_moves m
         JOIN products p ON p.id = m.product_id
        WHERE m.shop_id = ? ORDER BY m.id DESC LIMIT 100`,
      [req.user.shop_id]
    ),
  });
});

router.post('/stock/moves', ...staff, (req, res) => {
  const b = req.body || {};
  const kind = b.kind;
  const qty = parseInt(b.quantity, 10);
  if (!['in', 'out', 'adjust'].includes(kind)) return badRequest(res, 'Type de mouvement invalide');
  if (!Number.isFinite(qty) || qty <= 0) return badRequest(res, 'Quantité invalide');
  const p = db.get('SELECT * FROM products WHERE id = ? AND shop_id = ?', [b.product_id, req.user.shop_id]);
  if (!p) return res.status(404).json({ error: 'Produit introuvable' });
  if (kind === 'out' && p.stock < qty) return badRequest(res, 'Stock insuffisant pour ce mouvement');
  const delta = kind === 'in' ? qty : kind === 'out' ? -qty : qty - p.stock;
  db.transaction(() => {
    db.run('UPDATE products SET stock = stock + ? WHERE id = ?', [delta, p.id]);
    db.run('INSERT INTO stock_moves (shop_id, product_id, kind, quantity, reason, user_id) VALUES (?,?,?,?,?,?)',
      [req.user.shop_id, p.id, kind, qty, b.reason || null, req.user.id]);
  });
  logActivity(req.user.shop_id, req.user, 'stock.move', `${kind} ${qty} × ${p.name}`);
  res.status(201).json({ product: db.get('SELECT * FROM products WHERE id = ?', [p.id]) });
});

/* ------------------------------------------------------------------ */
/* Back-office : support                                               */
/* ------------------------------------------------------------------ */

router.get('/tickets', ...staff, (req, res) => {
  const { status } = req.query;
  let sql = `SELECT t.*, c.name AS customer_name FROM tickets t
               LEFT JOIN customers c ON c.id = t.customer_id
              WHERE t.shop_id = ?`;
  const params = [req.user.shop_id];
  if (status) { sql += ' AND t.status = ?'; params.push(status); }
  sql += ' ORDER BY t.id DESC';
  res.json({ tickets: db.all(sql, params) });
});

router.get('/tickets/:id', ...staff, (req, res) => {
  const t = db.get('SELECT * FROM tickets WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!t) return res.status(404).json({ error: 'Ticket introuvable' });
  res.json({ ticket: t, messages: db.all('SELECT * FROM ticket_messages WHERE ticket_id = ? ORDER BY id', [t.id]) });
});

router.post('/tickets/:id/messages', ...staff, (req, res) => {
  const t = db.get('SELECT * FROM tickets WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!t) return res.status(404).json({ error: 'Ticket introuvable' });
  if (!req.body || !req.body.body) return badRequest(res, 'Message requis');
  db.run('INSERT INTO ticket_messages (ticket_id, author, author_role, body) VALUES (?,?,?,?)',
    [t.id, req.user.full_name, req.user.role, req.body.body]);
  res.status(201).json({ ok: true });
});

router.put('/tickets/:id', ...staff, (req, res) => {
  const t = db.get('SELECT * FROM tickets WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!t) return res.status(404).json({ error: 'Ticket introuvable' });
  const b = req.body || {};
  if (b.status && !['open', 'pending', 'closed'].includes(b.status)) return badRequest(res, 'Statut invalide');
  if (b.priority && !['low', 'normal', 'high'].includes(b.priority)) return badRequest(res, 'Priorité invalide');
  db.run('UPDATE tickets SET status=?, priority=? WHERE id=? AND shop_id=?',
    [b.status || t.status, b.priority || t.priority, t.id, req.user.shop_id]);
  res.json({ ticket: db.get('SELECT * FROM tickets WHERE id = ?', [t.id]) });
});

/* ------------------------------------------------------------------ */
/* Back-office : équipe, réglages, journal                             */
/* ------------------------------------------------------------------ */

router.get('/users', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  res.json({
    users: db.all(
      `SELECT id, email, full_name, role, status, created_at FROM users
        WHERE shop_id = ? AND role IN ('owner','staff') ORDER BY full_name`,
      [req.user.shop_id]
    ),
  });
});

router.post('/users', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const b = req.body || {};
  if (!b.email || !b.full_name || !b.password) return badRequest(res, 'E-mail, nom et mot de passe requis');
  if (String(b.password).length < 8) return badRequest(res, 'Mot de passe : 8 caractères minimum');
  const mail = String(b.email).toLowerCase().trim();
  if (db.get('SELECT id FROM users WHERE shop_id = ? AND email = ?', [req.user.shop_id, mail])) {
    return res.status(409).json({ error: 'Un compte existe déjà pour cet e-mail' });
  }
  const role = b.role === 'owner' ? 'owner' : 'staff';
  const out = db.run(
    'INSERT INTO users (shop_id, email, password_hash, full_name, role) VALUES (?,?,?,?,?)',
    [req.user.shop_id, mail, auth.hashPassword(b.password), b.full_name, role]
  );
  logActivity(req.user.shop_id, req.user, 'user.create', `${b.full_name} (${role})`);
  res.status(201).json({
    user: db.get('SELECT id, email, full_name, role, status FROM users WHERE id = ?', [out.lastId]),
  });
});

router.put('/users/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const u = db.get('SELECT * FROM users WHERE id = ? AND shop_id = ?', [req.params.id, req.user.shop_id]);
  if (!u) return res.status(404).json({ error: 'Utilisateur introuvable' });
  if (u.id === req.user.id && req.body && req.body.status === 'disabled') {
    return badRequest(res, 'Impossible de désactiver son propre compte');
  }
  const b = req.body || {};
  db.run('UPDATE users SET full_name=?, status=? WHERE id=? AND shop_id=?',
    [b.full_name || u.full_name, b.status === 'disabled' ? 'disabled' : 'active', u.id, req.user.shop_id]);
  logActivity(req.user.shop_id, req.user, 'user.update', u.email);
  res.json({ user: db.get('SELECT id, email, full_name, role, status FROM users WHERE id = ?', [u.id]) });
});

router.get('/settings', ...staff, (req, res) => {
  const s = db.get('SELECT * FROM shops WHERE id = ?', [req.user.shop_id]);
  res.json({ settings: s });
});

router.put('/settings', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const s = db.get('SELECT * FROM shops WHERE id = ?', [req.user.shop_id]);
  const b = req.body || {};
  db.run(
    `UPDATE shops SET name=?, currency=?, vat_rate=?, free_shipping_threshold=?, shipping_fee=?,
            loyalty_rate=?, email=?, phone=?, address=? WHERE id=?`,
    [b.name || s.name, b.currency || s.currency,
      b.vat_rate != null ? Number(b.vat_rate) : s.vat_rate,
      b.free_shipping_threshold != null ? Number(b.free_shipping_threshold) : s.free_shipping_threshold,
      b.shipping_fee != null ? Number(b.shipping_fee) : s.shipping_fee,
      b.loyalty_rate != null ? Number(b.loyalty_rate) : s.loyalty_rate,
      b.email !== undefined ? b.email : s.email,
      b.phone !== undefined ? b.phone : s.phone,
      b.address !== undefined ? b.address : s.address, s.id]
  );
  logActivity(req.user.shop_id, req.user, 'settings.update', null);
  res.json({ settings: db.get('SELECT * FROM shops WHERE id = ?', [s.id]) });
});

router.get('/activity', ...staff, (req, res) => {
  res.json({
    activity: db.all('SELECT * FROM activity WHERE shop_id = ? ORDER BY id DESC LIMIT 100', [req.user.shop_id]),
  });
});

module.exports = router;
