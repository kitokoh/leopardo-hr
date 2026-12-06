'use strict';
/* Leopardo Boutique — SPA sans étape de build.
 * Trois surfaces : vitrine publique (/boutique), espace client (/compte),
 * back-office (/admin). Routage par hash. */

const $app = document.getElementById('app');
const $toast = document.getElementById('toast');

const state = {
  user: null,
  shop: null,
  cart: JSON.parse(localStorage.getItem('lb_cart') || '[]'),
};

/* ---------------- utilitaires ---------------- */

function esc(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  ));
}

function money(n) {
  const cur = (state.shop && state.shop.currency) || 'EUR';
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: cur }).format(Number(n) || 0);
}

function toast(msg, isError) {
  $toast.textContent = msg;
  $toast.className = 'toast' + (isError ? ' error' : '');
  $toast.hidden = false;
  clearTimeout(toast._t);
  toast._t = setTimeout(() => { $toast.hidden = true; }, 3200);
}

async function api(method, url, body) {
  const res = await fetch('/api' + url, {
    method,
    headers: body ? { 'Content-Type': 'application/json' } : {},
    body: body ? JSON.stringify(body) : undefined,
    credentials: 'same-origin',
  });
  const text = await res.text();
  let data = null;
  try { data = text ? JSON.parse(text) : null; } catch { data = text; }
  if (!res.ok) {
    const err = new Error((data && data.error) || `Erreur ${res.status}`);
    err.status = res.status;
    throw err;
  }
  return data;
}

function saveCart() {
  localStorage.setItem('lb_cart', JSON.stringify(state.cart));
  renderCartBadge();
}

function cartCount() {
  return state.cart.reduce((s, l) => s + l.quantity, 0);
}

function renderCartBadge() {
  const el = document.getElementById('cart-badge');
  if (el) el.textContent = cartCount() ? `Panier (${cartCount()})` : 'Panier';
}

function badge(status) {
  const labels = {
    pending: 'En attente', paid: 'Payée', preparing: 'En préparation', ready: 'Prête',
    shipped: 'Expédiée', completed: 'Terminée', cancelled: 'Annulée',
    open: 'Ouvert', closed: 'Fermé', draft: 'Brouillon', published: 'Publié',
  };
  return `<span class="badge ${esc(status)}">${esc(labels[status] || status)}</span>`;
}

function go(path) {
  location.hash = path;
}

/* ---------------- démarrage ---------------- */

async function boot() {
  try {
    const data = await api('GET', '/public/shop');
    state.shop = data.shop;
    state.catalog = data;
  } catch (e) {
    $app.innerHTML = `<div class="auth-wrap"><div class="card auth-card"><h1>Boutique indisponible</h1>
      <p class="muted">${esc(e.message)}</p><p class="small muted">Lancez <code>npm run seed</code> puis rechargez.</p></div></div>`;
    return;
  }
  try {
    const me = await api('GET', '/auth/me');
    state.user = me.user;
  } catch { state.user = null; }
  window.addEventListener('hashchange', route);
  route();
}

