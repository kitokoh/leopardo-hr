'use strict';
/**
 * API REST — Leopardo Business Suite.
 * Toutes les routes sont isolées par tenant (req.user.tenant_id).
 */
const express = require('express');
const fs = require('fs');
const path = require('path');
const multer = require('multer');
const db = require('./db');
const auth = require('./auth');
const pdf = require('./pdf');
const mailer = require('./mailer');

const router = express.Router();

/* ------------------------------------------------------------------ */
/* Téléversement de fichiers                                           */
/* ------------------------------------------------------------------ */
const UPLOAD_DIR = process.env.LEOPARDO_UPLOAD_DIR || path.join(db.DATA_DIR, 'uploads');
const MAX_UPLOAD_BYTES = 10 * 1024 * 1024; // 10 Mo

function ensureUploadDir() {
  if (!fs.existsSync(UPLOAD_DIR)) fs.mkdirSync(UPLOAD_DIR, { recursive: true });
}

const upload = multer({
  storage: multer.diskStorage({
    destination: (req, file, cb) => {
      ensureUploadDir();
      cb(null, UPLOAD_DIR);
    },
    // Nom de fichier opaque : jamais le nom fourni par le client (traversée de
    // répertoire, collision, caractères exotiques). L'extension est conservée
    // pour que le navigateur sache l'ouvrir.
    filename: (req, file, cb) => {
      const ext = path.extname(file.originalname || '').slice(0, 12).replace(/[^.a-zA-Z0-9]/g, '');
      const unique = `${Date.now()}-${Math.random().toString(36).slice(2, 10)}${ext}`;
      cb(null, unique);
    },
  }),
  limits: { fileSize: MAX_UPLOAD_BYTES, files: 1 },
});

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */
const num = (v, d = 0) => (v === undefined || v === null || v === '' ? d : Number(v));
const str = (v) => (v === undefined || v === null ? null : String(v).trim());
const today = () => new Date().toISOString().slice(0, 10);

/**
 * Sémantique de mise à jour PARTIELLE : un champ absent du corps de requête
 * conserve sa valeur actuelle. Sans cela, un formulaire qui n'envoie pas tous
 * les champs écrasait les autres avec NULL (perte de données silencieuse).
 */
const has = (v) => v !== undefined && v !== null;
const pick = (v, fallback) => (has(v) ? str(v) : fallback);
const pickNum = (v, fallback) => (has(v) && v !== '' ? Number(v) : fallback);

function logActivity(tenantId, userId, action, entity, entityId, detail) {
  db.run(
    `INSERT INTO activity_log (tenant_id, user_id, action, entity, entity_id, detail)
     VALUES (?,?,?,?,?,?)`,
    [tenantId, userId || null, action, entity || null, entityId || null, detail || null]
  );
}

function bad(res, msg, code = 400) {
  return res.status(code).json({ error: msg });
}

/** Vérifie qu'une ligne appartient bien au tenant courant. */
function owned(table, id, tenantId) {
  return db.get(`SELECT * FROM ${table} WHERE id = ? AND tenant_id = ?`, [id, tenantId]);
}

/* ------------------------------------------------------------------ */
/* Session                                                             */
/* ------------------------------------------------------------------ */
/*
 * Limitation de débit sur la connexion : sans elle, un attaquant peut essayer
 * des milliers de mots de passe. Compteur en mémoire par (email + IP), fenêtre
 * glissante de 15 min, 10 échecs maximum. Volontairement simple : le processus
 * est unique et l'objectif est de casser le bourrage d'identifiants.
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
  const email = str(req.body.email);
  const password = str(req.body.password);
  if (!email || !password) return bad(res, 'Email et mot de passe requis');
  const key = loginKey(req, email);
  if (tooManyFailures(key)) {
    return bad(res, 'Trop de tentatives échouées. Réessayez dans quelques minutes.', 429);
  }
  const user = db.get('SELECT * FROM users WHERE lower(email) = lower(?)', [email]);
  if (!user || !auth.verifyPassword(password, user.password_hash)) {
    recordFailure(key);
    return bad(res, 'Identifiants invalides', 401);
  }
  loginFailures.delete(key);
  if (user.status !== 'active') return bad(res, 'Compte désactivé', 403);
  db.run(`UPDATE users SET last_login_at = datetime('now') WHERE id = ?`, [user.id]);
  auth.setSession(res, user);
  logActivity(user.tenant_id, user.id, 'login', 'user', user.id, null);
  delete user.password_hash;
  res.json({ user });
});

router.post('/auth/logout', (req, res) => {
  auth.clearSession(res);
  res.json({ ok: true });
});

router.get('/auth/me', auth.requireAuth, (req, res) => {
  res.json({ user: req.user });
});

router.post('/auth/password', auth.requireAuth, (req, res) => {
  const { current, next } = req.body;
  const row = db.get('SELECT password_hash FROM users WHERE id = ?', [req.user.id]);
  if (!auth.verifyPassword(str(current) || '', row.password_hash)) {
    return bad(res, 'Mot de passe actuel incorrect');
  }
  if (!next || String(next).length < 8) return bad(res, 'Le nouveau mot de passe doit faire 8 caractères minimum');
  db.run('UPDATE users SET password_hash = ? WHERE id = ?', [auth.hashPassword(String(next)), req.user.id]);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Tableau de bord                                                     */
