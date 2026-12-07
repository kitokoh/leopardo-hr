'use strict';
const path = require('path');
const express = require('express');
const cookieParser = require('cookie-parser');
const db = require('./db');
const api = require('./api');
const mailer = require('./mailer');
const auth = require('./auth');

const PORT = Number(process.env.PORT) || 3000;
const HOST = process.env.HOST || '0.0.0.0';

async function createApp() {
  // Refuse de démarrer en production avec un secret JWT par défaut.
  auth.assertProductionSecret();
  await db.init();
  mailer.init();

  const app = express();
  app.disable('x-powered-by');
  app.use(express.json({ limit: '2mb' }));
  app.use(express.urlencoded({ extended: true }));
  app.use(cookieParser());

  // En-têtes de sécurité de base
  app.use((req, res, next) => {
    res.setHeader('X-Content-Type-Options', 'nosniff');
    res.setHeader('X-Frame-Options', 'SAMEORIGIN');
    res.setHeader('Referrer-Policy', 'same-origin');
    next();
  });

  app.get('/healthz', (req, res) => res.json({ ok: true, uptime: process.uptime() }));

  app.use('/api', api);

  // Fichiers statiques du front (SPA)
  const publicDir = path.join(__dirname, '..', 'public');
  app.use(express.static(publicDir, { extensions: ['html'] }));

  // Toute route non-API renvoie l'application (routage côté client)
  app.get(/^\/(?!api\/).*/, (req, res) => {
    res.sendFile(path.join(publicDir, 'index.html'));
  });

  // Gestion d'erreurs centralisée
  app.use((err, req, res, next) => {
    console.error('[error]', err.message);
    if (res.headersSent) return next(err);
    // Erreurs de téléversement (multer) : message lisible plutôt qu'un 500.
    if (err && err.code === 'LIMIT_FILE_SIZE') {
      return res.status(413).json({ error: 'Fichier trop volumineux (10 Mo maximum)' });
    }
    if (err && err.code === 'LIMIT_UNEXPECTED_FILE') {
      return res.status(400).json({ error: 'Un seul fichier est accepté (champ « file »)' });
    }
    res.status(err.status || 500).json({ error: err.message || 'Erreur interne' });
  });

  return app;
}

if (require.main === module) {
  createApp().then((app) => {
    const server = app.listen(PORT, HOST, () => {
      console.log(`\n  Leopardo Business Suite`);
      console.log(`  → http://localhost:${PORT}\n`);
    });
    const shutdown = () => {
      console.log('\nArrêt en cours…');
      db.flush();
      server.close(() => process.exit(0));
      setTimeout(() => process.exit(0), 3000);
    };
    process.on('SIGINT', shutdown);
    process.on('SIGTERM', shutdown);
  }).catch((e) => {
    console.error('Échec du démarrage :', e);
    process.exit(1);
  });
}

module.exports = { createApp };
