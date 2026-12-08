# ADR-0038 — Doctrine typographique

- **Statut** : Acceptée
- **Date** : 2026-12-01
- **Décideur** : architecture front (audit typographique 2026-12)
- **Issues** : #10082 à #10094 (mission `feat/typography-architecture`)
- **Garde** : `dev-hub/tools/check-typography.py` (job `typography` de `guards-fast.yml`)

## Contexte

Le dépôt avait une doctrine typographique **de fait** — Inter verrouillée, self-host,
budget de 150 kB dans `front/web-surfaces/web-tenant-showcase/budget.json` — mais **aucun document qui la rende
opposable**. L'audit typographique de décembre 2026 a mesuré ce que coûte cette
absence de point de passage obligé :

| Constat mesuré | Effet |
|---|---|
| 6 apps Flutter embarquant les mêmes 2 TTF (md5 identiques) | 10,2 Mo de doublons dans le dépôt, ~1,8 Mo par APK |
| `assets/fonts/` listé dans `assets:` **et** `fonts:` de `leopardo_core` | TTF embarqués deux fois dans l'APK |
| 16 apps Flutter sur 21 sans déclaration de police | Contrat implicite : renommer la famille dans core bascule 16 apps sur Roboto en silence |
| `--font-jetbrains-mono` ne contenant pas JetBrains Mono | Token mensonger, protégé par un test qui vérifiait la chaîne |
| `admin-dashboard` chargeant Inter depuis Google Fonts en runtime | Appel tiers, transfert d'IP (RGPD), politique opposée à `front/web-surfaces/web-tenant-showcase` |
| `zkteco-kiosk` déclarant Inter sans jamais la charger | Rendu réel Roboto sur une surface physique |
| `web-offline` sans Inter | Rupture de marque sur la PWA Edge |
| 368 `fontSize:` littéraux sur 22 valeurs pour une échelle de 6 | Design system contourné plus souvent que respecté |
| `--brand-font` calculé et consommé par personne | Deux mécanismes pour un concept, une seule source vivante |
| `NotoSansArabic-Regular.ttf` non référencé | 244 Ko morts, deux polices arabes pour un seul usage |

Le point commun : **respecter la doctrine était facultatif, la contourner était gratuit.**
Aucun lint, aucun test, aucun check CI ne s'y opposait.

Deux implémentations étaient déjà exemplaires et servent de référence à cette ADR :
`front/web-surfaces/web-tenant-showcase/src/lib/fonts.ts` (`next/font`, self-host au build, zéro appel runtime) et
le rendu PDF arabe (Almarai embarquée dans dompdf, avec un test qui vérifie l'embedding
binaire dans le PDF produit).

## Options envisagées

### Option A — Charger JetBrains Mono pour honorer le token existant

Ajouter un sous-ensemble JetBrains Mono (~35 kB WOFF2) et garder `--font-jetbrains-mono`.

- **Pour** : le token dit la vérité sans renommage ; identité « code » plus marquée.
- **Contre** : une police de plus à maintenir, pour un usage marginal (blocs de code
  dans la vitrine). Le budget de 150 kB est déjà tenu par Inter ; ajouter une famille
  pour un token que personne ne consomme revient à payer une dépendance pour justifier
  un nom.

### Option B — Renommer le token et assumer la pile système *(retenue)*

`--font-jetbrains-mono` → `--font-mono-system`, `brand-tokens.ts` décrit la pile
réellement rendue, le test vérifie cette pile.

- **Pour** : zéro octet ajouté, zéro police à maintenir, et le nom cesse de mentir.
  Un token qui décrit ce qu'il contient est plus utile qu'un token qui promet.
- **Contre** : on renonce à une identité « code » typographique. Réversible : le jour
  où JetBrains Mono est réellement voulue, on ajoute le fichier **et** on renomme —
  dans cet ordre, avec le fichier dans le dépôt.

### Option C — Laisser en l'état et documenter l'écart

