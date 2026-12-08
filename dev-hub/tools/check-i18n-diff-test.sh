#!/usr/bin/env bash
# ============================================================
# check-i18n-diff-test.sh — Auto-test de la garde PA2-I18N-014
# (dev-hub/tools/check-i18n-diff.js), issue #7482.
#
# Pourquoi ce fichier existe : la garde produisait des faux positifs qui
# obligeaient à réécrire du code correct (constats de l'issue #7482, mesurés
# deux fois en session — #7302 « sortir les comparaisons == null du template »,
# lot admin #7431). Une garde qui fait réécrire du code correct pour elle est
# une garde qu'on contourne : chaque motif découvert doit devenir un cas de test
# ici, sinon la dérive recommence.
#
# Cas couverts :
#   1. diff sans aucune chaîne utilisateur (équivalent Vue/TSX des motifs
#      signalés par l'issue)                     → VERT, sans réécriture ;
#   2. `:label="'Supprimer'"` (littéral DANS une expression liée) → ROUGE ;
#   3. attribut statique porteur de texte (title/aria-label/placeholder) → ROUGE ;
#   4. littéral de script et littéral Next.js                       → ROUGE ;
#   5. les motifs techniques du cas 1 ne réapparaissent pas dans le rapport.
#
# Usage : bash dev-hub/tools/check-i18n-diff-test.sh
# ============================================================
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
GUARD="$HERE/check-i18n-diff.js"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

fail() { echo "FAIL : $1" >&2; exit 1; }

# new_repo <nom> — dépôt git jetable avec un commit de base.
new_repo() {
  local repo="$TMP/$1"
  mkdir -p "$repo"
  git -C "$repo" init -q
  git -C "$repo" config user.email "guard-test@example.com"
  git -C "$repo" config user.name "guard-test"
  git -C "$repo" commit -q --allow-empty -m "base"
  echo "$repo"
}

# run_guard <repo> — base = premier commit, head = HEAD ; sortie sur stdout,
# code de sortie dans $GUARD_STATUS.
run_guard() {
  local repo="$1"
  local base head
  base="$(git -C "$repo" rev-list --max-parents=0 HEAD | head -n1)"
  head="$(git -C "$repo" rev-parse HEAD)"
  set +e
  OUT="$(I18N_DIFF_REPO_ROOT="$repo" node "$GUARD" "$base" "$head" 2>&1)"
  GUARD_STATUS=$?
  set -e
}

expect_clean() { # <libellé> — ne doit pas apparaître dans le rapport
  if printf '%s\n' "$OUT" | grep -qF -- "$1"; then
    printf '%s\n' "$OUT" >&2
    fail "faux positif : « $1 » signalé ($2)"
  fi
  echo "ok: non signalé — $2"
}

expect_flagged() { # <libellé> — doit apparaître dans le rapport
  if ! printf '%s\n' "$OUT" | grep -qF -- "$1"; then
    printf '%s\n' "$OUT" >&2
    fail "vrai positif manquant : « $1 » non détecté ($2)"
  fi
  echo "ok: détecté — $2"
}

