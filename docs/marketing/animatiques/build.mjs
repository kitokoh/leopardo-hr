import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, relative, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import assert from 'node:assert/strict';

const here = dirname(fileURLToPath(import.meta.url));
const docs = resolve(here, '../..');
const marketing = resolve(docs, 'marketing');
const suiteDir = resolve(docs, 'GOTO_MARKET/ASSETS_PRODUCTION/VIDEOS');
const briefsDir = resolve(docs, 'DISTRIBUTION/VIDEOS');
const suiteFile = resolve(suiteDir, 'SCRIPTS_VIDEOS_SUITE.md');
const shortsFile = resolve(suiteDir, 'SCRIPTS_VIDEOS_COURTES.md');
const wide = '16:9';
const tall = '9:16';
const PUBLIC_BRANDS_BY_CODE = {
  D1: 'Zeat', D2: 'Tijaroq', D3: 'Rouvana', D4: 'Pharmax', D8: 'Rimaya', D10: 'Gvoyage',
};
const PUBLIC_BRANDS_BY_SUBJECT = {
  restaurant: 'Zeat', restauration: 'Zeat',
  retail: 'Tijaroq',
  hotellerie: 'Rouvana', hebergement: 'Rouvana',
  trade: 'Daryli',
  travel: 'Gvoyage', voyage: 'Gvoyage',
  pharmacie: 'Pharmax',
  vtc: 'Rimaya',
  careers: 'Khedma', emploi: 'Khedma',
};
const read = (file) => readFileSync(file, 'utf8').replaceAll('\r\n', '\n');
const records = new Map();

for (const line of read(resolve(here, 'angles.tsv')).trimEnd().split('\n').slice(1)) {
  const [id, hook, capture, proof, validation, ...unexpected] = line.split('\t');
  assert(id && hook && capture && proof && validation && !unexpected.length, 'Angle incomplet : ' + line);
  assert(!records.has(id), 'Identifiant dupliqué : ' + id);
  records.set(id, { hook, capture, proof, validation });
}

function seconds(label) {
  if (label.includes(':')) {
    const [minutes, rest] = label.split(':').map(Number);
    return minutes * 60 + rest;
  }
  const match = label.match(/^(\d+)(?: min(?: (\d+))?| s)$/);
  assert(match, 'Durée inconnue : ' + label);
  return label.includes('min') ? Number(match[1]) * 60 + Number(match[2] || 0) : Number(match[1]);
}

const marketingData = JSON.parse(read(resolve(marketing, 'scripts-video.json')));
const marketingEntries = marketingData.scripts.map((script) => ({
  id: script.id,
  title: ({
    'VID-12': 'VTC — affecter une course',
    'VID-17': 'Paie multi-pays — lire la couverture et le statut',
    'VID-22': 'Témoignage — entretien à préparer',
  })[script.id] || script.title,
  duration: seconds(script.duration),
  ratio: script.format,
  source: resolve(marketing, 'scripts', script.id.toLowerCase() + '.html'),
  segment: script.segment,
  ctaKind: script.cta_kind,
  brandName: script.brand_identity?.name || 'Leopardo',
  originalStarts: script.beats.map(({ t }) => seconds(t.split('-')[0])),
}));

const suite = read(suiteFile);
const suiteEntries = [];
const addSuite = (id, title, duration, options = {}) => suiteEntries.push({
  id, title, duration, ratio: wide, source: suiteFile, segment: 'entreprise',
  brandName: PUBLIC_BRANDS_BY_CODE[id] || 'Leopardo', ...options,
});

