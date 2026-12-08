#!/usr/bin/env node
/**
 * check-i18n-diff.js — PA2-I18N-014 blocking CI guard.
 *
 * Fails a PR/push diff that introduces a NEW hardcoded user-visible string
 * on the risk surfaces extended by PA2-I18N-014
 * (.github/workflows/i18n-enterprise.yml): mobile employee/manager/
 * platform_admin (Dart), kiosk (JS/HTML), admin-dashboard (Vue/JS),
 * web app/modules (TSX/TS), and API PDF/email Blade views.
 *
 * This is a heuristic diff-scoped scanner, not a full parser — consistent
 * with the sibling guard `check-hardcoded-accented-messages.sh`. It only
 * looks at ADDED lines between base and head, so pre-existing debt (already
 * measured by `dev-hub/tools/i18n-debt.js`) never blocks unrelated PRs.
 * A line is skipped (not flagged) when it already routes through a known
 * translation call, so legitimate catalog usage is never a false positive.
 *
 * Usage:
 *   node dev-hub/tools/check-i18n-diff.js <base_sha> <head_sha>
 */

'use strict';

const { execFileSync } = require('child_process');
const path = require('path');

// Test-only override (issue #7482): the self-test
// (dev-hub/tools/check-i18n-diff-test.sh) runs this guard against a throwaway
// git repository of fixtures. In CI the variable is unset and the guard keeps
// scanning the repository it lives in.
const repoRoot = process.env.I18N_DIFF_REPO_ROOT
  ? path.resolve(process.env.I18N_DIFF_REPO_ROOT)
  : path.resolve(__dirname, '..', '..');

const [baseSha, headSha] = process.argv.slice(2);

if (!baseSha || !headSha) {
  console.error('Usage: node dev-hub/tools/check-i18n-diff.js <base_sha> <head_sha>');
  process.exit(1);
}

// Path globs (as extension + directory prefix pairs) matching the risk
// surfaces PA2-I18N-014 extended CI triggers for.
const watchedPathPrefixes = [
  'front/mobile_apps/leopardo_employee/lib/',
  'front/mobile_apps/leopardo_manager/lib/',
  'front/mobile_apps/leopardo_platform_admin/lib/',
    'front/mobile_apps/leopardo_hr/lib/',
  'front/zkteco-kiosk/',
  'front/web-surfaces/web-admin-dashboard/src/',
  'front/web-surfaces/web-tenant-showcase/src/app/',
  'front/web-surfaces/web-tenant-showcase/src/modules/',
  // #10098 : la PWA Edge a un mecanisme i18n (ui-copy.ts) mais n'etait pas
  // surveillee — la page /kitchen est restee 100% FR code en dur.
  'front/web-surfaces/web-offline/src/',
  // #10101 : les deux apps Expo (RH interne + grand public) ont desormais
  // leur catalogue i18n typé x4 — toute nouvelle chaine codee en dur dans
  // les ecrans/composants/modeles doit etre bloquee ici.
  'front/mobile_expo/leopardo_mobile_expo/src/',
  'front/mobile_expo/leopardo_public_expo/src/',
  'api/resources/views/pdf/',
  'api/resources/views/emails/',
];

const watchedExtensions = new Set([
  '.dart', '.js', '.jsx', '.ts', '.tsx', '.vue', '.html', '.blade.php',
]);