# ── Cas 1 : que du code de template → VERT ───────────────────────────────────
REPO_TECH="$(new_repo technique)"
mkdir -p "$REPO_TECH/front/web-surfaces/web-admin-dashboard/src/components"
# Cas 1bis — commentaires JSX/TSX : un commentaire français avec apostrophes
# n'est pas une chaîne utilisateur (constaté sur #7562 : « d'indicateur
# d'étapes » lu comme un littéral). Issue #7482 — motif ajouté comme fixture.
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components/Commentaires.tsx" <<'TSX'
export function Commentaires() {
  return (
    <div>
      {/* #7489 — plus d'indicateur d'étapes : le tunnel tient en deux écrans. */}
      {/* NOTE : ceci est un commentaire, pas un libellé affiché. */}
      <span>{label}</span>
    </div>
  )
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "commentaires JSX avec apostrophes (#7482)"

# Cas 1bis-bis — commentaire JSX MULTI-LIGNES ajouté par un diff (#8469) : la
# garde exemptait la ligne d'ouverture mais flaggait ses lignes de continuation
# dès qu'elles portaient des apostrophes ASCII (« n'est rendu », « l'appelant »,
# « l'écran ») — faux positif mesuré sur HeroSection.tsx. La phase cas 1
# ci-dessous exige un garde VERT sur ce dépôt : le fixture seul suffit donc à
# verrouiller la non-régression.
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components/CommentaireMultiLignes.tsx" <<'TSX'
export function CommentaireMultiLignes() {
  return (
    <div>
      {/* #8417 — le bloc d'actions n'est rendu QUE si l'appelant en fournit
          (la page d'accueil n'en fournit plus : héros = phrase + 3D seuls) ;
          le wrapper vide n'occupe plus l'écran dans ce cas. */}
      <span>{label}</span>
    </div>
  )
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "commentaire JSX multi-lignes avec apostrophes (#8469)"

cat > "$REPO_TECH/front/web-surfaces/web-admin-dashboard/src/components/PatternsTechniques.vue" <<'VUE'
<template>
  <div>
    <input v-model="form[key]" />
    <div :class="active ? 'bg-emerald-500' : 'bg-slate-100'">a</div>
    <div :class="{ 'opacity-50': row.disabled }">b</div>
    <span v-if="item.x == null">c</span>
    <span v-if="row.status === 'pending'">d</span>
    <span v-show="!isOpen">e</span>
    <span :style="{ width: '50%' }">f</span>
    <MyRow :key="`row-${row.id}`" :to="{ name: 'companies' }" />
    <Btn :disabled="row.disabled || loading" @click="openDialog(row)" />
    <template #default="{ row }"><span>{{ row.name }}</span></template>
    <!-- Dimensions d'image (Next.js) : jamais du texte utilisateur. -->
    <Image src="/blog/startup-rh.svg" alt={title} fill sizes="(min-width: 1024px) 33vw, 100vw" width={640} height={360} />
    <!-- Filtre de type de fichier (#7776) : types MIME, pas du texte utilisateur. -->
    <input type="file" accept=".csv,text/csv" />
  </div>
</template>
<script setup lang="ts">
const key = 'options.0.label'
const otherKey = 'settings.billing.title'
const isEmpty = (v: unknown) => v == null
const classes = 'flex items-center'
// Pile de polices CSS dans un avatar SVG local (#8000) : technique, pas du texte.
const avatarSvg = `<svg xmlns="http://www.w3.org/2000/svg"><text font-family="system-ui, sans-serif" font-size="24">AB</text></svg>`
</script>
VUE
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "motifs techniques du constat #7482"

# Cas 1ter — signature maison du portail Next.js (BC-17 #7675) :
# `t(locale, 'clé', 'Texte de repli FR')` est un appel de catalogue
# (src/lib/i18n/locale-catalog.ts) — le repli français n'est PAS une chaîne
# hors i18n (200 faux positifs mesurés sur le diff BC-24 #7643).
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/commerce"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/commerce/page.tsx" <<'TSX'
export default function CommerceHomePage() {
  const locale = getPreferredLocale();
  const config = { endpoint: '/retail/categories', listQuery: 'per_page=100' };
  return (
    <p>{t(locale, 'commerce.error.loadFailed', 'Impossible de charger les données.')}</p>
  )
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "repli FR d'un appel t(locale, ...) (#7675)"
# Cas 1ter-bis — signature `i18nT(locale, 'clé', 'Texte de repli FR')` du portail
# web (src/lib/i18n/locale-catalog.ts) : même mécanique que `t(locale, ...)`
# ci-dessus — le repli FR est le 3e argument d'un appel de catalogue, pas une
# chaîne hors i18n (constat mesuré sur le diff de l'espace tenant #8447 :
# `i18nT(locale, 'software.title', 'Mon Logiciel')` était signalé).
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/dashboard"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/dashboard/page.tsx" <<'TSX'
export default function DashboardPage() {
  const locale = getPreferredLocale();
  return (
    <span>{i18nT(locale, 'software.title', 'Mon Logiciel')}</span>
  )
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "repli FR d'un appel i18nT(locale, ...) (#8447)"
# Cas 1ter-ter — valeurs techniques de navigation/sécurité : `rel="noopener
# noreferrer"` (attribut statique) et `{ target: '_blank', rel: 'noopener
# noreferrer' }` (propriété d'objet) ne sont jamais du texte utilisateur
# (constat mesuré sur le diff de l'espace tenant #8447).
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/mon-logiciel"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/(dashboard)/mon-logiciel/page.tsx" <<'TSX'
export default function MonLogicielPage() {
  const target = { href: 'https://example.com', target: '_blank', rel: 'noopener noreferrer' };
  return (
    <a href={target.href} target="_blank" rel="noopener noreferrer">Installer</a>
  )
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "valeurs techniques de navigation rel/target (#8447)"
# Cas 1quater — catalogue i18n du kiosque (#7651) : i18n.js EST le mécanisme de
# localisation (catalogue inline ×4) — ses valeurs ne sont pas des chaînes en
# dur hors catalogue (même cas que vitrine-locale.ts).
mkdir -p "$REPO_TECH/front/zkteco-kiosk"
cat > "$REPO_TECH/front/zkteco-kiosk/i18n.js" <<'JS'
var CATALOG = {
  fr: {
    'admin.login.title': 'Acces administrateur',
    'admin.login.invalid': 'PIN invalide.',
  },
};
JS
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "catalogue kiosk i18n.js (#7651)"
# Cas 1octies — catalogue i18n du module autonome Leopardo Toolbox (mission
# Toolbox) : copy.ts / tool-options.ts SONT le mécanisme de localisation du
# module (catalogues inline ×4 fr/en/tr/ar) — même cas que vitrine-locale.ts et
# le catalogue kiosk ci-dessus. La Toolbox est une surface publique de la
# vitrine : elle suit la convention vitrine (catalogue inline dans data/).
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/toolbox/data"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/toolbox/data/copy.ts" <<'TS'
export const TOOLBOX_LOCALES = ['fr', 'en', 'tr', 'ar'] as const;
const fr = { title: 'Boite a outils Leopardo', subtitle: 'Des calculateurs gratuits, sans compte.' };
const en = { title: 'Leopardo Toolbox', subtitle: 'Free calculators, no account needed.' };
const tr = { title: 'Leopardo Arac Kutusu', subtitle: 'Ucretsiz hesaplayicilar.' };
const ar = { title: 'Leopardo Araclar', subtitle: 'Hesap gerekmez.' };
export const CATALOGS = { fr, en, tr, ar };
TS
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "catalogue i18n du module Toolbox (mission Toolbox)"
# Cas 1nonies — registres declaratifs de l'app Expo (#10260) : `verticals/catalog.ts`
# (miroir de `client-features.ts`) et `verticals/screens.ts` (registre d'ecrans)
# portent les libelles de catalogue affiches tels quels — meme cas que le
# catalogue kiosk / Toolbox ci-dessus. L'exemption est SCOPEE a ces deux
# fichiers (contre-controle plus bas).
mkdir -p "$REPO_TECH/front/mobile_expo/leopardo_mobile_expo/src/verticals"
cat > "$REPO_TECH/front/mobile_expo/leopardo_mobile_expo/src/verticals/catalog.ts" <<'TS'
export const CLIENT_MODULES = [
  { key: 'farm', label: 'Exploitation agricole', upgradeLabel: 'Exploitation agricole (elevage, parcelles)' },
];
TS
cat > "$REPO_TECH/front/mobile_expo/leopardo_mobile_expo/src/verticals/screens.ts" <<'TS'
export const MODULE_SCREENS = {
  farm: {
    subtitle: 'Elevage, parcelles et travaux',
    lists: [{ title: 'Lots d elevage', emptyMessage: 'Aucun lot d elevage enregistre.' }],
  },
};
TS
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "registres declaratifs Expo verticals (#10260)"
# Cas 1quinquies — données structurées JSON-LD (#7748) : les clés du
# vocabulaire schema.org ('@context', '@type'…) sont des constantes
# techniques, pas du texte utilisateur.
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/restaurants"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/app/restaurants/jsonld.tsx" <<'TSX'
export function restaurantJsonLd(name: string) {
  return {
    '@context': 'https://schema.org',
    '@type': 'Restaurant',
    name,
    geo: { '@type': 'GeoCoordinates', latitude: 0, longitude: 0 },
  }
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "clés JSON-LD schema.org (#7748)"
# Cas 1sexies — diagnostics développeur préfixés « [composant]… » (#7842) :
# les messages de console/exception destinés aux développeurs/opérateurs
# (fail-fast VITE_API_URL du dashboard) ne sont pas du texte utilisateur —
# seules les lignes portant `console.warn(` étaient exemptées, pas le throw
# ni les lignes de continuation.
mkdir -p "$REPO_TECH/front/web-surfaces/web-admin-dashboard/src/services"
cat > "$REPO_TECH/front/web-surfaces/web-admin-dashboard/src/services/failfast.js" <<'JS'
function resolveApiBaseUrl() {
  if (import.meta.env.PROD) {
    throw new Error(
      '[admin-dashboard] VITE_API_URL is not set in a production build. Define VITE_API_URL (e.g. https://api.example.com/api/v1) in the build environment (#7842).',
    )
  }
  console.warn(
    `[admin-dashboard] VITE_API_URL is not set — falling back to the dev API (dev/test only, forbidden in production, #7842).`,
  )
  return 'https://dev.example.com/api/v1'
}
JS
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "diagnostics développeur préfixés [composant] (#7842)"
# Cas 1septies — sélecteurs CSS et media queries (mission vitrine, 2026-10-16) :
# le focus-trap d'une modale (`a[href], button:not([disabled]), ...`) et la
# media query `(prefers-reduced-motion: reduce)` sont des constantes de style,
# pas du texte utilisateur — même famille que #7482/#8000.
mkdir -p "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components/hero"
cat > "$REPO_TECH/front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components/hero/Modal.tsx" <<'TSX'
const FOCUSABLE =
  'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])';
const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)';
export function Modal() {
  return <div data-focusable={FOCUSABLE} data-motion={REDUCED_MOTION_QUERY} />;
}
TSX
git -C "$REPO_TECH" add -A
git -C "$REPO_TECH" commit -q -m "sélecteur CSS + media query (mission vitrine)"
run_guard "$REPO_TECH"
if [[ "$GUARD_STATUS" -ne 0 ]]; then
  printf '%s\n' "$OUT" >&2
  fail "cas 1 : un diff sans chaîne utilisateur est refusé (code $GUARD_STATUS) — critère 1 de #7482"
fi
echo "ok: cas 1 vert (aucune réécriture de code technique exigée)"
for motif in 'form[key]' 'bg-emerald-500' 'item.x == null' 'options.0.label' 'settings.billing.title' '(min-width: 1024px) 33vw, 100vw' '@context' '@type'; do
  expect_clean "$motif" "motif technique « $motif »"
done
expect_clean "d'indicateur d'étapes" "commentaire JSX français (apostrophes) — cas #7562"
expect_clean "sizes=\"" "attribut de dimension d'image (Image sizes) — audit vitrine 2026-09-16"
expect_clean 'Impossible de charger les données.' "repli FR d'un appel t(locale, ...) — cas #7675"
expect_clean 'Mon Logiciel' "repli FR d'un appel i18nT(locale, ...) — cas #8447"
expect_clean 'noopener noreferrer' "valeur technique de navigation rel — cas #8447"
expect_clean 'per_page=100' "query string d'API (listQuery) — cas #7675"
expect_clean '.csv,text/csv' "filtre de type de fichier (input accept) — #7776"
expect_clean 'Acces administrateur' "valeur du catalogue i18n kiosk (#7651)"
expect_clean 'PIN invalide.' "valeur du catalogue i18n kiosk (#7651)"
expect_clean 'Boite a outils Leopardo' "valeur du catalogue i18n Toolbox (mission Toolbox)"
expect_clean 'Free calculators, no account needed.' "valeur du catalogue i18n Toolbox (mission Toolbox)"
expect_clean 'Exploitation agricole' "label du catalogue de modules Expo (verticals/catalog.ts, #10260)"
expect_clean 'Elevage, parcelles et travaux' "sous-titre du registre d'ecrans Expo (verticals/screens.ts, #10260)"
expect_clean 'Aucun lot d elevage enregistre.' "etat vide du registre d'ecrans Expo (verticals/screens.ts, #10260)"
expect_clean '[admin-dashboard] VITE_API_URL is not set' "diagnostic développeur préfixé [composant] (#7842)"
expect_clean 'system-ui, sans-serif' "pile de polices CSS (font-family d'un avatar SVG local) — #8000"
expect_clean 'a[href], button:not([disabled])' "sélecteur CSS de focus-trap (mission vitrine)"
expect_clean '(prefers-reduced-motion: reduce)' "media query CSS (mission vitrine)"
# Cas 1octies — valeurs CSS de style inline (vitrines publiques, #9577) : les
# raccourcis de marge/padding et les fonctions de grille sont des constantes de
# mise en page, jamais du texte utilisateur. Contre-contrôle : une phrase à
# virgule reste flaggée (voir cas 2).
expect_clean '0.7rem 1.2rem' "raccourci de padding inline (vitrines publiques) — #9577"
expect_clean '2rem 1.25rem 4rem' "raccourci de padding à trois valeurs (vitrines publiques) — #9577"
expect_clean 'repeat(auto-fill, minmax(17rem, 1fr))' "grille CSS auto-fill/minmax (vitrines publiques) — #9577"
expect_clean 'clamp(2rem, 6vw, 4.5rem) 1.25rem' "padding avec clamp() (vitrines publiques) — #9577"
expect_clean 'text/csv;charset=utf-8' "type MIME d'un Blob (export CSV Toolbox) — #9569"
expect_clean 'text/plain;charset=utf-8' "type MIME d'un Blob (export texte Toolbox) — #9569"
expect_clean '\r\n' "separateur de lignes CRLF de l'export CSV (RFC 4180) — #9569"

# ── Cas 1bis : glyphes SVG (attributs de géométrie) → VERT ───────────────────
# Constat mesuré (2026-09-21, vitrine) : `d="M2 12h4l2.5-6 3 12 2.5-6h8"` était
# signalé comme texte utilisateur, alors que c'est une commande de tracé. Un
# attribut SVG ne porte jamais de texte affiché (le libellé reste hors du SVG).
REPO_SVG="$(new_repo svg)"
mkdir -p "$REPO_SVG/front/web-surfaces/web-tenant-showcase/src/components"
cat > "$REPO_SVG/front/web-surfaces/web-tenant-showcase/src/components/Glyphes.tsx" <<'TSX'
export function Glyphes() {
  return (
    <div className="flex items-center">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden="true">
        <path d="M2 12h4l2.5-6 3 12 2.5-6h8" />
        <circle cx="12" cy="12" r="3.2" />
        <ellipse cx="12" cy="12" rx="9" ry="4.2" />
      </svg>
    </div>
  )
}
TSX
git -C "$REPO_SVG" add -A
git -C "$REPO_SVG" commit -q -m "glyphes svg symboliques"
run_guard "$REPO_SVG"
if [[ "$GUARD_STATUS" -ne 0 ]]; then
  printf '%s\n' "$OUT" >&2
  fail "faux positif SVG : les attributs de géométrie (d, viewBox, cx…) sont du code, pas du texte utilisateur"
fi
for motif in 'M2 12h4l2.5-6' 'viewBox="0 0 24 24"' 'cx="12"' 'strokeWidth'; do
  expect_clean "$motif" "attribut de géométrie SVG « $motif »"
done
echo "ok: cas 1bis vert (tracés SVG non signalés)"

# ── Cas 2 : code technique + vrais textes utilisateur → ROUGE ────────────────
REPO_TEXT="$(new_repo mixte)"
mkdir -p "$REPO_TEXT/front/web-surfaces/web-admin-dashboard/src/components" "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/app/checkout"
cat > "$REPO_TEXT/front/web-surfaces/web-admin-dashboard/src/components/TextesUtilisateur.vue" <<'VUE'
<template>
  <div>
    <input v-model="form[key]" />
    <span v-if="item.x == null">vide</span>
    <button title="Enregistrer la fiche">ok</button>
    <button aria-label="Supprimer le compte">x</button>
    <input placeholder="Nom de l'entreprise" />
    <MyDialog :label="'Champ obligatoire'" />
    <MyRow :key="`row-${row.id}`" :to="{ name: 'companies' }" />
  </div>
</template>
VUE
cat > "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/app/checkout/Checkout.client.tsx" <<'TSX'
export function Checkout() {
  const message = 'Votre espace est pret'
  // Contre-contrôle #8000 : un texte à virgule SANS famille générique CSS
  // ne doit pas être absorbé par le motif « pile de polices ».
  const greeting = 'Bonjour, le monde'
  return (
    <section className="flex items-center" aria-label="Recapitulatif du panier">
      <p>{message}{greeting}</p>
    </section>
  )
}
TSX
# Contre-contrôle : l'exemption Toolbox est limitée à data/ — un composant du
# module qui porte une chaîne utilisateur en dur reste signalé.
mkdir -p "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/modules/toolbox/components"
cat > "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/modules/toolbox/components/ToolboxForm.tsx" <<'TSX'
export function ToolboxForm() {
  const label = 'Calculer le montant total';
  return <span>{label}</span>;
}
TSX
git -C "$REPO_TEXT" add -A
git -C "$REPO_TEXT" commit -q -m "textes utilisateur + code technique"
# Contre-contrôle #10260 : l'exemption des registres Expo est limitee a
# catalog.ts / screens.ts — une chaine en dur dans un ECRAN reste signalee.
mkdir -p "$REPO_TEXT/front/mobile_expo/leopardo_mobile_expo/src/screens/modules"
cat > "$REPO_TEXT/front/mobile_expo/leopardo_mobile_expo/src/screens/modules/FarmExtraScreen.tsx" <<'TSX'
export function FarmExtraScreen() {
  const label = 'Ajouter un lot d elevage';
  return <span>{label}</span>;
}
TSX
git -C "$REPO_TEXT" add -A
git -C "$REPO_TEXT" commit -q -m "chaine en dur dans un ecran Expo (contre-controle #10260)"
run_guard "$REPO_TEXT"
if [[ "$GUARD_STATUS" -eq 0 ]]; then
  fail "cas 2 : des chaînes utilisateur en dur ne sont pas détectées — critère 2 de #7482"
fi
echo "ok: cas 2 rouge (violations détectées)"
expect_flagged 'Enregistrer la fiche' "attribut statique title"
expect_flagged 'Supprimer le compte' "attribut statique aria-label (texte multi-mots)"
expect_flagged "Nom de l'entreprise" "attribut statique placeholder (apostrophe)"
expect_flagged 'Champ obligatoire' "littéral DANS une expression liée :label"
expect_flagged 'Votre espace est pret' "littéral de script Next.js"
expect_flagged 'Recapitulatif du panier' "attribut statique aria-label (TSX)"
expect_flagged 'Bonjour, le monde' "texte à virgule sans famille générique — pas une pile de polices (#8000)"
expect_flagged 'Calculer le montant total' "chaîne en dur dans un composant Toolbox (hors data/) — l'exemption est scopée"
expect_flagged 'Ajouter un lot d elevage' "chaîne en dur dans un ecran Expo (hors registres) — l'exemption est scopée (#10260)"
for motif in 'form[key]' 'item.x == null' 'flex items-center' 'companies'; do
  expect_clean "$motif" "motif technique « $motif » (cas 2)"
done

# ── Cas 2b : directives d'en-tête HTTP (#8700) ────────────────────────────────
# La route `/api/status` pose `'Cache-Control': 'no-store, max-age=0'` pour
# interdire la mise en cache d'un statut instantané. Le motif « texte à virgule »
# l'a signalé comme une phrase utilisateur : une garde qui fait réécrire du code
# correct est une garde qu'on contourne (#7482, encore).
# Le contre-contrôle ci-dessous vérifie que l'exception ne s'ouvre PAS à une
# énumération de mots quelconques — sinon on aurait remplacé un faux positif par
# une fuite silencieuse.
mkdir -p "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/app/api/status"
cat > "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/app/api/status/route.ts" <<'TSX'
export async function GET() {
  const cacheDirective = 'no-store, max-age=0'
  const revalidation = 'public, max-age=60'
  // Contre-contrôle : deux mots à virgule qui ne sont pas des directives HTTP.
  const greeting = 'Bonjour, le monde'
  return { cacheDirective, revalidation, greeting }
}
TSX
git -C "$REPO_TEXT" add -A
git -C "$REPO_TEXT" commit -q -m "directives d'en-tete HTTP (#8700)"
run_guard "$REPO_TEXT"
for motif in 'no-store, max-age=0' 'public, max-age=60'; do
  expect_clean "$motif" "directive d'en-tête HTTP « $motif » (#8700)"
done
expect_flagged 'Bonjour, le monde' "contre-contrôle : énumération à virgule non-HTTP reste flaggée (#8700)"

# ── Cas 2c : valeurs de style CSS inline (#9594) ─────────────────────────────
# Les primitives de rendu des vitrines publiques posent des ombres et des
# transitions en style inline :
#   boxShadow: '0 1px 2px rgba(15, 23, 42, 0.04)'
#   transition: 'box-shadow 120ms ease, transform 120ms ease'
# Ce sont des valeurs de style, jamais du texte utilisateur. Le contre-contrôle
# vérifie que l'exception ne s'ouvre pas à une phrase quelconque.
mkdir -p "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/components"
cat > "$REPO_TEXT/front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/kernel/components/SurfacePrimitives.tsx" <<'TSX'
export function SurfaceCard() {
  const shadow = '0 1px 2px rgba(15, 23, 42, 0.04)'
  const transition = 'box-shadow 120ms ease, transform 120ms ease'
  // Contre-contrôle : une vraie phrase utilisateur reste détectée.
  const label = 'Réserver maintenant votre séjour'
  return { shadow, transition, label }
}
TSX
git -C "$REPO_TEXT" add -A
git -C "$REPO_TEXT" commit -q -m "valeurs de style CSS inline (#9594)"
run_guard "$REPO_TEXT"
for motif in '0 1px 2px rgba(15, 23, 42, 0.04)' 'box-shadow 120ms ease, transform 120ms ease'; do
  expect_clean "$motif" "valeur de style CSS « $motif » (#9594)"
done
expect_flagged 'Réserver maintenant votre séjour' "contre-contrôle : phrase utilisateur reste flaggée (#9594)"

# ── Cas 2d : gabarits de query string (#10098) ───────────────────────────────
# L'écran cuisine de la PWA Edge passe le nom du paramètre d'URL attendu comme
# ARGUMENT d'une fonction de copie :
#   t.kdsMissingBranchHint('?branch_id=<id>')
# C'est un nom de paramètre, jamais du texte utilisateur. Le contre-contrôle
# vérifie que l'exception ne s'ouvre pas à une phrase commençant par « ? ».
mkdir -p "$REPO_TEXT/front/web-surfaces/web-offline/src/app/kitchen"
cat > "$REPO_TEXT/front/web-surfaces/web-offline/src/app/kitchen/page.tsx" <<'TSX'
const BRANCH_ID_PARAM = '?branch_id=<id>'
const PAGED = '?page={n}&size=20'
// Contre-contrôle : une vraie phrase utilisateur reste détectée.
const label = 'Ouvrez cet écran pour choisir la succursale'
export default function KitchenPage() {
  return { BRANCH_ID_PARAM, PAGED, label }
}
TSX
git -C "$REPO_TEXT" add -A
git -C "$REPO_TEXT" commit -q -m "gabarits de query string (#10098)"
run_guard "$REPO_TEXT"
for motif in '?branch_id=<id>' '?page={n}&size=20'; do
  expect_clean "$motif" "gabarit de query string « $motif » (#10098)"
done
expect_flagged 'Ouvrez cet écran pour choisir la succursale' "contre-contrôle : phrase utilisateur reste flaggée (#10098)"

# ── Cas 3 : le message d'erreur dit quoi faire (critère 3) ───────────────────
if ! printf '%s\n' "$OUT" | grep -qF 'catalogue i18n'; then
  printf '%s\n' "$OUT" >&2
  fail "cas 3 : le message d'erreur ne dit pas quoi faire (critère 3 de #7482)"
fi
echo "ok: cas 3 — le message d'erreur est actionnable"

echo "PASS : check-i18n-diff-test.sh"