/* ------------------------------------------------------------------ */
router.get('/dashboard', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  // Un collaborateur ne pilote pas l'entreprise : il ne doit voir ni le
  // chiffre d'affaires, ni les congés/frais de ses collègues, ni le journal
  // d'activité. Ses compteurs sont restreints à son propre périmètre.
  const isStaff = req.user.role === 'staff';
  const clientId = req.user.client_id;

  const scope = isClient ? 'AND client_id = ?' : '';
  const p = isClient ? [t, clientId] : [t];

  const revenue = isStaff ? { total: 0 } : db.get(
    `SELECT COALESCE(SUM(ii.quantity * ii.unit_price), 0) AS total
       FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
      WHERE i.tenant_id = ? AND i.kind = 'invoice' AND i.status = 'paid' ${isClient ? 'AND i.client_id = ?' : ''}`,
    p
  );
  const outstanding = isStaff ? { total: 0, count: 0 } : db.get(
    `SELECT COALESCE(SUM(ii.quantity * ii.unit_price), 0) AS total, COUNT(DISTINCT i.id) AS count
       FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
      WHERE i.tenant_id = ? AND i.kind = 'invoice' AND i.status IN ('sent','overdue') ${isClient ? 'AND i.client_id = ?' : ''}`,
    p
  );
  const clientsCount = isClient ? 1 : (db.get('SELECT COUNT(*) AS c FROM clients WHERE tenant_id = ?', [t]) || {}).c;
  const openTasks = db.get(
    `SELECT COUNT(*) AS c FROM tasks WHERE tenant_id = ? AND status != 'done'
       ${isClient ? 'AND project_id IN (SELECT id FROM projects WHERE client_id = ?)' : ''}
       ${isStaff ? 'AND assignee_id = ?' : ''}`,
    isClient ? [t, clientId] : isStaff ? [t, req.user.id] : [t]
  );
  const openTickets = db.get(
    `SELECT COUNT(*) AS c FROM tickets WHERE tenant_id = ? AND status IN ('open','pending') ${isClient ? 'AND client_id = ?' : ''}`,
    p
  );
  const pendingLeave = isClient ? { c: 0 } : db.get(
    `SELECT COUNT(*) AS c FROM leave_requests WHERE tenant_id = ? AND status = 'pending' ${isStaff ? 'AND user_id = ?' : ''}`,
    isStaff ? [t, req.user.id] : [t]
  );
  const pendingExpenses = isClient ? { c: 0 } : db.get(
    `SELECT COUNT(*) AS c FROM expenses WHERE tenant_id = ? AND status = 'submitted' ${isStaff ? 'AND user_id = ?' : ''}`,
    isStaff ? [t, req.user.id] : [t]
  );
  const hoursMonth = db.get(
    `SELECT COALESCE(SUM(hours),0) AS h FROM time_entries
      WHERE tenant_id = ? AND substr(entry_date,1,7) = ?
      ${isClient ? 'AND project_id IN (SELECT id FROM projects WHERE client_id = ?)' : ''}
      ${isStaff ? 'AND user_id = ?' : ''}`,
    isClient ? [t, today().slice(0, 7), clientId]
      : isStaff ? [t, today().slice(0, 7), req.user.id]
      : [t, today().slice(0, 7)]
  );

  const recentActivity = isClient || isStaff ? [] : db.all(
    `SELECT a.*, u.full_name AS user_name FROM activity_log a
       LEFT JOIN users u ON u.id = a.user_id
      WHERE a.tenant_id = ? ORDER BY a.id DESC LIMIT 8`, [t]
  );

  const revenueByMonth = isStaff ? [] : db.all(
    `SELECT substr(i.issue_date,1,7) AS month,
            COALESCE(SUM(ii.quantity * ii.unit_price),0) AS total
       FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.id
      WHERE i.tenant_id = ? AND i.kind='invoice' AND i.status='paid' ${isClient ? 'AND i.client_id = ?' : ''}
      GROUP BY month ORDER BY month DESC LIMIT 6`,
    p
  ).reverse();

  const tasksByStatus = db.all(
    `SELECT status, COUNT(*) AS c FROM tasks WHERE tenant_id = ?
       ${isClient ? 'AND project_id IN (SELECT id FROM projects WHERE client_id = ?)' : ''}
       ${isStaff ? 'AND assignee_id = ?' : ''} GROUP BY status`,
    isClient ? [t, clientId] : isStaff ? [t, req.user.id] : [t]
  );

  res.json({
    kpis: {
      revenue: revenue.total,
      outstanding: outstanding.total,
      outstandingCount: outstanding.count,
      clients: clientsCount,
      openTasks: openTasks.c,
      openTickets: openTickets.c,
      pendingLeave: pendingLeave.c,
      pendingExpenses: pendingExpenses.c,
      hoursMonth: hoursMonth.h,
    },
    revenueByMonth,
    tasksByStatus,
    recentActivity: isClient ? [] : recentActivity,
  });
});

/* ------------------------------------------------------------------ */
/* Clients                                                             */
/* ------------------------------------------------------------------ */
router.get('/clients', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  if (req.user.role === 'client') {
    return res.json(db.all('SELECT * FROM clients WHERE id = ? AND tenant_id = ?', [req.user.client_id, t]));
  }
  const q = str(req.query.q);
  const rows = q
    ? db.all(`SELECT * FROM clients WHERE tenant_id = ? AND (name LIKE ? OR contact_name LIKE ? OR email LIKE ?) ORDER BY name`,
        [t, `%${q}%`, `%${q}%`, `%${q}%`])
    : db.all('SELECT * FROM clients WHERE tenant_id = ? ORDER BY name', [t]);
  res.json(rows);
});

router.post('/clients', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const name = str(req.body.name);
  if (!name) return bad(res, 'Le nom du client est requis');
  const r = db.run(
    `INSERT INTO clients (tenant_id,name,contact_name,email,phone,address,vat_number,website,industry,status,notes)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)`,
    [t, name, str(req.body.contact_name), str(req.body.email), str(req.body.phone),
     str(req.body.address), str(req.body.vat_number), str(req.body.website),
     str(req.body.industry), str(req.body.status) || 'active', str(req.body.notes)]
  );
  logActivity(t, req.user.id, 'create', 'client', r.lastId, name);
  res.status(201).json(db.get('SELECT * FROM clients WHERE id = ?', [r.lastId]));
});

router.put('/clients/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const c = owned('clients', req.params.id, t);
  if (!c) return bad(res, 'Client introuvable', 404);
  db.run(
    `UPDATE clients SET name=?, contact_name=?, email=?, phone=?, address=?, vat_number=?, website=?, industry=?, status=?, notes=? WHERE id=?`,
    [pick(req.body.name, c.name) || c.name, pick(req.body.contact_name, c.contact_name),
     pick(req.body.email, c.email), pick(req.body.phone, c.phone),
     pick(req.body.address, c.address), pick(req.body.vat_number, c.vat_number),
     pick(req.body.website, c.website), pick(req.body.industry, c.industry),
     pick(req.body.status, c.status) || c.status, pick(req.body.notes, c.notes), c.id]
  );
  logActivity(t, req.user.id, 'update', 'client', c.id, c.name);
  res.json(db.get('SELECT * FROM clients WHERE id = ?', [c.id]));
});

