'use strict';
/* ============================================================
   Leopardo — application front (SPA sans build)
   ============================================================ */

const state = { user: null, route: 'dashboard', cache: {} };

/* ---------- Utilitaires ---------- */
const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const fmtMoney = (v, cur = 'EUR') => {
  const n = Number(v || 0);
  try {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: cur || 'EUR', maximumFractionDigits: 0 }).format(n);
  } catch { return `${n.toFixed(0)} ${cur}`; }
};
const fmtDate = (d) => {
  if (!d) return '—';
  const dt = new Date(d);
  if (isNaN(dt)) return d;
  return dt.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
};
const fmtDateShort = (d) => {
  if (!d) return '—';
  const dt = new Date(d);
  if (isNaN(dt)) return d;
  return dt.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
};
const initials = (name) => String(name || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase();
const todayISO = () => new Date().toISOString().slice(0, 10);

async function api(path, opts = {}) {
  const res = await fetch('/api' + path, {
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    ...opts,
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  });
  if (res.status === 401) { showLogin(); throw new Error('Session expirée'); }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || 'Erreur serveur');
  return data;
}

function toast(msg, type = '') {
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  el.textContent = msg;
  $('#toast-root').appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; }, 2600);
  setTimeout(() => el.remove(), 3000);
}

