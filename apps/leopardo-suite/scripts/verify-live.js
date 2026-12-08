'use strict';
/**
 * Vérification de bout en bout sur une instance RÉELLE (pas la base de test).
 * Usage : node scripts/verify-live.js [baseUrl]
 * Suppose que `npm run seed` a été exécuté et que le serveur tourne.
 */
const BASE = process.argv[2] || 'http://localhost:3100';

async function main() {
  const jar = {};
  async function call(method, url, body, who = 'anon', raw = false) {
    const res = await fetch(BASE + url, {
      method,
      headers: { ...(raw ? {} : { 'Content-Type': 'application/json' }), ...(jar[who] ? { Cookie: jar[who] } : {}) },
      body: body ? (raw ? body : JSON.stringify(body)) : undefined,
    });
    const sc = res.headers.get('set-cookie');
    if (sc) jar[who] = sc.split(';')[0];
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { data = text; }
    return { status: res.status, data, headers: res.headers };
  }

  let r = await call('POST', '/api/auth/login', { email: 'responsable@atelier-nord.fr', password: 'Leopardo2026!' }, 'owner');
  console.log('connexion responsable :', r.status);

  // Upload multipart réel
  const fd = new FormData();
  fd.append('file', new Blob(['Contrat de prestation — vérification'], { type: 'text/plain' }), 'contrat.txt');
  fd.append('name', 'Contrat vérifié');
  fd.append('category', 'contract');
  const up = await fetch(BASE + '/api/documents/upload', {
    method: 'POST', body: fd, headers: { Cookie: jar.owner },
  });
  const doc = await up.json();
  console.log('upload :', up.status, doc.id, doc.size_bytes, 'octets');

  const dl = await fetch(BASE + `/api/documents/${doc.id}/file`, { headers: { Cookie: jar.owner } });
  console.log('téléchargement :', dl.status, JSON.stringify(await dl.text()));

  const anon = await fetch(BASE + `/api/documents/${doc.id}/file`);
  console.log('téléchargement anonyme (attendu 401) :', anon.status);

  // Conversion devis → facture
  const invs = await call('GET', '/api/invoices', null, 'owner');
  const quote = invs.data.find((x) => x.kind === 'quote' && !x.converted_invoice_id);
  if (!quote) { console.log('aucun devis à convertir'); return; }
  const conv = await call('POST', `/api/invoices/${quote.id}/convert`, {}, 'owner');
  console.log('conversion devis', quote.number, '→', conv.status, conv.data.number, conv.data.totalWithVat, 'TTC');

  const again = await call('POST', `/api/invoices/${quote.id}/convert`, {}, 'owner');
  console.log('seconde conversion (attendu 409) :', again.status);

  // Cloisonnement collaborateur
  await call('POST', '/api/auth/login', { email: 'lea.martin@atelier-nord.fr', password: 'Leopardo2026!' }, 'staff');
  const dash = await call('GET', '/api/dashboard', null, 'staff');
  console.log('dashboard collaborateur — CA :', dash.data.kpis.revenue, '| journal :', dash.data.recentActivity.length);

  // Cloisonnement client
  await call('POST', '/api/auth/login', { email: 'client@verdier.fr', password: 'Leopardo2026!' }, 'client');
  const cdash = await call('GET', '/api/dashboard', null, 'client');
  const cinv = await call('GET', '/api/invoices', null, 'client');
  console.log('dashboard client — factures visibles :', cinv.data.length, '| CA :', cdash.data.kpis.revenue);

  // Export PDF d'une facture (en-tête de fichier + type MIME)
  const target = cinv.data.find((x) => x.kind === 'invoice');
  if (target) {
    const pdfRes = await fetch(BASE + `/api/invoices/${target.id}/pdf`, { headers: { Cookie: jar.client } });
    const buf = Buffer.from(await pdfRes.arrayBuffer());
    console.log('export PDF', target.number, ':', pdfRes.status, pdfRes.headers.get('content-type'),
      buf.subarray(0, 5).toString('latin1'), buf.length, 'octets');
  }

  // Notification de changement de statut de ticket
  const tickets = await call('GET', '/api/tickets', null, 'owner');
  const openTicket = tickets.data.find((x) => x.status !== 'resolved');
  if (openTicket) {
    const upd = await call('PUT', `/api/tickets/${openTicket.id}`, { status: 'resolved' }, 'owner');
    console.log('ticket', openTicket.id, '→', upd.data.status);
    const notifs = await call('GET', '/api/notifications', null, 'owner');
    const n = notifs.data.messages.find((m) => m.subject.includes(`#${openTicket.id}`));
    console.log('notification :', notifs.data.mode, '|', n ? n.recipient + ' — ' + n.status : 'aucune');
  }
}

main().catch((e) => { console.error('ÉCHEC :', e.message); process.exit(1); });