router.delete('/clients/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const c = owned('clients', req.params.id, t);
  if (!c) return bad(res, 'Client introuvable', 404);
  db.run('DELETE FROM clients WHERE id = ?', [c.id]);
  logActivity(t, req.user.id, 'delete', 'client', c.id, c.name);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Projets                                                             */
/* ------------------------------------------------------------------ */
router.get('/projects', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const rows = db.all(
    `SELECT p.*, c.name AS client_name,
            (SELECT COUNT(*) FROM tasks tk WHERE tk.project_id = p.id) AS task_count,
            (SELECT COUNT(*) FROM tasks tk WHERE tk.project_id = p.id AND tk.status='done') AS done_count
       FROM projects p LEFT JOIN clients c ON c.id = p.client_id
      WHERE p.tenant_id = ? ${isClient ? 'AND p.client_id = ?' : ''}
      ORDER BY p.created_at DESC`,
    isClient ? [t, req.user.client_id] : [t]
  );
  res.json(rows);
});

router.post('/projects', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const name = str(req.body.name);
  if (!name) return bad(res, 'Le nom du projet est requis');
  const r = db.run(
    `INSERT INTO projects (tenant_id,client_id,name,description,status,budget,start_date,end_date)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, req.body.client_id ? num(req.body.client_id) : null, name, str(req.body.description),
     str(req.body.status) || 'active', num(req.body.budget), str(req.body.start_date), str(req.body.end_date)]
  );
  logActivity(t, req.user.id, 'create', 'project', r.lastId, name);
  res.status(201).json(db.get('SELECT * FROM projects WHERE id = ?', [r.lastId]));
});

router.put('/projects/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const p = owned('projects', req.params.id, t);
  if (!p) return bad(res, 'Projet introuvable', 404);
  db.run(
    `UPDATE projects SET client_id=?, name=?, description=?, status=?, budget=?, start_date=?, end_date=? WHERE id=?`,
    [has(req.body.client_id) ? (req.body.client_id ? num(req.body.client_id) : null) : p.client_id,
     pick(req.body.name, p.name) || p.name,
     pick(req.body.description, p.description), pick(req.body.status, p.status) || p.status,
     pickNum(req.body.budget, p.budget),
     pick(req.body.start_date, p.start_date), pick(req.body.end_date, p.end_date), p.id]
  );
  logActivity(t, req.user.id, 'update', 'project', p.id, p.name);
  res.json(db.get('SELECT * FROM projects WHERE id = ?', [p.id]));
});

router.delete('/projects/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const p = owned('projects', req.params.id, t);
  if (!p) return bad(res, 'Projet introuvable', 404);
  db.run('DELETE FROM projects WHERE id = ?', [p.id]);
  logActivity(t, req.user.id, 'delete', 'project', p.id, p.name);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Tâches                                                              */
/* ------------------------------------------------------------------ */
router.get('/tasks', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const isStaff = req.user.role === 'staff';
  const rows = db.all(
    `SELECT tk.*, p.name AS project_name, u.full_name AS assignee_name
       FROM tasks tk
       LEFT JOIN projects p ON p.id = tk.project_id
       LEFT JOIN users u ON u.id = tk.assignee_id
      WHERE tk.tenant_id = ? ${isClient ? 'AND p.client_id = ?' : ''}
      ORDER BY CASE tk.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END,
               tk.due_date IS NULL, tk.due_date`,
    isClient ? [t, req.user.client_id] : [t]
  );
  // Le collaborateur voit ses tâches ET celles de ses projets (pour pouvoir
  // collaborer), mais l'écran « Mes tâches » filtre côté client sur assignee.
  res.json(rows);
});

router.post('/tasks', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const title = str(req.body.title);
  if (!title) return bad(res, 'Le titre de la tâche est requis');
  const r = db.run(
    `INSERT INTO tasks (tenant_id,project_id,title,description,assignee_id,status,priority,due_date)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, req.body.project_id ? num(req.body.project_id) : null, title, str(req.body.description),
     req.body.assignee_id ? num(req.body.assignee_id) : null, str(req.body.status) || 'todo',
     str(req.body.priority) || 'normal', str(req.body.due_date)]
  );
  logActivity(t, req.user.id, 'create', 'task', r.lastId, title);
  res.status(201).json(db.get('SELECT * FROM tasks WHERE id = ?', [r.lastId]));
});

router.put('/tasks/:id', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const task = owned('tasks', req.params.id, t);
  if (!task) return bad(res, 'Tâche introuvable', 404);
  // Un collaborateur ne peut modifier que ses tâches ; le client ne peut rien modifier.
  if (req.user.role === 'client') return bad(res, 'Accès refusé', 403);
  if (req.user.role === 'staff' && task.assignee_id !== req.user.id) {
    return bad(res, 'Vous ne pouvez modifier que vos propres tâches', 403);
  }
  const status = str(req.body.status) || task.status;
  const completedAt = status === 'done' ? (task.completed_at || new Date().toISOString()) : null;
  db.run(
    `UPDATE tasks SET title=?, description=?, assignee_id=?, status=?, priority=?, due_date=?, completed_at=? WHERE id=?`,
    [pick(req.body.title, task.title) || task.title, pick(req.body.description, task.description),
     has(req.body.assignee_id) ? (req.body.assignee_id ? num(req.body.assignee_id) : null) : task.assignee_id,
     status, pick(req.body.priority, task.priority) || task.priority,
     pick(req.body.due_date, task.due_date), completedAt, task.id]
  );
  logActivity(t, req.user.id, 'update', 'task', task.id, `${task.title} → ${status}`);
  res.json(db.get('SELECT * FROM tasks WHERE id = ?', [task.id]));
});