- **Pour** : aucun travail.
- **Contre** : c'est exactement le défaut mesuré. Un test qui certifie une chaîne de
  caractères au lieu d'un comportement est pire qu'aucun test : il donne l'illusion
  de la conformité.

## Décision

### 1. Une police par plateforme

| Plateforme | Police | Où elle est déclarée | Où elle est servie |
|---|---|---|---|
| Web Next.js (`front/web-surfaces/web-tenant-showcase`) | Inter | `src/lib/fonts.ts` (`next/font`) | self-host au build |
| Admin dashboard (Vue) | Inter | `src/style.css` (`@font-face`) | `public/fonts/inter-latin-var.woff2` |
| Kiosque ZKTeco | Inter | `index.html` / `admin.html` (`@font-face`) | `fonts/inter-latin-var.woff2` |
| PWA Edge (`web-offline`) | Inter | `src/app/globals.css` (`@font-face`) | `public/fonts/inter-latin-var.woff2` |
| Mobile Flutter (21 apps) | Inter | `leopardo_core/pubspec.yaml` (`fonts:`) | embarquée dans l'APK |
| PDF / documents arabes | Almarai | `api/resources/fonts` | embarquée dans le PDF (dompdf) |

**Aucune autre famille n'est autorisée sans une nouvelle ADR.** Le mono est une pile
système (`--font-mono-system`), pas une police de marque.

### 2. Un point de déclaration unique par plateforme

- **Mobile** : `leopardo_core` est le **seul** endroit qui déclare `fonts:`. Aucune app
  ne redéclare la famille, aucun `.ttf` ne vit hors de `leopardo_core/assets/fonts/`.
  `assets/fonts/` n'est **pas** listé dans `assets:` — les TTF sont déjà embarqués par
  le bloc `fonts:`, les lister aux deux endroits les embarque deux fois.
- **Web** : la famille se déclare dans un `@font-face` (ou `next/font`), jamais dans un
  composant. Un `font-family` au milieu d'un composant est une seconde source de vérité.
- **Nom de famille mobile** : `packages/leopardo_core/Inter`. Flutter enregistre une
  police de package sous ce préfixe ; le nom nu `Inter` ne résout **pas** depuis une app
  dépendante et retombait silencieusement sur Roboto. Utiliser
  `AppTypography.fontFamily`, jamais une chaîne littérale.

### 3. Une échelle typographique fermée

L'échelle mobile est **fermée** et vit dans `app_typography.dart`, sous deux formes
complémentaires :

- **API de composition** — `display`, `title`, `subtitle`, `body`, `bodySmall`,
  `caption` : taille + graisse + interligne. C'est ce qu'un écran doit demander
  quand il veut un *rôle* typographique complet.
- **API de taille** — `sizeMicro` (9) → `sizeTimer` (50), 22 constantes `const`.
  Elles servent aux `TextStyle` qui portent déjà leur graisse et leur couleur.
  C'est le cas de la grande majorité des littéraux relevés par l'audit : les
  remplacer par un rôle complet aurait changé la graisse, donc le rendu.

Une taille hors de cette liste passe par une constante nommée dans
`app_typography.dart`, jamais par un littéral.

La dette (340 `fontSize:` littéraux sur 22 valeurs) a été **résorbée à zéro** :
chaque littéral a été remplacé par la constante de **même valeur numérique**, donc
sans aucun changement de rendu. Le baseline de
`dev-hub/governance/typography-baseline.json` est désormais à `0` et reste un
**ratchet** : un fichier qui ajoute un littéral fait échouer la CI. Le prochain
littéral écrit dans un écran est une régression, pas une dette tolérée.

### 4. Règle RTL et arabe

- L'arabe est servi par **Almarai**, embarquée dans le PDF via dompdf
  (`api/resources/fonts`). C'est la seule police arabe du dépôt : `NotoSansArabic` a été
  supprimée, elle n'était référencée nulle part.
- Le rendu arabe est **testé de bout en bout** : le test vérifie le `font-family` dans le
  HTML **et** l'embedding binaire dans le PDF produit. C'est le niveau de preuve attendu
  pour toute police non latine.
