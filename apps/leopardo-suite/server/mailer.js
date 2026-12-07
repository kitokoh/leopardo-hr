'use strict';
/**
 * Envoi d'e-mails — notifications métier.
 *
 * Deux modes, choisis par la configuration :
 *
 *  1. **SMTP** (`LEOPARDO_SMTP_URL` défini) : l'e-mail part réellement, via
 *     `nodemailer` (JavaScript pur, aucune compilation native).
 *  2. **Boîte d'envoi** (aucune configuration) : le message est enregistré dans
 *     la table `email_outbox` et visible dans l'interface. Rien n'est envoyé —
 *     et rien ne prétend l'être : c'est le mode par défaut en développement,
 *     pour que la fonctionnalité soit testable sans serveur de messagerie.
 *
 * Aucun envoi ne doit jamais faire échouer une requête métier : toutes les
 * erreurs sont capturées et journalisées.
 */
const db = require('./db');

let transporter = null;
let transportKind = 'outbox';

function init() {
  const url = process.env.LEOPARDO_SMTP_URL;
  if (!url) {
    transportKind = 'outbox';
    return transportKind;
  }
  try {
    // Requis seulement si un SMTP est configuré : l'application démarre sans.
    const nodemailer = require('nodemailer');
    transporter = nodemailer.createTransport(url);
    transportKind = 'smtp';
  } catch (e) {
    console.warn('[mailer] nodemailer indisponible, repli sur la boîte d\'envoi :', e.message);
    transportKind = 'outbox';
  }
  return transportKind;
}

function kind() {
  return transportKind;
}

function fromAddress() {
  return process.env.LEOPARDO_MAIL_FROM || 'no-reply@leopardo.local';
}

/**
 * Enregistre le message dans la boîte d'envoi (toujours fait, même en SMTP :
 * cela donne une trace consultable de ce qui a été notifié).
 */
function record(tenantId, to, subject, body, status, error) {
  try {
    db.run(
      `INSERT INTO email_outbox (tenant_id, recipient, subject, body, status, error)
       VALUES (?,?,?,?,?,?)`,
      [tenantId, to, subject, body, status, error || null]
    );
  } catch (e) {
    console.error('[mailer] impossible d\'enregistrer le message :', e.message);
  }
}

/**
 * Envoie (ou enregistre) un e-mail.
 * @returns {Promise<{sent:boolean, mode:string}>} — ne rejette jamais.
 */
async function send({ tenantId, to, subject, body }) {
  if (!to) return { sent: false, mode: transportKind };
  if (transportKind === 'smtp' && transporter) {
    try {
      await transporter.sendMail({ from: fromAddress(), to, subject, text: body });
      record(tenantId, to, subject, body, 'sent', null);
      return { sent: true, mode: 'smtp' };
    } catch (e) {
      console.error('[mailer] échec d\'envoi :', e.message);
      record(tenantId, to, subject, body, 'failed', e.message);
      return { sent: false, mode: 'smtp' };
    }
  }
  record(tenantId, to, subject, body, 'queued', null);
  return { sent: false, mode: 'outbox' };
}

/* ------------------------------------------------------------------ */
/* Notifications métier                                                */
/* ------------------------------------------------------------------ */
const STATUS_LABELS = {
  open: 'Ouvert', pending: 'En attente', resolved: 'Résolu', closed: 'Fermé',
};

/**
 * Prévient le client qu'un de ses tickets a changé de statut.
 * Destinataire : l'e-mail du contact du compte client (pas celui du créateur
 * du ticket, qui peut être un collaborateur ayant saisi la demande).
 */
async function notifyTicketStatus({ tenantId, ticket, previousStatus, actorName }) {
  if (!ticket || ticket.status === previousStatus) return { sent: false, mode: transportKind };
  const client = db.get('SELECT name, email FROM clients WHERE id = ? AND tenant_id = ?', [ticket.client_id, tenantId]);
  if (!client || !client.email) return { sent: false, mode: transportKind };

  const tenant = db.get('SELECT name FROM tenants WHERE id = ?', [tenantId]);
  const label = STATUS_LABELS[ticket.status] || ticket.status;
  const subject = `[${tenant ? tenant.name : 'Support'}] Ticket #${ticket.id} — ${label}`;
  const body = [
    `Bonjour ${client.name},`,
    '',
    `Le statut de votre demande « ${ticket.subject} » a changé.`,
    '',
    `Ancien statut : ${STATUS_LABELS[previousStatus] || previousStatus}`,
    `Nouveau statut : ${label}`,
    actorName ? `Mis à jour par : ${actorName}` : null,
    '',
    'Vous pouvez suivre ce ticket depuis votre espace client.',
    '',
    tenant ? tenant.name : '',
  ].filter((l) => l !== null).join('\n');

  return send({ tenantId, to: client.email, subject, body });
}

module.exports = { init, kind, send, notifyTicketStatus, STATUS_LABELS };
