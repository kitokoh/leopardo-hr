import { counts, environments, inventoryGroups } from './inventory.mjs';

const by = id => document.getElementById(id);
const labels = {ok:"Accessible", echec:"Indisponible", connexion:"Connexion requise", incertain:"Non concluant", historique:"Constat historique", "non-verifie":"Non vérifié"};
let entries = [];
let notes = {};
const key = "leopardo.gitops.notes.v1";
try { const saved = JSON.parse(localStorage.getItem(key) || "{}"); if (saved && typeof saved === "object" && !Array.isArray(saved)) notes = saved; } catch {}
function make(tag, text, cls) {
  const el = document.createElement(tag);
  if (text !== undefined) el.textContent = text;
  if (cls) el.className = cls;
  return el;
}
const plural = (n, singular, pluralForm = singular + 's') => n + ' ' + (n === 1 ? singular : pluralForm);
const countText = data => {
  const c = counts(data);
  let text = plural(c.hosts, 'hôte distinct', 'hôtes distincts') + ' · ' + plural(c.entries, 'entrée URL', 'entrées URL');
  if (c.urls !== c.entries) text += ' (' + plural(c.urls, 'URL distincte', 'URL distinctes') + ')';
  return text;
};
function route(x) {
  const row = make('article', undefined, 'route');
  row.dataset.routeId = x.id;
  const url = new URL(x.url);
  const link = make('a', x.name, 'route-link');
  link.href = url.href;
  link.target = '_blank';
  link.rel = 'noopener noreferrer';
  const info = make('div', undefined, 'route-info');
  info.append(link, make('small',url.pathname+url.search+url.hash,'route-path minor'), make('div',x.role,'minor'));
  const state = make('div',undefined,'route-state');
  state.append(make('span',labels[x.status], 'tag '+x.status),make('small',x.at ? 'Vérifié le '+x.at : 'Date non renseignée','minor'));
  if (x.evidence) state.append(make('div',x.evidence,'minor'));
  const notesCol = make('div',undefined,'route-notes');
  if (x.note) notesCol.append(make('div',x.note,'minor'));
  const details = make('details',undefined,'personal-note');
  const summary = make('summary',notes[x.id] ? 'Note personnelle enregistrée' : 'Ajouter une note personnelle');
  const textarea = make('textarea');
  textarea.setAttribute('aria-label','Note personnelle : '+x.name);
  textarea.maxLength = 3000;
  textarea.value = notes[x.id] || '';
  const save = make('button','Enregistrer');
  save.type = 'button';
  const feedback = make('span',undefined,'feedback');
  feedback.setAttribute('role','status');
  save.addEventListener('click', () => {
    const next = {...notes};
    const value = textarea.value.trim();
    if (value) next[x.id] = value; else delete next[x.id];
    try {
      localStorage.setItem(key, JSON.stringify(next));
      notes = next;
      summary.textContent = value ? 'Note personnelle enregistrée' : 'Ajouter une note personnelle';
      feedback.textContent = value ? 'Enregistrée dans ce navigateur.' : 'Note supprimée.';
    } catch { feedback.textContent = 'Le navigateur n’a pas autorisé l’enregistrement.'; }
  });
  details.append(summary,textarea,save,feedback);
  notesCol.append(details);
  row.append(info,state,notesCol);
  return row;
}
function hostCard(group, filtering) {
  const card=make('article',undefined,'host-card');
  card.dataset.hostname=group.hostname;
  const head=make('div',undefined,'host-head');
  const heading=make('div');
  heading.append(make('h3',group.primary.name),make('small',group.hostname,'hostname minor'));
  head.append(heading,make('span',group.primary.host,'provider'));
  const first=group.matching[0];
  const label=first.id===group.primary.id ? 'Route principale répertoriée' : 'Route correspondant au filtre';
  card.append(head,make('p',label,'route-label'),route(first));
  const others=group.matching.slice(1);
  if (others.length) {
    const details=make('details',undefined,'additional-routes');
    details.open=filtering;
    details.append(make('summary',plural(others.length,'autre route','autres routes')+' · afficher les vérifications'));
    for (const item of others) details.append(route(item));
    card.append(details);
  }
  return card;
}
function render() {
  const env=by('env').value, state=by('state').value, query=by('query').value;
  const filtering=Boolean(env || state || query.trim());
  const groups=inventoryGroups(entries,{env,state,query,notes});
  const current=groups.flatMap(group=>group.matching);
  const allCounts=counts(entries);
  const active=counts(entries.filter(x=>x.env==='Production'||x.env==='Développement'));
  by('totals').textContent=plural(active.hosts,'hôte prod/dev','hôtes prod/dev')+' répertoriés · '+plural(allCounts.hosts,'hôte distinct','hôtes distincts')+' au total · '+plural(allCounts.urls,'URL distincte','URL distinctes')+' ('+plural(allCounts.entries,'entrée')+')';
  by('count').textContent=countText(current)+(filtering?' correspondant aux filtres':' dans le registre');
  by('empty').hidden=current.length>0;
  const fragment=document.createDocumentFragment();
  for (const category of [...environments,...new Set(entries.map(x=>x.env).filter(x=>!environments.includes(x)))]) {
    const matching=groups.filter(group=>group.env===category);
    if (!matching.length) continue;
    const section=make('details',undefined,'environment');
    section.dataset.environment=category;
    section.open=filtering || category==='Production' || category==='Développement';
    const summary=make('summary',undefined,'environment-summary');
    summary.append(make('span',category),make('span',countText(matching.flatMap(group=>group.matching)),'section-count'));
    section.append(summary);
    const contents=make('div',undefined,'host-grid');
    for (const group of matching) contents.append(hostCard(group,filtering));
    section.append(contents);
    fragment.append(section);
  }
  by('rows').replaceChildren(fragment);
}
async function load() {
  try {
    const response = await fetch('liens.json');
    if (!response.ok) throw new Error('http');
    const data=await response.json();
    if (!Array.isArray(data) || !data.length || new Set(data.map(x=>x.id)).size!==data.length ||
        data.some(x=>!Object.hasOwn(labels,x.status)||!/^https:\/\//.test(x.url))) throw new Error('schema');
    entries=data;
    for(const env of new Set(entries.map(x=>x.env))) by('env').add(new Option(env,env));
    for(const [value,label] of Object.entries(labels)) by('state').add(new Option(label,value));
    for(const id of ['query','env','state']) by(id).addEventListener(id==='query'?'input':'change',render);
    render();
  } catch {
    by('count').textContent='Inventaire indisponible. Recharge la page ou consulte le registre brut.';
    const link=make('a',' Ouvrir le registre brut'); link.href='liens.json'; by('count').append(link);
  }
}
load();
