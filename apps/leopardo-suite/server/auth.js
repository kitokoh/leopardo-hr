'use strict';
/**
 * Authentification : JWT en cookie httpOnly + contrôle d'accès par rôle.
 * Rôles : owner (responsable), staff (collaborateur), client (portail client).
 */
const jwt = require('jsonwebtoken');
const bcrypt = require('bcryptjs');
const db = require('./db');

const SECRET = process.env.LEOPARDO_JWT_SECRET || 'dev-secret-change-me-in-production';
const COOKIE = 'leopardo_session';
const MAX_AGE_MS = 1000 * 60 * 60 * 12; // 12 h

/**
 * En production, un secret par défaut est une faille : il est public (il est
 * dans le dépôt), donc n'importe qui peut forger un cookie de session valide
 * pour n'importe quel compte. On refuse de démarrer plutôt que de servir des
 * sessions falsifiables.
 */
function assertProductionSecret() {
  if (process.env.NODE_ENV !== 'production') return;
  const secret = process.env.LEOPARDO_JWT_SECRET;
  if (!secret || secret === 'dev-secret-change-me-in-production') {
    throw new Error(
      'LEOPARDO_JWT_SECRET doit être défini en production (valeur longue et aléatoire). ' +
      'Voir .env.example.'
    );
  }
  if (secret.length < 32) {
    throw new Error('LEOPARDO_JWT_SECRET est trop court : 32 caractères minimum en production.');
  }
}

function hashPassword(pw) {
  return bcrypt.hashSync(pw, 10);
}

function verifyPassword(pw, hash) {
  return bcrypt.compareSync(pw, hash);
}

function sign(user) {
  return jwt.sign(
    { uid: user.id, tid: user.tenant_id, role: user.role },
    SECRET,
    { expiresIn: '12h' }
  );
}

function setSession(res, user) {
  res.cookie(COOKIE, sign(user), {
    httpOnly: true,
    sameSite: 'lax',
    maxAge: MAX_AGE_MS,
    secure: process.env.NODE_ENV === 'production',
  });
}

function clearSession(res) {
  res.clearCookie(COOKIE);
}

/** Middleware : exige une session valide, recharge l'utilisateur depuis la base. */
function requireAuth(req, res, next) {
  const token = req.cookies && req.cookies[COOKIE];
  if (!token) return res.status(401).json({ error: 'Non authentifié' });
  let payload;
  try {
    payload = jwt.verify(token, SECRET);
  } catch (e) {
    clearSession(res);
    return res.status(401).json({ error: 'Session expirée' });
  }
  const user = db.get(
    `SELECT u.*, t.name AS tenant_name, t.currency AS tenant_currency, t.slug AS tenant_slug
       FROM users u JOIN tenants t ON t.id = u.tenant_id
      WHERE u.id = ? AND u.tenant_id = ? AND u.status = 'active'`,
    [payload.uid, payload.tid]
  );
  if (!user) {
    clearSession(res);
    return res.status(401).json({ error: 'Compte introuvable ou désactivé' });
  }
  delete user.password_hash;
  req.user = user;
  next();
}

/** Middleware : restreint à une liste de rôles. */
function requireRole(...roles) {
  return (req, res, next) => {
    if (!req.user) return res.status(401).json({ error: 'Non authentifié' });
    if (!roles.includes(req.user.role)) {
      return res.status(403).json({ error: 'Accès refusé pour ce rôle' });
    }
    next();
  };
}

module.exports = {
  hashPassword, verifyPassword, setSession, clearSession,
  requireAuth, requireRole, assertProductionSecret, COOKIE,
};
