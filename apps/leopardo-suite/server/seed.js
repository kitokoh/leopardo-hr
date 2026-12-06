'use strict';
/**
 * Jeu de données de démonstration.
 * Usage : npm run seed   (ajoute les données si la base est vide)
 *         npm run seed -- --force  (réinitialise la base)
 */
const fs = require('fs');
const path = require('path');
const db = require('./db');
const auth = require('./auth');

const FORCE = process.argv.includes('--force');

function d(offsetDays) {
  const dt = new Date();
  dt.setDate(dt.getDate() + offsetDays);
  return dt.toISOString().slice(0, 10);
}

async function main() {
  if (FORCE) {
    const f = db.DB_FILE;
    if (fs.existsSync(f)) fs.unlinkSync(f);
  }
  await db.init();

  const existing = db.get('SELECT COUNT(*) AS c FROM tenants');
  if (existing.c > 0 && !FORCE) {
    console.log('Base déjà initialisée — utilisez --force pour réinitialiser.');
    return;
  }

  db.transaction(() => {
    const t = db.run(
      `INSERT INTO tenants (name,slug,legal_name,vat_number,email,phone,address,currency,locale)
       VALUES (?,?,?,?,?,?,?,?,?)`,
      ['Atelier Nord', 'atelier-nord', 'Atelier Nord SAS', 'FR40123456789', 'contact@atelier-nord.fr',
       '+33 1 84 80 12 34', '18 rue des Ateliers, 75011 Paris', 'EUR', 'fr']
    ).lastId;

    const pw = auth.hashPassword('Leopardo2026!');
    const owner = db.run(
      `INSERT INTO users (tenant_id,email,password_hash,full_name,role,job_title,phone,hourly_rate,status)
       VALUES (?,?,?,?,?,?,?,?,?)`,
      [t, 'responsable@atelier-nord.fr', pw, 'Camille Rousseau', 'owner', 'Directrice générale', '+33 6 12 34 56 78', 0, 'active']
    ).lastId;

    const staff = [
      ['lea.martin@atelier-nord.fr', 'Léa Martin', 'Cheffe de projet', 65],
      ['karim.benali@atelier-nord.fr', 'Karim Benali', 'Développeur senior', 72],
      ['sofia.rossi@atelier-nord.fr', 'Sofia Rossi', 'Designer produit', 60],
      ['thomas.leroy@atelier-nord.fr', 'Thomas Leroy', 'Consultant', 68],
    ].map(([email, name, job, rate]) => db.run(
      `INSERT INTO users (tenant_id,email,password_hash,full_name,role,job_title,hourly_rate,status)
       VALUES (?,?,?,?,?,?,?,?)`,
      [t, email, pw, name, 'staff', job, rate, 'active']
    ).lastId);

    const clients = [
      ['Groupe Verdier', 'Hélène Verdier', 'h.verdier@verdier.fr', 'Industrie', 'active'],
      ['Nordic Foods', 'Mads Larsen', 'mads@nordicfoods.dk', 'Agroalimentaire', 'active'],
      ['Studio Lumen', 'Antoine Picard', 'antoine@studiolumen.fr', 'Média', 'active'],
      ['Cabinet Delmas', 'Nadia Delmas', 'n.delmas@delmas-avocats.fr', 'Juridique', 'lead'],
      ['Transports Aurore', 'Yann Mercier', 'y.mercier@aurore-log.fr', 'Logistique', 'active'],
    ].map(([name, contact, email, industry, status]) => db.run(
      `INSERT INTO clients (tenant_id,name,contact_name,email,phone,address,industry,status,notes)
       VALUES (?,?,?,?,?,?,?,?,?)`,
      [t, name, contact, email, '+33 1 40 00 00 00', 'Paris, France', industry, status, null]
    ).lastId);

    // Comptes portail client
    db.run(
      `INSERT INTO users (tenant_id,email,password_hash,full_name,role,job_title,client_id,status)
       VALUES (?,?,?,?,?,?,?,?)`,
      [t, 'client@verdier.fr', pw, 'Hélène Verdier', 'client', 'Directrice achats', clients[0], 'active']
    );

    const projects = [
      [clients[0], 'Refonte portail fournisseurs', 'Plateforme B2B de commandes et suivi livraisons.', 'active', 85000, d(-60), d(45)],
      [clients[1], 'Audit chaîne logistique', 'Diagnostic des flux et recommandations.', 'active', 32000, d(-30), d(20)],
      [clients[2], 'Identité visuelle 2027', 'Nouvelle charte et déclinaisons digitales.', 'active', 24000, d(-15), d(60)],
      [clients[4], 'Application de suivi flotte', 'Suivi temps réel des véhicules.', 'planned', 120000, d(10), d(150)],
      [clients[0], 'Maintenance applicative', 'TMA sur les outils existants.', 'active', 48000, d(-200), d(160)],
    ].map(([c, name, desc, status, budget, s, e]) => db.run(
      `INSERT INTO projects (tenant_id,client_id,name,description,status,budget,start_date,end_date)
       VALUES (?,?,?,?,?,?,?,?)`, [t, c, name, desc, status, budget, s, e]
    ).lastId);

    const taskDefs = [
      [projects[0], 'Atelier de cadrage avec le client', staff[0], 'done', 'high', d(-40)],
      [projects[0], 'Maquettes des parcours de commande', staff[2], 'done', 'high', d(-20)],
      [projects[0], 'API de synchronisation ERP', staff[1], 'in_progress', 'urgent', d(3)],
      [projects[0], 'Tests d\'acceptation utilisateurs', staff[0], 'todo', 'normal', d(18)],
      [projects[1], 'Collecte des données logistiques', staff[3], 'in_progress', 'high', d(2)],
      [projects[1], 'Rapport de diagnostic', staff[3], 'todo', 'normal', d(12)],
      [projects[2], 'Recherche direction artistique', staff[2], 'review', 'normal', d(1)],
      [projects[2], 'Déclinaison web et print', staff[2], 'todo', 'low', d(30)],
      [projects[3], 'Rédaction du cahier des charges', staff[0], 'todo', 'high', d(8)],
      [projects[4], 'Correctifs sécurité Q4', staff[1], 'in_progress', 'urgent', d(-1)],
    ];
    for (const [p, title, a, status, prio, due] of taskDefs) {
      db.run(
        `INSERT INTO tasks (tenant_id,project_id,title,assignee_id,status,priority,due_date,completed_at)
         VALUES (?,?,?,?,?,?,?,?)`,
        [t, p, title, a, status, prio, due, status === 'done' ? new Date().toISOString() : null]
      );
    }

    // Temps saisis
    for (let i = 0; i < 40; i++) {
      const u = staff[i % staff.length];
      const p = projects[i % 3];
      db.run(
        `INSERT INTO time_entries (tenant_id,user_id,project_id,entry_date,hours,billable,note)
         VALUES (?,?,?,?,?,?,?)`,
        [t, u, p, d(-(i % 25)), [2, 3.5, 4, 6, 7.5][i % 5], 1, 'Travail sur le projet']
      );
    }

    // Factures
    const invDefs = [
      [clients[0], projects[0], 'FAC-2026-0001', 'invoice', 'paid', d(-90), d(-60), [
        ['Cadrage et ateliers', 1, 12000, 20], ['Conception UX/UI', 1, 18000, 20]]],
      [clients[1], projects[1], 'FAC-2026-0002', 'invoice', 'paid', d(-45), d(-15), [
        ['Audit logistique — phase 1', 1, 16000, 20]]],
      [clients[2], projects[2], 'FAC-2026-0003', 'invoice', 'sent', d(-10), d(20), [
        ['Direction artistique', 1, 9000, 20], ['Déclinaisons', 3, 1500, 20]]],
      [clients[0], projects[4], 'FAC-2026-0004', 'invoice', 'overdue', d(-50), d(-20), [
        ['TMA — forfait mensuel', 2, 4000, 20]]],
      [clients[4], projects[3], 'DEV-2026-0001', 'quote', 'sent', d(-5), d(25), [
        ['Application de suivi flotte', 1, 120000, 20]]],
    ];
    for (const [c, p, number, kind, status, issue, due, items] of invDefs) {
      const id = db.run(
        `INSERT INTO invoices (tenant_id,client_id,project_id,number,kind,status,issue_date,due_date,currency)
         VALUES (?,?,?,?,?,?,?,?,?)`, [t, c, p, number, kind, status, issue, due, 'EUR']
      ).lastId;
      for (const [desc, q, price, vat] of items) {
        db.run(`INSERT INTO invoice_items (invoice_id,description,quantity,unit_price,vat_rate) VALUES (?,?,?,?,?)`,
          [id, desc, q, price, vat]);
      }
    }

    // Notes de frais
    const expDefs = [
      [staff[0], d(-8), 'travel', 245.5, 'submitted', 'Train Paris–Lyon'],
      [staff[1], d(-6), 'software', 89.0, 'approved', 'Licence outil de tests'],
      [staff[2], d(-4), 'meals', 62.3, 'submitted', 'Déjeuner client'],
      [staff[3], d(-12), 'travel', 410.0, 'reimbursed', 'Déplacement Copenhague'],
    ];
    for (const [u, date, cat, amount, status, note] of expDefs) {
      db.run(`INSERT INTO expenses (tenant_id,user_id,expense_date,category,amount,status,note) VALUES (?,?,?,?,?,?,?)`,
        [t, u, date, cat, amount, status, note]);
    }

    // Congés
    const leaveDefs = [
      [staff[0], 'paid', d(14), d(21), 6, 'pending', 'Congés annuels'],
      [staff[1], 'remote', d(2), d(4), 3, 'approved', 'Télétravail'],
      [staff[2], 'sick', d(-3), d(-2), 2, 'approved', 'Arrêt maladie'],
    ];
    for (const [u, type, s, e, days, status, reason] of leaveDefs) {
      db.run(`INSERT INTO leave_requests (tenant_id,user_id,type,start_date,end_date,days,status,reason,decided_by)
              VALUES (?,?,?,?,?,?,?,?,?)`, [t, u, type, s, e, days, status, reason, status === 'approved' ? owner : null]);
    }

    // Tickets
    const ticketDefs = [
      [clients[0], projects[0], 'Erreur d\'export des commandes', 'open', 'high', staff[1], 'L\'export CSV renvoie une page blanche depuis ce matin.'],
      [clients[1], projects[1], 'Demande d\'accès supplémentaire', 'pending', 'normal', staff[3], 'Merci d\'ajouter deux utilisateurs de notre équipe.'],
      [clients[2], projects[2], 'Validation des maquettes', 'resolved', 'normal', staff[2], 'Les maquettes sont validées, merci !'],
    ];
    for (const [c, p, subject, status, prio, assignee, msg] of ticketDefs) {
      const id = db.run(
        `INSERT INTO tickets (tenant_id,client_id,project_id,subject,status,priority,assignee_id,created_by)
         VALUES (?,?,?,?,?,?,?,?)`, [t, c, p, subject, status, prio, assignee, owner]
      ).lastId;
      db.run('INSERT INTO ticket_messages (ticket_id,author_id,body) VALUES (?,?,?)', [id, owner, msg]);
    }

    // Documents — de vrais fichiers sont écrits sur disque pour que le bouton
    // « Ouvrir » fonctionne dès la démonstration (sinon la carte est inerte).
    const fs = require('fs');
    const path = require('path');
    const uploadDir = process.env.LEOPARDO_UPLOAD_DIR || path.join(db.DATA_DIR, 'uploads');
    if (!fs.existsSync(uploadDir)) fs.mkdirSync(uploadDir, { recursive: true });

    const docDefs = [
      [clients[0], 'Contrat cadre 2026.pdf', 'contract', 'Contrat cadre 2026 — Groupe Verdier\n\nPrestations : refonte du portail fournisseurs.\nDurée : 12 mois.\n'],
      [clients[0], 'Spécifications portail v2.pdf', 'spec', 'Spécifications fonctionnelles — Portail v2\n\n1. Authentification\n2. Suivi des commandes\n3. Facturation\n'],
      [clients[1], 'Rapport audit phase 1.pdf', 'report', 'Rapport d\'audit — Phase 1\n\nPoints relevés : 12\nPoints bloquants : 3\n'],
      [null, 'Modèle de devis.docx', 'template', 'Modèle de devis — Atelier Nord\n\nDésignation | Quantité | Prix unitaire | TVA\n'],
    ];
    for (const [c, name, cat, content] of docDefs) {
      const stored = `${Date.now()}-${Math.random().toString(36).slice(2, 10)}.txt`;
      fs.writeFileSync(path.join(uploadDir, stored), content, 'utf8');
      db.run(
        `INSERT INTO documents (tenant_id,client_id,name,category,file_url,mime_type,size_bytes,uploaded_by)
         VALUES (?,?,?,?,?,?,?,?)`,
        [t, c, name, cat, stored, 'text/plain', Buffer.byteLength(content), owner]
      );
    }

    db.run(`INSERT INTO activity_log (tenant_id,user_id,action,entity,entity_id,detail) VALUES (?,?,?,?,?,?)`,
      [t, owner, 'seed', 'tenant', t, 'Initialisation des données de démonstration']);
  });

  db.flush();
  console.log('Données de démonstration créées.');
  console.log('  Responsable : responsable@atelier-nord.fr / Leopardo2026!');
  console.log('  Collaborateur : lea.martin@atelier-nord.fr / Leopardo2026!');
  console.log('  Client : client@verdier.fr / Leopardo2026!');
}

main().catch((e) => { console.error(e); process.exit(1); });
