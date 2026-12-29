// Keep every versioned route. Group by environment and actual URL hostname,
// never by the display label "host" (which identifies the provider).
export const environments = ['Production', 'Développement', 'Historique', 'Domaines futurs', 'GitHub et outils'];
export const fold = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
export const counts = entries => ({
  entries: entries.length,
  urls: new Set(entries.map(item => new URL(item.url).href)).size,
  hosts: new Set(entries.map(item => new URL(item.url).hostname)).size,
});
export function inventoryGroups(entries, {env = '', state = '', query = '', notes = {}} = {}) {
  const term = fold(query.trim());
  const buckets = new Map();
  for (const entry of entries) {
    const hostname = new URL(entry.url).hostname;
    const groupKey = JSON.stringify([entry.env, hostname]);
    if (!buckets.has(groupKey)) buckets.set(groupKey, {env: entry.env, hostname, primary: entry, routes: []});
    buckets.get(groupKey).routes.push(entry);
  }
  return [...buckets.values()].map(group => ({
    ...group,
    matching: group.routes.filter(x => (!env || env === x.env) && (!state || state === x.status) &&
      fold([x.env, x.name, x.host, x.role, x.url, x.note, x.evidence, notes[x.id]].join(' ')).includes(term)),
  })).filter(group => group.matching.length > 0);
}
