'use strict';
/**
 * Authentification : JWT en cookie httpOnly + contrôle d'accès par rôle.
 * Rôles : owner (responsable), staff (collaborateur), customer (client consommateur).
 */
const jwt = require('jsonwebtoken');
const bcrypt = require('bcryptjs');
const db = require('./db');

const SECRET = process.env.LEOPARDO_JWT_SECRET || 'dev-secret-change-me-in-production';
const COOKIE = 'leopardo_boutique_session';
const MAX_AGE_MS = 1000 * 60 * 60 * 12; // 12 h

function hashPassword(pw) {
  return bcrypt.hashSync(pw, 10);
}

function verifyPassword(pw, hash) {
  return bcrypt.compareSync(pw, hash);
}

function sign(user) {
  return jwt.sign(
    { uid: user.id, sid: user.shop_id, role: user.role },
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
    `SELECT u.*, s.name AS shop_name, s.currency AS shop_currency, s.slug AS shop_slug
       FROM users u JOIN shops s ON s.id = u.shop_id
      WHERE u.id = ? AND u.shop_id = ? AND u.status = 'active'`,
    [payload.uid, payload.sid]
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
  requireAuth, requireRole, COOKIE,
};