function route() {
  const hash = location.hash.replace(/^#/, '') || '/boutique';
  const [path] = hash.split('?');
  if (path.startsWith('/admin')) return renderAdmin(path);
  if (path.startsWith('/compte')) return renderAccount(path);
  if (path === '/connexion') return renderLogin();
  return renderStore(path);
}

/* ================================================================
 * VITRINE PUBLIQUE
 * ================================================================ */

function storeHeader() {
  const u = state.user;
  return `<header class="store-head">
    <div>
      <div class="brand">${esc(state.shop.name)}<span>.</span></div>
      <div class="small muted">${esc(state.shop.address || '')}</div>
    </div>
    <nav class="row">
      <a href="#/boutique">Catalogue</a>
      <a href="#/suivi">Suivre ma commande</a>
      <a href="#/panier" id="cart-badge">Panier</a>
      ${u && u.role === 'customer' ? '<a href="#/compte">Mon compte</a>' : ''}
      ${u && (u.role === 'owner' || u.role === 'staff') ? '<a href="#/admin">Back-office</a>' : ''}
      ${u ? '<a href="#" id="logout">Déconnexion</a>' : '<a href="#/connexion">Connexion</a>'}
    </nav>
  </header>`;
}

function bindStoreHeader() {
  renderCartBadge();
  const out = document.getElementById('logout');
  if (out) out.onclick = async (e) => {
    e.preventDefault();
    await api('POST', '/auth/logout');
    state.user = null;
    toast('Déconnecté');
    go('/boutique');
    route();
  };
}

function renderStore(path) {
  if (path === '/panier') return renderCart();
  if (path === '/suivi') return renderTrack();
  if (path.startsWith('/produit/')) return renderProduct(path.split('/')[2]);
  return renderCatalog();
}

function renderCatalog() {
  const { categories, products } = state.catalog;
  const byCat = {};
  for (const p of products) (byCat[p.category_id] = byCat[p.category_id] || []).push(p);
  const catName = (id) => (categories.find((c) => c.id === id) || {}).name || 'Autres';

  $app.innerHTML = `<div class="store">
    ${storeHeader()}
    <section class="store-hero">
      <h1>${esc(state.shop.name)}</h1>
      <p class="muted">Objets faits main, en petites séries. Livraison offerte dès ${money(state.shop.free_shipping_threshold)}.</p>
    </section>
    ${products.length === 0 ? '<div class="empty">Aucun produit publié pour le moment.</div>' : ''}
    ${categories.map((c) => {
      const list = byCat[c.id] || [];
      if (!list.length) return '';
      return `<h2 style="margin-top:1.5rem">${esc(c.name)}</h2>
        <div class="product-grid">${list.map(productCard).join('')}</div>`;
    }).join('')}
  </div>`;
  bindStoreHeader();
}

function productCard(p) {
  return `<article class="product">
    <div class="thumb">◈</div>
    <h3>${esc(p.name)}</h3>
    <div class="small muted">${esc(p.description || '')}</div>
    <div class="spread">
      <span class="price">${money(p.price_ttc)}</span>
      <span class="small ${p.stock > 0 ? 'muted' : ''}" style="${p.stock > 0 ? '' : 'color:var(--danger)'}">
        ${p.stock > 0 ? `${p.stock} en stock` : 'Épuisé'}
      </span>
    </div>
    <div class="row">
      <a class="btn sm" href="#/produit/${p.id}">Voir</a>
      <button class="sm primary" data-add="${p.id}" ${p.stock > 0 ? '' : 'disabled'}>Ajouter</button>
    </div>
  </article>`;
}

function bindAddButtons() {
  document.querySelectorAll('[data-add]').forEach((b) => {
    b.onclick = () => {
      const id = Number(b.dataset.add);
      const p = state.catalog.products.find((x) => x.id === id);
      if (!p) return;
      const line = state.cart.find((l) => l.product_id === id);
      if (line) line.quantity += 1; else state.cart.push({ product_id: id, name: p.name, price: p.price_ttc, quantity: 1 });
      saveCart();
      toast(`${p.name} ajouté au panier`);
    };
  });
}

function renderProduct(id) {
  const p = state.catalog.products.find((x) => x.id === Number(id));
  if (!p) { go('/boutique'); return; }
  $app.innerHTML = `<div class="store">
    ${storeHeader()}
    <div class="card pad-lg" style="margin-top:1.5rem">
      <a href="#/boutique" class="small">← Retour au catalogue</a>
      <h1 style="margin-top:.75rem">${esc(p.name)}</h1>
      <p class="muted">${esc(p.description || '')}</p>
      <div class="row" style="margin:1rem 0">
        <span class="price" style="font-size:1.5rem;font-weight:700">${money(p.price_ttc)}</span>
        <span class="small muted">TVA ${p.vat_rate} % incluse</span>
      </div>
      <p class="small ${p.stock > 0 ? 'muted' : ''}" style="${p.stock > 0 ? '' : 'color:var(--danger)'}">
        ${p.stock > 0 ? `${p.stock} exemplaires disponibles` : 'Produit épuisé'}
      </p>
      <button class="primary" data-add="${p.id}" ${p.stock > 0 ? '' : 'disabled'}>Ajouter au panier</button>
    </div>
  </div>`;
  bindStoreHeader();
  bindAddButtons();
}

function renderCart() {
  const lines = state.cart;
  const subtotal = lines.reduce((s, l) => s + l.price * l.quantity, 0);
  $app.innerHTML = `<div class="store">
    ${storeHeader()}
    <h1 style="margin-top:1.5rem">Panier</h1>
    ${lines.length === 0 ? '<div class="empty">Votre panier est vide. <a href="#/boutique">Voir le catalogue</a></div>' : `
    <div class="grid cols-2" style="margin-top:1rem">
      <div class="card">
        ${lines.map((l, i) => `<div class="cart-line">
          <div><strong>${esc(l.name)}</strong><div class="small muted">${money(l.price)} × ${l.quantity}</div></div>
          <div class="row">
            <button class="sm" data-dec="${i}">−</button>
            <span>${l.quantity}</span>
            <button class="sm" data-inc="${i}">+</button>
            <button class="sm danger" data-del="${i}">✕</button>
          </div>
        </div>`).join('')}
        <div class="cart-total"><span>Sous-total</span><span>${money(subtotal)}</span></div>
      </div>
      <form class="card" id="checkout">
        <h2>Commander</h2>
        <div class="field"><label>Nom complet</label><input name="name" required value="${esc(state.user ? state.user.full_name : '')}"></div>
        <div class="field"><label>E-mail</label><input name="email" type="email" required value="${esc(state.user ? state.user.email : '')}"></div>
        <div class="field"><label>Téléphone</label><input name="phone"></div>
        <div class="field"><label>Mode de retrait</label>
          <select name="fulfillment"><option value="pickup">Retrait en boutique</option><option value="delivery">Livraison</option></select>
        </div>
        <div class="field"><label>Adresse (si livraison)</label><input name="address"></div>
        <div class="field"><label>Code promo</label><input name="promo_code" placeholder="ex. BIENVENUE10"></div>
        <div class="field"><label>Note</label><textarea name="note" rows="2"></textarea></div>
        <button class="primary" type="submit">Valider la commande</button>
      </form>
    </div>`}
  </div>`;
  bindStoreHeader();
  document.querySelectorAll('[data-inc]').forEach((b) => b.onclick = () => { state.cart[+b.dataset.inc].quantity++; saveCart(); renderCart(); });
  document.querySelectorAll('[data-dec]').forEach((b) => b.onclick = () => {
    const i = +b.dataset.dec;
    state.cart[i].quantity--;
    if (state.cart[i].quantity <= 0) state.cart.splice(i, 1);
    saveCart(); renderCart();
  });
  document.querySelectorAll('[data-del]').forEach((b) => b.onclick = () => { state.cart.splice(+b.dataset.del, 1); saveCart(); renderCart(); });

  const form = document.getElementById('checkout');
  if (form) form.onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(form);
    try {
      const { order } = await api('POST', '/public/orders', {
        customer: {
          name: f.get('name'), email: f.get('email'), phone: f.get('phone'), address: f.get('address'),
        },
        fulfillment: f.get('fulfillment'),
        promo_code: f.get('promo_code') || null,
        note: f.get('note') || null,
        items: state.cart.map((l) => ({ product_id: l.product_id, quantity: l.quantity })),
      });
      state.cart = [];
      saveCart();
      $app.innerHTML = `<div class="store">${storeHeader()}
        <div class="card pad-lg" style="margin-top:2rem;text-align:center">
          <h1>Merci !</h1>
          <p>Votre commande <strong>${esc(order.number)}</strong> est enregistrée.</p>
          <p class="muted">Total : ${money(order.total)}</p>
          <p class="small muted">Conservez ce numéro : il permet de suivre la commande avec votre e-mail.</p>
          <a class="btn primary" href="#/suivi">Suivre ma commande</a>
        </div></div>`;
      bindStoreHeader();
    } catch (err) { toast(err.message, true); }
  };
}