router.delete('/tasks/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const task = owned('tasks', req.params.id, t);
  if (!task) return bad(res, 'Tâche introuvable', 404);
  db.run('DELETE FROM tasks WHERE id = ?', [task.id]);
  logActivity(t, req.user.id, 'delete', 'task', task.id, task.title);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Temps                                                               */
/* ------------------------------------------------------------------ */
router.get('/time', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const isStaff = req.user.role === 'staff';
  const rows = db.all(
    `SELECT te.*, u.full_name AS user_name, p.name AS project_name
       FROM time_entries te
       LEFT JOIN users u ON u.id = te.user_id
       LEFT JOIN projects p ON p.id = te.project_id
      WHERE te.tenant_id = ?
        ${isClient ? 'AND p.client_id = ?' : ''}
        ${isStaff ? 'AND te.user_id = ?' : ''}
      ORDER BY te.entry_date DESC, te.id DESC LIMIT 300`,
    isClient ? [t, req.user.client_id] : isStaff ? [t, req.user.id] : [t]
  );
  res.json(rows);
});

router.post('/time', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const hours = num(req.body.hours);
  if (!hours || hours <= 0 || hours > 24) return bad(res, 'Nombre d\'heures invalide (0–24)');
  const r = db.run(
    `INSERT INTO time_entries (tenant_id,user_id,project_id,task_id,entry_date,hours,billable,note)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, req.user.id, req.body.project_id ? num(req.body.project_id) : null,
     req.body.task_id ? num(req.body.task_id) : null, str(req.body.entry_date) || today(),
     hours, req.body.billable === false || req.body.billable === 0 ? 0 : 1, str(req.body.note)]
  );
  logActivity(t, req.user.id, 'create', 'time', r.lastId, `${hours} h`);
  res.status(201).json(db.get('SELECT * FROM time_entries WHERE id = ?', [r.lastId]));
});

router.delete('/time/:id', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const e = owned('time_entries', req.params.id, t);
  if (!e) return bad(res, 'Entrée introuvable', 404);
  if (req.user.role === 'staff' && e.user_id !== req.user.id) return bad(res, 'Accès refusé', 403);
  if (req.user.role === 'client') return bad(res, 'Accès refusé', 403);
  db.run('DELETE FROM time_entries WHERE id = ?', [e.id]);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Factures & devis                                                    */
/* ------------------------------------------------------------------ */
function invoiceWithItems(id, tenantId) {
  const inv = db.get(
    `SELECT i.*, c.name AS client_name, p.name AS project_name
       FROM invoices i JOIN clients c ON c.id = i.client_id
       LEFT JOIN projects p ON p.id = i.project_id
      WHERE i.id = ? AND i.tenant_id = ?`, [id, tenantId]
  );
  if (!inv) return null;
  inv.items = db.all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [id]);
  inv.total = inv.items.reduce((s, it) => s + it.quantity * it.unit_price, 0);
  inv.vat = inv.items.reduce((s, it) => s + it.quantity * it.unit_price * (it.vat_rate / 100), 0);
  inv.totalWithVat = inv.total + inv.vat;
  return inv;
}

router.get('/invoices', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const rows = db.all(
    `SELECT i.*, c.name AS client_name,
            (SELECT COALESCE(SUM(quantity*unit_price),0) FROM invoice_items WHERE invoice_id = i.id) AS total
       FROM invoices i JOIN clients c ON c.id = i.client_id
      WHERE i.tenant_id = ? ${isClient ? 'AND i.client_id = ?' : ''}
      ORDER BY i.issue_date DESC, i.id DESC`,
    isClient ? [t, req.user.client_id] : [t]
  );
  res.json(rows);
});

router.get('/invoices/:id', auth.requireAuth, (req, res) => {
  const inv = invoiceWithItems(req.params.id, req.user.tenant_id);
  if (!inv) return bad(res, 'Document introuvable', 404);
  if (req.user.role === 'client' && inv.client_id !== req.user.client_id) return bad(res, 'Accès refusé', 403);
  res.json(inv);
});

function nextNumber(tenantId, kind) {
  const prefix = kind === 'quote' ? 'DEV' : 'FAC';
  const year = new Date().getFullYear();
  const row = db.get(
    `SELECT COUNT(*) AS c FROM invoices WHERE tenant_id = ? AND kind = ? AND number LIKE ?`,
    [tenantId, kind, `${prefix}-${year}-%`]
  );
  return `${prefix}-${year}-${String((row.c || 0) + 1).padStart(4, '0')}`;
}

router.post('/invoices', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const clientId = num(req.body.client_id);
  if (!clientId || !owned('clients', clientId, t)) return bad(res, 'Client invalide');
  const kind = req.body.kind === 'quote' ? 'quote' : 'invoice';
  const items = Array.isArray(req.body.items) ? req.body.items.filter((i) => str(i.description)) : [];
  if (!items.length) return bad(res, 'Au moins une ligne est requise');

  const created = db.transaction(() => {
    const number = str(req.body.number) || nextNumber(t, kind);
    const r = db.run(
      `INSERT INTO invoices (tenant_id,client_id,project_id,number,kind,status,issue_date,due_date,currency,notes)
       VALUES (?,?,?,?,?,?,?,?,?,?)`,
      [t, clientId, req.body.project_id ? num(req.body.project_id) : null, number, kind,
       str(req.body.status) || 'draft', str(req.body.issue_date) || today(), str(req.body.due_date),
       str(req.body.currency) || req.user.tenant_currency || 'EUR', str(req.body.notes)]
    );
    for (const it of items) {
      db.run(
        `INSERT INTO invoice_items (invoice_id,description,quantity,unit_price,vat_rate) VALUES (?,?,?,?,?)`,
        [r.lastId, str(it.description), num(it.quantity, 1), num(it.unit_price), num(it.vat_rate, 20)]
      );
    }
    return r.lastId;
  });
  logActivity(t, req.user.id, 'create', kind, created, null);
  res.status(201).json(invoiceWithItems(created, t));
});

router.put('/invoices/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const inv = owned('invoices', req.params.id, t);
  if (!inv) return bad(res, 'Document introuvable', 404);
  db.transaction(() => {
    db.run(
      `UPDATE invoices SET status=?, issue_date=?, due_date=?, notes=?, project_id=? WHERE id=?`,
      [str(req.body.status) || inv.status, str(req.body.issue_date) || inv.issue_date,
       str(req.body.due_date), str(req.body.notes),
       req.body.project_id ? num(req.body.project_id) : inv.project_id, inv.id]
    );
    if (Array.isArray(req.body.items)) {
      db.run('DELETE FROM invoice_items WHERE invoice_id = ?', [inv.id]);
      for (const it of req.body.items.filter((i) => str(i.description))) {
        db.run(
          `INSERT INTO invoice_items (invoice_id,description,quantity,unit_price,vat_rate) VALUES (?,?,?,?,?)`,
          [inv.id, str(it.description), num(it.quantity, 1), num(it.unit_price), num(it.vat_rate, 20)]
        );
      }
    }
  });
  logActivity(t, req.user.id, 'update', 'invoice', inv.id, `${inv.number} → ${str(req.body.status) || inv.status}`);
  res.json(invoiceWithItems(inv.id, t));
});

router.delete('/invoices/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const inv = owned('invoices', req.params.id, t);
  if (!inv) return bad(res, 'Document introuvable', 404);
  db.run('DELETE FROM invoices WHERE id = ?', [inv.id]);
  logActivity(t, req.user.id, 'delete', 'invoice', inv.id, inv.number);
  res.json({ ok: true });
});

/**
 * Export PDF d'une facture ou d'un devis.
 *
 * Le PDF est produit à la volée depuis les données en base (jamais depuis un
 * fichier stocké) : il reflète donc toujours l'état courant du document, et
 * aucun fichier n'est à nettoyer. Le contrôle d'accès est le même que pour
 * `GET /invoices/:id` — un client ne peut exporter que ses propres documents.
 */
router.get('/invoices/:id/pdf', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const inv = invoiceWithItems(req.params.id, t);
  if (!inv) return bad(res, 'Document introuvable', 404);
  if (req.user.role === 'client' && inv.client_id !== req.user.client_id) {
    return bad(res, 'Accès refusé', 403);
  }
  const tenant = db.get('SELECT * FROM tenants WHERE id = ?', [t]);
  const buffer = pdf.renderInvoicePdf(inv, tenant);
  const filename = `${inv.number || 'document'}.pdf`;
  res.setHeader('Content-Type', 'application/pdf');
  res.setHeader('Content-Disposition', `inline; filename="${filename}"`);
  res.setHeader('Content-Length', buffer.length);
  res.setHeader('Cache-Control', 'private, no-store');
  res.end(buffer);
});

/* ------------------------------------------------------------------ */
/* Notes de frais                                                      */
/* ------------------------------------------------------------------ */
router.get('/expenses', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  if (isClient) return res.json([]);
  const rows = db.all(
    `SELECT e.*, u.full_name AS user_name FROM expenses e
       LEFT JOIN users u ON u.id = e.user_id
      WHERE e.tenant_id = ? ${req.user.role === 'staff' ? 'AND e.user_id = ?' : ''}
      ORDER BY e.expense_date DESC, e.id DESC`,
    req.user.role === 'staff' ? [t, req.user.id] : [t]
  );
  res.json(rows);
});

router.post('/expenses', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const amount = num(req.body.amount);
  if (!amount || amount <= 0) return bad(res, 'Montant invalide');
  const r = db.run(
    `INSERT INTO expenses (tenant_id,user_id,expense_date,category,amount,currency,status,note,receipt_url)
     VALUES (?,?,?,?,?,?,?,?,?)`,
    [t, req.user.id, str(req.body.expense_date) || today(), str(req.body.category) || 'other',
     amount, str(req.body.currency) || req.user.tenant_currency || 'EUR',
     str(req.body.status) || 'submitted', str(req.body.note), str(req.body.receipt_url)]
  );
  logActivity(t, req.user.id, 'create', 'expense', r.lastId, `${amount}`);
  res.status(201).json(db.get('SELECT * FROM expenses WHERE id = ?', [r.lastId]));
});

router.put('/expenses/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const e = owned('expenses', req.params.id, t);
  if (!e) return bad(res, 'Note de frais introuvable', 404);
  const status = str(req.body.status) || e.status;
  db.run('UPDATE expenses SET status=?, note=? WHERE id=?', [status, pick(req.body.note, e.note), e.id]);
  logActivity(t, req.user.id, 'update', 'expense', e.id, status);
  res.json(db.get('SELECT * FROM expenses WHERE id = ?', [e.id]));
});

/* ------------------------------------------------------------------ */
/* Congés                                                              */
/* ------------------------------------------------------------------ */
router.get('/leave', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  if (req.user.role === 'client') return res.json([]);
  const rows = db.all(
    `SELECT l.*, u.full_name AS user_name FROM leave_requests l
       LEFT JOIN users u ON u.id = l.user_id
      WHERE l.tenant_id = ? ${req.user.role === 'staff' ? 'AND l.user_id = ?' : ''}
      ORDER BY l.start_date DESC, l.id DESC`,
    req.user.role === 'staff' ? [t, req.user.id] : [t]
  );
  res.json(rows);
});

router.post('/leave', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const start = str(req.body.start_date);
  const end = str(req.body.end_date) || start;
  if (!start) return bad(res, 'Date de début requise');
  const days = Math.max(1, Math.round((new Date(end) - new Date(start)) / 86400000) + 1);
  const r = db.run(
    `INSERT INTO leave_requests (tenant_id,user_id,type,start_date,end_date,days,status,reason)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, req.user.id, str(req.body.type) || 'paid', start, end, days, 'pending', str(req.body.reason)]
  );
  logActivity(t, req.user.id, 'create', 'leave', r.lastId, `${days} j`);
  res.status(201).json(db.get('SELECT * FROM leave_requests WHERE id = ?', [r.lastId]));
});

