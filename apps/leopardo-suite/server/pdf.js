'use strict';
/**
 * Génération de PDF — sans aucune dépendance externe.
 *
 * L'application a été conçue pour démarrer avec un simple `npm install`, sans
 * compilation native (SQLite est déjà embarqué en WebAssembly). Ajouter une
 * bibliothèque PDF (pdfkit, puppeteer…) aurait cassé cette promesse : pdfkit
 * tire des polices binaires, puppeteer télécharge un Chromium de 300 Mo.
 *
 * Ce module écrit donc directement la syntaxe PDF 1.4 : un catalogue, un
 * arbre de pages, deux polices standard (Helvetica / Helvetica-Bold, toujours
 * présentes dans les lecteurs) et un flux de contenu par page. C'est
 * volontairement limité — texte, filets, rectangles — ce qui suffit
 * exactement à une facture ou à un devis.
 */

const PAGE_W = 595.28; // A4 portrait, en points PostScript
const PAGE_H = 841.89;
const MARGIN = 48;

/* Largeurs AFM de Helvetica pour les caractères ASCII 32..126 (unités /1000). */
const HELVETICA = [
  278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
  556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
  1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
  667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
  333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
  556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
];
const BOLD_FACTOR = 1.04; // Helvetica-Bold est légèrement plus large

/**
 * Convertit une chaîne Unicode en WinAnsiEncoding (latin-1 + signes typographiques).
 * Les caractères hors de cette page de code sont remplacés par « ? » : mieux vaut
 * un caractère visible qu'un flux PDF corrompu.
 */
const WIN_ANSI = {
  '€': '\x80', '‚': '\x82', 'ƒ': '\x83', '„': '\x84', '…': '\x85', '†': '\x86',
  '‡': '\x87', 'ˆ': '\x88', '‰': '\x89', 'Š': '\x8a', '‹': '\x8b', 'Œ': '\x8c',
  'Ž': '\x8e', '‘': '\x91', '’': '\x92', '“': '\x93', '”': '\x94', '•': '\x95',
  '–': '\x96', '—': '\x97', '˜': '\x98', '™': '\x99', 'š': '\x9a', '›': '\x9b',
  'œ': '\x9c', 'ž': '\x9e', 'Ÿ': '\x9f',
};

function toWinAnsi(input) {
  let out = '';
  for (const ch of String(input === undefined || input === null ? '' : input)) {
    if (WIN_ANSI[ch]) { out += WIN_ANSI[ch]; continue; }
    const code = ch.codePointAt(0);
    out += code >= 32 && code <= 255 ? ch : '?';
  }
  return out;
}

function escapePdf(str) {
  return str.replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');
}

function textWidth(str, size, bold) {
  let units = 0;
  for (const ch of toWinAnsi(str)) {
    const code = ch.charCodeAt(0);
    units += code >= 32 && code <= 126 ? HELVETICA[code - 32] : 556;
  }
  return (units / 1000) * size * (bold ? BOLD_FACTOR : 1);
}

/** Coupe un texte trop long pour une largeur donnée (ajoute « … »). */
function truncate(str, maxWidth, size, bold) {
  const s = String(str === undefined || str === null ? '' : str);
  if (textWidth(s, size, bold) <= maxWidth) return s;
  let out = '';
  for (const ch of s) {
    if (textWidth(out + ch + '…', size, bold) > maxWidth) break;
    out += ch;
  }
  return out + '…';
}

/** Découpe un texte en lignes tenant dans `maxWidth`. */
function wrap(str, maxWidth, size, bold) {
  const words = String(str === undefined || str === null ? '' : str).split(/\s+/).filter(Boolean);
  const lines = [];
  let line = '';
  for (const w of words) {
    const candidate = line ? `${line} ${w}` : w;
    if (textWidth(candidate, size, bold) > maxWidth && line) {
      lines.push(line);
      line = w;
    } else {
      line = candidate;
    }
  }
  if (line) lines.push(line);
  return lines.length ? lines : [''];
}

/* ------------------------------------------------------------------ */
/* Constructeur de page                                                */
/* ------------------------------------------------------------------ */
class Page {
  constructor() {
    this.ops = [];
  }