function renderTrack() {
  $app.innerHTML = `<div class="store">
    ${storeHeader()}
    <div class="card pad-lg" style="margin-top:1.5rem;max-width:520px">
      <h1>Suivre ma commande</h1>
      <form id="track">
        <div class="field"><label>Numéro de commande</label><input name="number" placeholder="CMD-2026-0001" required></div>
        <div class="field"><label>E-mail utilisé</label><input name="email" type="email" required></div>
        <button class="primary" type="submit">Rechercher</button>
      </form>
      <div id="track-result" style="margin-top:1rem"></div>
    </div>
  </div>`;
  bindStoreHeader();
  document.getElementById('track').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const box = document.getElementById('track-result');
    try {
      const { order, items } = await api('GET', `/public/orders/track?number=${encodeURIComponent(f.get('number'))}&email=${encodeURIComponent(f.get('email'))}`);
      box.innerHTML = `<div class="card">
        <div class="spread"><strong>${esc(order.number)}</strong>${badge(order.status)}</div>
        <p class="small muted">${esc(order.customer_name)} · ${money(order.total)}</p>
        <table><tbody>${items.map((i) => `<tr><td>${esc(i.name)} × ${i.quantity}</td><td class="right">${money(i.line_total)}</td></tr>`).join('')}</tbody></table>
      </div>`;
    } catch (err) { box.innerHTML = `<p class="small" style="color:var(--danger)">${esc(err.message)}</p>`; }
  };
}

/* ================================================================
 * CONNEXION
 * ================================================================ */

function renderLogin() {
  $app.innerHTML = `<div class="auth-wrap"><div class="card auth-card">
    <div class="brand" style="margin-bottom:1rem">${esc(state.shop.name)}<span>.</span></div>
    <div class="tabs">
      <button class="active" data-tab="login">Connexion</button>
      <button data-tab="register">Créer un compte</button>
    </div>
    <form id="auth-form">
      <div class="field" id="name-field" hidden><label>Nom complet</label><input name="name"></div>
      <div class="field"><label>E-mail</label><input name="email" type="email" required></div>
      <div class="field"><label>Mot de passe</label><input name="password" type="password" required></div>
      <button class="primary" type="submit" style="width:100%">Continuer</button>
    </form>
    <p class="small muted" style="margin-top:1rem">Démo : responsable@atelier-nord.fr · lea.martin@atelier-nord.fr · client@verdier.fr — mot de passe <code>Leopardo2026!</code></p>
    <p class="small"><a href="#/boutique">← Retour à la boutique</a></p>
  </div></div>`;

  let mode = 'login';
  document.querySelectorAll('[data-tab]').forEach((b) => b.onclick = () => {
    mode = b.dataset.tab;
    document.querySelectorAll('[data-tab]').forEach((x) => x.classList.toggle('active', x === b));
    document.getElementById('name-field').hidden = mode !== 'register';
  });

  document.getElementById('auth-form').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    try {
      const body = { email: f.get('email'), password: f.get('password') };
      if (mode === 'register') body.name = f.get('name');
      const { user } = await api('POST', mode === 'register' ? '/auth/register' : '/auth/login', body);
      state.user = user;
      toast(`Bienvenue ${user.full_name}`);
      go(user.role === 'customer' ? '/compte' : '/admin');
      route();
    } catch (err) { toast(err.message, true); }
  };
}

/* ================================================================
 * ESPACE CLIENT
 * ================================================================ */

