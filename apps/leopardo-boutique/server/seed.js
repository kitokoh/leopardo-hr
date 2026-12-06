'use strict';
/**
 * Données de démonstration — une boutique B2C complète.
 * Usage : npm run seed            (ne réécrit rien si la base existe)
 *         npm run seed -- --force (repart de zéro)
 */
const fs = require('fs');
const path = require('path');
const db = require('./db');
const auth = require('./auth');

const PASSWORD = 'Leopardo2026!';

async function main() {
  const force = process.argv.includes('--force');
  if (force && fs.existsSync(db.DB_FILE)) {
    fs.unlinkSync(db.DB_FILE);
  }
  await db.init();

  if (db.get('SELECT COUNT(*) AS n FROM shops').n > 0) {
    console.log('Base déjà initialisée — rien à faire (utilisez --force pour repartir de zéro).');
    db.flush();
    return;
  }

  const pw = auth.hashPassword(PASSWORD);

  db.transaction(() => {
    const shop = db.run(
      `INSERT INTO shops (name, slug, currency, vat_rate, free_shipping_threshold, shipping_fee, loyalty_rate, email, phone, address)
       VALUES (?,?,?,?,?,?,?,?,?,?)`,
      ['Atelier Nord', 'atelier-nord', 'EUR', 20, 50, 4.9, 10,
        'bonjour@atelier-nord.fr', '+33 1 84 80 12 34', '14 rue des Fabriques, 75011 Paris']
    );
    const sid = shop.lastId;

    const owner = db.run(
      `INSERT INTO users (shop_id, email, password_hash, full_name, role) VALUES (?,?,?,?, 'owner')`,
      [sid, 'responsable@atelier-nord.fr', pw, 'Camille Rousseau']
    );
    db.run(`INSERT INTO users (shop_id, email, password_hash, full_name, role) VALUES (?,?,?,?, 'staff')`,
      [sid, 'lea.martin@atelier-nord.fr', pw, 'Léa Martin']);
    db.run(`INSERT INTO users (shop_id, email, password_hash, full_name, role) VALUES (?,?,?,?, 'staff')`,
      [sid, 'karim.benali@atelier-nord.fr', pw, 'Karim Benali']);

    const cat = {};
    for (const [name, slug] of [['Céramique', 'ceramique'], ['Textile', 'textile'], ['Papeterie', 'papeterie']]) {
      cat[slug] = db.run('INSERT INTO categories (shop_id, name, slug) VALUES (?,?,?)', [sid, name, slug]).lastId;
    }

    const products = [
      ['CER-001', 'Bol en grès émaillé', 'Tourné à la main, émail bleu nuit.', 18.0, 20, 24, 5, 'published', 'ceramique'],
      ['CER-002', 'Carafe en grès', '1 litre, émail sable.', 32.0, 20, 12, 4, 'published', 'ceramique'],
      ['CER-003', 'Assiette plate', 'Diamètre 27 cm, grès blanc.', 14.0, 20, 40, 8, 'published', 'ceramique'],
      ['TEX-001', 'Torchon en lin lavé', 'Lin européen, 50 × 70 cm.', 12.5, 20, 60, 10, 'published', 'textile'],
      ['TEX-002', 'Tablier de cuisine', 'Coton épais, poche avant.', 28.0, 20, 18, 5, 'published', 'textile'],
      ['PAP-001', 'Carnet relié A5', 'Papier 90 g, 160 pages, pointillé.', 16.0, 5.5, 35, 6, 'published', 'papeterie'],
      ['PAP-002', 'Coffret de cartes postales', '12 cartes, impression typographique.', 9.5, 5.5, 3, 6, 'published', 'papeterie'],
      ['CER-004', 'Vase soliflore', 'Édition limitée, en cours de production.', 24.0, 20, 0, 3, 'draft', 'ceramique'],
    ];
    const pid = {};
    for (const [sku, name, desc, price, vat, stock, low, status, c] of products) {
      pid[sku] = db.run(
        `INSERT INTO products (shop_id, category_id, sku, name, description, price_ht, vat_rate, stock, low_stock, status)
         VALUES (?,?,?,?,?,?,?,?,?,?)`,
        [sid, cat[c], sku, name, desc, price, vat, stock, low, status]
      ).lastId;
    }

    const customers = [
      ['Claire Verdier', 'client@verdier.fr', '06 12 34 56 78', '8 rue Oberkampf, 75011 Paris', 1, 120],
      ['Hugo Perrin', 'hugo.perrin@example.fr', '06 98 76 54 32', null, 0, 40],
      ['Nadia Cherif', 'nadia.cherif@example.fr', null, '22 avenue Jean Jaurès, 69007 Lyon', 1, 0],
    ];
    const cid = {};
    for (const [name, email, phone, address, marketing, points] of customers) {
      cid[email] = db.run(
        `INSERT INTO customers (shop_id, name, email, phone, address, marketing_ok, loyalty_points)
         VALUES (?,?,?,?,?,?,?)`,
        [sid, name, email, phone, address, marketing, points]
      ).lastId;
    }
    db.run(
      `INSERT INTO users (shop_id, email, password_hash, full_name, role, customer_id)
       VALUES (?,?,?,?, 'customer', ?)`,
      [sid, 'client@verdier.fr', pw, 'Claire Verdier', cid['client@verdier.fr']]
    );

    db.run(
      `INSERT INTO promotions (shop_id, code, kind, value, min_total, max_uses, used_count, active)
       VALUES (?,?,?,?,?,?,?,1)`,
      [sid, 'BIENVENUE10', 'percent', 10, 30, 100, 3]
    );
    db.run(
      `INSERT INTO promotions (shop_id, code, kind, value, min_total, max_uses, used_count, active)
       VALUES (?,?,?,?,?,?,?,1)`,
      [sid, 'LIVRAISON5', 'amount', 5, 40, null, 0]
    );

    function order(number, email, items, status, fulfillment, promo, discount, shipping) {
      const c = db.get('SELECT * FROM customers WHERE id = ?', [cid[email]]);
      let subtotal = 0;
      const lines = items.map(([sku, qty]) => {
        const p = db.get('SELECT * FROM products WHERE id = ?', [pid[sku]]);
        const unit = Math.round(p.price_ht * (1 + p.vat_rate / 100) * 100) / 100;
        const lineTotal = Math.round(unit * qty * 100) / 100;
        subtotal += lineTotal;
        return { p, qty, unit, lineTotal };
      });
      subtotal = Math.round(subtotal * 100) / 100;
      const vat = Math.round(lines.reduce((s, l) => s + (l.lineTotal - l.lineTotal / (1 + l.p.vat_rate / 100)), 0) * 100) / 100;
      const total = Math.round((subtotal - discount + shipping) * 100) / 100;
      const o = db.run(
        `INSERT INTO orders (shop_id, number, customer_id, customer_name, customer_email, customer_phone,
                             fulfillment, address, promo_code, subtotal, discount, vat_total, shipping, total, status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
        [sid, number, c.id, c.name, c.email, c.phone, fulfillment, c.address, promo,
          subtotal, discount, vat, shipping, total, status]
      );
      for (const l of lines) {
        db.run(
          `INSERT INTO order_items (order_id, product_id, sku, name, unit_price, vat_rate, quantity, line_total)
           VALUES (?,?,?,?,?,?,?,?)`,
          [o.lastId, l.p.id, l.p.sku, l.p.name, l.unit, l.p.vat_rate, l.qty, l.lineTotal]
        );
      }
      return o.lastId;
    }

    order('CMD-2026-0001', 'client@verdier.fr', [['CER-001', 2], ['TEX-001', 1]], 'completed', 'delivery', 'BIENVENUE10', 4.5, 0);
    order('CMD-2026-0002', 'hugo.perrin@example.fr', [['TEX-002', 1]], 'preparing', 'pickup', null, 0, 0);
    order('CMD-2026-0003', 'nadia.cherif@example.fr', [['PAP-001', 2], ['PAP-002', 1]], 'paid', 'delivery', null, 0, 4.9);
    order('CMD-2026-0004', 'client@verdier.fr', [['CER-003', 4]], 'pending', 'pickup', null, 0, 0);

    const t = db.run(
      `INSERT INTO tickets (shop_id, customer_id, order_id, subject, priority, status)
       VALUES (?,?,?,?,?, 'open')`,
      [sid, cid['client@verdier.fr'], 1, 'Un bol est arrivé ébréché', 'high']
    );
    db.run('INSERT INTO ticket_messages (ticket_id, author, author_role, body) VALUES (?,?,?,?)',
      [t.lastId, 'Claire Verdier', 'customer', 'Bonjour, le grand bol est fêlé sur le bord. Puis-je avoir un échange ?']);
    db.run('INSERT INTO ticket_messages (ticket_id, author, author_role, body) VALUES (?,?,?,?)',
      [t.lastId, 'Léa Martin', 'staff', 'Bonjour Claire, désolée pour ce désagrément. Nous vous en envoyons un neuf aujourd’hui.']);

    db.run('INSERT INTO activity (shop_id, user_id, actor, action, detail) VALUES (?,?,?,?,?)',
      [sid, owner.lastId, 'Camille Rousseau', 'shop.seed', 'Boutique de démonstration initialisée']);
  });

  db.flush();
  console.log('Boutique de démonstration prête.');
  console.log('  Responsable : responsable@atelier-nord.fr');
  console.log('  Collaborateur : lea.martin@atelier-nord.fr');
  console.log('  Client : client@verdier.fr');
  console.log(`  Mot de passe : ${PASSWORD}`);
}

main().catch((e) => { console.error(e); process.exit(1); });