  text(x, y, str, opts = {}) {
    const size = opts.size || 10;
    const bold = !!opts.bold;
    const color = opts.color || [0, 0, 0];
    let tx = x;
    if (opts.align === 'right') tx = x - textWidth(str, size, bold);
    else if (opts.align === 'center') tx = x - textWidth(str, size, bold) / 2;
    this.ops.push(
      `BT /${bold ? 'F2' : 'F1'} ${size} Tf ${color[0]} ${color[1]} ${color[2]} rg ` +
      `1 0 0 1 ${tx.toFixed(2)} ${y.toFixed(2)} Tm (${escapePdf(toWinAnsi(str))}) Tj ET`
    );
    return this;
  }

  line(x1, y1, x2, y2, opts = {}) {
    const w = opts.width || 0.5;
    const c = opts.color || [0.82, 0.84, 0.88];
    this.ops.push(`${c[0]} ${c[1]} ${c[2]} RG ${w} w ${x1.toFixed(2)} ${y1.toFixed(2)} m ${x2.toFixed(2)} ${y2.toFixed(2)} l S`);
    return this;
  }

  rect(x, y, w, h, opts = {}) {
    const fill = opts.fill;
    const stroke = opts.stroke;
    if (fill) this.ops.push(`${fill[0]} ${fill[1]} ${fill[2]} rg ${x.toFixed(2)} ${y.toFixed(2)} ${w.toFixed(2)} ${h.toFixed(2)} re f`);
    if (stroke) this.ops.push(`${stroke[0]} ${stroke[1]} ${stroke[2]} RG ${(opts.width || 0.5)} w ${x.toFixed(2)} ${y.toFixed(2)} ${w.toFixed(2)} ${h.toFixed(2)} re S`);
    return this;
  }

  toString() {
    return this.ops.join('\n');
  }
}