async function renderAccount(path) {
  if (!state.user || state.user.role !== 'customer') { go('/connexion'); return; }
  const [orders, points, tickets] = await Promise.all([
    api('GET', '/me/orders'), api('GET', '/me/points'), api('GET', '/me/tickets'),
  ]);
  $app.innerHTML = `<div class="store">
    ${storeHeader()}
    <h1 style="margin-top:1.5rem">Bonjour ${esc(state.user.full_name)}</h1>
    <div class="grid cols-3" style="margin:1rem 0">
      <div class="card kpi"><span class="value">${orders.orders.length}</span><span class="label">Commandes</span></div>
      <div class="card kpi"><span class="value">${points.points}</span><span class="label">Points de fidélité</span></div>
      <div class="card kpi"><span class="value">${tickets.tickets.filter((t) => t.status !== 'closed').length}</span><span class="label">Tickets ouverts</span></div>
    </div>
    <div class="grid cols-2">
      <div class="card">
        <h2>Mes commandes</h2>
        ${orders.orders.length === 0 ? '<p class="muted small">Aucune commande.</p>' : `<div class="table-wrap"><table>
          <thead><tr><th>Numéro</th><th>Date</th><th>Total</th><th>Statut</th></tr></thead>
          <tbody>${orders.orders.map((o) => `<tr><td>${esc(o.number)}</td><td class="small muted">${esc(o.created_at)}</td><td>${money(o.total)}</td><td>${badge(o.status)}</td></tr>`).join('')}</tbody>
        </table></div>`}
      </div>
      <div class="card">
        <h2>Support</h2>
        <form id="new-ticket" class="stack" style="margin-bottom:1rem">
          <div class="field"><label>Sujet</label><input name="subject" required></div>
          <div class="field"><label>Message</label><textarea name="body" required></textarea></div>
          <button class="primary" type="submit">Ouvrir un ticket</button>
        </form>
        ${tickets.tickets.map((t) => `<div class="cart-line"><span>${esc(t.subject)}</span>${badge(t.status)}</div>`).join('') || '<p class="muted small">Aucun ticket.</p>'}
      </div>
    </div>
  </div>`;
  bindStoreHeader();
  document.getElementById('new-ticket').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    try {
      await api('POST', '/me/tickets', { subject: f.get('subject'), body: f.get('body') });
      toast('Ticket créé');
      renderAccount(path);
    } catch (err) { toast(err.message, true); }
  };
}

/* ================================================================
 * BACK-OFFICE
 * ================================================================ */

const ADMIN_NAV = [
  ['/admin', 'Tableau de bord'],
  ['/admin/orders', 'Commandes'],
  ['/admin/products', 'Catalogue'],
  ['/admin/customers', 'Clients'],
  ['/admin/promotions', 'Promotions'],
  ['/admin/stock', 'Stock'],
  ['/admin/tickets', 'Support'],
  ['/admin/team', 'Équipe'],
  ['/admin/settings', 'Réglages'],
  ['/admin/activity', 'Journal'],
];

function adminShell(active, content) {
  const u = state.user;
  return `<div class="shell">
    <aside class="sidebar">
      <div class="brand">${esc(state.shop.name)}<span>.</span></div>
      <div class="small muted">${esc(u.full_name)} · ${u.role === 'owner' ? 'Responsable' : 'Collaborateur'}</div>
      <nav class="nav">${ADMIN_NAV.map(([href, label]) =>
        `<a href="#${href}" class="${href === active ? 'active' : ''}">${label}</a>`).join('')}</nav>
      <div class="stack" style="margin-top:auto">
        <a href="#/boutique" class="small">Voir la boutique</a>
        <a href="#" id="logout" class="small">Déconnexion</a>
      </div>
    </aside>
    <main class="main">${content}</main>
  </div>`;
}

function bindAdminShell() {
  const out = document.getElementById('logout');
  if (out) out.onclick = async (e) => {
    e.preventDefault();
    await api('POST', '/auth/logout');
    state.user = null;
    go('/boutique'); route();
  };
}

async function renderAdmin(path) {
  if (!state.user || (state.user.role !== 'owner' && state.user.role !== 'staff')) { go('/connexion'); return; }
  try {
    if (path === '/admin/orders') return await adminOrders();
    if (path === '/admin/products') return await adminProducts();
    if (path === '/admin/customers') return await adminCustomers();
    if (path === '/admin/promotions') return await adminPromotions();
    if (path === '/admin/stock') return await adminStock();
    if (path === '/admin/tickets') return await adminTickets();
    if (path === '/admin/team') return await adminTeam();
    if (path === '/admin/settings') return await adminSettings();
    if (path === '/admin/activity') return await adminActivity();
    return await adminDashboard();
  } catch (e) {
    if (e.status === 401 || e.status === 403) { go('/connexion'); return; }
    $app.innerHTML = adminShell(path, `<div class="card"><h1>Erreur</h1><p class="muted">${esc(e.message)}</p></div>`);
    bindAdminShell();
  }
}

async function adminDashboard() {
  const d = await api('GET', '/dashboard');
  const maxStatus = Math.max(1, ...d.by_status.map((s) => s.n));
  $app.innerHTML = adminShell('/admin', `
    <div class="topbar"><h1>Tableau de bord</h1><span class="small muted">${new Date().toLocaleDateString('fr-FR')}</span></div>
    <div class="grid cols-4">
      <div class="card kpi"><span class="value">${money(d.revenue)}</span><span class="label">Chiffre d'affaires</span></div>
      <div class="card kpi"><span class="value">${d.open_orders}</span><span class="label">Commandes en cours</span></div>
      <div class="card kpi"><span class="value">${d.customers}</span><span class="label">Clients</span></div>
      <div class="card kpi"><span class="value" style="${d.low_stock ? 'color:var(--danger)' : ''}">${d.low_stock}</span><span class="label">Alertes stock</span></div>
    </div>
    <div class="grid cols-2" style="margin-top:1rem">
      <div class="card">
        <h2>Commandes récentes</h2>
        <div class="table-wrap"><table><thead><tr><th>Numéro</th><th>Client</th><th>Total</th><th>Statut</th></tr></thead>
        <tbody>${d.recent_orders.map((o) => `<tr><td>${esc(o.number)}</td><td>${esc(o.customer_name)}</td><td>${money(o.total)}</td><td>${badge(o.status)}</td></tr>`).join('')}</tbody></table></div>
      </div>
      <div class="card">
        <h2>Répartition des commandes</h2>
        ${d.by_status.map((s) => `<div style="margin-bottom:.6rem">
          <div class="spread small"><span>${badge(s.status)}</span><span>${s.n}</span></div>
          <div class="bar"><span style="width:${(s.n / maxStatus) * 100}%"></span></div>
        </div>`).join('')}
        <h2 style="margin-top:1.25rem">Meilleures ventes</h2>
        ${d.top_products.map((p) => `<div class="cart-line"><span>${esc(p.name)}</span><span class="small muted">${p.qty} × · ${money(p.revenue)}</span></div>`).join('') || '<p class="muted small">Aucune vente.</p>'}
      </div>
    </div>`);
  bindAdminShell();
}