- Côté web, l'arabe retombe sur la pile système : aucune police arabe n'est livrée au
  navigateur, et c'est un choix assumé tant qu'aucune surface web n'affiche d'arabe en
  production. Le jour où c'en est un, on ajoute un sous-ensemble Almarai **et** un test
  d'embedding — pas un `@font-face` vers un fichier absent.

### 5. Self-host obligatoire

Aucune police n'est chargée depuis un domaine tiers. `fonts.googleapis.com` et
`fonts.gstatic.com` sont retirés de la CSP de l'admin dashboard : c'est le bénéfice réel
du self-host, la CSP n'autorise plus aucun appel de police vers un tiers.

Le sous-ensemble servi (66,5 kB WOFF2, latin + latin-ext pour fr/en/tr) est généré depuis
le TTF de `leopardo_core` : **une seule police de marque, une seule source**.

## Conséquences

### Ce qui devient plus facile

- **Une app mobile ne peut plus se tromper de police** : elle hérite, elle ne déclare pas.
  Le contrat est écrit (`front/mobile_apps/README.md`) et vérifié.
- **10,2 Mo de moins dans le dépôt**, ~1,8 Mo de moins par APK, et plus de double
  embedding dans `leopardo_core`.
- **La dérive est mesurée** : `check-typography.py` échoue sur un `fontSize:` littéral
  ajouté, un `font-family` hors tokens, ou un `@font-face` vers un fichier absent.
- **La CSP est plus stricte** : plus aucune origine de police tierce autorisée.
- **Le token mono ne ment plus** : il décrit la pile réellement rendue.

### Ce qui devient plus difficile

- **Ajouter une police demande une ADR.** C'est voulu : c'est le coût qui manquait.
- **Le ratchet demande de la discipline.** Retirer des `fontSize:` littéraux sans lancer
  `--update` laisse le baseline au-dessus de la réalité ; la garde ne s'en plaint pas
  (elle ne vérifie que la croissance), donc le resserrement est une action volontaire.
- **`global-error.tsx` reste une exception documentée** : Next.js le rend en remplacement
  complet du layout, il doit inliner sa propre pile. C'est le seul fichier du web dans ce
  cas, et il déclare Inter en premier.
- **Le mono n'a plus d'identité typographique propre.** Assumé : c'était une promesse
  qu'aucun fichier ne tenait.

### Ce qui reste ouvert

- Les 340 `fontSize:` littéraux ont tous été remplacés par une constante nommée
  (baseline à `0`). Ce qui reste ouvert n'est pas la dette mais la **sémantique** :
  certaines constantes sont employées là où un rôle de composition (`body`,
  `title`…) serait plus juste. C'est un travail de revue au fil des touches, sans
  urgence et sans risque de dérive — la garde interdit désormais tout littéral.
- Aucune police arabe n'est servie au navigateur. À traiter le jour où une surface web
  affiche de l'arabe en production.

## Règles opérationnelles

1. **Une police par plateforme**, déclarée à un seul endroit (tableau ci-dessus).
2. **Aucun `.ttf` hors de `leopardo_core/assets/fonts/`** pour le mobile.
3. **`assets/fonts/` jamais dans `assets:`** — le bloc `fonts:` suffit.
4. **`AppTypography.fontFamily`**, jamais `'Inter'` en dur dans une app.
5. **Échelle fermée** : rôles de composition (`display`…`caption`) ou constantes de
   taille (`sizeMicro`…`sizeTimer`) ; jamais un `fontSize:` littéral.
6. **Aucun `font-family` dans un composant** — tokens et `@font-face` uniquement.
7. **Aucun `@font-face` vers un fichier absent** — une promesse non tenue est un bug.
8. **Aucune police depuis un domaine tiers** — self-host, et la CSP le reflète.
9. **Toute police non latine est testée par embedding**, pas seulement par `font-family`.
10. **La garde tourne en CI** (`guards-fast.yml`, job `typography`) et son `--self-test`
    doit rester vert : une garde cassée ne doit pas passer pour un vert.