/* ------------------------------------------------------------------ */
/* Assemblage du document                                              */
/* ------------------------------------------------------------------ */
function buildPdf(pageContents) {
  const objs = [];
  const set = (id, body) => { objs[id - 1] = body; };

  const FONT_REGULAR = 3;
  const FONT_BOLD = 4;
  const pages = [];
  let nextId = 5;

  for (const content of pageContents) {
    const pageId = nextId++;
    const contentId = nextId++;
    pages.push({ pageId, contentId, content });
  }

  set(1, '<< /Type /Catalog /Pages 2 0 R >>');
  set(2, `<< /Type /Pages /Kids [${pages.map((p) => `${p.pageId} 0 R`).join(' ')}] /Count ${pages.length} >>`);
  set(FONT_REGULAR, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
  set(FONT_BOLD, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');

  for (const p of pages) {
    set(p.pageId,
      `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${PAGE_W} ${PAGE_H}] ` +
      `/Resources << /Font << /F1 ${FONT_REGULAR} 0 R /F2 ${FONT_BOLD} 0 R >> >> ` +
      `/Contents ${p.contentId} 0 R >>`);
    const stream = Buffer.from(p.content, 'latin1');
    set(p.contentId, Buffer.concat([
      Buffer.from(`<< /Length ${stream.length} >>\nstream\n`, 'latin1'),
      stream,
      Buffer.from('\nendstream', 'latin1'),
    ]));
  }

  const chunks = [Buffer.from('%PDF-1.4\n%\xE2\xE3\xCF\xD3\n', 'latin1')];
  let offset = chunks[0].length;
  const offsets = [];

  for (let i = 0; i < objs.length; i++) {
    offsets[i] = offset;
    const body = Buffer.isBuffer(objs[i]) ? objs[i] : Buffer.from(objs[i], 'latin1');
    const head = Buffer.from(`${i + 1} 0 obj\n`, 'latin1');
    const tail = Buffer.from('\nendobj\n', 'latin1');
    chunks.push(head, body, tail);
    offset += head.length + body.length + tail.length;
  }

  const xrefStart = offset;
  let xref = `xref\n0 ${objs.length + 1}\n0000000000 65535 f \n`;
  for (let i = 0; i < objs.length; i++) {
    xref += `${String(offsets[i]).padStart(10, '0')} 00000 n \n`;
  }
  xref += `trailer\n<< /Size ${objs.length + 1} /Root 1 0 R >>\nstartxref\n${xrefStart}\n%%EOF\n`;
  chunks.push(Buffer.from(xref, 'latin1'));

  return Buffer.concat(chunks);
}

/* ------------------------------------------------------------------ */
/* Rendu d'une facture / d'un devis                                    */
/* ------------------------------------------------------------------ */
const INK = [0.09, 0.11, 0.15];
const MUTED = [0.42, 0.46, 0.53];
const ACCENT = [0.11, 0.35, 0.72];
const RULE = [0.85, 0.87, 0.91];
const ZEBRA = [0.97, 0.98, 0.99];

const STATUS_LABELS = {
  draft: 'Brouillon', sent: 'Envoyée', accepted: 'Accepté', paid: 'Payée',
  overdue: 'En retard', rejected: 'Refusé', cancelled: 'Annulée',
};

function money(value, currency) {
  const n = Number(value || 0);
  const cur = currency || 'EUR';
  const symbol = cur === 'EUR' ? 'EUR' : cur;
  const formatted = n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    // `Intl` insère une espace fine insécable (U+202F) comme séparateur de
    // milliers : elle n'existe pas en WinAnsiEncoding et sortirait en « ? ».
    // On la remplace par une espace insécable classique (U+00A0), qui est
    // dans la page de code et garde le montant sur une seule ligne.
    .replace(/[\u202F\u2009]/g, '\u00A0');
  return `${formatted} ${symbol}`;
}

function formatDate(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return String(value);
  return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

/**
 * Construit le PDF d'une facture ou d'un devis.
 * @param {object} inv    document complet (avec `items`, `total`, `vat`, `totalWithVat`)
 * @param {object} tenant entreprise émettrice (nom, adresse, TVA, coordonnées)
 * @returns {Buffer}
 */
function renderInvoicePdf(inv, tenant) {
  const t = tenant || {};
  const isQuote = inv.kind === 'quote';
  const title = isQuote ? 'DEVIS' : 'FACTURE';
  const currency = inv.currency || t.currency || 'EUR';
  const items = Array.isArray(inv.items) ? inv.items : [];

  const pages = [];
  let page = new Page();
  let y = PAGE_H - MARGIN;

  const left = MARGIN;
  const right = PAGE_W - MARGIN;
  const contentWidth = right - left;

  /* --- En-tête : émetteur à gauche, titre du document à droite --- */
  page.text(left, y, truncate(t.name || 'Entreprise', 260, 17, true), { size: 17, bold: true, color: INK });
  y -= 16;

  const emitterLines = [
    t.legal_name && t.legal_name !== t.name ? t.legal_name : null,
    t.address,
    [t.phone, t.email].filter(Boolean).join('  ·  '),
    t.vat_number ? `TVA : ${t.vat_number}` : null,
  ].filter(Boolean);

  for (const line of emitterLines) {
    for (const part of wrap(line, 250, 8.5, false)) {
      page.text(left, y, part, { size: 8.5, color: MUTED });
      y -= 11;
    }
  }

  // Bloc titre, aligné à droite, à la hauteur du nom de l'entreprise.
  let ty = PAGE_H - MARGIN;
  page.text(right, ty, title, { size: 22, bold: true, color: ACCENT, align: 'right' });
  ty -= 20;
  page.text(right, ty, inv.number || '', { size: 11, bold: true, color: INK, align: 'right' });
  ty -= 14;
  page.text(right, ty, `Émis le ${formatDate(inv.issue_date)}`, { size: 8.5, color: MUTED, align: 'right' });
  ty -= 11;
  if (inv.due_date) {
    page.text(right, ty, `Échéance ${formatDate(inv.due_date)}`, { size: 8.5, color: MUTED, align: 'right' });
    ty -= 11;
  }
  page.text(right, ty, `Statut : ${STATUS_LABELS[inv.status] || inv.status || '—'}`, { size: 8.5, color: MUTED, align: 'right' });

  y = Math.min(y, ty) - 18;
  page.line(left, y, right, y, { color: RULE, width: 0.8 });
  y -= 22;

  /* --- Destinataire --- */
  page.text(left, y, 'FACTURÉ À', { size: 7.5, bold: true, color: MUTED });
  y -= 13;
  page.text(left, y, truncate(inv.client_name || '—', 300, 11, true), { size: 11, bold: true, color: INK });
  y -= 13;
  if (inv.project_name) {
    page.text(left, y, `Projet : ${truncate(inv.project_name, 300, 8.5, false)}`, { size: 8.5, color: MUTED });
    y -= 12;
  }
  y -= 12;

  /* --- Tableau des lignes --- */
  const colDesc = left + 6;
  const colQty = left + contentWidth * 0.56;
  const colUnit = left + contentWidth * 0.68;
  const colVat = left + contentWidth * 0.80;
  const colTotal = right - 6;

  function drawTableHeader(atY) {
    page.rect(left, atY - 6, contentWidth, 20, { fill: [0.95, 0.96, 0.98] });
    page.text(colDesc, atY, 'Description', { size: 8, bold: true, color: MUTED });
    page.text(colQty, atY, 'Qté', { size: 8, bold: true, color: MUTED, align: 'right' });
    page.text(colUnit, atY, 'P.U.', { size: 8, bold: true, color: MUTED, align: 'right' });
    page.text(colVat, atY, 'TVA', { size: 8, bold: true, color: MUTED, align: 'right' });
    page.text(colTotal, atY, 'Total HT', { size: 8, bold: true, color: MUTED, align: 'right' });
    return atY - 20;
  }

  y = drawTableHeader(y);

  items.forEach((it, index) => {
    const descLines = wrap(it.description || '', contentWidth * 0.5, 9, false);
    const rowHeight = Math.max(18, descLines.length * 11 + 7);

    // Saut de page si la ligne ne tient plus (on garde de la place pour les totaux).
    if (y - rowHeight < MARGIN + 150) {
      pages.push(page.toString());
      page = new Page();
      y = PAGE_H - MARGIN;
      page.text(left, y, `${title} ${inv.number || ''} — suite`, { size: 9, bold: true, color: MUTED });
      y -= 20;
      y = drawTableHeader(y);
    }

    if (index % 2 === 1) page.rect(left, y - rowHeight + 12, contentWidth, rowHeight, { fill: ZEBRA });

    let dy = y;
    for (const line of descLines) {
      page.text(colDesc, dy, line, { size: 9, color: INK });
      dy -= 11;
    }
    page.text(colQty, y, String(it.quantity ?? 1), { size: 9, color: INK, align: 'right' });
    page.text(colUnit, y, money(it.unit_price, currency), { size: 9, color: INK, align: 'right' });
    page.text(colVat, y, `${it.vat_rate ?? 0} %`, { size: 9, color: MUTED, align: 'right' });
    page.text(colTotal, y, money((it.quantity || 0) * (it.unit_price || 0), currency), { size: 9, bold: true, color: INK, align: 'right' });

    y -= rowHeight;
    page.line(left, y + 12, right, y + 12, { color: RULE, width: 0.4 });
  });

  /* --- Totaux --- */
  y -= 14;
  const totalsX = right - 200;
  const totalsW = 200;

  function totalRow(label, value, opts = {}) {
    page.text(totalsX, y, label, { size: opts.size || 9, color: opts.color || MUTED, bold: !!opts.bold });
    page.text(right, y, value, { size: opts.size || 9, color: opts.color || INK, bold: !!opts.bold, align: 'right' });
    y -= opts.gap || 15;
  }

  totalRow('Sous-total HT', money(inv.total, currency));
  totalRow('TVA', money(inv.vat, currency));
  y -= 2;
  page.line(totalsX, y + 10, right, y + 10, { color: RULE, width: 0.8 });
  y -= 4;
  totalRow('TOTAL TTC', money(inv.totalWithVat, currency), { size: 12, bold: true, color: ACCENT, gap: 20 });

  /* --- Notes --- */
  if (inv.notes) {
    y -= 6;
    page.text(left, y, 'NOTES', { size: 7.5, bold: true, color: MUTED });
    y -= 12;
    for (const line of wrap(inv.notes, contentWidth * 0.62, 8.5, false)) {
      if (y < MARGIN + 40) break;
      page.text(left, y, line, { size: 8.5, color: INK });
      y -= 11;
    }
  }

  /* --- Pied de page --- */
  const footerY = MARGIN - 6;
  page.line(left, footerY + 14, right, footerY + 14, { color: RULE, width: 0.5 });
  const legal = [
    t.name,
    t.vat_number ? `TVA ${t.vat_number}` : null,
    t.address,
  ].filter(Boolean).join('  ·  ');
  page.text(left, footerY, truncate(legal, contentWidth * 0.7, 7.5, false), { size: 7.5, color: MUTED });
  page.text(right, footerY, `Page ${pages.length + 1}`, { size: 7.5, color: MUTED, align: 'right' });

  pages.push(page.toString());
  return buildPdf(pages);
}

module.exports = { renderInvoicePdf, buildPdf, Page, textWidth, toWinAnsi, PAGE_W, PAGE_H, MARGIN };
