'use strict';
/**
 * Couche d'accès aux données — SQLite compilé en WebAssembly (sql.js).
 * Aucune dépendance native : l'application démarre partout avec `npm install`.
 *
 * Le fichier .sqlite est chargé en mémoire au démarrage puis réécrit sur disque
 * après chaque transaction (écriture atomique via fichier temporaire).
 */
const fs = require('fs');
const path = require('path');
const initSqlJs = require('sql.js');

const DATA_DIR = process.env.LEOPARDO_DATA_DIR || path.join(__dirname, '..', 'data');
const DB_FILE = path.join(DATA_DIR, 'boutique.sqlite');
const SCHEMA_FILE = path.join(__dirname, 'schema.sql');

let SQL = null;
let db = null;
let saveTimer = null;
let dirty = false;

function ensureDir() {
  if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
}

async function init() {
  if (db) return db;
  ensureDir();
  SQL = await initSqlJs({
    locateFile: (f) => path.join(path.dirname(require.resolve('sql.js')), f),
  });
  if (fs.existsSync(DB_FILE)) {
    db = new SQL.Database(fs.readFileSync(DB_FILE));
  } else {
    db = new SQL.Database();
  }
  db.run('PRAGMA foreign_keys = ON;');
  db.run(fs.readFileSync(SCHEMA_FILE, 'utf8'));
  persistNow();
  return db;
}

function persistNow() {
  if (!db) return;
  ensureDir();
  const data = Buffer.from(db.export());
  const tmp = DB_FILE + '.tmp';
  fs.writeFileSync(tmp, data);
  fs.renameSync(tmp, DB_FILE);
  dirty = false;
}

/** Écriture différée (regroupe les écritures d'une même requête HTTP). */
function schedulePersist() {
  dirty = true;
  if (saveTimer) return;
  saveTimer = setTimeout(() => {
    saveTimer = null;
    if (dirty) persistNow();
  }, 120);
}

function flush() {
  if (saveTimer) { clearTimeout(saveTimer); saveTimer = null; }
  if (dirty) persistNow();
}

/** Exécute une requête et renvoie les lignes sous forme d'objets. */
function all(sql, params = []) {
  const stmt = db.prepare(sql);
  try {
    stmt.bind(params);
    const rows = [];
    while (stmt.step()) rows.push(stmt.getAsObject());
    return rows;
  } finally {
    stmt.free();
  }
}

function get(sql, params = []) {
  const rows = all(sql, params);
  return rows.length ? rows[0] : null;
}

/** Exécute une écriture ; renvoie { changes, lastId }. */
function run(sql, params = []) {
  const stmt = db.prepare(sql);
  try {
    stmt.bind(params);
    stmt.step();
  } finally {
    stmt.free();
  }
  const changes = db.getRowsModified();
  const lastId = get('SELECT last_insert_rowid() AS id');
  schedulePersist();
  return { changes, lastId: lastId ? lastId.id : null };
}

function exec(sql) {
  db.run(sql);
  schedulePersist();
}

function transaction(fn) {
  db.run('BEGIN');
  try {
    const out = fn();
    db.run('COMMIT');
    schedulePersist();
    return out;
  } catch (e) {
    try { db.run('ROLLBACK'); } catch (_) { /* ignore */ }
    throw e;
  }
}

module.exports = { init, all, get, run, exec, transaction, flush, DB_FILE, DATA_DIR };