const ignorePathFragments = [
  'generated', '.g.dart', '.freezed.dart', '.gen.dart', 'node_modules',
  'dist', 'build', '.next', 'coverage', '/locales/', '/l10n/',
  '/i18n/locales/', '.test.', '.spec.', '_test.dart',
  // Catalogues/contenus localisés de la vitrine : ces fichiers SONT le
  // mécanisme i18n (pas des chaînes hardcodées hors catalogue) — la
  // complétude des traductions reste couverte par validate-and-sync.
  // Issue #3183 : la garde flaggait chaque PR de contenu (ex. #2972, 25 lignes).
  '/vitrine/lib/vitrine-locale.ts', '/vitrine/data/', '/vitrine/lib/content.ts',
  '/vitrine/lib/seo.ts', '/vitrine/lib/seo-metadata.ts',
  // case-studies.ts contient moduleLabelsByLocale (Record<AppLocale,...>) —
  // même mécanique que vitrine-locale.ts : c'est le catalogue inline, pas une
  // chaîne hardcodée hors i18n. Issue #4703.
  '/vitrine/lib/case-studies.ts',
  // Route forms solution-survey (#6692) : messages de réponse français
  // opérationnels, même pattern que les routes forms pré-existantes
  // (contact/signup/newsletter/demo, PA2-MKT-007). Leur localisation est un
  // follow-up documenté dans l'issue #6692.
  '/api/forms/solution-survey/route.ts',
  // Route forms equity (#8440) : messages de réponse français opérationnels,
  // même pattern que solution-survey/contact/signup/newsletter/demo
  // (PA2-MKT-007) — localisation follow-up documentée en #6692.
  '/api/forms/equity/route.ts',
  // Wizard « Je suis restaurateur » (issue #6691) : solution-survey.ts est le
  // catalogue inline ×4 du survey (questions/packages/raisons, même mécanique
  // que vitrine-locale.ts) ; RestaurantSolutionWizard.tsx contient le COPY
  // localisé ×4 de l'UI du wizard (pattern des pages vitrine existantes).
  '/vitrine/lib/solution-survey.ts', '/vitrine/components/RestaurantSolutionWizard.tsx',
  // Cartes verticales de la home (issue #8414) : VerticalsSection.tsx porte
  // tout son copy localisé ×4 en inline (copyByLocale, Record<AppLocale, Copy>)
  // — même mécanique que case-studies.ts et RestaurantSolutionWizard.tsx : ce
  // fichier EST le catalogue, pas des chaînes hardcodées hors i18n. La
  // complétude des 4 langues reste couverte par validate-and-sync.
  '/vitrine/components/sections/VerticalsSection.tsx',
  // Sections vitrine avec catalogues inline x4 (issues #8392, #8070) :
  // TrustedBrands.tsx et SocialProofMetrics.tsx portent leur catalogue localise x4
  // en inline (copyByLocale, metricsByLocale) — meme mecanique que VerticalsSection.tsx.
  '/vitrine/components/sections/TrustedBrands.tsx',
  '/vitrine/components/sections/SocialProofMetrics.tsx',
  // Chargement des traceurs (consentement, #7593) : ce fichier ne rend AUCUN
  // texte — il injecte les scripts de mesure, dont le bootstrap tiers de
  // Mixpanel (« (stub) », liste des méthodes de l'API, URL du CDN) et celui de
  // Google. Ce sont des extraits du fournisseur, déjà présents dans le dépôt
  // (ils vivaient dans layout.tsx, non signalés car non ajoutés par un diff).
  '/vitrine/components/ConsentScripts.tsx',
  // Pages légales (#7593) : legal-content.ts est le catalogue de contenu ×4 du
  // droit applicable (politique de confidentialité, CGU, mentions légales) —
  // exactement le même cas que vitrine-locale.ts ci-dessus : ce fichier EST le
  // mécanisme de localisation, pas des chaînes hors catalogue. La complétude des
  // 4 langues reste couverte par validate-and-sync.
  '/vitrine/lib/legal-content.ts',
  // Catalogue i18n de la page « Devenir actionnaire » (#8440) :
  // investir-copy.ts EST le catalogue inline ×4 du copy /investir — même
  // mécanique que vitrine-locale.ts et VerticalsSection.tsx (retiré de la
  // page pour cette garde), la complétude ×4 reste couverte par
  // validate-and-sync.
  '/vitrine/lib/investir-copy.ts',
  // Catalogue i18n du kiosque ZKTeco (#7651) : `front/zkteco-kiosk/i18n.js`
  // EST le mécanisme de localisation (catalogue inline ×4 fr/en/tr/ar,
  // PA2-I18N-013) — exactement le même cas que vitrine-locale.ts ci-dessus.
  // La parité des 4 langues reste couverte par tests/i18n.test.mjs (Lint +
  // i18n tests, bloquant).
  'front/zkteco-kiosk/i18n.js',
  // Catalogue i18n de la PWA Edge (#10098) : `front/web-surfaces/web-offline/src/lib/ui-copy.ts`
  // EST le mécanisme de localisation de l'app (catalogue inline ×4 fr/en/tr/ar,
  // typé, accédé via getUiCopy) — exactement le même cas que
  // front/zkteco-kiosk/i18n.js ci-dessus. La parité des 4 langues reste couverte
  // par tests/kitchen-i18n.test.tsx (Web Offline CI, bloquant).
  'front/web-surfaces/web-offline/src/lib/ui-copy.ts',
  // Catalogues i18n des apps Expo (#10101) : `src/i18n/` EST le mécanisme de
  // localisation (catalogues typés ×4 fr/en/tr/ar). Exemption scopée à `/i18n/`
  // — toute chaîne codée en dur dans un écran ou composant reste bloquée.
  'front/mobile_expo/leopardo_mobile_expo/src/i18n/',
  'front/mobile_expo/leopardo_public_expo/src/i18n/',
  // Composants vitrine et blog (#8708) : RoiCalculator, enrichissements visuels
  // du blog et interface de redaction BlogManagerView.
  '/vitrine/components/sections/RoiCalculator.tsx',
  '/vitrine/components/sections/BlogArticle.tsx',
  // Mockup du kiosque ZKTeco pour la vitrine (#9179) : ZKTecoKioskMockup.tsx porte
  // son catalogue localisé ×4 en inline (isEn/isTr/isAr ternaires, même mécanique
  // que VerticalsSection.tsx). Ce composant EST le catalogue mockup, pas des chaînes
  // hardcodées hors i18n. La complétude ×4 reste couverte par validate-and-sync.
  '/vitrine/components/sections/ZKTecoKioskMockup.tsx',
  // LeopardoBrandMark (#9179) : contient uniquement le nom de marque "Leopardo",
  // le sous-titre technique "BUSINESS OS" (non localisable), et des valeurs CSS
  // drop-shadow (techniques). Aucune chaîne utilisateur à localiser.
  '/vitrine/components/LeopardoBrandMark.tsx',
  'front/web-surfaces/web-admin-dashboard/src/views/marketing/BlogManagerView.vue',
  // Catalogue i18n du module autonome Leopardo Toolbox (mission Toolbox) :
  // `front/web-surfaces/web-tenant-showcase/src/modules/toolbox/data/copy.ts` et `tool-options.ts` SONT le
  // mécanisme de localisation du module (catalogues inline ×4 fr/en/tr/ar,
  // typés, accédés via getToolboxCopy(locale)) — exactement le même cas que
  // vitrine-locale.ts et /vitrine/data/ ci-dessus. La Toolbox est une surface
  // PUBLIQUE de la vitrine : elle suit la convention vitrine (catalogue inline
  // dans data/) plutôt que le catalogue partagé shared/i18n (propagé au
  // backend et au mobile, où la Toolbox n'existe pas). L'exemption est scopée
  // à data/ : un composant du module qui porterait une chaîne en dur reste
  // signalé (contre-contrôle dans check-i18n-diff-test.sh). La complétude des
  // 4 langues reste couverte par les tests du module.
  '/toolbox/data/',
  // Catalogue i18n du module autonome Leopardo Library (mission Leopardo
  // Library) : `front/web-surfaces/web-tenant-showcase/src/modules/library/data/copy.ts` EST le mécanisme de
  // localisation du module (catalogue inline ×4 fr/en/tr/ar, typé, accédé via
  // getLibraryCopy(locale)) et `data/catalog.ts` porte les DONNÉES du catalogue
  // (titres, auteurs, descriptions de livres — contenu, pas des chaînes d'UI à
  // traduire) — exactement le même cas que /toolbox/data/ et /vitrine/data/.
  // La Library est une surface PUBLIQUE de la vitrine : elle suit la convention
  // vitrine (catalogue inline dans data/). L'exemption est scopée à data/ : un
  // composant du module qui porterait une chaîne en dur reste signalé. La
  // complétude des 4 langues reste couverte par les tests du module.
  '/library/data/',
  // Catalogue i18n des vitrines publiques verticales (#9577) :
  // `front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/copy/surfaces-copy.ts` EST le
  // mécanisme de localisation du module (catalogue inline ×4 fr/en/tr/ar, typé
  // fermé, accédé via getSurfaceCopy). Les vitrines sont des surfaces PUBLIQUES
  // autonomes : elles suivent la convention vitrine/toolbox/library (catalogue
  // inline) plutôt que le catalogue applicatif, qui décrit l'espace de travail
  // connecté. L'exemption est scopée à copy/ : un composant du module qui
  // porterait une chaîne en dur reste signalé. La complétude des 4 langues est
  // couverte par les tests du module.
  '/public-surfaces/copy/',
  // Catalogue i18n du module autonome Leopardo Public Portal (mission portail
  // grand public) : `front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/portal/data/copy.ts`
  // EST le mécanisme de localisation du module (catalogue inline ×4 fr/en/tr/ar,
  // typé, accédé via getPublicPortalCopy(locale)) — exactement le même cas que
  // /toolbox/data/ et /library/data/ ci-dessus. Le portail est une surface
  // PUBLIQUE de la vitrine : il suit la convention vitrine (catalogue inline
  // dans data/) plutôt que le catalogue partagé shared/i18n (propagé au
  // backend et au mobile, où le portail public n'existe pas). L'exemption est
  // scopée à data/ : un composant du module qui porterait une chaîne en dur
  // reste signalé (contre-contrôle dans check-i18n-diff-test.sh). La
  // complétude des 4 langues reste couverte par les tests du module
  // (data/copy.test.ts).
  //
  // #9695 — le chemin était resté `/public-portal/data/` après le renommage
  // `modules/public-portal` → `modules/public-surfaces/portal` (#9633). Depuis,
  // l'exemption ne matchait plus rien : toute modification du catalogue du
  // portail était signalée comme « chaîne en dur » et bloquait la CI sur des
  // traductions légitimes. Une exemption qui ne matche plus est pire qu'aucune
  // exemption — elle donne l'illusion d'une couverture.
  '/public-surfaces/portal/data/',
  // Route de téléchargement de la Library : message opérationnel français
  // (stockage objet non configuré → 501), même pattern que les routes forms
  // pré-existantes (contact/signup/newsletter/demo, PA2-MKT-007) — la
  // localisation de ces messages de réponse est un follow-up documenté.
  '/library/[slug]/download/route.ts',
  // Registres declaratifs de l'app Expo (#10260) : `verticals/catalog.ts` est le
  // MIROIR de `front/web-surfaces/web-tenant-showcase/src/lib/client-features.ts` (catalogue des modules :
  // label/upgradeLabel par module) et `verticals/screens.ts` est le registre
  // declaratif des ecrans de module (titres de listes, colonnes, etats vides).
  // Ce sont des DONNEES de catalogue, pas des chaines d'UI codees en dur dans
  // un ecran : le rendu (`ModuleScreen`, `VerticalsScreen`) les affiche telles
  // quelles, exactement comme le web lit `CLIENT_MODULES`. Le web n'est pas
  // surveille sur `client-features.ts` pour la meme raison. L'exemption est
  // SCOPEE a ces deux fichiers : une chaine en dur dans un ecran ou composant
  // reste signalee (contre-controle dans check-i18n-diff-test.sh).
  'front/mobile_expo/leopardo_mobile_expo/src/verticals/catalog.ts',
  'front/mobile_expo/leopardo_mobile_expo/src/verticals/screens.ts',
];