for (const match of suite.matchAll(/^### (?:6\.\d+ )?([A-E]\d+)\. « (.+?) »[^\n]*$/gm)) {
  const [heading, id, title] = match;
  if (id === 'C2' || id === 'C3') continue;
  const label = heading.match(/\d+ min(?: \d+)?|\d+ s/);
  assert(label, 'Durée absente : ' + heading);
  const revisedTitles = {
    D3: 'Préparer l’arrivée et consulter la disponibilité',
    D8: 'Les informations avant affectation',
    D13: 'Consulter le récapitulatif d’une collecte',
    D10: 'Du trajet publié au dossier de réservation',
  };
  addSuite(id, revisedTitles[id] || title, seconds(label[0]), id === 'B1'
    ? { source: resolve(suiteDir, 'STORYBOARD_B1_JOURNEE_LEOPARDO.md') } : {});
}

for (const match of suite.matchAll(/^\*\*Variante (\d+) — (.+?)\*\*$/gm)) {
  addSuite('C2-' + match[1], 'Pour votre métier · ' + match[2], 45);
}
const objections = suite.split('### C3.')[1].split('#### Prompt')[0];
for (const match of objections.matchAll(/^\| (\d+) \| « (.+?) » \|/gm)) {
  addSuite('C3-' + match[1], match[2], 30);
}
for (const match of suite.matchAll(/^\| (F\d+) \| \*\*(.+?)\*\* \|/gm)) {
  addSuite(match[1], match[2], 5, { ratio: tall, segment: 'découverte' });
}
for (const match of suite.matchAll(/^\| ([GH]\d+) \| « (.+?) » \| (\d+ min|\d+ s) \|/gm)) {
  const [, id, title, duration] = match;
  addSuite(id, id === 'G1' ? 'Créer votre premier espace' : title, seconds(duration), {
    segment: id.startsWith('G') ? 'activation' : 'partenaires',
  });
}
const revisedShorts = [
  'Enregistrer un pointage', 'Envoyer une demande d’absence', 'Demander une avance',
  'Consulter une tâche', 'Rejoindre une équipe', 'Pointer sur une borne',
  'Consulter un bulletin', 'Découvrir la suite métier',
];
for (const match of read(shortsFile).matchAll(/^## VIDÉO (\d+) — /gm)) {
  addSuite('F' + match[1], revisedShorts[Number(match[1]) - 1], 5, {
    ratio: tall, source: shortsFile, segment: 'découverte',
  });
}
suiteEntries.sort((a, b) => a.id.localeCompare(b.id, 'fr', { numeric: true }));

const preferredDurations = {
  demonstration: 180, 'faire-connaitre': 45, publicite: 20, sensibilisation: 45, verticale: 30,
};
const briefEntries = readdirSync(resolve(briefsDir, 'briefs')).filter((name) => name.endsWith('.md')).map((name) => {
  const source = resolve(briefsDir, 'briefs', name);
  const id = name.slice(0, -3);
  const [category, subject, platform] = id.split('__');
  const brief = read(source);
  const label = brief.match(/^\| Duree cible \| (.+?) \|$/m)?.[1];
  const bounds = label?.match(/^(\d+)(?:-(\d+))? (s|min) \(/);
  assert(bounds, 'Durée de brief inconnue : ' + name);
  const factor = bounds[3] === 'min' ? 60 : 1;
  const duration = Math.max(Number(bounds[1]) * factor,
    Math.min(Number(bounds[2] || bounds[1]) * factor, preferredDurations[category]));
  assert(Number.isFinite(duration), 'Catégorie de brief inconnue : ' + name);
  return {
    id, title: subject.replaceAll('-', ' ') + ' · ' + platform,
    duration, ratio: platform === 'tiktok' ? tall : platform === 'linkedin' && category === 'publicite' ? '1:1' : wide,
    source, segment: brief.match(/^\| Segment \| `([a-z-]+)`/m)?.[1],
    brandName: PUBLIC_BRANDS_BY_SUBJECT[subject] || 'Leopardo',
  };
});

const actions = {
  entreprise: 'Préparer un pilote de 12 semaines',
  'self-serve': 'Découvrir l’essai de 14 jours',
  découverte: 'Découvrir Leopardo',
  activation: 'Reprendre ces étapes dans votre espace',
  partenaires: 'Consulter les modalités de partenariat',
};

const chapters = {
  B1: [[10, 'Le pointage'], [28, 'Le planning'], [46, 'La demande d’absence'], [64, 'La décision'],
    [84, 'La vente au comptoir'], [104, 'Les écritures'], [124, 'La synthèse du soir']],
  B2: [[30, 'RH et paie'], [65, 'Temps et présence'], [95, 'Comptabilité'], [125, 'Ventes et opérations'],
    [165, 'La vitrine'], [190, 'Le mode hors connexion'], [215, 'La synthèse']],
  'VID-04': [[14, 'Définir le périmètre'], [50, 'Retrouver la source des heures'], [90, 'Relire la paie'],
    [130, 'Vérifier les accès']],
  G1: [[20, 'Créer l’espace'], [75, 'Ajouter un collaborateur'], [120, 'Enregistrer son pointage']],
  G2: [[15, 'Vérifier les colonnes'], [45, 'Importer le fichier'], [80, 'Contrôler la liste']],
  G3: [[20, 'Préparer la période'], [75, 'Simuler'], [125, 'Vérifier les contrôles'], [185, 'Ouvrir le bulletin']],
  H2: [[15, 'Trouver la documentation'], [45, 'Faire la requête de test'], [80, 'Lire la réponse']],
  demonstration__paie__youtube: [[15, 'Préparer la période'], [50, 'Simuler'], [95, 'Ouvrir les contrôles'], [135, 'Ouvrir le bulletin']],
  demonstration__pointage__youtube: [[15, 'Ouvrir le compte de test'], [45, 'Pointer'], [85, 'Lire la confirmation'], [120, 'Ouvrir la vue manager']],
  demonstration__restaurant__youtube: [[15, 'Ouvrir la table'], [50, 'Saisir le plat'], [95, 'Consulter la file cuisine'], [130, 'Ouvrir la commande']],
};

const resourceActions = {
  'VID-04': 'Consulter le dossier de sécurité',
  'VID-17': 'Consulter le périmètre pays',
  'VID-19': 'Ouvrir un dossier cabinet',
  'VID-22': 'Voir l’étude de cas après validation',
};

function revise(entry) {
  const angle = records.get(entry.id);
  assert(angle, 'Mise à jour éditoriale manquante : ' + entry.id);
  records.delete(entry.id);
  const brandName = entry.brandName || 'Leopardo';
  entry = { ...entry, brandName };
  const { id, duration, segment, originalStarts } = entry;
  const action = resourceActions[id] || (entry.ctaKind === 'aucun' ? 'Leopardo' : actions[segment]);
  assert(action, 'Segment inconnu : ' + segment);
  const opening = { start: 0, label: angle.hook, direction: brandName !== 'Leopardo'
    ? 'Ouvrir sous l’identité publique ' + brandName + '; utiliser uniquement les ressources visuelles réelles de cette vitrine.'
    : 'Poser le contexte par un plan ou un carton lisible.' };
  const closing = {
    label: segment === 'activation' ? angle.proof : action,
    direction: segment === 'activation' ? 'Terminer sur l’écran exact attendu.'
      : entry.ctaKind === 'aucun' ? 'Terminer sur la signature seule.'
        : 'Vérifier la destination avant d’incruster une adresse ou un QR.',
  };
  if (duration === 5) {
    return { ...entry, ...angle, scenes: [opening,
      { start: 1, label: '', direction: angle.capture },
      { start: 2.5, label: angle.proof, direction: 'Tenir l’état de résultat.' },
      { start: 4, label: entry.brandName, direction: 'Signature de marque seule pour tenir dans le format.' },
    ] };
  }

  const last = ({ B1: 142, B2: 232 })[id] ?? originalStarts?.at(-1) ?? Math.round(duration * .88);
  const first = originalStarts?.[1] ?? Math.min(8, Math.round(duration / 5));
  const middle = chapters[id] ?? [[first, 'Le geste à l’écran']];
  const proof = middle.length > 1
    ? Math.max(middle.at(-1)[0] + 1, last - 8)
    : Math.max(first + 1, Math.round((first + last) / 2));
  assert(proof < last, 'Aucun temps de lecture pour la preuve : ' + id);
  return { ...entry, ...angle, scenes: [
    opening,
    ...middle.map(([start, label], index) => ({
      start, label, direction: index ? 'Préparer la capture de ce chapitre dans le même scénario.' : angle.capture,
    })),
    { start: proof, label: angle.proof, direction: 'Laisser le résultat à l’écran et montrer où le lire.' },
    { start: last, ...closing },
  ] };
}

const families = [
  { entries: marketingEntries, folder: marketing, title: 'Campagne Leopardo', scripts: 'SCRIPTS_MONTAGE.md' },
  { entries: suiteEntries, folder: suiteDir, title: 'Programme de production Leopardo', scripts: 'SCRIPTS_MONTAGE.md' },
  { entries: briefEntries, folder: briefsDir, title: 'Briefs par canal Leopardo', scripts: 'SCRIPTS_MONTAGE.md' },
];

function relativeLink(from, to) {
  return relative(from, to).split(sep).join('/');
}

function time(value) {
  const rest = value % 60;
  return Math.floor(value / 60) + ':' + (rest < 10 ? '0' : '') + String(rest).replace('.', ',');
}

function markdown(family, entries) {
  return [
    '# ' + family.title + ' · Scripts de montage',
    '',
    '[Ouvrir les animatiques HTML](ANIMATIQUES_VIDEOS.html).',
    '',
    'Édition de montage en français. Les sources donnent les briefs complets et le contexte. Les cartons, les plans et les points à vérifier ci-dessous constituent la version de production HTML. Les textes à l’écran doivent rester lisibles sans son. Les interviews utilisent les paroles validées de la personne filmée. Leopardo désigne la suite professionnelle; les vitrines grand public gardent leur identité indépendante : Zeat, Tijaroq, Rouvana, Daryli, Gvoyage, Pharmax, Rimaya, Khedma ou Leopardo Découvrir. Les domaines restent des cibles; ne les présenter comme actifs qu’après validation de leur publication.',
    '',
    'Les captures de démonstration, les URL et les conditions du pilote ou de l’essai sont à vérifier avant diffusion. Pour une capture image par image, ouvrir le HTML avec le format du film et les paramètres `?film=IDENTIFIANT&at=0&capture=1`.',
    '',
    ...entries.flatMap((entry) => [
      '## ' + entry.id + ' — ' + entry.title,
      '',
      entry.ratio + ' · ' + time(entry.duration) + ' · [Script ou brief source]('
        + relativeLink(family.folder, entry.source) + ') · [Animatique](ANIMATIQUES_VIDEOS.html?film='
        + encodeURIComponent(entry.id) + ')',
      '',
      ...(entry.brandName && entry.brandName !== 'Leopardo'
        ? ['**Identité publique à montrer :** ' + entry.brandName + '. Domaine cible, publication à vérifier.', ''] : []),
      '**À vérifier avant tournage.** ' + entry.validation,
      '',
      '| Temps | Texte écran | À l’image |',
      '|---|---|---|',
      ...entry.scenes.map(({ start, label, direction }, i) => [
        time(start) + '–' + time(entry.scenes[i + 1]?.start ?? entry.duration),
        label || '—', direction,
      ].map((part) => part.replaceAll('|', '\\|')).join(' | ').replace(/^(.+)$/, '| $1 |')),
      '',
    ]),
  ].join('\n');
}

const check = process.argv.includes('--check');
function emit(path, content) {
  if (check) assert.equal(read(path), content, 'Fichier à régénérer : ' + path);
  else writeFileSync(path, content);
}

const template = read(resolve(here, 'player.html'));
const results = families.map((family) => {
  const entries = family.entries.map(revise);
  for (const { id, ratio, source, duration, scenes, brandName } of entries) {
    assert(existsSync(source), 'Source introuvable : ' + source);
    assert([wide, tall, '1:1'].includes(ratio), 'Format inconnu : ' + id);
    assert(typeof brandName === 'string' && brandName.trim(), 'Identité de marque absente : ' + id);
    assert(!JSON.stringify(scenes).includes('undefined'), 'Valeur undefined dans les plans : ' + id);
    assert(scenes.every((scene, i) => scene.start < duration && (!i || scene.start > scenes[i - 1].start)), id);
  }
  return { family, entries };
});
assert.equal(records.size, 0, 'Scripts sans source traçable : ' + [...records.keys()].join(', '));
for (const { family, entries } of results) {
  const reels = entries.map(({ id, title, ratio, duration, validation, brandName, scenes }) => ({
    id, title, ratio, duration,
    validation: brandName && brandName !== 'Leopardo'
      ? 'Identité publique : ' + brandName + '. Domaine cible, publication à vérifier. ' + validation
      : validation,
    brandName: brandName || 'Leopardo', scenes,
  }));
  emit(resolve(family.folder, family.scripts), markdown(family, entries));
  emit(resolve(family.folder, 'ANIMATIQUES_VIDEOS.html'), template
    .replaceAll('{{TITLE}}', family.title)
    .replace('{{DATA}}', () => JSON.stringify(reels).replaceAll('<', '\\u003c')));
  console.log(family.title + ' · ' + entries.length + ' films, '
    + entries.reduce((total, film) => total + film.scenes.length, 0) + ' plans');
}