router.put('/leave/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const l = owned('leave_requests', req.params.id, t);
  if (!l) return bad(res, 'Demande introuvable', 404);
  const status = str(req.body.status);
  if (!['approved', 'rejected', 'cancelled', 'pending'].includes(status)) return bad(res, 'Statut invalide');
  db.run('UPDATE leave_requests SET status=?, decided_by=? WHERE id=?', [status, req.user.id, l.id]);
  logActivity(t, req.user.id, 'update', 'leave', l.id, status);
  res.json(db.get('SELECT * FROM leave_requests WHERE id = ?', [l.id]));
});

/* ------------------------------------------------------------------ */
/* Tickets support                                                     */
/* ------------------------------------------------------------------ */
router.get('/tickets', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const rows = db.all(
    `SELECT tk.*, c.name AS client_name, u.full_name AS assignee_name,
            (SELECT COUNT(*) FROM ticket_messages m WHERE m.ticket_id = tk.id) AS message_count
       FROM tickets tk JOIN clients c ON c.id = tk.client_id
       LEFT JOIN users u ON u.id = tk.assignee_id
      WHERE tk.tenant_id = ? ${isClient ? 'AND tk.client_id = ?' : ''}
      ORDER BY CASE tk.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END,
               tk.updated_at DESC`,
    isClient ? [t, req.user.client_id] : [t]
  );
  res.json(rows);
});

