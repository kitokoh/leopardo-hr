"use strict";
const by = id => document.getElementById(id);
const labels = {ok:"Accessible", echec:"Indisponible", connexion:"Connexion requise", incertain:"Non concluant", historique:"Constat historique", "non-verifie":"Non vérifié"};
const cols = ["Environnement","Lien","Hébergeur et usage","Statut","Vérifié le","Observations et notes"];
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
const fold = value => value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
function render() {
 const term = fold(by("query").value.trim());
 const filtered = entries.filter(x => (!by("env").value || by("env").value === x.env) &&
   (!by("state").value || by("state").value === x.status) &&
   fold([x.env,x.name,x.host,x.role,x.url,x.note,notes[x.id]].join(" ")).includes(term));
 by("count").textContent = filtered.length + " / " + entries.length + " liens";
 by("empty").hidden = filtered.length > 0;
 const fragment = document.createDocumentFragment();
 for (const x of filtered) {
  const tr = make("tr");
  const cells = cols.map(label => { const cell = make("td"); cell.dataset.label = label; tr.append(cell); return cell; });
  cells[0].textContent = x.env;
  const url = new URL(x.url);
  const link = make("a", x.name);
  link.href = url.href;
  link.target = "_blank";
  link.rel = "noopener noreferrer";
  cells[1].append(link,make("small",url.hostname,"host minor"));
  cells[2].append(make("strong",x.host),make("div",x.role,"minor"));
  cells[3].append(make("span",labels[x.status], "tag " + x.status));
  if (x.evidence) cells[3].append(make("div",x.evidence,"minor"));
  cells[4].textContent = x.at || "—";
  if (x.note) cells[5].append(make("div",x.note,"minor"));
  const details = make("details");
  const summary = make("summary",notes[x.id] ? "Note personnelle enregistrée" : "Ajouter une note personnelle");
  const textarea = make("textarea");
  textarea.setAttribute("aria-label","Note personnelle : " + x.name);
  textarea.maxLength = 3000;
  textarea.value = notes[x.id] || "";
  const save = make("button","Enregistrer");
  save.type = "button";
  const feedback = make("span",undefined,"feedback");
  feedback.setAttribute("role","status");
  save.addEventListener("click", () => {
   const next = {...notes};
   const value = textarea.value.trim();
   if (value) next[x.id] = value; else delete next[x.id];
   try {
    localStorage.setItem(key, JSON.stringify(next));
    notes = next;
    summary.textContent = value ? "Note personnelle enregistrée" : "Ajouter une note personnelle";
    feedback.textContent = value ? "Enregistrée dans ce navigateur." : "Note supprimée.";
   } catch { feedback.textContent = "Le navigateur n’a pas autorisé l’enregistrement."; }
  });
  details.append(summary,textarea,save,feedback);
  cells[5].append(details);
  fragment.append(tr);
 }
 by("rows").replaceChildren(fragment);
}
async function load() {
 try {
  const response = await fetch("liens.json");
  if (!response.ok) throw new Error("http");
  const data = await response.json();
  if (!Array.isArray(data) || !data.length || new Set(data.map(x => x.id)).size !== data.length || data.some(x => !Object.hasOwn(labels,x.status) || !/^https:\/\//.test(x.url))) throw new Error("schema");
  entries = data;
  for (const env of new Set(entries.map(x=>x.env))) by("env").add(new Option(env,env));
  for (const [value,label] of Object.entries(labels)) by("state").add(new Option(label,value));
  for (const id of ["query","env","state"]) by(id).addEventListener(id === "query" ? "input" : "change",render);
  render();
 } catch {
  by("count").textContent="Inventaire indisponible. Recharge la page ou consulte le registre brut.";
  const link=make("a"," Ouvrir le registre brut"); link.href="liens.json"; by("count").append(link);
 }
}
load();