async function adminOrders() {
  const { orders } = await api('GET', '/orders');
  const cols = ['pending', 'paid', 'preparing', 'ready', 'shipped', 'completed'];
  $app.innerHTML = adminShell('/admin/orders', `
    <div class="topbar"><h1>Commandes</h1><span class="small muted">${orders.length} commande(s)</span></div>
    <div class="kanban">
      ${cols.map((c) => `<div class="col"><h3>${badge(c)}</h3>
        ${orders.filter((o) => o.status === c).map((o) => `<div class="item">
          <div class="spread"><strong>${esc(o.number)}</strong><span>${money(o.total)}</span></div>
          <div class="small muted">${esc(o.customer_name)} · ${o.fulfillment === 'delivery' ? 'Livraison' : 'Retrait'}</div>
          <div class="row" style="margin-top:.35rem">${nextButtons(o)}</div>
        </div>`).join('') || '<p class="small muted">—</p>'}
      </div>`).join('')}
    </div>
    <div class="card" style="margin-top:1rem">
      <h2>Toutes les commandes</h2>
      <div class="table-wrap"><table><thead><tr><th>Numéro</th><th>Client</th><th>Mode</th><th>Total</th><th>Statut</th><th></th></tr></thead>
      <tbody>${orders.map((o) => `<tr><td>${esc(o.number)}</td><td>${esc(o.customer_name)}<div class="small muted">${esc(o.customer_email)}</div></td>
        <td class="small">${o.fulfillment === 'delivery' ? 'Livraison' : 'Retrait'}</td><td>${money(o.total)}</td><td>${badge(o.status)}</td>
        <td class="right">${nextButtons(o)}</td></tr>`).join('')}</tbody></table></div>
    </div>`);
  bindAdminShell();
  document.querySelectorAll('[data-status]').forEach((b) => b.onclick = async () => {
    try {
      await api('PUT', `/orders/${b.dataset.order}/status`, { status: b.dataset.status });
      toast('Statut mis à jour');
      adminOrders();
    } catch (e) { toast(e.message, true); }
  });
}

function nextButtons(o) {
  const flow = {
    pending: ['paid', 'cancelled'], paid: ['preparing', 'cancelled'],
    preparing: ['ready', 'shipped', 'cancelled'], ready: ['completed', 'cancelled'],
    shipped: ['completed'], completed: [], cancelled: [],
  };
  const labels = { paid: 'Marquer payée', preparing: 'Préparer', ready: 'Prête', shipped: 'Expédier', completed: 'Terminer', cancelled: 'Annuler' };
  return (flow[o.status] || []).map((s) =>
    `<button class="sm ${s === 'cancelled' ? 'danger' : ''}" data-order="${o.id}" data-status="${s}">${labels[s]}</button>`).join('');
}

async function adminProducts() {
  const [{ products }, { categories }] = await Promise.all([api('GET', '/products'), api('GET', '/categories')]);
  const catName = (id) => (categories.find((c) => c.id === id) || {}).name || '—';
  $app.innerHTML = adminShell('/admin/products', `
    <div class="topbar"><h1>Catalogue</h1><button class="primary" id="new-product">Nouveau produit</button></div>
    <div class="card" id="product-form" hidden style="margin-bottom:1rem">
      <h2>Nouveau produit</h2>
      <form id="pf" class="form-grid">
        <div class="field"><label>Nom</label><input name="name" required></div>
        <div class="field"><label>SKU</label><input name="sku" required></div>
        <div class="field"><label>Catégorie</label><select name="category_id"><option value="">—</option>
          ${categories.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
        <div class="field"><label>Prix HT</label><input name="price_ht" type="number" step="0.01" value="0"></div>
        <div class="field"><label>TVA %</label><input name="vat_rate" type="number" step="0.1" value="20"></div>
        <div class="field"><label>Stock</label><input name="stock" type="number" value="0"></div>
        <div class="field"><label>Seuil d'alerte</label><input name="low_stock" type="number" value="5"></div>
        <div class="field"><label>Statut</label><select name="status"><option value="draft">Brouillon</option><option value="published">Publié</option></select></div>
        <div class="field" style="grid-column:1/-1"><label>Description</label><textarea name="description"></textarea></div>
        <div class="field" style="grid-column:1/-1"><button class="primary" type="submit">Créer</button></div>
      </form>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>SKU</th><th>Nom</th><th>Catégorie</th><th>Prix HT</th><th>Stock</th><th>Statut</th><th></th></tr></thead>
      <tbody>${products.map((p) => `<tr>
        <td class="small muted">${esc(p.sku)}</td><td>${esc(p.name)}</td><td class="small">${esc(catName(p.category_id))}</td>
        <td>${money(p.price_ht)}</td>
        <td class="${p.stock <= p.low_stock ? '' : ''}" style="${p.stock <= p.low_stock ? 'color:var(--danger)' : ''}">${p.stock}</td>
        <td>${badge(p.status)}</td>
        <td class="right"><button class="sm" data-toggle="${p.id}" data-status="${p.status === 'published' ? 'draft' : 'published'}">${p.status === 'published' ? 'Dépublier' : 'Publier'}</button>
        ${state.user.role === 'owner' ? `<button class="sm danger" data-del="${p.id}">Suppr.</button>` : ''}</td>
      </tr>`).join('')}</tbody></table></div></div>`);
  bindAdminShell();
  document.getElementById('new-product').onclick = () => {
    const f = document.getElementById('product-form');
    f.hidden = !f.hidden;
  };
  document.getElementById('pf').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const body = Object.fromEntries(f.entries());
    body.category_id = body.category_id ? Number(body.category_id) : null;
    try { await api('POST', '/products', body); toast('Produit créé'); adminProducts(); }
    catch (err) { toast(err.message, true); }
  };
  document.querySelectorAll('[data-toggle]').forEach((b) => b.onclick = async () => {
    try { await api('PUT', `/products/${b.dataset.toggle}`, { status: b.dataset.status }); adminProducts(); }
    catch (e) { toast(e.message, true); }
  });
  document.querySelectorAll('[data-del]').forEach((b) => b.onclick = async () => {
    if (!confirm('Supprimer ce produit ?')) return;
    try { await api('DELETE', `/products/${b.dataset.del}`); toast('Produit supprimé'); adminProducts(); }
    catch (e) { toast(e.message, true); }
  });
}