router.get('/tickets/:id', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const tk = db.get(
    `SELECT tk.*, c.name AS client_name FROM tickets tk JOIN clients c ON c.id = tk.client_id
      WHERE tk.id = ? AND tk.tenant_id = ?`, [req.params.id, t]
  );
  if (!tk) return bad(res, 'Ticket introuvable', 404);
  if (req.user.role === 'client' && tk.client_id !== req.user.client_id) return bad(res, 'Accès refusé', 403);
  tk.messages = db.all(
    `SELECT m.*, u.full_name AS author_name, u.role AS author_role
       FROM ticket_messages m LEFT JOIN users u ON u.id = m.author_id
      WHERE m.ticket_id = ? ORDER BY m.id`, [tk.id]
  );
  res.json(tk);
});

router.post('/tickets', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const subject = str(req.body.subject);
  if (!subject) return bad(res, 'Le sujet est requis');
  let clientId = req.user.role === 'client' ? req.user.client_id : num(req.body.client_id);
  if (!clientId || !owned('clients', clientId, t)) return bad(res, 'Client invalide');
  const r = db.run(
    `INSERT INTO tickets (tenant_id,client_id,project_id,subject,status,priority,assignee_id,created_by)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, clientId, req.body.project_id ? num(req.body.project_id) : null, subject,
     'open', str(req.body.priority) || 'normal',
     req.body.assignee_id ? num(req.body.assignee_id) : null, req.user.id]
  );
  if (str(req.body.message)) {
    db.run('INSERT INTO ticket_messages (ticket_id,author_id,body) VALUES (?,?,?)',
      [r.lastId, req.user.id, str(req.body.message)]);
  }
  logActivity(t, req.user.id, 'create', 'ticket', r.lastId, subject);
  res.status(201).json(db.get('SELECT * FROM tickets WHERE id = ?', [r.lastId]));
});

router.post('/tickets/:id/messages', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const tk = db.get('SELECT * FROM tickets WHERE id = ? AND tenant_id = ?', [req.params.id, t]);
  if (!tk) return bad(res, 'Ticket introuvable', 404);
  if (req.user.role === 'client' && tk.client_id !== req.user.client_id) return bad(res, 'Accès refusé', 403);
  const body = str(req.body.body);
  if (!body) return bad(res, 'Message vide');
  db.run('INSERT INTO ticket_messages (ticket_id,author_id,body) VALUES (?,?,?)', [tk.id, req.user.id, body]);
  db.run(`UPDATE tickets SET updated_at = datetime('now'), status = CASE WHEN status='closed' THEN 'open' ELSE status END WHERE id = ?`, [tk.id]);
  // Une réponse sur un ticket fermé le rouvre : c'est un changement de statut,
  // le client doit en être informé comme pour toute autre transition.
  if (tk.status === 'closed') {
    const reopened = db.get('SELECT * FROM tickets WHERE id = ?', [tk.id]);
    mailer.notifyTicketStatus({
      tenantId: t, ticket: reopened, previousStatus: 'closed', actorName: req.user.full_name,
    }).catch((e) => console.error('[tickets] notification :', e.message));
  }
  res.status(201).json({ ok: true });
});

router.put('/tickets/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const tk = owned('tickets', req.params.id, t);
  if (!tk) return bad(res, 'Ticket introuvable', 404);
  const nextStatus = str(req.body.status) || tk.status;
  db.run(
    `UPDATE tickets SET status=?, priority=?, assignee_id=?, updated_at=datetime('now') WHERE id=?`,
    [nextStatus, str(req.body.priority) || tk.priority,
     req.body.assignee_id ? num(req.body.assignee_id) : tk.assignee_id, tk.id]
  );
  logActivity(t, req.user.id, 'update', 'ticket', tk.id, nextStatus);

  // Notification du client : uniquement si le statut a réellement changé.
  // Volontairement non bloquante — un serveur SMTP en panne ne doit pas faire
  // échouer la mise à jour du ticket.
  if (nextStatus !== tk.status) {
    const updated = db.get('SELECT * FROM tickets WHERE id = ?', [tk.id]);
    mailer.notifyTicketStatus({
      tenantId: t, ticket: updated, previousStatus: tk.status, actorName: req.user.full_name,
    }).catch((e) => console.error('[tickets] notification :', e.message));
  }

  res.json(db.get('SELECT * FROM tickets WHERE id = ?', [tk.id]));
});

/* ------------------------------------------------------------------ */
/* Documents                                                           */
/* ------------------------------------------------------------------ */
router.get('/documents', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const isClient = req.user.role === 'client';
  const rows = db.all(
    `SELECT d.*, c.name AS client_name, u.full_name AS uploader_name
       FROM documents d LEFT JOIN clients c ON c.id = d.client_id
       LEFT JOIN users u ON u.id = d.uploaded_by
      WHERE d.tenant_id = ? ${isClient ? 'AND d.client_id = ?' : ''}
      ORDER BY d.id DESC`,
    isClient ? [t, req.user.client_id] : [t]
  );
  res.json(rows);
});

router.post('/documents', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const name = str(req.body.name);
  if (!name) return bad(res, 'Le nom du document est requis');
  const r = db.run(
    `INSERT INTO documents (tenant_id,client_id,name,category,file_url,mime_type,size_bytes,uploaded_by)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, req.body.client_id ? num(req.body.client_id) : null, name, str(req.body.category) || 'general',
     str(req.body.file_url), str(req.body.mime_type), num(req.body.size_bytes), req.user.id]
  );
  logActivity(t, req.user.id, 'create', 'document', r.lastId, name);
  res.status(201).json(db.get('SELECT * FROM documents WHERE id = ?', [r.lastId]));
});