/* ---------- Modale ---------- */
function openModal(title, bodyHtml, onSubmit) {
  $('#modal-title').textContent = title;
  $('#modal-body').innerHTML = bodyHtml;
  $('#modal-root').hidden = false;
  const form = $('#modal-body form');
  if (form && onSubmit) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; btn.textContent = 'Enregistrement…'; }
      try {
        await onSubmit(Object.fromEntries(new FormData(form).entries()), form);
        closeModal();
      } catch (err) {
        toast(err.message, 'error');
        if (btn) { btn.disabled = false; btn.textContent = 'Enregistrer'; }
      }
    });
  }
}
function closeModal() { $('#modal-root').hidden = true; $('#modal-body').innerHTML = ''; }
document.addEventListener('click', (e) => { if (e.target.closest('[data-close]')) closeModal(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

/* ---------- Badges ---------- */
const STATUS_MAP = {
  todo: ['À faire', 'gray'], in_progress: ['En cours', 'blue'], review: ['En revue', 'purple'], done: ['Terminé', 'green'],
  planned: ['Planifié', 'gray'], active: ['Actif', 'green'], on_hold: ['En pause', 'amber'], cancelled: ['Annulé', 'gray'],
  draft: ['Brouillon', 'gray'], sent: ['Envoyé', 'blue'], accepted: ['Accepté', 'green'], paid: ['Payé', 'green'],
  overdue: ['En retard', 'red'], rejected: ['Refusé', 'red'],
  open: ['Ouvert', 'amber'], pending: ['En attente', 'amber'], resolved: ['Résolu', 'green'], closed: ['Fermé', 'gray'],
  submitted: ['Soumise', 'blue'], approved: ['Approuvée', 'green'], reimbursed: ['Remboursée', 'purple'],
  lead: ['Prospect', 'amber'], inactive: ['Inactif', 'gray'],
  low: ['Basse', 'gray'], normal: ['Normale', 'blue'], high: ['Haute', 'amber'], urgent: ['Urgente', 'red'],
  paid_leave: ['Congé payé', 'blue'], sick: ['Maladie', 'amber'], unpaid: ['Sans solde', 'gray'], remote: ['Télétravail', 'purple'], other: ['Autre', 'gray'],
};
function badge(key) {
  const [label, color] = STATUS_MAP[key] || [key, 'gray'];
  return `<span class="badge badge-${color}">${esc(label)}</span>`;
}

/* ---------- Navigation ---------- */
const NAV = {
  owner: [
    { section: 'Pilotage' },
    { id: 'dashboard', label: 'Tableau de bord', ico: '◈' },
    { id: 'clients', label: 'Clients', ico: '◉' },
    { id: 'projects', label: 'Projets', ico: '▤' },
    { id: 'tasks', label: 'Tâches', ico: '✓' },
    { section: 'Finance' },
    { id: 'invoices', label: 'Factures & devis', ico: '€' },
    { id: 'expenses', label: 'Notes de frais', ico: '▦' },
    { section: 'Équipe' },
    { id: 'team', label: 'Collaborateurs', ico: '◍' },
    { id: 'time', label: 'Suivi du temps', ico: '◷' },
    { id: 'leave', label: 'Congés', ico: '☀' },
    { section: 'Relation client' },
    { id: 'tickets', label: 'Support', ico: '✉' },
    { id: 'documents', label: 'Documents', ico: '▣' },
    { section: 'Administration' },
    { id: 'settings', label: 'Paramètres', ico: '⚙' },
    { id: 'notifications', label: 'Notifications', ico: '✉' },
    { id: 'activity', label: 'Journal', ico: '≡' },
  ],
  staff: [
    { section: 'Mon espace' },
    { id: 'dashboard', label: 'Tableau de bord', ico: '◈' },
    { id: 'tasks', label: 'Mes tâches', ico: '✓' },
    { id: 'time', label: 'Mon temps', ico: '◷' },
    { id: 'leave', label: 'Mes congés', ico: '☀' },
    { id: 'expenses', label: 'Mes frais', ico: '▦' },
    { section: 'Travail' },
    { id: 'projects', label: 'Projets', ico: '▤' },
    { id: 'clients', label: 'Clients', ico: '◉' },
    { id: 'tickets', label: 'Support', ico: '✉' },
    { id: 'documents', label: 'Documents', ico: '▣' },
  ],
  client: [
    { section: 'Mon espace' },
    { id: 'dashboard', label: 'Vue d\'ensemble', ico: '◈' },
    { id: 'projects', label: 'Mes projets', ico: '▤' },
    { id: 'invoices', label: 'Mes factures', ico: '€' },
    { id: 'tickets', label: 'Support', ico: '✉' },
    { id: 'documents', label: 'Mes documents', ico: '▣' },
  ],
};

function renderNav() {
  const items = NAV[state.user.role] || NAV.staff;
  $('#nav').innerHTML = items.map((it) => {
    if (it.section) return `<div class="nav-section">${esc(it.section)}</div>`;
    return `<button class="nav-item ${state.route === it.id ? 'active' : ''}" data-route="${it.id}">
      <span class="ico">${it.ico}</span>${esc(it.label)}</button>`;
  }).join('');
  $$('.nav-item').forEach((b) => b.addEventListener('click', () => navigate(b.dataset.route)));
}

function navigate(route) {
  state.route = route;
  renderNav();
  render();
}

/* ---------- Rendu principal ---------- */
const PAGES = {};
async function render() {
  const view = $('#view');
  view.innerHTML = '<div class="loading"><span class="spinner"></span></div>';
  const page = PAGES[state.route] || PAGES.dashboard;
  try {
    await page(view);
  } catch (e) {
    view.innerHTML = `<div class="card"><p class="muted">${esc(e.message)}</p></div>`;
  }
}

function setHeader(title, subtitle, action) {
  $('#page-title').textContent = title;
  $('#page-subtitle').textContent = subtitle || '';
  const btn = $('#primary-action');
  if (action) {
    btn.hidden = false;
    btn.textContent = action.label;
    btn.onclick = action.onClick;
  } else btn.hidden = true;
}

/* ============================================================
   PAGE : Tableau de bord
   ============================================================ */
PAGES.dashboard = async (view) => {
  const d = await api('/dashboard');
  const k = d.kpis;
  const isClient = state.user.role === 'client';
  const isStaff = state.user.role === 'staff';
  setHeader(isClient ? 'Vue d\'ensemble' : isStaff ? 'Mon tableau de bord' : 'Tableau de bord',
    isClient ? 'Suivi de vos projets, factures et demandes'
      : isStaff ? 'Vos tâches, votre temps et vos demandes'
      : 'Vue consolidée de votre activité');

  const maxRev = Math.max(1, ...d.revenueByMonth.map((r) => r.total));
  const chart = d.revenueByMonth.length
    ? `<div class="chart">${d.revenueByMonth.map((r) => `
        <div class="chart-col">
          <div class="chart-bar" style="height:${Math.max(4, (r.total / maxRev) * 100)}%" title="${fmtMoney(r.total)}"></div>
          <span class="chart-label">${esc(r.month.slice(5))}/${esc(r.month.slice(2, 4))}</span>
        </div>`).join('')}</div>`
    : '<p class="muted small">Aucun encaissement enregistré.</p>';

  const taskTotal = d.tasksByStatus.reduce((s, t) => s + t.c, 0) || 1;
  const taskBars = ['todo', 'in_progress', 'review', 'done'].map((s) => {
    const row = d.tasksByStatus.find((t) => t.status === s);
    const c = row ? row.c : 0;
    return `<div style="margin-bottom:12px">
      <div class="row" style="justify-content:space-between;margin-bottom:5px">
        <span class="small">${badge(s)}</span><span class="small muted">${c}</span>
      </div>
      <div class="progress"><span style="width:${(c / taskTotal) * 100}%"></span></div>
    </div>`;
  }).join('');

  // Pour un collaborateur, la colonne de droite liste ses échéances : c'est
  // l'information actionnable qui manque à un simple graphique de répartition.
  let upcoming = '';
  if (isStaff) {
    const tasks = await api('/tasks');
    const mine = tasks
      .filter((t) => t.assignee_id === state.user.id && t.status !== 'done' && t.due_date)
      .sort((a, b) => String(a.due_date).localeCompare(String(b.due_date)))
      .slice(0, 6);
    upcoming = `<div class="card">
      <div class="card-head"><h2>Mes prochaines échéances</h2><span class="tag">${mine.length}</span></div>
      ${mine.length ? `<div class="msg-list">${mine.map((t) => `
        <div class="msg">
          <div class="msg-head"><strong>${esc(t.title)}</strong><span class="muted small">${fmtDateShort(t.due_date)}</span></div>
          <div class="msg-body small muted">${esc(t.project_name || 'Sans projet')} · ${badge(t.priority)}</div>
        </div>`).join('')}</div>`
        : '<p class="muted small">Aucune échéance planifiée.</p>'}
    </div>`;
  }

  view.innerHTML = `
    <div class="grid grid-4" style="margin-bottom:16px">
      ${isStaff ? `
      <div class="card">
        <div class="kpi-label">Mes tâches ouvertes</div>
        <div class="kpi-value">${k.openTasks}</div>
        <div class="kpi-sub">${k.openTickets} ticket(s) de support</div>
      </div>
      <div class="card">
        <div class="kpi-label">Mes heures ce mois</div>
        <div class="kpi-value">${Number(k.hoursMonth).toFixed(1)} h</div>
        <div class="kpi-sub">Saisies de temps</div>
      </div>
      <div class="card">
        <div class="kpi-label">Mes congés en attente</div>
        <div class="kpi-value ${k.pendingLeave ? 'kpi-accent' : ''}">${k.pendingLeave}</div>
        <div class="kpi-sub">Demandes envoyées</div>
      </div>
      <div class="card">
        <div class="kpi-label">Mes frais à traiter</div>
        <div class="kpi-value ${k.pendingExpenses ? 'kpi-accent' : ''}">${k.pendingExpenses}</div>
        <div class="kpi-sub">Notes soumises</div>
      </div>` : `
      <div class="card">
        <div class="kpi-label">Chiffre d'affaires encaissé</div>
        <div class="kpi-value kpi-green">${fmtMoney(k.revenue)}</div>
        <div class="kpi-sub">Factures payées</div>
      </div>
      <div class="card">
        <div class="kpi-label">En attente de paiement</div>
        <div class="kpi-value kpi-accent">${fmtMoney(k.outstanding)}</div>
        <div class="kpi-sub">${k.outstandingCount} facture(s) ouverte(s)</div>
      </div>
      <div class="card">
        <div class="kpi-label">${isClient ? 'Projets suivis' : 'Clients actifs'}</div>
        <div class="kpi-value">${k.clients}</div>
        <div class="kpi-sub">${isClient ? 'Votre portefeuille' : 'Portefeuille commercial'}</div>
      </div>
      <div class="card">
        <div class="kpi-label">Tâches ouvertes</div>
        <div class="kpi-value">${k.openTasks}</div>
        <div class="kpi-sub">${k.openTickets} ticket(s) de support</div>
      </div>`}
    </div>

    <div class="grid ${isStaff ? 'grid-2' : 'grid-2'}" style="margin-bottom:16px">
      ${!isStaff ? `<div class="card">
        <div class="card-head"><h2>Encaissements</h2><span class="tag">6 derniers mois</span></div>
        ${chart}
      </div>` : ''}
      <div class="card">
        <div class="card-head"><h2>Répartition des tâches</h2></div>
        ${taskBars}
      </div>
      ${isStaff ? upcoming : ''}
    </div>

    ${!isClient && !isStaff ? `
    <div class="grid grid-3" style="margin-bottom:16px">
      <div class="card">
        <div class="kpi-label">Heures saisies ce mois</div>
        <div class="kpi-value">${Number(k.hoursMonth).toFixed(1)} h</div>
      </div>
      <div class="card">
        <div class="kpi-label">Congés à valider</div>
        <div class="kpi-value ${k.pendingLeave ? 'kpi-accent' : ''}">${k.pendingLeave}</div>
      </div>
      <div class="card">
        <div class="kpi-label">Notes de frais à traiter</div>
        <div class="kpi-value ${k.pendingExpenses ? 'kpi-accent' : ''}">${k.pendingExpenses}</div>
      </div>
    </div>` : ''}

    ${d.recentActivity.length ? `
    <div class="card">
      <div class="card-head"><h2>Activité récente</h2></div>
      <div class="msg-list">
        ${d.recentActivity.map((a) => `
          <div class="msg">
            <div class="msg-head">
              <strong>${esc(a.user_name || 'Système')}</strong>
              <span class="muted small">${fmtDate(a.created_at)}</span>
            </div>
            <div class="msg-body small muted">${esc(a.action)} · ${esc(a.entity || '')} ${a.detail ? '— ' + esc(a.detail) : ''}</div>
          </div>`).join('')}
      </div>
    </div>` : ''}
  `;
};

/* ============================================================
   PAGE : Clients
   ============================================================ */
PAGES.clients = async (view) => {
  const canEdit = state.user.role !== 'client';
  setHeader('Clients', 'Votre portefeuille de comptes B2B', canEdit ? {
    label: '+ Nouveau client',
    onClick: () => clientForm(),
  } : null);

  const rows = await api('/clients');
  view.innerHTML = `
    <div class="toolbar">
      <input id="client-search" placeholder="Rechercher un client…" />
      <div class="spacer"></div>
      <span class="tag">${rows.length} client(s)</span>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Client</th><th>Contact</th><th>Secteur</th><th>Statut</th><th></th></tr></thead>
        <tbody id="clients-body">${clientRows(rows, canEdit)}</tbody>
      </table>
    </div>`;

  const search = $('#client-search');
  if (search) search.addEventListener('input', async (e) => {
    const q = e.target.value.trim();
    const data = await api('/clients' + (q ? `?q=${encodeURIComponent(q)}` : ''));
    $('#clients-body').innerHTML = clientRows(data, canEdit);
    bindClientActions();
  });
  bindClientActions();
};

function clientRows(rows, canEdit) {
  if (!rows.length) return '<tr><td colspan="5" class="empty">Aucun client pour le moment.</td></tr>';
  return rows.map((c) => `
    <tr>
      <td><strong>${esc(c.name)}</strong><div class="tag">${esc(c.email || '')}</div></td>
      <td>${esc(c.contact_name || '—')}<div class="tag">${esc(c.phone || '')}</div></td>
      <td>${esc(c.industry || '—')}</td>
      <td>${badge(c.status)}</td>
      <td><div class="td-actions">
        ${canEdit ? `<button class="btn btn-sm" data-edit="${c.id}">Modifier</button>` : ''}
        ${state.user.role === 'owner' ? `<button class="btn btn-sm btn-danger" data-del="${c.id}">Suppr.</button>` : ''}
      </div></td>
    </tr>`).join('');
}

function bindClientActions() {
  $$('[data-edit]').forEach((b) => b.addEventListener('click', async () => {
    const rows = await api('/clients');
    const c = rows.find((x) => String(x.id) === b.dataset.edit);
    if (c) clientForm(c);
  }));
  $$('[data-del]').forEach((b) => b.addEventListener('click', async () => {
    if (!confirm('Supprimer ce client ? Les projets liés seront détachés.')) return;
    try { await api('/clients/' + b.dataset.del, { method: 'DELETE' }); toast('Client supprimé', 'success'); render(); }
    catch (e) { toast(e.message, 'error'); }
  }));
}

function clientForm(c = {}) {
  openModal(c.id ? 'Modifier le client' : 'Nouveau client', `
    <form class="form-grid">
      <div class="field"><label>Raison sociale *</label><input name="name" required value="${esc(c.name || '')}" /></div>
      <div class="form-row">
        <div class="field"><label>Contact</label><input name="contact_name" value="${esc(c.contact_name || '')}" /></div>
        <div class="field"><label>E-mail</label><input name="email" type="email" value="${esc(c.email || '')}" /></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Téléphone</label><input name="phone" value="${esc(c.phone || '')}" /></div>
        <div class="field"><label>Secteur</label><input name="industry" value="${esc(c.industry || '')}" /></div>
      </div>
      <div class="field"><label>Adresse</label><input name="address" value="${esc(c.address || '')}" /></div>
      <div class="form-row">
        <div class="field"><label>N° TVA</label><input name="vat_number" value="${esc(c.vat_number || '')}" /></div>
        <div class="field"><label>Statut</label>
          <select name="status">
            ${['lead', 'active', 'inactive'].map((s) => `<option value="${s}" ${c.status === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="field"><label>Notes</label><textarea name="notes">${esc(c.notes || '')}</textarea></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>`, async (data) => {
    if (c.id) await api('/clients/' + c.id, { method: 'PUT', body: data });
    else await api('/clients', { method: 'POST', body: data });
    toast('Client enregistré', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Projets
   ============================================================ */
PAGES.projects = async (view) => {
  const canEdit = state.user.role !== 'client';
  setHeader('Projets', 'Suivi de vos missions et livrables', canEdit ? {
    label: '+ Nouveau projet', onClick: () => projectForm(),
  } : null);

  const [rows, clients] = await Promise.all([api('/projects'), canEdit ? api('/clients') : Promise.resolve([])]);
  state.cache.clients = clients;

  view.innerHTML = rows.length ? `
    <div class="grid grid-3">
      ${rows.map((p) => {
        const pct = p.task_count ? Math.round((p.done_count / p.task_count) * 100) : 0;
        return `<div class="card">
          <div class="card-head">
            <div><h3>${esc(p.name)}</h3><div class="tag">${esc(p.client_name || 'Interne')}</div></div>
            ${badge(p.status)}
          </div>
          <p class="muted small" style="min-height:36px">${esc(p.description || '')}</p>
          <div class="row" style="justify-content:space-between;margin:14px 0 6px">
            <span class="small muted">Avancement</span><span class="small">${pct}%</span>
          </div>
          <div class="progress"><span style="width:${pct}%"></span></div>
          <div class="row" style="justify-content:space-between;margin-top:14px">
            <span class="tag">Budget ${fmtMoney(p.budget)}</span>
            <span class="tag">${fmtDateShort(p.start_date)} → ${fmtDateShort(p.end_date)}</span>
          </div>
          ${canEdit ? `<div class="row" style="margin-top:14px;gap:6px">
            <button class="btn btn-sm" data-edit="${p.id}">Modifier</button>
            <button class="btn btn-sm" data-members="${p.id}">Équipe</button>
            ${state.user.role === 'owner' ? `<button class="btn btn-sm btn-danger" data-del="${p.id}">Suppr.</button>` : ''}
          </div>` : ''}
        </div>`;
      }).join('')}
    </div>` : '<div class="card empty">Aucun projet pour le moment.</div>';

  $$('[data-edit]').forEach((b) => b.addEventListener('click', () => {
    const p = rows.find((x) => String(x.id) === b.dataset.edit);
    if (p) projectForm(p);
  }));
  $$('[data-members]').forEach((b) => b.addEventListener('click', () => {
    const p = rows.find((x) => String(x.id) === b.dataset.members);
    if (p) projectMembersForm(p);
  }));
  $$('[data-del]').forEach((b) => b.addEventListener('click', async () => {
    if (!confirm('Supprimer ce projet et ses tâches ?')) return;
    try { await api('/projects/' + b.dataset.del, { method: 'DELETE' }); toast('Projet supprimé', 'success'); render(); }
    catch (e) { toast(e.message, 'error'); }
  }));
};

function projectForm(p = {}) {
  const clients = state.cache.clients || [];
  openModal(p.id ? 'Modifier le projet' : 'Nouveau projet', `
    <form class="form-grid">
      <div class="field"><label>Nom du projet *</label><input name="name" required value="${esc(p.name || '')}" /></div>
      <div class="field"><label>Client</label>
        <select name="client_id"><option value="">— Interne —</option>
          ${clients.map((c) => `<option value="${c.id}" ${p.client_id === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
        </select>
      </div>
      <div class="field"><label>Description</label><textarea name="description">${esc(p.description || '')}</textarea></div>
      <div class="form-row">
        <div class="field"><label>Statut</label>
          <select name="status">${['planned', 'active', 'on_hold', 'done', 'cancelled'].map((s) => `<option value="${s}" ${p.status === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
        </div>
        <div class="field"><label>Budget (€)</label><input name="budget" type="number" step="0.01" value="${p.budget || 0}" /></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Début</label><input name="start_date" type="date" value="${p.start_date || ''}" /></div>
        <div class="field"><label>Fin</label><input name="end_date" type="date" value="${p.end_date || ''}" /></div>
      </div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>`, async (data) => {
    if (p.id) await api('/projects/' + p.id, { method: 'PUT', body: data });
    else await api('/projects', { method: 'POST', body: data });
    toast('Projet enregistré', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Tâches
   ============================================================ */
PAGES.tasks = async (view) => {
  const canEdit = state.user.role !== 'client';
  setHeader(state.user.role === 'staff' ? 'Mes tâches' : 'Tâches', 'Suivi opérationnel', canEdit ? {
    label: '+ Nouvelle tâche', onClick: () => taskForm(),
  } : null);

  const [rows, projects, users] = await Promise.all([
    api('/tasks'),
    canEdit ? api('/projects') : Promise.resolve([]),
    canEdit ? api('/users') : Promise.resolve([]),
  ]);
  state.cache.projects = projects;
  state.cache.users = users;

  const cols = [
    ['todo', 'À faire'], ['in_progress', 'En cours'], ['review', 'En revue'], ['done', 'Terminé'],
  ];
  view.innerHTML = `
    <div class="grid grid-4" style="align-items:start">
      ${cols.map(([status, label]) => {
        const items = rows.filter((t) => t.status === status);
        return `<div class="card" style="padding:14px">
          <div class="card-head" style="margin-bottom:10px">
            <h3 style="font-size:13px">${label}</h3><span class="tag">${items.length}</span>
          </div>
          <div class="stack" style="gap:8px">
            ${items.length ? items.map((t) => `
              <div class="msg" style="padding:10px 12px;cursor:${canEdit ? 'pointer' : 'default'}" ${canEdit ? `data-task="${t.id}"` : ''}>
                <div style="font-size:13px;font-weight:550;margin-bottom:6px">${esc(t.title)}</div>
                <div class="tag" style="margin-bottom:6px">${esc(t.project_name || 'Sans projet')}</div>
                <div class="row" style="justify-content:space-between">
                  ${badge(t.priority)}
                  <span class="tag">${t.due_date ? fmtDateShort(t.due_date) : ''}</span>
                </div>
                ${t.assignee_name ? `<div class="tag" style="margin-top:6px">◍ ${esc(t.assignee_name)}</div>` : ''}
              </div>`).join('') : '<p class="tag" style="padding:8px 0">Aucune tâche</p>'}
          </div>
        </div>`;
      }).join('')}
    </div>`;

  $$('[data-task]').forEach((el) => el.addEventListener('click', () => {
    const t = rows.find((x) => String(x.id) === el.dataset.task);
    if (t) taskForm(t);
  }));
};

/**
 * Affectation de l'équipe d'un projet. Les comptes clients sont exclus : un
 * projet se réalise avec des collaborateurs internes, jamais avec le client.
 */
async function projectMembersForm(p) {
  const [users, members] = await Promise.all([
    api('/users'),
    api(`/projects/${p.id}/members`),
  ]);
  const candidates = users.filter((u) => u.role !== 'client');
  const current = new Set(members.map((m) => m.id));
  openModal(`Équipe — ${p.name}`, `
    <form class="form-grid">
      <p class="muted small">Sélectionnez les collaborateurs affectés à ce projet.</p>
      <div class="form-grid" style="gap:8px">
        ${candidates.length ? candidates.map((u) => `
          <label class="member-row">
            <input type="checkbox" name="user_ids" value="${u.id}" ${current.has(u.id) ? 'checked' : ''} />
            <span>${esc(u.full_name)} <span class="muted small">— ${esc(u.job_title || u.role)}</span></span>
          </label>`).join('') : '<p class="muted small">Aucun collaborateur disponible.</p>'}
      </div>
      <div class="form-actions">
        <button type="button" class="btn" data-close>Annuler</button>
        <button type="submit" class="btn btn-primary">Enregistrer l'équipe</button>
      </div>
    </form>`, async (data, form) => {
    const ids = Array.from(form.querySelectorAll('[name=user_ids]:checked')).map((el) => Number(el.value));
    await api(`/projects/${p.id}/members`, { method: 'PUT', body: { user_ids: ids } });
    toast('Équipe mise à jour', 'success');
    render();
  });
}

function taskForm(t = {}) {
  const projects = state.cache.projects || [];
  const users = (state.cache.users || []).filter((u) => u.role !== 'client');
  openModal(t.id ? 'Modifier la tâche' : 'Nouvelle tâche', `
    <form class="form-grid">
      <div class="field"><label>Titre *</label><input name="title" required value="${esc(t.title || '')}" /></div>
      <div class="field"><label>Description</label><textarea name="description">${esc(t.description || '')}</textarea></div>
      <div class="form-row">
        <div class="field"><label>Projet</label>
          <select name="project_id"><option value="">— Aucun —</option>
            ${projects.map((p) => `<option value="${p.id}" ${t.project_id === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}
          </select>
        </div>
        <div class="field"><label>Assigné à</label>
          <select name="assignee_id"><option value="">— Non assigné —</option>
            ${users.map((u) => `<option value="${u.id}" ${t.assignee_id === u.id ? 'selected' : ''}>${esc(u.full_name)}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Statut</label>
          <select name="status">${['todo', 'in_progress', 'review', 'done'].map((s) => `<option value="${s}" ${t.status === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
        </div>
        <div class="field"><label>Priorité</label>
          <select name="priority">${['low', 'normal', 'high', 'urgent'].map((s) => `<option value="${s}" ${t.priority === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
        </div>
      </div>
      <div class="field"><label>Échéance</label><input name="due_date" type="date" value="${t.due_date || ''}" /></div>
      <div class="form-actions">
        ${t.id && state.user.role !== 'client' ? `<button type="button" class="btn btn-danger" id="del-task">Supprimer</button>` : ''}
        <button type="button" class="btn" data-close>Annuler</button>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </div>
    </form>`, async (data) => {
    if (t.id) await api('/tasks/' + t.id, { method: 'PUT', body: data });
    else await api('/tasks', { method: 'POST', body: data });
    toast('Tâche enregistrée', 'success');
    render();
  });
  const del = $('#del-task');
  if (del) del.addEventListener('click', async () => {
    if (!confirm('Supprimer cette tâche ?')) return;
    try { await api('/tasks/' + t.id, { method: 'DELETE' }); closeModal(); toast('Tâche supprimée', 'success'); render(); }
    catch (e) { toast(e.message, 'error'); }
  });
}

/* ============================================================
   PAGE : Factures & devis
   ============================================================ */
PAGES.invoices = async (view) => {
  const canEdit = state.user.role !== 'client';
  setHeader(state.user.role === 'client' ? 'Mes factures' : 'Factures & devis', 'Suivi de la facturation', canEdit ? {
    label: '+ Nouveau document', onClick: () => invoiceForm(),
  } : null);

  const [rows, clients, projects] = await Promise.all([
    api('/invoices'),
    canEdit ? api('/clients') : Promise.resolve([]),
    canEdit ? api('/projects') : Promise.resolve([]),
  ]);
  state.cache.clients = clients;
  state.cache.projects = projects;

  const totalPaid = rows.filter((r) => r.status === 'paid').reduce((s, r) => s + r.total, 0);
  const totalDue = rows.filter((r) => ['sent', 'overdue'].includes(r.status)).reduce((s, r) => s + r.total, 0);

  view.innerHTML = `
    <div class="grid grid-3" style="margin-bottom:16px">
      <div class="card"><div class="kpi-label">Encaissé</div><div class="kpi-value kpi-green">${fmtMoney(totalPaid)}</div></div>
      <div class="card"><div class="kpi-label">En attente</div><div class="kpi-value kpi-accent">${fmtMoney(totalDue)}</div></div>
      <div class="card"><div class="kpi-label">Documents</div><div class="kpi-value">${rows.length}</div></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Numéro</th><th>Client</th><th>Type</th><th>Émission</th><th>Échéance</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((i) => `
            <tr>
              <td><strong>${esc(i.number)}</strong></td>
              <td>${esc(i.client_name)}</td>
              <td>${i.kind === 'quote' ? 'Devis' : 'Facture'}</td>
              <td>${fmtDate(i.issue_date)}</td>
              <td>${fmtDate(i.due_date)}</td>
              <td><strong>${fmtMoney(i.total, i.currency)}</strong></td>
              <td>${badge(i.status)}${i.converted_invoice_id ? ' <span class="tag">Facturé</span>' : ''}</td>
              <td><div class="td-actions">
                <button class="btn btn-sm" data-view="${i.id}">Voir</button>
                <a class="btn btn-sm" href="/api/invoices/${i.id}/pdf" target="_blank" rel="noopener" title="Ouvrir le PDF">PDF</a>
                ${canEdit ? `<button class="btn btn-sm" data-edit="${i.id}">Modifier</button>` : ''}
                ${canEdit && i.kind === 'quote' && !i.converted_invoice_id ? `<button class="btn btn-sm btn-primary" data-convert="${i.id}">→ Facturer</button>` : ''}
              </div></td>
            </tr>`).join('') : '<tr><td colspan="8" class="empty">Aucun document.</td></tr>'}
        </tbody>
      </table>
    </div>`;

  $$('[data-view]').forEach((b) => b.addEventListener('click', async () => {
    const inv = await api('/invoices/' + b.dataset.view);
    invoiceView(inv);
  }));
  $$('[data-edit]').forEach((b) => b.addEventListener('click', async () => {
    const inv = await api('/invoices/' + b.dataset.edit);
    invoiceForm(inv);
  }));
  $$('[data-convert]').forEach((b) => b.addEventListener('click', async () => {
    if (!confirm('Convertir ce devis en facture ? Le devis sera conservé.')) return;
    try {
      const inv = await api('/invoices/' + b.dataset.convert + '/convert', { method: 'POST', body: {} });
      toast(`Facture ${inv.number} créée`, 'success');
      render();
    } catch (e) { toast(e.message, 'error'); }
  }));
};

function invoiceView(inv) {
  openModal(`${inv.kind === 'quote' ? 'Devis' : 'Facture'} ${inv.number}`, `
    <div class="stack">
      <div class="row" style="justify-content:space-between">
        <div><div class="tag">Client</div><strong>${esc(inv.client_name)}</strong></div>
        <div style="text-align:right"><div class="tag">Statut</div>${badge(inv.status)}</div>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Description</th><th>Qté</th><th>P.U.</th><th>TVA</th><th>Total</th></tr></thead>
          <tbody>${inv.items.map((it) => `
            <tr><td>${esc(it.description)}</td><td>${it.quantity}</td><td>${fmtMoney(it.unit_price)}</td>
            <td>${it.vat_rate}%</td><td>${fmtMoney(it.quantity * it.unit_price)}</td></tr>`).join('')}</tbody>
        </table>
      </div>
      <div style="text-align:right">
        <div class="row" style="justify-content:flex-end;gap:20px"><span class="muted">Sous-total</span><strong>${fmtMoney(inv.total)}</strong></div>
        <div class="row" style="justify-content:flex-end;gap:20px"><span class="muted">TVA</span><strong>${fmtMoney(inv.vat)}</strong></div>
        <div class="row" style="justify-content:flex-end;gap:20px;margin-top:6px;font-size:16px"><span>Total TTC</span><strong class="kpi-accent">${fmtMoney(inv.totalWithVat)}</strong></div>
      </div>
      ${inv.notes ? `<div class="msg"><div class="tag">Notes</div><div class="msg-body">${esc(inv.notes)}</div></div>` : ''}
      <div class="form-actions">
        <button type="button" class="btn" data-close>Fermer</button>
        <a class="btn btn-primary" href="/api/invoices/${inv.id}/pdf" target="_blank" rel="noopener">Télécharger le PDF</a>
      </div>
    </div>`);
}

function invoiceForm(inv = {}) {
  const clients = state.cache.clients || [];
  const projects = state.cache.projects || [];
  const items = inv.items && inv.items.length ? inv.items : [{ description: '', quantity: 1, unit_price: 0, vat_rate: 20 }];
  openModal(inv.id ? 'Modifier le document' : 'Nouveau document', `
    <form class="form-grid">
      <div class="form-row">
        <div class="field"><label>Type</label>
          <select name="kind" ${inv.id ? 'disabled' : ''}>
            <option value="invoice" ${inv.kind !== 'quote' ? 'selected' : ''}>Facture</option>
            <option value="quote" ${inv.kind === 'quote' ? 'selected' : ''}>Devis</option>
          </select>
        </div>
        <div class="field"><label>Client *</label>
          <select name="client_id" required ${inv.id ? 'disabled' : ''}>
            ${clients.map((c) => `<option value="${c.id}" ${inv.client_id === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Projet</label>
          <select name="project_id"><option value="">— Aucun —</option>
            ${projects.map((p) => `<option value="${p.id}" ${inv.project_id === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}
          </select>
        </div>
        <div class="field"><label>Statut</label>
          <select name="status">${['draft', 'sent', 'accepted', 'paid', 'overdue', 'rejected', 'cancelled'].map((s) => `<option value="${s}" ${inv.status === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Date d'émission</label><input name="issue_date" type="date" value="${inv.issue_date || todayISO()}" /></div>
        <div class="field"><label>Échéance</label><input name="due_date" type="date" value="${inv.due_date || ''}" /></div>
      </div>
      <div class="field"><label>Lignes</label>
        <div id="items" class="stack" style="gap:8px">
          ${items.map((it) => itemRow(it)).join('')}
        </div>
        <button type="button" class="btn btn-sm" id="add-item" style="margin-top:8px">+ Ajouter une ligne</button>
      </div>
      <div class="field"><label>Notes</label><textarea name="notes">${esc(inv.notes || '')}</textarea></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>`, async (data) => {
    const lines = $$('#items .item-row').map((row) => ({
      description: row.querySelector('[name=description]').value,
      quantity: Number(row.querySelector('[name=quantity]').value),
      unit_price: Number(row.querySelector('[name=unit_price]').value),
      vat_rate: Number(row.querySelector('[name=vat_rate]').value),
    })).filter((l) => l.description.trim());
    if (!lines.length) throw new Error('Ajoutez au moins une ligne');
    const payload = { ...data, items: lines };
    if (inv.id) await api('/invoices/' + inv.id, { method: 'PUT', body: payload });
    else await api('/invoices', { method: 'POST', body: payload });
    toast('Document enregistré', 'success');
    render();
  });

  $('#add-item').addEventListener('click', () => {
    $('#items').insertAdjacentHTML('beforeend', itemRow({ description: '', quantity: 1, unit_price: 0, vat_rate: 20 }));
  });
}

function itemRow(it) {
  return `<div class="item-row" style="display:grid;grid-template-columns:1fr 60px 90px 60px 30px;gap:6px;align-items:center">
    <input name="description" placeholder="Description" value="${esc(it.description || '')}" />
    <input name="quantity" type="number" step="0.01" value="${it.quantity ?? 1}" title="Quantité" />
    <input name="unit_price" type="number" step="0.01" value="${it.unit_price ?? 0}" title="Prix unitaire" />
    <input name="vat_rate" type="number" step="0.1" value="${it.vat_rate ?? 20}" title="TVA %" />
    <button type="button" class="icon-btn" onclick="this.parentElement.remove()">✕</button>
  </div>`;
}

/* ============================================================
   PAGE : Notes de frais
   ============================================================ */
PAGES.expenses = async (view) => {
  const isOwner = state.user.role === 'owner';
  setHeader(state.user.role === 'staff' ? 'Mes notes de frais' : 'Notes de frais', 'Dépenses et remboursements', {
    label: '+ Nouvelle note', onClick: () => expenseForm(),
  });

  const rows = await api('/expenses');
  const total = rows.reduce((s, e) => s + e.amount, 0);
  view.innerHTML = `
    <div class="grid grid-3" style="margin-bottom:16px">
      <div class="card"><div class="kpi-label">Total déclaré</div><div class="kpi-value">${fmtMoney(total)}</div></div>
      <div class="card"><div class="kpi-label">À traiter</div><div class="kpi-value kpi-accent">${rows.filter((e) => e.status === 'submitted').length}</div></div>
      <div class="card"><div class="kpi-label">Remboursées</div><div class="kpi-value kpi-green">${rows.filter((e) => e.status === 'reimbursed').length}</div></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th>${isOwner ? '<th>Collaborateur</th>' : ''}<th>Catégorie</th><th>Montant</th><th>Note</th><th>Statut</th><th></th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((e) => `
            <tr>
              <td>${fmtDate(e.expense_date)}</td>
              ${isOwner ? `<td>${esc(e.user_name || '—')}</td>` : ''}
              <td>${esc(e.category)}</td>
              <td><strong>${fmtMoney(e.amount, e.currency)}</strong></td>
              <td class="muted">${esc(e.note || '')}</td>
              <td>${badge(e.status)}</td>
              <td>${isOwner && e.status === 'submitted' ? `<div class="td-actions">
                <button class="btn btn-sm" data-approve="${e.id}">Approuver</button>
                <button class="btn btn-sm btn-danger" data-reject="${e.id}">Refuser</button>
              </div>` : ''}</td>
            </tr>`).join('') : `<tr><td colspan="${isOwner ? 7 : 6}" class="empty">Aucune note de frais.</td></tr>`}
        </tbody>
      </table>
    </div>`;

  $$('[data-approve]').forEach((b) => b.addEventListener('click', () => decideExpense(b.dataset.approve, 'approved')));
  $$('[data-reject]').forEach((b) => b.addEventListener('click', () => decideExpense(b.dataset.reject, 'rejected')));
};

async function decideExpense(id, status) {
  try { await api('/expenses/' + id, { method: 'PUT', body: { status } }); toast('Statut mis à jour', 'success'); render(); }
  catch (e) { toast(e.message, 'error'); }
}

function expenseForm() {
  openModal('Nouvelle note de frais', `
    <form class="form-grid">
      <div class="form-row">
        <div class="field"><label>Date</label><input name="expense_date" type="date" value="${todayISO()}" /></div>
        <div class="field"><label>Montant (€) *</label><input name="amount" type="number" step="0.01" required /></div>
      </div>
      <div class="field"><label>Catégorie</label>
        <select name="category">
          <option value="travel">Déplacement</option><option value="meals">Repas</option>
          <option value="software">Logiciel</option><option value="office">Fournitures</option>
          <option value="other">Autre</option>
        </select>
      </div>
      <div class="field"><label>Note</label><textarea name="note"></textarea></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Soumettre</button></div>
    </form>`, async (data) => {
    await api('/expenses', { method: 'POST', body: data });
    toast('Note de frais soumise', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Suivi du temps
   ============================================================ */
PAGES.time = async (view) => {
  setHeader(state.user.role === 'staff' ? 'Mon temps' : 'Suivi du temps', 'Heures travaillées et facturables', {
    label: '+ Saisir du temps', onClick: () => timeForm(),
  });

  const [rows, projects] = await Promise.all([api('/time'), api('/projects')]);
  state.cache.projects = projects;
  const total = rows.reduce((s, t) => s + t.hours, 0);
  const billable = rows.filter((t) => t.billable).reduce((s, t) => s + t.hours, 0);

  view.innerHTML = `
    <div class="grid grid-3" style="margin-bottom:16px">
      <div class="card"><div class="kpi-label">Heures totales</div><div class="kpi-value">${total.toFixed(1)} h</div></div>
      <div class="card"><div class="kpi-label">Facturables</div><div class="kpi-value kpi-green">${billable.toFixed(1)} h</div></div>
      <div class="card"><div class="kpi-label">Non facturables</div><div class="kpi-value">${(total - billable).toFixed(1)} h</div></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Collaborateur</th><th>Projet</th><th>Heures</th><th>Facturable</th><th>Note</th><th></th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((t) => `
            <tr>
              <td>${fmtDate(t.entry_date)}</td>
              <td>${esc(t.user_name || '—')}</td>
              <td>${esc(t.project_name || '—')}</td>
              <td><strong>${t.hours} h</strong></td>
              <td>${t.billable ? badge('paid') : badge('inactive')}</td>
              <td class="muted">${esc(t.note || '')}</td>
              <td><div class="td-actions"><button class="btn btn-sm btn-danger" data-del="${t.id}">Suppr.</button></div></td>
            </tr>`).join('') : '<tr><td colspan="7" class="empty">Aucune saisie.</td></tr>'}
        </tbody>
      </table>
    </div>`;

  $$('[data-del]').forEach((b) => b.addEventListener('click', async () => {
    if (!confirm('Supprimer cette saisie ?')) return;
    try { await api('/time/' + b.dataset.del, { method: 'DELETE' }); toast('Saisie supprimée', 'success'); render(); }
    catch (e) { toast(e.message, 'error'); }
  }));
};

function timeForm() {
  const projects = state.cache.projects || [];
  openModal('Saisir du temps', `
    <form class="form-grid">
      <div class="form-row">
        <div class="field"><label>Date</label><input name="entry_date" type="date" value="${todayISO()}" /></div>
        <div class="field"><label>Heures *</label><input name="hours" type="number" step="0.25" min="0.25" max="24" required /></div>
      </div>
      <div class="field"><label>Projet</label>
        <select name="project_id"><option value="">— Aucun —</option>
          ${projects.map((p) => `<option value="${p.id}">${esc(p.name)}</option>`).join('')}
        </select>
      </div>
      <div class="field"><label>Note</label><input name="note" placeholder="Description du travail" /></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>`, async (data) => {
    await api('/time', { method: 'POST', body: data });
    toast('Temps enregistré', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Congés
   ============================================================ */
PAGES.leave = async (view) => {
  const isOwner = state.user.role === 'owner';
  setHeader(state.user.role === 'staff' ? 'Mes congés' : 'Congés', 'Demandes et validation', {
    label: '+ Demander un congé', onClick: () => leaveForm(),
  });

  const rows = await api('/leave');
  view.innerHTML = `
    <div class="table-wrap">
      <table>
        <thead><tr><th>Collaborateur</th><th>Type</th><th>Du</th><th>Au</th><th>Jours</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((l) => `
            <tr>
              <td>${esc(l.user_name || '—')}</td>
              <td>${badge(l.type)}</td>
              <td>${fmtDate(l.start_date)}</td>
              <td>${fmtDate(l.end_date)}</td>
              <td>${l.days}</td>
              <td class="muted">${esc(l.reason || '')}</td>
              <td>${badge(l.status)}</td>
              <td>${isOwner && l.status === 'pending' ? `<div class="td-actions">
                <button class="btn btn-sm" data-approve="${l.id}">Approuver</button>
                <button class="btn btn-sm btn-danger" data-reject="${l.id}">Refuser</button>
              </div>` : ''}</td>
            </tr>`).join('') : '<tr><td colspan="8" class="empty">Aucune demande.</td></tr>'}
        </tbody>
      </table>
    </div>`;

  $$('[data-approve]').forEach((b) => b.addEventListener('click', () => decideLeave(b.dataset.approve, 'approved')));
  $$('[data-reject]').forEach((b) => b.addEventListener('click', () => decideLeave(b.dataset.reject, 'rejected')));
};

async function decideLeave(id, status) {
  try { await api('/leave/' + id, { method: 'PUT', body: { status } }); toast('Demande traitée', 'success'); render(); }
  catch (e) { toast(e.message, 'error'); }
}

function leaveForm() {
  openModal('Demander un congé', `
    <form class="form-grid">
      <div class="field"><label>Type</label>
        <select name="type">
          <option value="paid">Congé payé</option><option value="sick">Maladie</option>
          <option value="unpaid">Sans solde</option><option value="remote">Télétravail</option>
        </select>
      </div>
      <div class="form-row">
        <div class="field"><label>Du *</label><input name="start_date" type="date" required value="${todayISO()}" /></div>
        <div class="field"><label>Au</label><input name="end_date" type="date" /></div>
      </div>
      <div class="field"><label>Motif</label><textarea name="reason"></textarea></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Envoyer</button></div>
    </form>`, async (data) => {
    await api('/leave', { method: 'POST', body: data });
    toast('Demande envoyée', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Support
   ============================================================ */
PAGES.tickets = async (view) => {
  setHeader('Support', 'Demandes et échanges avec vos clients', {
    label: '+ Nouveau ticket', onClick: () => ticketForm(),
  });

  const [rows, clients, users] = await Promise.all([
    api('/tickets'),
    state.user.role === 'client' ? Promise.resolve([]) : api('/clients'),
    state.user.role === 'client' ? Promise.resolve([]) : api('/users'),
  ]);
  state.cache.clients = clients;
  state.cache.users = users;

  view.innerHTML = `
    <div class="table-wrap">
      <table>
        <thead><tr><th>Sujet</th><th>Client</th><th>Priorité</th><th>Assigné</th><th>Messages</th><th>Statut</th><th></th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((t) => `
            <tr>
              <td><strong>${esc(t.subject)}</strong></td>
              <td>${esc(t.client_name)}</td>
              <td>${badge(t.priority)}</td>
              <td>${esc(t.assignee_name || '—')}</td>
              <td>${t.message_count}</td>
              <td>${badge(t.status)}</td>
              <td><div class="td-actions"><button class="btn btn-sm" data-open="${t.id}">Ouvrir</button></div></td>
            </tr>`).join('') : '<tr><td colspan="7" class="empty">Aucun ticket.</td></tr>'}
        </tbody>
      </table>
    </div>`;

  $$('[data-open]').forEach((b) => b.addEventListener('click', () => openTicket(b.dataset.open)));
};

async function openTicket(id) {
  const t = await api('/tickets/' + id);
  const canManage = state.user.role !== 'client';
  openModal(t.subject, `
    <div class="stack">
      <div class="row" style="justify-content:space-between">
        <div><div class="tag">Client</div><strong>${esc(t.client_name)}</strong></div>
        <div class="row" style="gap:8px">${badge(t.priority)}${badge(t.status)}</div>
      </div>
      ${canManage ? `<div class="form-row">
        <div class="field"><label>Statut</label>
          <select id="ticket-status">${['open', 'pending', 'resolved', 'closed'].map((s) => `<option value="${s}" ${t.status === s ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
        </div>
        <div class="field"><label>Assigné à</label>
          <select id="ticket-assignee"><option value="">— Non assigné —</option>
            ${(state.cache.users || []).filter((u) => u.role !== 'client').map((u) => `<option value="${u.id}" ${t.assignee_id === u.id ? 'selected' : ''}>${esc(u.full_name)}</option>`).join('')}
          </select>
        </div>
      </div>` : ''}
      <div class="msg-list">
        ${t.messages.map((m) => `
          <div class="msg">
            <div class="msg-head"><strong>${esc(m.author_name || 'Système')}</strong><span class="muted small">${fmtDate(m.created_at)}</span></div>
            <div class="msg-body">${esc(m.body)}</div>
          </div>`).join('')}
      </div>
      <form id="reply-form" class="form-grid">
        <div class="field"><label>Répondre</label><textarea name="body" required placeholder="Votre message…"></textarea></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Envoyer</button></div>
      </form>
    </div>`);

  $('#reply-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const body = new FormData(e.target).get('body');
    try {
      await api(`/tickets/${id}/messages`, { method: 'POST', body: { body } });
      if (canManage) {
        await api('/tickets/' + id, { method: 'PUT', body: {
          status: $('#ticket-status').value,
          assignee_id: $('#ticket-assignee').value || null,
        } });
      }
      closeModal(); toast('Message envoyé', 'success'); render();
    } catch (err) { toast(err.message, 'error'); }
  });
}

function ticketForm() {
  const clients = state.cache.clients || [];
  const isClient = state.user.role === 'client';
  openModal('Nouveau ticket', `
    <form class="form-grid">
      <div class="field"><label>Sujet *</label><input name="subject" required /></div>
      ${!isClient ? `<div class="field"><label>Client *</label>
        <select name="client_id" required>${clients.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select>
      </div>` : ''}
      <div class="field"><label>Priorité</label>
        <select name="priority">${['low', 'normal', 'high', 'urgent'].map((s) => `<option value="${s}" ${s === 'normal' ? 'selected' : ''}>${STATUS_MAP[s][0]}</option>`).join('')}</select>
      </div>
      <div class="field"><label>Message</label><textarea name="message"></textarea></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Créer</button></div>
    </form>`, async (data) => {
    await api('/tickets', { method: 'POST', body: data });
    toast('Ticket créé', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Documents
   ============================================================ */
PAGES.documents = async (view) => {
  const canEdit = state.user.role !== 'client';
  setHeader('Documents', 'Contrats, livrables et pièces partagées', canEdit ? {
    label: '+ Ajouter un document', onClick: () => documentForm(),
  } : null);

  const [rows, clients] = await Promise.all([
    api('/documents'),
    canEdit ? api('/clients') : Promise.resolve([]),
  ]);
  state.cache.clients = clients;

  view.innerHTML = rows.length ? `
    <div class="grid grid-3">
      ${rows.map((d) => `
        <div class="card">
          <div class="card-head">
            <div><h3 style="font-size:14px">${esc(d.name)}</h3><div class="tag">${esc(d.category)}</div></div>
            <span style="font-size:20px">▣</span>
          </div>
          <div class="tag">${esc(d.client_name || 'Interne')} · ${fmtDate(d.created_at)}</div>
          <div class="row" style="margin-top:14px;gap:6px">
            ${d.file_url ? `<a class="btn btn-sm" href="/api/documents/${d.id}/file" target="_blank" rel="noopener">Ouvrir</a>` : ''}
            ${canEdit ? `<button class="btn btn-sm btn-danger" data-del="${d.id}">Suppr.</button>` : ''}
          </div>
        </div>`).join('')}
    </div>` : '<div class="card empty">Aucun document.</div>';

  $$('[data-del]').forEach((b) => b.addEventListener('click', async () => {
    if (!confirm('Supprimer ce document ?')) return;
    try { await api('/documents/' + b.dataset.del, { method: 'DELETE' }); toast('Document supprimé', 'success'); render(); }
    catch (e) { toast(e.message, 'error'); }
  }));
};

function documentForm() {
  const clients = state.cache.clients || [];
  openModal('Ajouter un document', `
    <form class="form-grid">
      <div class="field"><label>Nom *</label><input name="name" required placeholder="Contrat 2026.pdf" /></div>
      <div class="form-row">
        <div class="field"><label>Catégorie</label>
          <select name="category"><option value="general">Général</option><option value="contract">Contrat</option>
          <option value="spec">Spécification</option><option value="report">Rapport</option><option value="template">Modèle</option></select>
        </div>
        <div class="field"><label>Client</label>
          <select name="client_id"><option value="">— Interne —</option>
            ${clients.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="field"><label>Fichier (10 Mo max)</label><input name="file" type="file" /></div>
      <div class="field"><label>…ou lien externe (URL)</label><input name="file_url" placeholder="https://…" /></div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Ajouter</button></div>
    </form>`, async (data, form) => {
    const fileInput = form.querySelector('[name=file]');
    const file = fileInput && fileInput.files && fileInput.files[0];
    if (file) {
      // Téléversement réel : multipart, pas de Content-Type manuel (le
      // navigateur doit poser la frontière lui-même).
      const fd = new FormData();
      fd.append('file', file);
      fd.append('name', data.name || file.name);
      fd.append('category', data.category || 'general');
      if (data.client_id) fd.append('client_id', data.client_id);
      const res = await fetch('/api/documents/upload', { method: 'POST', body: fd, credentials: 'same-origin' });
      const payload = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(payload.error || 'Échec du téléversement');
    } else {
      if (!data.file_url) throw new Error('Choisissez un fichier ou renseignez un lien');
      await api('/documents', { method: 'POST', body: data });
    }
    toast('Document ajouté', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Collaborateurs
   ============================================================ */
PAGES.team = async (view) => {
  setHeader('Collaborateurs', 'Équipe et accès', {
    label: '+ Inviter un collaborateur', onClick: () => userForm(),
  });

  const [rows, clients] = await Promise.all([api('/users'), api('/clients')]);
  state.cache.clients = clients;

  view.innerHTML = `
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nom</th><th>Rôle</th><th>Poste</th><th>Taux horaire</th><th>Statut</th><th>Dernière connexion</th><th></th></tr></thead>
        <tbody>
          ${rows.map((u) => `
            <tr>
              <td><div class="row"><div class="avatar" style="width:28px;height:28px;font-size:11px">${initials(u.full_name)}</div>
                <div><strong>${esc(u.full_name)}</strong><div class="tag">${esc(u.email)}</div></div></div></td>
              <td>${u.role === 'owner' ? '<span class="badge badge-amber">Responsable</span>' : u.role === 'staff' ? '<span class="badge badge-blue">Collaborateur</span>' : '<span class="badge badge-purple">Client</span>'}</td>
              <td>${esc(u.job_title || '—')}</td>
              <td>${u.hourly_rate ? fmtMoney(u.hourly_rate) + '/h' : '—'}</td>
              <td>${badge(u.status === 'active' ? 'active' : 'inactive')}</td>
              <td class="muted small">${u.last_login_at ? fmtDate(u.last_login_at) : 'Jamais'}</td>
              <td><div class="td-actions"><button class="btn btn-sm" data-edit="${u.id}">Modifier</button></div></td>
            </tr>`).join('')}
        </tbody>
      </table>
    </div>`;

  $$('[data-edit]').forEach((b) => b.addEventListener('click', () => {
    const u = rows.find((x) => String(x.id) === b.dataset.edit);
    if (u) userForm(u);
  }));
};

function userForm(u = {}) {
  const clients = state.cache.clients || [];
  openModal(u.id ? 'Modifier le collaborateur' : 'Inviter un collaborateur', `
    <form class="form-grid">
      <div class="field"><label>Nom complet *</label><input name="full_name" required value="${esc(u.full_name || '')}" /></div>
      <div class="field"><label>E-mail *</label><input name="email" type="email" required value="${esc(u.email || '')}" ${u.id ? 'disabled' : ''} /></div>
      <div class="form-row">
        <div class="field"><label>Rôle</label>
          <select name="role">
            <option value="staff" ${u.role === 'staff' ? 'selected' : ''}>Collaborateur</option>
            <option value="owner" ${u.role === 'owner' ? 'selected' : ''}>Responsable</option>
            <option value="client" ${u.role === 'client' ? 'selected' : ''}>Client</option>
          </select>
        </div>
        <div class="field"><label>Poste</label><input name="job_title" value="${esc(u.job_title || '')}" /></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Taux horaire (€)</label><input name="hourly_rate" type="number" step="0.01" value="${u.hourly_rate || 0}" /></div>
        <div class="field"><label>Statut</label>
          <select name="status"><option value="active" ${u.status === 'active' ? 'selected' : ''}>Actif</option>
          <option value="disabled" ${u.status === 'disabled' ? 'selected' : ''}>Désactivé</option></select>
        </div>
      </div>
      <div class="field"><label>Compte client lié</label>
        <select name="client_id"><option value="">— Aucun —</option>
          ${clients.map((c) => `<option value="${c.id}" ${u.client_id === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
        </select>
      </div>
      <div class="field"><label>${u.id ? 'Nouveau mot de passe (optionnel)' : 'Mot de passe'}</label>
        <input name="password" type="text" placeholder="${u.id ? 'Laisser vide pour conserver' : 'Leopardo2026!'}" />
      </div>
      <div class="form-actions"><button type="button" class="btn" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>`, async (data) => {
    if (u.id) await api('/users/' + u.id, { method: 'PUT', body: data });
    else {
      const r = await api('/users', { method: 'POST', body: data });
      toast(`Compte créé — mot de passe : ${r.temporary_password}`, 'success');
    }
    if (u.id) toast('Collaborateur mis à jour', 'success');
    render();
  });
}

/* ============================================================
   PAGE : Paramètres
   ============================================================ */
PAGES.settings = async (view) => {
  setHeader('Paramètres', 'Informations de l\'entreprise');
  const t = await api('/settings');
  view.innerHTML = `
    <div class="card" style="max-width:720px;margin-bottom:16px">
      <form id="settings-form" class="form-grid">
        <div class="form-row">
          <div class="field"><label>Nom commercial</label><input name="name" value="${esc(t.name)}" /></div>
          <div class="field"><label>Raison sociale</label><input name="legal_name" value="${esc(t.legal_name || '')}" /></div>
        </div>
        <div class="form-row">
          <div class="field"><label>N° TVA</label><input name="vat_number" value="${esc(t.vat_number || '')}" /></div>
          <div class="field"><label>Devise</label>
            <select name="currency">${['EUR', 'USD', 'GBP', 'CHF', 'MAD', 'XOF'].map((c) => `<option ${t.currency === c ? 'selected' : ''}>${c}</option>`).join('')}</select>
          </div>
        </div>
        <div class="form-row">
          <div class="field"><label>E-mail</label><input name="email" value="${esc(t.email || '')}" /></div>
          <div class="field"><label>Téléphone</label><input name="phone" value="${esc(t.phone || '')}" /></div>
        </div>
        <div class="field"><label>Adresse</label><input name="address" value="${esc(t.address || '')}" /></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
      </form>
    </div>

    <div class="card" style="max-width:720px">
      <div class="card-head"><h2>Mon compte</h2><span class="tag">${esc(state.user.email)}</span></div>
      <form id="password-form" class="form-grid">
        <div class="form-row">
          <div class="field"><label>Mot de passe actuel</label><input name="current" type="password" autocomplete="current-password" required /></div>
          <div class="field"><label>Nouveau mot de passe</label><input name="next" type="password" autocomplete="new-password" minlength="8" required /></div>
        </div>
        <p class="muted small">8 caractères minimum. Vous resterez connecté après le changement.</p>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Changer le mot de passe</button></div>
      </form>
    </div>`;

  $('#settings-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await api('/settings', { method: 'PUT', body: Object.fromEntries(new FormData(e.target).entries()) });
      toast('Paramètres enregistrés', 'success');
      const me = await api('/auth/me');
      state.user = me.user;
      $('#tenant-name').textContent = me.user.tenant_name;
    } catch (err) { toast(err.message, 'error'); }
  });

  $('#password-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target).entries());
    try {
      await api('/auth/password', { method: 'POST', body: data });
      e.target.reset();
      toast('Mot de passe modifié', 'success');
    } catch (err) { toast(err.message, 'error'); }
  });
};

/* ============================================================
   PAGE : Notifications (boîte d'envoi)
   ============================================================ */
PAGES.notifications = async (view) => {
  setHeader('Notifications', 'Ce qui a été envoyé aux clients');
  const data = await api('/notifications');
  const modeLabel = data.mode === 'smtp'
    ? 'Envoi réel par SMTP'
    : 'Aucun serveur de messagerie configuré — les messages sont conservés ici';
  const statusLabel = { sent: 'Envoyé', queued: 'En attente', failed: 'Échec' };

  view.innerHTML = `
    <div class="card" style="margin-bottom:16px">
      <div class="kpi-label">Mode d'envoi</div>
      <div class="row" style="gap:10px;align-items:center;margin-top:6px">
        <span class="badge ${data.mode === 'smtp' ? 'badge-green' : 'badge-gray'}">${data.mode === 'smtp' ? 'SMTP' : 'Boîte d’envoi'}</span>
        <span class="muted">${esc(modeLabel)}</span>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Destinataire</th><th>Sujet</th><th>Statut</th></tr></thead>
        <tbody>
          ${data.messages.length ? data.messages.map((m) => `
            <tr>
              <td class="muted small">${fmtDate(m.created_at)}</td>
              <td>${esc(m.recipient)}</td>
              <td>${esc(m.subject)}</td>
              <td>${badge(m.status === 'sent' ? 'paid' : m.status === 'failed' ? 'overdue' : 'draft')}
                <span class="muted small">${esc(statusLabel[m.status] || m.status)}</span></td>
            </tr>`).join('') : '<tr><td colspan="4" class="empty">Aucune notification pour le moment.</td></tr>'}
        </tbody>
      </table>
    </div>`;
};

/* ============================================================
   PAGE : Journal
   ============================================================ */
PAGES.activity = async (view) => {
  setHeader('Journal d\'activité', 'Traçabilité des actions');
  const rows = await api('/activity');
  view.innerHTML = `
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>Détail</th></tr></thead>
        <tbody>
          ${rows.length ? rows.map((a) => `
            <tr>
              <td class="muted small">${fmtDate(a.created_at)}</td>
              <td>${esc(a.user_name || 'Système')}</td>
              <td><span class="badge badge-gray">${esc(a.action)}</span></td>
              <td>${esc(a.entity || '—')}</td>
              <td class="muted">${esc(a.detail || '')}</td>
            </tr>`).join('') : '<tr><td colspan="5" class="empty">Aucune activité.</td></tr>'}
        </tbody>
      </table>
    </div>`;
};

/* ============================================================
   Session
   ============================================================ */
function showLogin() {
  $('#app').hidden = true;
  $('#login-screen').hidden = false;
  state.user = null;
}

function showApp(user) {
  state.user = user;
  $('#login-screen').hidden = true;
  $('#app').hidden = false;
  $('#tenant-name').textContent = user.tenant_name || '';
  $('#user-name').textContent = user.full_name;
  $('#user-role').textContent = user.role === 'owner' ? 'Responsable' : user.role === 'staff' ? 'Collaborateur' : 'Client';
  $('#user-avatar').textContent = initials(user.full_name);
  $('#today-label').textContent = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
  state.route = 'dashboard';
  renderNav();
  render();
}

async function boot() {
  try {
    const me = await api('/auth/me');
    showApp(me.user);
  } catch (e) {
    showLogin();
  }
}

$('#login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const err = $('#login-error');
  err.hidden = true;
  try {
    const r = await api('/auth/login', {
      method: 'POST',
      body: { email: $('#login-email').value, password: $('#login-password').value },
    });
    showApp(r.user);
  } catch (ex) {
    err.textContent = ex.message;
    err.hidden = false;
  }
});

$$('.demo-chip').forEach((b) => b.addEventListener('click', () => {
  $('#login-email').value = b.dataset.email;
  $('#login-password').value = 'Leopardo2026!';
}));

$('#logout-btn').addEventListener('click', async () => {
  await api('/auth/logout', { method: 'POST' }).catch(() => {});
  showLogin();
});

boot();