async function adminCustomers() {
  const { customers } = await api('GET', '/customers');
  $app.innerHTML = adminShell('/admin/customers', `
    <div class="topbar"><h1>Clients</h1><span class="small muted">${customers.length} client(s)</span></div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Commandes</th><th>Dépensé</th><th>Points</th><th>Marketing</th></tr></thead>
      <tbody>${customers.map((c) => `<tr>
        <td>${esc(c.name)}</td><td class="small">${esc(c.email)}</td><td class="small muted">${esc(c.phone || '—')}</td>
        <td>${c.orders_count}</td><td>${money(c.spent)}</td><td>${c.loyalty_points}</td>
        <td>${c.marketing_ok ? '✓' : '—'}</td></tr>`).join('')}</tbody></table></div></div>`);
  bindAdminShell();
}

async function adminPromotions() {
  const { promotions } = await api('GET', '/promotions');
  const isOwner = state.user.role === 'owner';
  $app.innerHTML = adminShell('/admin/promotions', `
    <div class="topbar"><h1>Promotions</h1></div>
    ${isOwner ? `<div class="card" style="margin-bottom:1rem"><h2>Nouveau code</h2>
      <form id="promo" class="form-grid">
        <div class="field"><label>Code</label><input name="code" required placeholder="BIENVENUE10"></div>
        <div class="field"><label>Type</label><select name="kind"><option value="percent">Pourcentage</option><option value="amount">Montant</option></select></div>
        <div class="field"><label>Valeur</label><input name="value" type="number" step="0.01" required></div>
        <div class="field"><label>Panier minimum</label><input name="min_total" type="number" step="0.01" value="0"></div>
        <div class="field"><label>Usages max</label><input name="max_uses" type="number" placeholder="illimité"></div>
        <div class="field"><label>Fin</label><input name="ends_at" type="date"></div>
        <div class="field" style="grid-column:1/-1"><button class="primary" type="submit">Créer</button></div>
      </form></div>` : ''}
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Code</th><th>Type</th><th>Valeur</th><th>Minimum</th><th>Usages</th><th>Actif</th><th></th></tr></thead>
      <tbody>${promotions.map((p) => `<tr>
        <td><strong>${esc(p.code)}</strong></td><td class="small">${p.kind === 'percent' ? '%' : 'Montant'}</td>
        <td>${p.kind === 'percent' ? p.value + ' %' : money(p.value)}</td><td>${money(p.min_total)}</td>
        <td>${p.used_count}${p.max_uses ? ' / ' + p.max_uses : ''}</td><td>${p.active ? '✓' : '—'}</td>
        <td class="right">${isOwner ? `<button class="sm" data-toggle="${p.id}" data-active="${p.active ? 0 : 1}">${p.active ? 'Désactiver' : 'Activer'}</button>` : ''}</td>
      </tr>`).join('')}</tbody></table></div></div>`);
  bindAdminShell();
  const form = document.getElementById('promo');
  if (form) form.onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const body = Object.fromEntries(f.entries());
    body.value = Number(body.value); body.min_total = Number(body.min_total) || 0;
    body.max_uses = body.max_uses ? Number(body.max_uses) : null;
    body.ends_at = body.ends_at || null;
    try { await api('POST', '/promotions', body); toast('Code créé'); adminPromotions(); }
    catch (err) { toast(err.message, true); }
  };
  document.querySelectorAll('[data-toggle]').forEach((b) => b.onclick = async () => {
    try { await api('PUT', `/promotions/${b.dataset.toggle}`, { active: b.dataset.active === '1' }); adminPromotions(); }
    catch (e) { toast(e.message, true); }
  });
}