/**
 * Téléversement réel d'un fichier (multipart/form-data, champ `file`).
 * Le fichier est stocké hors du dossier public et servi uniquement par la
 * route authentifiée ci-dessous : un document client ne doit jamais être
 * accessible à qui possède l'URL.
 */
router.post('/documents/upload', auth.requireAuth, auth.requireRole('owner', 'staff'), upload.single('file'), (req, res) => {
  const t = req.user.tenant_id;
  if (!req.file) return bad(res, 'Aucun fichier reçu');
  const name = str(req.body.name) || req.file.originalname || 'Document';
  const clientId = req.body.client_id ? num(req.body.client_id) : null;
  if (clientId && !owned('clients', clientId, t)) {
    fs.unlink(req.file.path, () => {});
    return bad(res, 'Client invalide');
  }
  const r = db.run(
    `INSERT INTO documents (tenant_id,client_id,name,category,file_url,mime_type,size_bytes,uploaded_by)
     VALUES (?,?,?,?,?,?,?,?)`,
    [t, clientId, name, str(req.body.category) || 'general', req.file.filename,
     req.file.mimetype, req.file.size, req.user.id]
  );
  logActivity(t, req.user.id, 'create', 'document', r.lastId, name);
  res.status(201).json(db.get('SELECT * FROM documents WHERE id = ?', [r.lastId]));
});

/** Sert le fichier d'un document, après contrôle du tenant et du rôle. */
router.get('/documents/:id/file', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const d = owned('documents', req.params.id, t);
  if (!d) return bad(res, 'Document introuvable', 404);
  if (req.user.role === 'client' && d.client_id !== req.user.client_id) return bad(res, 'Accès refusé', 403);
  if (!d.file_url) return bad(res, 'Aucun fichier associé', 404);
  // Un document ancien peut porter une URL externe : on la redirige.
  if (/^https?:\/\//i.test(d.file_url)) return res.redirect(d.file_url);
  const filePath = path.join(UPLOAD_DIR, path.basename(d.file_url));
  if (!fs.existsSync(filePath)) return bad(res, 'Fichier introuvable sur le disque', 404);
  res.setHeader('Content-Type', d.mime_type || 'application/octet-stream');
  res.setHeader('Content-Disposition', `inline; filename="${encodeURIComponent(d.name)}"`);
  res.setHeader('X-Content-Type-Options', 'nosniff');
  fs.createReadStream(filePath).pipe(res);
});

router.delete('/documents/:id', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const d = owned('documents', req.params.id, t);
  if (!d) return bad(res, 'Document introuvable', 404);
  db.run('DELETE FROM documents WHERE id = ?', [d.id]);
  // Supprime aussi le fichier physique (uniquement s'il est géré localement).
  if (d.file_url && !/^https?:\/\//i.test(d.file_url)) {
    fs.unlink(path.join(UPLOAD_DIR, path.basename(d.file_url)), () => {});
  }
  logActivity(t, req.user.id, 'delete', 'document', d.id, d.name);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Collaborateurs                                                      */
/* ------------------------------------------------------------------ */
router.get('/users', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  if (req.user.role === 'client') return res.json([]);
  res.json(db.all(
    `SELECT id,email,full_name,role,job_title,phone,client_id,hourly_rate,status,last_login_at,created_at
       FROM users WHERE tenant_id = ? ORDER BY role, full_name`, [t]
  ));
});

router.post('/users', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const email = str(req.body.email);
  const fullName = str(req.body.full_name);
  const role = str(req.body.role) || 'staff';
  if (!email || !fullName) return bad(res, 'Nom et email requis');
  if (!['owner', 'staff', 'client'].includes(role)) return bad(res, 'Rôle invalide');
  if (db.get('SELECT id FROM users WHERE tenant_id = ? AND lower(email) = lower(?)', [t, email])) {
    return bad(res, 'Cet email existe déjà dans l\'entreprise');
  }
  const password = str(req.body.password) || 'Leopardo2026!';
  const r = db.run(
    `INSERT INTO users (tenant_id,email,password_hash,full_name,role,job_title,phone,client_id,hourly_rate,status)
     VALUES (?,?,?,?,?,?,?,?,?,?)`,
    [t, email, auth.hashPassword(password), fullName, role, str(req.body.job_title), str(req.body.phone),
     req.body.client_id ? num(req.body.client_id) : null, num(req.body.hourly_rate), 'active']
  );
  logActivity(t, req.user.id, 'create', 'user', r.lastId, `${fullName} (${role})`);
  res.status(201).json({ id: r.lastId, email, full_name: fullName, role, temporary_password: password });
});

router.put('/users/:id', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const u = db.get('SELECT * FROM users WHERE id = ? AND tenant_id = ?', [req.params.id, t]);
  if (!u) return bad(res, 'Utilisateur introuvable', 404);
  // Un responsable ne peut pas se retirer lui-même le rôle `owner` : il
  // verrouillerait l'entreprise hors de son propre compte d'administration.
  const nextRole = str(req.body.role) || u.role;
  if (u.id === req.user.id && u.role === 'owner' && nextRole !== 'owner') {
    return bad(res, 'Vous ne pouvez pas retirer votre propre rôle de responsable');
  }
  db.run(
    `UPDATE users SET full_name=?, role=?, job_title=?, phone=?, client_id=?, hourly_rate=?, status=? WHERE id=?`,
    [pick(req.body.full_name, u.full_name) || u.full_name, nextRole,
     pick(req.body.job_title, u.job_title), pick(req.body.phone, u.phone),
     has(req.body.client_id) ? (req.body.client_id ? num(req.body.client_id) : null) : u.client_id,
     pickNum(req.body.hourly_rate, u.hourly_rate), pick(req.body.status, u.status) || u.status, u.id]
  );
  if (str(req.body.password)) {
    db.run('UPDATE users SET password_hash = ? WHERE id = ?', [auth.hashPassword(str(req.body.password)), u.id]);
  }
  logActivity(t, req.user.id, 'update', 'user', u.id, u.full_name);
  res.json({ ok: true });
});