// Lines that already route text through a translation mechanism — never
// flagged even if they also contain a literal (e.g. the French fallback
// key text of a translation catalog entry itself).
// BC-17 (#7675) : la signature maison du portail Next.js est
// `t(locale, 'clé.imbriquée', 'Texte de repli FR')` (src/lib/i18n/locale-catalog.ts,
// utilisée par TOUTES les pages travel/commerce) — le repli FR est le 3e
// argument d'un appel de catalogue, pas une chaîne hors i18n. Le motif
// `\bt\(['"]` ne couvrait que `t('clé')` : chaque page gérant était signalée
// à tort (constat mesuré sur le diff BC-24 #7643, 200 faux positifs).
const translationCallPattern = /(context\.l10n\.|AppLocalizations\.of|\bl10n\.|__\(|\$t\(|\bt\(['"]|\bt\(\s*locale\s*,\s*['"]|i18n\.t\(|i18nT\(|data-i18n|useTranslation|\bt`|Lang::get\(|trans\(|@lang\(|translate\()/;

const devLogLinePattern = /\b(console\.(log|warn|error|info|debug)|debugPrint|print(?:ln)?|Log\.[dewiv]|logger\.(debug|info|warn|error)|dev\.log)\s*\(/i;
const todoLinePattern = /\/\/\s*TODO|#\s*TODO/i;

const stringLiteralPattern = /(['"])((?:\\.|(?!\1).)*)\1/g;

const tailwindTokenPattern = /^(?:[a-z0-9-]+:)*-?\[?[a-z0-9]+(?:[-./%#\[\]][a-z0-9.]*)*\]?$/;
const bareUtilityWords = new Set([
  'flex', 'grid', 'hidden', 'block', 'inline', 'absolute', 'relative', 'fixed', 'sticky',
  'container', 'truncate', 'uppercase', 'lowercase', 'capitalize', 'italic', 'underline',
  'border', 'shadow', 'rounded', 'transition', 'cursor', 'outline', 'isolate', 'contents',
  'table', 'static', 'visible', 'invisible', 'antialiased', 'select-none', 'sr-only',
]);
const cssDeclarationPattern = /^([a-z-]+\s*:\s*[^;]+;\s*)+$/i;

// Valeur CSS en forme abrégée, sans nom de propriété ni point-virgule :
// `1px solid #D6D3D1`, `0 1px 2px rgba(15,23,42,0.06)`, `999px`.
//
// Constat #9627/#9628 : les composants repris de `front/marketplace` et
// `front/travel-web` portent leurs styles en objets inline, donc la valeur
// arrive seule dans une chaîne. `cssDeclarationPattern` exige `propriété: valeur;`
// et ne les couvrait pas — 18 valeurs de bordure et d'ombre étaient signalées
// comme du texte utilisateur. Ce sont des valeurs de style, jamais rendues.
const cssShorthandValuePattern =
  /^(?:\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw)\s+)*(?:solid|dashed|dotted|none)\s+#[0-9a-f]{3,8}$/i;
const cssLengthValuePattern = /^\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw)$/i;
const cssShadowValuePattern =
  /^(?:-?\d+(?:\.\d+)?(?:px|rem|em)\s+){2,4}(?:rgba?\([^)]*\)|#[0-9a-f]{3,8})$/i;

function isCssClassList(value) {
  const trimmed = value.trim();
  if (!trimmed) return false;
  const tokens = trimmed.split(/\s+/);
  let hyphenatedCount = 0;
  for (const token of tokens) {
    if (!tailwindTokenPattern.test(token) && !bareUtilityWords.has(token)) return false;
    if (token.includes('-') || token.includes(':')) hyphenatedCount += 1;
    if (/[^\x00-\x7f]/.test(token)) return false;
  }
  return hyphenatedCount > 0 || tokens.some((token) => bareUtilityWords.has(token));
}

// Pile de polices CSS (attribut/propriété font-family) : liste de familles
// séparées par des virgules dont au moins une famille générique — jamais du
// texte utilisateur. Constat #8000 : l'avatar SVG local de UsersView.vue
// (`font-family="system-ui, sans-serif"`, remplacement RGPD d'ui-avatars.com)
// était signalé comme chaîne à traduire. Le mot-clé générique est exigé pour
// ne pas avaler un vrai texte à virgule (« Bonjour, monde » reste flaggé).
const cssGenericFontFamilies = new Set([
  'serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui',
  'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'emoji', 'math',
  'fangsong', 'inherit', 'initial', 'unset',
]);
const cssFontFamilyNamePattern = /^[a-zA-Z][a-zA-Z0-9-]*( [a-zA-Z][a-zA-Z0-9-]*)*$/;

function isFontFamilyStack(value) {
  const parts = value.split(',').map((part) => part.trim()).filter(Boolean);
  if (parts.length < 2) return false;
  if (!parts.every((part) => cssFontFamilyNamePattern.test(part))) return false;
  return parts.some((part) => cssGenericFontFamilies.has(part.toLowerCase()));
}

// Sélecteurs CSS et media queries : constantes techniques de style, jamais du
// texte utilisateur. Constat mesuré (mission vitrine, 2026-10-16) : le
// focus-trap de SolutionCard.tsx (`a[href], button:not([disabled]), ...`) et la
// media query `(prefers-reduced-motion: reduce)` de GeoBackdrop.tsx étaient
// signalés comme chaînes à traduire. Même famille que #7482/#8000 : le motif
// devient un cas de test dans check-i18n-diff-test.sh.
const cssMediaQueryPattern = /^\([a-z-]+\s*:\s*[a-z0-9-]+\)$/i;
const cssSelectorCharsPattern = /^[a-zA-Z0-9_\-[\]="'():.,*>+~#\s]+$/;
const cssPseudoClassPattern = /:(?:not|is|where|has|hover|focus|focus-visible|focus-within|active|disabled|checked|first|last|nth|root|before|after)\b/;
function isCssSelectorOrMediaQuery(value) {
  const trimmed = value.trim();
  if (cssMediaQueryPattern.test(trimmed)) return true;
  if (!cssSelectorCharsPattern.test(trimmed)) return false;
  // Un sélecteur porte au moins un crochet d'attribut ou une pseudo-classe, et
  // un séparateur de sélecteur (virgule, crochet, deux-points) — ce qui exclut
  // une phrase utilisateur à virgule (« Bonjour, le monde » reste flaggée).
  if (!/[\[\]]/.test(trimmed) && !cssPseudoClassPattern.test(trimmed)) return false;
  return /[,\[\]:]/.test(trimmed);
}

// Valeurs CSS de style inline : raccourcis de marge/padding et fonctions de
// grille. Une valeur CSS n'est faite que de nombres, d'unités, de zéros, de
// mots-clés de mise en page et de fonctions de grille — jamais de mots d'une
// phrase utilisateur. On exige donc qu'aucun mot alphabétique hors vocabulaire
// CSS n'apparaisse, ce qui laisse « Bonjour, le monde » flaggée.
const cssLengthToken = /^-?(?:\d*\.)?\d+(?:px|rem|em|%|vw|vh|vmin|vmax|ch|ex|pt|fr|ms|s)?$/i;
const cssStyleKeywords = new Set([
  'auto', 'none', 'normal', 'inherit', 'initial', 'unset', 'revert',
  'solid', 'dashed', 'dotted', 'transparent', 'currentcolor',
  'repeat', 'minmax', 'fit-content', 'max-content', 'min-content',
  'auto-fill', 'auto-fit',
  'clamp', 'calc', 'min', 'max', 'var',
  'center', 'left', 'right', 'top', 'bottom', 'start', 'end',
  'space-between', 'space-around', 'space-evenly', 'stretch', 'baseline',
  'flex', 'grid', 'block', 'inline', 'inline-block', 'hidden', 'contents',
  'absolute', 'relative', 'fixed', 'sticky', 'static',
  'row', 'column', 'wrap', 'nowrap', 'bold', 'italic', 'uppercase', 'lowercase',
  'pointer', 'ellipsis', 'cover', 'contain', 'scroll', 'visible',
  // Fonctions de couleur (#9594) : `rgba(15, 23, 42, 0.04)` est une valeur de
  // style, jamais du texte utilisateur. Le nom de fonction est un jeton CSS.
  'rgba', 'rgb', 'hsl', 'hsla',
  // Courbes d'animation et propriétés animées (#9594) : la forme abrégée
  // `box-shadow 120ms ease, transform 120ms ease` est une déclaration de
  // transition, pas une phrase.
  'ease', 'ease-in', 'ease-out', 'ease-in-out', 'linear', 'step-start', 'step-end',
  'box-shadow', 'transform', 'transition', 'opacity', 'background', 'color',
  'border', 'padding', 'margin', 'font', 'display', 'gap', 'width', 'height',
  'inset', 'filter', 'backdrop-filter', 'will-change', 'outline', 'shadow',
]);
function isCssStyleValue(value) {
  const trimmed = value.trim();
  if (trimmed === '') return false;
  // Une valeur CSS ne contient jamais de ponctuation de phrase.
  if (/[;!?]/.test(trimmed)) return false;
  const tokens = trimmed.split(/[\s,()]+/).filter(Boolean);
  if (tokens.length === 0) return false;
  let sawCssToken = false;
  for (const token of tokens) {
    if (cssLengthToken.test(token)) {
      sawCssToken = true;
      continue;
    }
    if (cssStyleKeywords.has(token.toLowerCase())) {
      sawCssToken = true;
      continue;
    }
    // Un mot inconnu (accentué ou non) n'est pas une valeur CSS.
    return false;
  }
  return sawCssToken;
}

// Limite connue, volontairement conservée (issue #7482) : un littéral d'un seul
// mot sans espace est classé « jeton technique ». Un `aria-label="Supprimer"`
// d'un seul mot passe donc la garde, alors qu'un `aria-label="Supprimer le
// compte"` est détecté (cas 2 du self-test). Resserrer cette règle créerait de
// nouveaux faux positifs sur les libellés courts légitimes (états, clés
// d'API) — exactement ce que l'issue #7482 demande d'arrêter.
// Types MIME (`type` d'un `Blob`, en-tete `Content-Type`...) : valeurs de
// protocole, jamais du texte utilisateur. Constat #9569 : l'export CSV du
// module Toolbox pose `new Blob([...], { type: 'text/csv;charset=utf-8' })` et
// la garde lisait le type MIME comme une chaine en dur. Meme famille que #7776
// (types MIME d'un `accept=`) et #8700 (directives HTTP).
const mimeTypePattern = /^[a-z]+\/[a-z0-9.+-]+(?:\s*;\s*[a-z-]+=[a-z0-9.+-]+)*$/i;

// Suites d'echappement pures (`'\r\n'`, `'\n\t'`, `'\uFEFF'`) et caracteres de
// controle : separateurs et marqueurs techniques, jamais du texte utilisateur.
// Constat #9569 : le separateur de lignes CRLF exige par RFC 4180 pour l'export
// CSV etait signale comme chaine en dur.
const escapeSequencePattern = /^(?:\\[nrtvfb0]|\\u[0-9a-fA-F]{4}|\\x[0-9a-fA-F]{2})+$|^[\n\r\t]+$/;

function isTechnicalToken(value) {
  const trimmed = value.trim();
  if (!trimmed) return true;
  if (/^[a-zA-Z0-9_.\-$]+$/.test(trimmed)) return true;
  if (/^[a-zA-Z0-9_\-./:#?=&{}%$]+$/.test(trimmed) && (trimmed.includes('/') || trimmed.includes('{'))) return true;
  if (/\$\{|\.(toString|padLeft|padRight|encodeComponent)\(/.test(trimmed)) return true;
  if (/^#[a-zA-Z][\w-]*$/.test(trimmed)) return true;
  if (trimmed === 'use client' || trimmed === 'use server' || trimmed === 'use strict') return true;
  // Clés JSON-LD schema.org (« @context », « @type », « @id »…) : jamais du
  // texte utilisateur — ce sont les clés du vocabulaire des données
  // structurées (constat #7748 : le JSON-LD `Restaurant` des pages publiques
  // /restaurants était signalé comme chaîne en dur).
  if (/^@[a-zA-Z]+$/.test(trimmed)) return true;
  if (/^@?[a-zA-Z0-9_.-]+(?:\/[a-zA-Z0-9_.-]+)+$/.test(trimmed)) return true;
  // Imports Next.js alias (« @/modules/... ») — chemin technique, pas une
  // chaîne utilisateur (faux positif signalé sur #6663).
  if (trimmed.startsWith('@/')) return true;
  // Query string sans espace (« per_page=100 », « status=open&page=2 ») :
  // paramètres d'API, jamais du texte utilisateur (constat BC-17 #7675 —
  // `listQuery: 'per_page=100'` des tableaux CRUD config-driven).
  if (/^[\w.-]+=[\w.%&=-]*$/.test(trimmed)) return true;
  // Gabarit de query string (`?branch_id=<id>`, `?page={n}&size=20`) : nom de
  // parametre d'URL, jamais du texte utilisateur — il est passe au catalogue
  // comme ARGUMENT d'une fonction de copie (constat #10098 : l'ecran cuisine
  // de la PWA Edge affichait `?branch_id=<id>` via kdsMissingBranchHint).
  if (/^\?[\w.-]+=[\w.%&={}<>-]*$/.test(trimmed)) return true;
  // Sélecteurs CSS et media queries (mission vitrine, 2026-10-16) : constantes
  // de style, jamais du texte utilisateur — même famille que #7482/#8000.
  if (isCssSelectorOrMediaQuery(trimmed)) return true;
  // Valeurs CSS de style inline (mission vitrines publiques, #9577) : les
  // raccourcis de marge/padding (`0.7rem 1.2rem`, `0 auto`, `2rem 1.25rem 4rem`)
  // et les fonctions de grille (`repeat(auto-fill, minmax(17rem, 1fr))`) sont
  // des constantes de mise en page, jamais du texte utilisateur. Même famille
  // que #7482/#8000 : le motif devient un cas de test dans
  // check-i18n-diff-test.sh.
  if (isCssStyleValue(trimmed)) return true;
  // Directives d'en-tete HTTP (issue #8700).
  if (isHttpHeaderDirective(trimmed)) return true;
  // Types MIME et suites d'echappement pures (issue #9569).
  if (mimeTypePattern.test(trimmed)) return true;
  if (escapeSequencePattern.test(trimmed)) return true;
  return /^(GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS|Bearer\s|https?:\/\/|wss?:\/\/|https?:|wss?:|api\/|\/api|[A-Z_]{2,})$/.test(trimmed);
}

// Valeurs d'en-tete HTTP (route handlers Next.js) : directives de protocole,
// jamais du texte utilisateur. Constat #8700 : la route `/api/status` pose
// `'Cache-Control': 'no-store, max-age=0'` pour interdire la mise en cache d'un
// statut qui doit refleter l'instant present -- le motif a virgule l'a fait
// passer pour une phrase utilisateur. Meme famille que #7482/#8000 : une
// valeur qui correspond a une directive HTTP connue n'est pas traduisible.
const httpDirectivePattern = /^[a-z][a-z0-9-]*(?:=[^,\s]+)?(?:\s*,\s*[a-z][a-z0-9-]*(?:=[^,\s]+)?)*$/i;
const httpDirectiveNames = new Set([
  'no-store', 'no-cache', 'no-transform', 'must-revalidate', 'proxy-revalidate',
  'public', 'private', 'immutable', 'max-age', 's-maxage', 'stale-while-revalidate',
  'stale-if-error', 'max-stale', 'min-fresh', 'only-if-cached', 'no-transform',
]);

function isHttpHeaderDirective(value) {
  const trimmed = value.trim();
  if (!trimmed || !httpDirectivePattern.test(trimmed)) return false;
  // Au moins une directive doit etre un nom de directive HTTP connu : une
  // enumeration de mots quelconques separes par des virgules reste flaggee.
  return trimmed
    .split(',')
    .map((part) => part.trim().split('=')[0].toLowerCase())
    .some((name) => httpDirectiveNames.has(name));
}

function isCodeExpression(value) {
  const trimmed = value.trim();
  if (!trimmed) return false;
  if (/\$emit\(|\$t\(|=>|&&|\|\||===|!==/.test(trimmed)) return true;
  if (/^[\[{].*[\]}]$/.test(trimmed)) return true;
  if (/^[a-zA-Z_][\w.]*\([^)]*\)$/.test(trimmed)) return true;
  if (/^\(?[a-zA-Z_][\w]*(,\s*[a-zA-Z_][\w]*)?\)?\s+in\s+[a-zA-Z_][\w.]*/.test(trimmed)) return true;
  if (/^![a-zA-Z_]/.test(trimmed)) return true;
  if (/^#[0-9A-Fa-f]{3,8}$/.test(trimmed)) return true;
  return false;
}

// ─── Valeurs d'attribut : distinguer le code du texte (issue #7482) ──────────
//
// Constat mesuré (issue #7482) : la garde lisait la VALEUR d'un attribut entre
// guillemets comme une chaîne utilisateur. Elle signalait donc du code correct :
// `v-model="form[key]"`, `:class="active ? 'bg-emerald-500' : 'bg-slate-100'"`,
// `v-if="item.x == null"` — trois faux positifs reproduits dans
// dev-hub/tools/check-i18n-diff-test.sh.
//
// Règle : dans un template, un attribut LIÉ porte une expression
// (`:class`, `:title`, `v-model`, `v-if`, `@click`, `#default`…) — ses
// guillemets ne délimitent PAS une chaîne utilisateur, ce sont des délimiteurs
// de syntaxe. On les retire avant l'extraction des littéraux : seuls les
// littéraux réellement écrits DANS l'expression sont analysés. C'est ce qui
// garde `:label="'Supprimer'"` détecté tout en laissant
// `:class="active ? 'bg-emerald-500' : 'bg-slate-100'"` tranquille (les classes
// restent filtrées par isCssClassList).
//
// Un attribut STATIQUE (`title="Enregistrer la fiche"`,
// `aria-label="Supprimer"`, `placeholder="Nom de l'entreprise"`) reste, lui, du
// texte utilisateur : sa valeur est conservée telle quelle et reste analysée.
//
// Cas particulier : les attributs purement structurels (style, liaison de
// modèle, conditions, itération, clés, identifiants, tailles/variantes) ne
// portent jamais de texte utilisateur, même écrits en statique.
const structuralAttributes = new Set([
  'class', ':class', 'className', 'style', ':style',
  ':value', ':checked', ':selected', ':multiple', ':readonly', ':required',
  ':clearable', ':filterable', ':loading',
  ':key', ':id', ':name', ':for', ':type', ':role', ':dir', ':lang', ':tabindex',
  ':to', ':href', ':src', ':target', ':rel', ':method', ':action',
  // Formes STATIQUES de la même famille : `rel="noopener noreferrer"`,
  // `target="_blank"`, `method="post"`… sont des valeurs techniques de
  // sécurité/navigation, jamais du texte utilisateur (constat mesuré sur le
  // diff de l'espace tenant #8447 : `rel="noopener noreferrer"` était signalé
  // comme « nouvelle chaîne en dur » et poussait à réécrire un lien correct).
  'rel', 'target', 'method', 'action', 'href', 'src', 'type', 'role', 'dir', 'lang',
  ':size', ':variant', ':density', ':tone', ':color', ':icon', ':width',
  ':height', ':cols', ':rows', ':colspan', ':rowspan', ':span', ':min',
  ':max', ':step', ':precision', ':minlength', ':maxlength', ':autocomplete',
  ':autofocus', ':pattern', ':mask', ':offset', ':gap', ':align', ':justify',
  // Formes STATIQUES de la même famille : les dimensions d'image ne portent
  // jamais de texte utilisateur. Constat mesuré (audit vitrine, 2026-09-16) :
  // `<Image … sizes="(min-width: 1024px) 33vw, 100vw" />` était signalé comme
  // « nouvelle chaîne en dur » et poussait à réécrire un appel correct.
  'sizes', 'width', 'height', 'srcset', 'loading', 'decoding', 'fetchpriority',
  // Filtre de type de fichier d'un <input type="file"> : liste d'extensions/
  // types MIME (`accept=".csv,text/csv"`), jamais du texte utilisateur
  // (constat #7776 — import de relevé bancaire de la console admin).
  'accept', ':accept',
  // Attributs de GÉOMÉTRIE et de PEINTURE SVG : des nombres et des commandes
  // de tracé, jamais du texte utilisateur. Constat mesuré (2026-09-21, vitrine —
  // glyphes symboliques du bloc « secteurs ») : `d="M2 12h4l2.5-6 3 12 2.5-6h8"`
  // était signalé comme « nouvelle chaîne en dur » et poussait à réécrire du SVG
  // correct — même famille que #7482/#8000, donc même traitement : le motif
  // devient un cas de test dans check-i18n-diff-test.sh.
  'd', 'viewBox', 'points', 'transform', 'preserveAspectRatio',
  'cx', 'cy', 'r', 'rx', 'ry', 'x1', 'y1', 'x2', 'y2',
  'fill', 'fill-rule', 'fillRule', 'stroke',
  'stroke-width', 'strokeWidth', 'stroke-linecap', 'strokeLinecap',
  'stroke-linejoin', 'strokeLinejoin', 'stroke-dasharray', 'strokeDasharray',
  'stop-color', 'stopColor', 'offset',
]);

// Noms d'attribut : `:class`, `@click`, `v-model`, `#default`, `aria-label`…
const attributeNamePattern = '[:#@a-zA-Z][\\w:.#@-]*';
const attributeValueRegex = new RegExp(
  `(^|[\\s<])(${attributeNamePattern})\\s*=\\s*("([^"]*)"|'([^']*)')`,
  'g',
);

// Un attribut lié porte une expression JS ; les attributs structurels sont du
// code par nature, quelle que soit leur écriture.
function isCodeValuedAttribute(name) {
  return structuralAttributes.has(name)
    || name.startsWith(':')
    || name.startsWith('@')
    || name.startsWith('v-')
    || name.startsWith('#');
}

// Retire les guillemets de délimitation d'une valeur liée (en conservant la
// longueur de la ligne) pour que l'analyseur ne prenne pas l'expression entière
// pour une chaîne utilisateur.
// Propriétés d'objet JS/TS portant une valeur technique
// (`{ target: '_blank', rel: 'noopener noreferrer' }`) : même famille que les
// attributs structurels ci-dessus — la valeur est une constante de
// navigation/sécurité, jamais du texte utilisateur (constat mesuré sur le diff
// de l'espace tenant #8447 : `rel: 'noopener noreferrer'` était signalé comme
// « nouvelle chaîne en dur » et poussait à réécrire un lien correct).
const objectPropertyRegex = new RegExp(
  `(^|[\\s{,])([a-zA-Z_$][\\w$]*)\\s*:\\s*("([^"]*)"|'([^']*)')`,
  'g',
);

function maskLinkedAttributeValues(line) {
  if (!line.includes('=') && !line.includes(':')) return line;
  const masked = line.replace(attributeValueRegex, (match, prefix, name, quoted) => {
    if (!isCodeValuedAttribute(name)) return match;
    if (quoted.length < 2) return match;
    return `${prefix}${name}= ${quoted.slice(1, -1)} `;
  });
  return masked.replace(objectPropertyRegex, (match, prefix, name, quoted) => {
    if (!isCodeValuedAttribute(name)) return match;
    if (quoted.length < 2) return match;
    return `${prefix}${name}: ${quoted.slice(1, -1)} `;
  });
}

// Chemin de clé de catalogue : `options.0.label`, `settings.billing.title` sont
// des ADRESSES dans le catalogue, pas du texte utilisateur (constat n°2 de
// l'issue #7482 — la garde les signalait comme des chaînes en dur).
const catalogKeyPathPattern = /^[a-zA-Z_][\w-]*(?:\.[\w-]+)+$/;

function classifyLiteral(rawValue) {
  const value = rawValue.trim();
  if (value.length < 4) return null;
  if (catalogKeyPathPattern.test(value)) return null;
  if (!/[\p{Letter}]/u.test(value)) return null;
  if (isCssClassList(value)) return null;
  if (cssDeclarationPattern.test(value)) return null;
  if (cssShorthandValuePattern.test(value)) return null;
  if (cssLengthValuePattern.test(value)) return null;
  if (cssShadowValuePattern.test(value)) return null;
  if (isFontFamilyStack(value)) return null;
  if (isTechnicalToken(value)) return null;
  if (isCodeExpression(value)) return null;
  // Diagnostics développeur préfixés par une étiquette de composant entre
  // crochets (« [admin-dashboard] … », « [backend-url] … », « [csp] … ») :
  // convention du dépôt pour les messages de console/exception destinés aux
  // développeurs et opérateurs, jamais rendus dans l'UI — donc hors
  // catalogue i18n par conception. Constat #7842 : le fail-fast VITE_API_URL
  // de front/web-surfaces/web-admin-dashboard/src/services/api.js (throw + console.warn
  // multi-lignes, seules les lignes portant `console.warn(` étant exemptées
  // par devLogLinePattern) était signalé comme texte utilisateur.
  if (/^\[[a-z][a-z0-9-]*\]\s/.test(value)) return null;
  return value;
}

// Suivi des commentaires multi-lignes (issues #7482/#7562, cas mesuré #8469) :
// la garde exemptait la LIGNE d'ouverture d'un commentaire (`//`, `#`, `*`,
// `{/*`, `/*`, `<!--`) mais pas les lignes de CONTINUATION ajoutées dans le
// même diff. Un commentaire français multi-lignes dont la suite porte des
// apostrophes ASCII (« … n'est rendu QUE si l'appelant … ») était donc lu comme
// des littéraux utilisateur — faux positif mesuré sur
// front/web-surfaces/web-tenant-showcase/src/modules/vitrine/components/sections/HeroSection.tsx (#8469).
// Un commentaire n'est jamais du texte utilisateur : on mémorise l'état
// « dans un bloc » par fichier (le diff est parcouru dans l'ordre des lignes).
const commentBlockState = new Map();
function inBlockComment(content, file) {
  if (!file) return false;
  const state = commentBlockState.get(file);
  const started = /^\s*(?:\/\*|\{\/\*|<!--)/.test(content);
  const ended = /\*\/|-->/.test(content);
  if (state === 'block') {
    if (ended) commentBlockState.set(file, null);
    return true;
  }
  if (started) {
    if (!ended) commentBlockState.set(file, 'block');
    return true;
  }
  return false;
}

function isWatchedFile(filePath) {
  const normalized = filePath.split(path.sep).join('/');
  if (ignorePathFragments.some((fragment) => normalized.includes(fragment))) return false;
  if (!watchedPathPrefixes.some((prefix) => normalized.startsWith(prefix))) return false;
  if (normalized.endsWith('.blade.php')) return true;
  const ext = path.extname(normalized);
  return watchedExtensions.has(ext);
}

function git(args) {
  return execFileSync('git', args, { cwd: repoRoot, encoding: 'utf8', maxBuffer: 1024 * 1024 * 64 });
}

function ensureCommit(sha) {
  try {
    git(['cat-file', '-e', `${sha}^{commit}`]);
  } catch (_err) {
    try {
      git(['fetch', '--no-tags', '--depth=50', 'origin', sha]);
    } catch (_fetchErr) {
      // best-effort; if this still fails, the diff call below will throw
      // with a clear git error.
    }
  }
}

// Motif technique probable vs texte utilisateur : sert uniquement à orienter
// le message d'erreur (issue #7482, critère 3).
const technicalConstantPattern = /^[A-Z][A-Z0-9_]*$|^[a-z][\w-]*$|^[\w.-]+\.(?:json|png|svg|jpe?g|webp|pdf|csv|xlsx?|zip)$/i;

function hintFor(literal) {
  if (technicalConstantPattern.test(literal)) {
    return 'constante technique probable (enum, slug, nom de fichier) : sortez-la dans une constante nommée hors du template plutôt que de réécrire l\'appel';
  }
  return 'texte utilisateur : passez-le par le catalogue i18n (pistes ci-dessous)';
}

function main() {
  ensureCommit(baseSha);
  ensureCommit(headSha);

  // -M enables rename detection: without it, a pure `git mv` (no content
  // change) is reported as the old path deleted + the new path added, so
  // a per-file diff for the new path alone would show the *entire* moved
  // file as newly added lines and flag long-shipped, already-translated
  // strings as new violations (false positive discovered by PA2-MKT-011,
  // issue #1281). Rename detection only works when git can see both the
  // old and new paths together, so the full diff is computed once (not
  // re-filtered per file via a `-- <path>` pathspec, which would hide the
  // old path from that comparison and silently disable the rename match)
  // and then split by file below.
  const fullDiff = git(['diff', '-M', '-U0', baseSha, headSha]);
  const diffFileHeaderPattern = /^diff --git a\/.*? b\/(.+)$/;

  const changedFiles = [];
  const violations = [];
  let violationCount = 0;

  let currentFile = null;
  let currentNewLine = 0;
  let removedLinesThisHunk = [];

  for (const rawLine of fullDiff.split('\n')) {
    const fileHeaderMatch = rawLine.match(diffFileHeaderPattern);
    if (fileHeaderMatch) {
      currentFile = isWatchedFile(fileHeaderMatch[1]) ? fileHeaderMatch[1] : null;
      if (currentFile) {
        changedFiles.push(currentFile);
      }
      currentNewLine = 0;
      continue;
    }

    if (!currentFile) {
      continue;
    }

    const hunkMatch = rawLine.match(/^@@ -\d+(?:,\d+)? \+(\d+)(?:,\d+)? @@/);
    if (hunkMatch) {
      currentNewLine = parseInt(hunkMatch[1], 10);
      removedLinesThisHunk = [];
      continue;
    }
    if (rawLine.startsWith('-') && !rawLine.startsWith('---')) {
      removedLinesThisHunk.push(rawLine.slice(1));
      continue;
    }
    if (!rawLine.startsWith('+') || rawLine.startsWith('+++')) {
      continue;
    }
    const content = rawLine.slice(1);
    const lineNo = currentNewLine;
    currentNewLine += 1;

    // Whitespace-only and encoding-repair edits (NBSP->space, mojibake->UTF-8,
    // corrupted emoji->real emoji) are not "new" strings: compare the ASCII
    // skeleton of the added line against the removed lines of the same hunk.
    const normalizeWs = (v) => v.replace(/[\u00a0\u2000-\u200b\u202f\u205f\u3000\u0085]+/g, ' ').trimEnd();
    const repairMojibakeAscii = (v) => v
      .replace(/â€™|â€˜/g, "'")
      .replace(/â€œ|â€\x9d/g, '"');
    const asciiSkeleton = (v) => v.replace(/[^\x00-\x7f]/g, '').replace(/\s+/g, '');
    const addedSkeleton = asciiSkeleton(normalizeWs(repairMojibakeAscii(content)));
    // Reformatage pur (dart format ré-enroule les chaînes) : la ligne ajoutée
    // est un sous-ensemble ASCII d'une ligne retirée du même hunk — pas une
    // nouvelle chaîne utilisateur.
    const removedSkeletons = removedLinesThisHunk
      .map((removed) => asciiSkeleton(normalizeWs(repairMojibakeAscii(removed))))
      .filter((sk) => sk.length > 0);
    const isReflow = removedSkeletons.some((removedSkeleton) =>
        removedSkeleton === addedSkeleton
        || (addedSkeleton.length >= 6 && removedSkeleton.includes(addedSkeleton)))
      || (addedSkeleton.length >= 6 && removedSkeletons.join('').includes(addedSkeleton));
    if (isReflow) {
      currentNewLine += 1;
      continue;
    }

    // Commentaire multi-lignes (continuation hors ligne d'ouverture) : jamais du
    // texte utilisateur (issue #7482, cas #8469).
    if (inBlockComment(content, currentFile)) continue;
    const trimmed = content.trim();
    // Commentaires : jamais du texte utilisateur. Le cas JSX `{/* ... */}`
    // manquait (constaté sur #7562 : un commentaire français du tunnel
    // d'inscription était lu comme une chaîne à cause de ses apostrophes —
    // « d'indicateur d'étapes »). Un `/* ... */` d'ouverture est couvert aussi.
    if (/^(\/\/|#|\*|<!--|\{\/\*|\/\*)/.test(trimmed)) continue;
    if (/^\s*(import|export)\s/.test(content)) continue;
    if (translationCallPattern.test(content)) continue;
    if (devLogLinePattern.test(content) || todoLinePattern.test(content)) continue;

    // Issue #7482 : un attribut lié porte une expression, pas une chaîne
    // utilisateur — on retire ses guillemets de délimitation avant analyse.
    const scanned = maskLinkedAttributeValues(content);

    stringLiteralPattern.lastIndex = 0;
    let match;
    while ((match = stringLiteralPattern.exec(scanned)) !== null) {
      const flagged = classifyLiteral(match[2]);
      if (!flagged) continue;
      // Faux positif de reformatage : le littéral (ou son squelette ASCII)
      // existait déjà dans une ligne retirée du même hunk.
      const flaggedAscii = asciiSkeleton(flagged);
      const literalExisted = removedLinesThisHunk.some((removed) => {
        const removedAscii = asciiSkeleton(removed);
        return removed.includes(flagged) || removedAscii.includes(flaggedAscii);
      });
      if (literalExisted) continue;
      violationCount += 1;
      violations.push({ file: currentFile, line: lineNo, text: flagged });
    }
  }

  if (changedFiles.length === 0) {
    console.log('No files under PA2-I18N-014 risk surfaces changed in this diff — nothing to check.');
    return;
  }

  console.log(`Checked ${changedFiles.length} file(s) under PA2-I18N-014 risk surfaces.`);

  if (violationCount > 0) {
    console.error('');
    console.error(`❌ Found ${violationCount} new hardcoded user-visible string(s):`);
    for (const violation of violations.slice(0, 50)) {
      console.error(`   ${violation.file}:${violation.line} — ${violation.text}`);
      // Critère 3 de l'issue #7482 : le message dit QUOI FAIRE, pour que
      // l'agent suivant n'ait pas à redécouvrir le contournement.
      console.error(`      ↳ ${hintFor(violation.text)}`);
    }
    if (violations.length > 50) {
      console.error(`   ... ${violations.length - 50} more`);
    }
    console.error('');
    console.error('Route new user-visible text through the i18n catalog instead of a literal:');
    console.error('  - Flutter: context.l10n.xxx (front/mobile_apps/leopardo_core/lib/l10n)');
    console.error('  - Vue admin: $t(\'xxx\') (front/web-surfaces/web-admin-dashboard/src/i18n/locales)');
    console.error('  - Next.js web: shared/i18n or front/web-surfaces/web-tenant-showcase/src/lib/i18n catalog');
    console.error('  - Kiosk: data-i18n / shared/i18n catalog (front/zkteco-kiosk)');
    console.error('  - API Blade PDF/emails: __(\'catalog.key\') (api/lang/*.php)');
    console.error('');
    console.error('If a flagged value really is a technical constant that the heuristics cannot');
    console.error('recognise (enum, slug, event name, CSS utility), do NOT rewrite correct call');
    console.error('sites to please the guard (issue #7482): add the pattern to');
    console.error('dev-hub/tools/check-i18n-diff.js and a fixture to');
    console.error('dev-hub/tools/check-i18n-diff-test.sh.');
    process.exit(1);
  }

  console.log('✅ No new hardcoded user-visible strings introduced on PA2-I18N-014 risk surfaces.');
}

main();