async function adminStock() {
  const [{ products }, { moves }] = await Promise.all([api('GET', '/stock/alerts'), api('GET', '/stock/moves')]);
  const all = await api('GET', '/products');
  $app.innerHTML = adminShell('/admin/stock', `
    <div class="topbar"><h1>Stock</h1></div>
    <div class="grid cols-2">
      <div class="card">
        <h2>Alertes de rupture</h2>
        ${products.length === 0 ? '<p class="muted small">Aucun produit sous le seuil.</p>' : `<div class="table-wrap"><table>
          <thead><tr><th>Produit</th><th>Stock</th><th>Seuil</th></tr></thead>
          <tbody>${products.map((p) => `<tr><td>${esc(p.name)}</td><td style="color:var(--danger)">${p.stock}</td><td>${p.low_stock}</td></tr>`).join('')}</tbody></table></div>`}
        <h2 style="margin-top:1.25rem">Réapprovisionner</h2>
        <form id="move" class="stack">
          <div class="field"><label>Produit</label><select name="product_id">${all.products.map((p) => `<option value="${p.id}">${esc(p.name)} (${p.stock})</option>`).join('')}</select></div>
          <div class="field"><label>Type</label><select name="kind"><option value="in">Entrée</option><option value="out">Sortie</option><option value="adjust">Ajustement</option></select></div>
          <div class="field"><label>Quantité</label><input name="quantity" type="number" min="1" value="1"></div>
          <div class="field"><label>Motif</label><input name="reason"></div>
          <button class="primary" type="submit">Enregistrer</button>
        </form>
      </div>
      <div class="card">
        <h2>Derniers mouvements</h2>
        <div class="table-wrap"><table><thead><tr><th>Produit</th><th>Type</th><th>Qté</th><th>Motif</th></tr></thead>
        <tbody>${moves.map((m) => `<tr><td>${esc(m.product_name)}</td><td class="small">${esc(m.kind)}</td><td>${m.quantity}</td><td class="small muted">${esc(m.reason || '—')}</td></tr>`).join('')}</tbody></table></div>
      </div>
    </div>`);
  bindAdminShell();
  document.getElementById('move').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    try {
      await api('POST', '/stock/moves', {
        product_id: Number(f.get('product_id')), kind: f.get('kind'),
        quantity: Number(f.get('quantity')), reason: f.get('reason') || null,
      });
      toast('Mouvement enregistré'); adminStock();
    } catch (err) { toast(err.message, true); }
  };
}

async function adminTickets() {
  const { tickets } = await api('GET', '/tickets');
  $app.innerHTML = adminShell('/admin/tickets', `
    <div class="topbar"><h1>Support</h1><span class="small muted">${tickets.length} ticket(s)</span></div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Sujet</th><th>Client</th><th>Priorité</th><th>Statut</th><th></th></tr></thead>
      <tbody>${tickets.map((t) => `<tr><td>${esc(t.subject)}</td><td class="small">${esc(t.customer_name || '—')}</td>
        <td class="small">${esc(t.priority)}</td><td>${badge(t.status)}</td>
        <td class="right"><button class="sm" data-open="${t.id}">Ouvrir</button></td></tr>`).join('')}</tbody></table></div></div>
    <div class="card" id="ticket-detail" hidden style="margin-top:1rem"></div>`);
  bindAdminShell();
  document.querySelectorAll('[data-open]').forEach((b) => b.onclick = async () => {
    const { ticket, messages } = await api('GET', `/tickets/${b.dataset.open}`);
    const box = document.getElementById('ticket-detail');
    box.hidden = false;
    box.innerHTML = `<div class="spread"><h2>${esc(ticket.subject)}</h2>${badge(ticket.status)}</div>
      <div class="stack" style="margin:1rem 0">${messages.map((m) => `<div class="card" style="background:var(--panel-2)">
        <div class="small muted">${esc(m.author)} · ${esc(m.author_role)} · ${esc(m.created_at)}</div>
        <div>${esc(m.body)}</div></div>`).join('')}</div>
      <form id="reply" class="stack">
        <div class="field"><label>Répondre</label><textarea name="body" required></textarea></div>
        <div class="row">
          <button class="primary" type="submit">Envoyer</button>
          <button type="button" class="ghost" id="close-ticket">Clôturer</button>
        </div>
      </form>`;
    document.getElementById('reply').onsubmit = async (e) => {
      e.preventDefault();
      const f = new FormData(e.target);
      try { await api('POST', `/tickets/${ticket.id}/messages`, { body: f.get('body') }); toast('Réponse envoyée'); adminTickets(); }
      catch (err) { toast(err.message, true); }
    };
    document.getElementById('close-ticket').onclick = async () => {
      try { await api('PUT', `/tickets/${ticket.id}`, { status: 'closed' }); toast('Ticket clôturé'); adminTickets(); }
      catch (err) { toast(err.message, true); }
    };
  });
}