/* ------------------------------------------------------------------ */
/* Paramètres & journal                                                */
/* ------------------------------------------------------------------ */
router.get('/settings', auth.requireAuth, (req, res) => {
  res.json(db.get('SELECT * FROM tenants WHERE id = ?', [req.user.tenant_id]));
});

router.put('/settings', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  const t = req.user.tenant_id;
  const cur = db.get('SELECT * FROM tenants WHERE id = ?', [t]);
  db.run(
    `UPDATE tenants SET name=?, legal_name=?, vat_number=?, email=?, phone=?, address=?, currency=?, locale=?, logo_url=? WHERE id=?`,
    [pick(req.body.name, cur.name) || cur.name, pick(req.body.legal_name, cur.legal_name),
     pick(req.body.vat_number, cur.vat_number), pick(req.body.email, cur.email),
     pick(req.body.phone, cur.phone), pick(req.body.address, cur.address),
     pick(req.body.currency, cur.currency) || cur.currency,
     pick(req.body.locale, cur.locale) || cur.locale, pick(req.body.logo_url, cur.logo_url), t]
  );
  logActivity(t, req.user.id, 'update', 'tenant', t, 'Paramètres entreprise');
  res.json(db.get('SELECT * FROM tenants WHERE id = ?', [t]));
});

router.get('/activity', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  res.json(db.all(
    `SELECT a.*, u.full_name AS user_name FROM activity_log a
       LEFT JOIN users u ON u.id = a.user_id
      WHERE a.tenant_id = ? ORDER BY a.id DESC LIMIT 200`, [req.user.tenant_id]
  ));
});

/**
 * Boîte d'envoi des notifications (responsable uniquement).
 * Permet de vérifier ce qui a été notifié, et dans quel mode : `sent` (SMTP
 * configuré), `queued` (aucun SMTP — le message attend) ou `failed`.
 */
router.get('/notifications', auth.requireAuth, auth.requireRole('owner'), (req, res) => {
  res.json({
    mode: mailer.kind(),
    messages: db.all(
      `SELECT id, recipient, subject, body, status, error, created_at
         FROM email_outbox WHERE tenant_id = ? ORDER BY id DESC LIMIT 100`,
      [req.user.tenant_id]
    ),
  });
});

/* ------------------------------------------------------------------ */
/* Devis → facture                                                     */
/* ------------------------------------------------------------------ */
/**
 * Transforme un devis accepté en facture. Le devis d'origine est conservé
 * (traçabilité commerciale) et la facture reprend ses lignes à l'identique.
 * Refus si le document n'est pas un devis, ou s'il a déjà été converti.
 */
router.post('/invoices/:id/convert', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const quote = owned('invoices', req.params.id, t);
  if (!quote) return bad(res, 'Document introuvable', 404);
  if (quote.kind !== 'quote') return bad(res, 'Seul un devis peut être converti en facture');
  if (quote.converted_invoice_id) {
    return bad(res, 'Ce devis a déjà été converti en facture', 409);
  }
  const items = db.all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [quote.id]);
  if (!items.length) return bad(res, 'Le devis ne contient aucune ligne');

  const created = db.transaction(() => {
    const number = nextNumber(t, 'invoice');
    const r = db.run(
      `INSERT INTO invoices (tenant_id,client_id,project_id,number,kind,status,issue_date,due_date,currency,notes)
       VALUES (?,?,?,?,?,?,?,?,?,?)`,
      [t, quote.client_id, quote.project_id, number, 'invoice', 'draft', today(),
       str(req.body.due_date) || quote.due_date, quote.currency,
       quote.notes ? `Converti depuis le devis ${quote.number}. ${quote.notes}` : `Converti depuis le devis ${quote.number}.`]
    );
    for (const it of items) {
      db.run(
        `INSERT INTO invoice_items (invoice_id,description,quantity,unit_price,vat_rate) VALUES (?,?,?,?,?)`,
        [r.lastId, it.description, it.quantity, it.unit_price, it.vat_rate]
      );
    }
    db.run(`UPDATE invoices SET converted_invoice_id = ? WHERE id = ?`, [r.lastId, quote.id]);
    return r.lastId;
  });
  logActivity(t, req.user.id, 'convert', 'invoice', created, `${quote.number} → facture`);
  res.status(201).json(invoiceWithItems(created, t));
});

/* ------------------------------------------------------------------ */
/* Membres d'un projet                                                 */
/* ------------------------------------------------------------------ */
router.get('/projects/:id/members', auth.requireAuth, (req, res) => {
  const t = req.user.tenant_id;
  const p = owned('projects', req.params.id, t);
  if (!p) return bad(res, 'Projet introuvable', 404);
  if (req.user.role === 'client' && p.client_id !== req.user.client_id) return bad(res, 'Accès refusé', 403);
  res.json(db.all(
    `SELECT u.id, u.full_name, u.email, u.role, u.job_title
       FROM project_members pm JOIN users u ON u.id = pm.user_id
      WHERE pm.project_id = ? ORDER BY u.full_name`, [p.id]
  ));
});

router.put('/projects/:id/members', auth.requireAuth, auth.requireRole('owner', 'staff'), (req, res) => {
  const t = req.user.tenant_id;
  const p = owned('projects', req.params.id, t);
  if (!p) return bad(res, 'Projet introuvable', 404);
  const ids = Array.isArray(req.body.user_ids) ? req.body.user_ids.map(Number).filter(Boolean) : [];
  // On ne garde que des utilisateurs internes du tenant (jamais un compte client).
  const valid = ids.filter((id) => {
    const u = db.get('SELECT id, role FROM users WHERE id = ? AND tenant_id = ?', [id, t]);
    return u && u.role !== 'client';
  });
  db.transaction(() => {
    db.run('DELETE FROM project_members WHERE project_id = ?', [p.id]);
    for (const id of valid) {
      db.run('INSERT OR IGNORE INTO project_members (project_id, user_id) VALUES (?,?)', [p.id, id]);
    }
  });
  logActivity(t, req.user.id, 'update', 'project', p.id, `${valid.length} membre(s)`);
  res.json({ ok: true, count: valid.length });
});

module.exports = router;