async function adminTeam() {
  if (state.user.role !== 'owner') {
    $app.innerHTML = adminShell('/admin/team', `<div class="card"><h1>Équipe</h1><p class="muted">Réservé au responsable.</p></div>`);
    bindAdminShell(); return;
  }
  const { users } = await api('GET', '/users');
  $app.innerHTML = adminShell('/admin/team', `
    <div class="topbar"><h1>Équipe</h1></div>
    <div class="card" style="margin-bottom:1rem"><h2>Inviter un collaborateur</h2>
      <form id="new-user" class="form-grid">
        <div class="field"><label>Nom</label><input name="full_name" required></div>
        <div class="field"><label>E-mail</label><input name="email" type="email" required></div>
        <div class="field"><label>Mot de passe provisoire</label><input name="password" type="password" required minlength="8"></div>
        <div class="field"><label>Rôle</label><select name="role"><option value="staff">Collaborateur</option><option value="owner">Responsable</option></select></div>
        <div class="field" style="grid-column:1/-1"><button class="primary" type="submit">Créer le compte</button></div>
      </form></div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
      <tbody>${users.map((u) => `<tr><td>${esc(u.full_name)}</td><td class="small">${esc(u.email)}</td>
        <td class="small">${u.role === 'owner' ? 'Responsable' : 'Collaborateur'}</td>
        <td>${u.status === 'active' ? '<span class="badge published">Actif</span>' : '<span class="badge cancelled">Désactivé</span>'}</td>
        <td class="right">${u.id !== state.user.id ? `<button class="sm" data-user="${u.id}" data-status="${u.status === 'active' ? 'disabled' : 'active'}">${u.status === 'active' ? 'Désactiver' : 'Réactiver'}</button>` : ''}</td>
      </tr>`).join('')}</tbody></table></div></div>`);
  bindAdminShell();
  document.getElementById('new-user').onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    try { await api('POST', '/users', Object.fromEntries(f.entries())); toast('Compte créé'); adminTeam(); }
    catch (err) { toast(err.message, true); }
  };
  document.querySelectorAll('[data-user]').forEach((b) => b.onclick = async () => {
    try { await api('PUT', `/users/${b.dataset.user}`, { status: b.dataset.status }); adminTeam(); }
    catch (e) { toast(e.message, true); }
  });
}

async function adminSettings() {
  const { settings } = await api('GET', '/settings');
  const isOwner = state.user.role === 'owner';
  $app.innerHTML = adminShell('/admin/settings', `
    <div class="topbar"><h1>Réglages</h1></div>
    <div class="card" style="max-width:640px">
      <form id="settings" class="form-grid">
        <div class="field" style="grid-column:1/-1"><label>Nom de la boutique</label><input name="name" value="${esc(settings.name)}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>Devise</label><input name="currency" value="${esc(settings.currency)}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>TVA par défaut (%)</label><input name="vat_rate" type="number" step="0.1" value="${settings.vat_rate}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>Livraison offerte dès</label><input name="free_shipping_threshold" type="number" step="0.01" value="${settings.free_shipping_threshold}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>Frais de port</label><input name="shipping_fee" type="number" step="0.01" value="${settings.shipping_fee}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>1 point de fidélité par (€)</label><input name="loyalty_rate" type="number" step="1" value="${settings.loyalty_rate}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>E-mail</label><input name="email" value="${esc(settings.email || '')}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field"><label>Téléphone</label><input name="phone" value="${esc(settings.phone || '')}" ${isOwner ? '' : 'disabled'}></div>
        <div class="field" style="grid-column:1/-1"><label>Adresse</label><input name="address" value="${esc(settings.address || '')}" ${isOwner ? '' : 'disabled'}></div>
        ${isOwner ? '<div class="field" style="grid-column:1/-1"><button class="primary" type="submit">Enregistrer</button></div>' : '<p class="small muted" style="grid-column:1/-1">Seul le responsable peut modifier les réglages.</p>'}
      </form>
    </div>
    <div class="card" style="max-width:640px;margin-top:1rem">
      <h2 style="margin-top:0">Mon mot de passe</h2>
      <form id="password" class="form-grid">
        <div class="field" style="grid-column:1/-1"><label>Mot de passe actuel</label><input name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="field"><label>Nouveau mot de passe</label><input name="new_password" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label>Confirmer</label><input name="confirm" type="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field" style="grid-column:1/-1"><button class="primary" type="submit">Changer le mot de passe</button></div>
      </form>
    </div>`);
  bindAdminShell();
  const form = document.getElementById('settings');
  if (form && isOwner) form.onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const body = Object.fromEntries(f.entries());
    for (const k of ['vat_rate', 'free_shipping_threshold', 'shipping_fee', 'loyalty_rate']) body[k] = Number(body[k]);
    try { await api('PUT', '/settings', body); toast('Réglages enregistrés'); state.shop = { ...state.shop, ...body }; adminSettings(); }
    catch (err) { toast(err.message, true); }
  };
  const pwForm = document.getElementById('password');
  if (pwForm) pwForm.onsubmit = async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const current_password = f.get('current_password');
    const new_password = f.get('new_password');
    if (new_password !== f.get('confirm')) { toast('Les deux mots de passe ne correspondent pas', true); return; }
    try {
      await api('POST', '/auth/password', { current_password, new_password });
      toast('Mot de passe modifié');
      e.target.reset();
    } catch (err) { toast(err.message, true); }
  };
}

async function adminActivity() {
  const { activity } = await api('GET', '/activity');
  $app.innerHTML = adminShell('/admin/activity', `
    <div class="topbar"><h1>Journal d'activité</h1></div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Auteur</th><th>Action</th><th>Détail</th></tr></thead>
      <tbody>${activity.map((a) => `<tr><td class="small muted">${esc(a.created_at)}</td><td>${esc(a.actor)}</td>
        <td class="small">${esc(a.action)}</td><td class="small muted">${esc(a.detail || '—')}</td></tr>`).join('')}</tbody></table></div></div>`);
  bindAdminShell();
}

/* ---------------- lancement ---------------- */
document.addEventListener('click', (e) => {
  const add = e.target.closest('[data-add]');
  if (add) {
    const id = Number(add.dataset.add);
    const p = state.catalog.products.find((x) => x.id === id);
    if (!p) return;
    const line = state.cart.find((l) => l.product_id === id);
    if (line) line.quantity += 1; else state.cart.push({ product_id: id, name: p.name, price: p.price_ttc, quantity: 1 });
    saveCart();
    toast(`${p.name} ajouté au panier`);
  }
});

boot();
