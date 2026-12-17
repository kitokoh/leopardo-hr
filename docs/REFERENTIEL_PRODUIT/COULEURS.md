# COULEURS — Tokens partagés Flutter ↔ Tailwind

> Source de vérité des couleurs Leopardo RH.
> Toute PR qui modifie une couleur doit modifier **ce fichier, `AppColors.dart` et `tailwind.config.js` dans le même commit** (L.07).

## Couleurs par domaine

| Domaine | Rôle | Hex | Flutter token | Tailwind class bg | Tailwind class text |
|---|---|---|---|---|---|
| RH | Pointage, employés, absences | `#10B981` | `AppColors.rh` | `bg-emerald-500` | `text-emerald-500` |
| Finance | Factures, dépenses, achats | `#F59E0B` | `AppColors.finance` | `bg-amber-500` | `text-amber-500` |
| Sécurité | Caméras, alarmes | `#3B82F6` | `AppColors.security` | `bg-blue-500` | `text-blue-500` |
| IA / Leo | Chat assistant, suggestions IA | `#7C3AED` | `AppColors.ia` | `bg-violet-600` | `text-violet-600` |

## Identité Verinox — site public et apps mobiles

La palette Verinox est indépendante de Leopardo. Les valeurs mobiles sont alignées sur les tokens CSS de `front/web/verinox-app/src/app/globals.css` (`--teal`, `--mint`, `--paper`, `--ink`, `--night`, `--muted`, `--line`).

| Surface | Rôle | Hex | Flutter token | Tailwind class bg | Tailwind class text |
|---|---|---|---|---|---|
| Client Verinox | Action principale | `#0B796D` | `AppColors.verinoxCustomerPrimary` | | |
| Client Verinox | Accent | `#D8F3E8` | `AppColors.verinoxCustomerAccent` | | |
| Client Verinox | Fond | `#F7F9F7` | `AppColors.verinoxCustomerBackground` | | |
| Client Verinox | Surface | `#E2E9E6` | `AppColors.verinoxCustomerSurface` | | |
| Client Verinox | Texte | `#102B34` | `AppColors.verinoxCustomerText` | | |
| Opérations Verinox | Action principale | `#09232B` | `AppColors.verinoxOperationsPrimary` | | |
| Opérations Verinox | Accent | `#E2E9E6` | `AppColors.verinoxOperationsAccent` | | |
| Opérations Verinox | Fond | `#F7F9F7` | `AppColors.verinoxOperationsBackground` | | |
| Opérations Verinox | Texte secondaire | `#62767A` | `AppColors.verinoxOperationsText` | | |

### Variantes claires (fond de chips, badges légers)

| Domaine | Hex | Flutter token | Tailwind |
|---|---|---|---|
| RH | `#D1FAE5` | `AppColors.rhLight` | `bg-emerald-100` |
| Finance | `#FEF3C7` | `AppColors.financeLight` | `bg-amber-100` |
| Sécurité | `#DBEAFE` | `AppColors.securityLight` | `bg-blue-100` |
| IA / Leo | `#EDE9FE` | `AppColors.iaLight` | `bg-violet-100` |

## Couleurs sémantiques (statuts)

Voir `docs/REFERENTIEL_PRODUIT/STATUTS.md` pour l'association statut ↔ couleur.

| Usage | Hex | Flutter | Tailwind |
|---|---|---|---|
| Succès / présent | `#10B981` | `AppColors.success` | `emerald-500` |
| Avertissement / retard | `#F59E0B` | `AppColors.warning` | `amber-500` |
| Danger / absent | `#EF4444` | `AppColors.danger` | `red-500` |
| Info / neutre | `#3B82F6` | `AppColors.info` | `blue-500` |

## Neutres (fonds, textes, bordures)

| Rôle | Hex | Flutter | Tailwind |
|---|---|---|---|
| Fond app (clair) | `#FFFFFF` | `AppColors.bgLight` | `bg-white` |
| Fond card (clair) | `#F8FAFC` | `AppColors.cardLight` | `bg-slate-50` |
| Fond app (sombre) | `#0F172A` | `AppColors.bgDark` | `bg-slate-900` |
| Fond card (sombre) | `#1E293B` | `AppColors.cardDark` | `bg-slate-800` |
| Texte primaire (clair) | `#0F172A` | `AppColors.textLight` | `text-slate-900` |
| Texte secondaire (clair) | `#64748B` | `AppColors.textMuted` | `text-slate-500` |
| Texte primaire (sombre) | `#F1F5F9` | `AppColors.textDark` | `text-slate-100` |
| Texte secondaire (sombre) | `#94A3B8` | `AppColors.textMutedDark` | `text-slate-400` |
| Bordure | `#E2E8F0` | `AppColors.border` | `border-slate-200` |
| Bordure (sombre) | `#334155` | `AppColors.borderDark` | `border-slate-700` |

## Échelle emerald — couleur de marque RH (documentée le 2026-10-11)

> Référence actée : **palette emerald par défaut de Tailwind**, identique sur la vitrine
> web (`front/web/tailwind.config.ts`) et l'admin (`front/admin-dashboard/tailwind.config.js`).
> Le step 500 (`#10B981`) est la couleur RH/Succès (tableaux ci-dessus) ; le step 900
> (`#064E3B`) sert d'émissif sombre dans les scènes 3D de la vitrine
> (`HeroBusinessOS3D`, `site/gh-pages/index.html`) et de fond profond aux surfaces emerald.

| step | Hex (web & admin) | Usage typique |
|---|---|---|
| 50 | `#ECFDF5` | fonds de section emerald très clair |
| 100 | `#D1FAE5` | fonds de chips / badges (`AppColors.rhLight`) |
| 200 | `#A7F3D0` | bordures douces |
| 300 | `#6EE7B7` | accents sur fond clair |
| 400 | `#34D399` | accents |
| 500 | `#10B981` | emerald primaire (`AppColors.rh` / `AppColors.success`) |
| 600 | `#059669` | hover / actif |
| 700 | `#047857` | texte sur fond clair |
| 800 | `#065F46` | texte / fonds sombres |
| 900 | `#064E3B` | émissif 3D vitrine, fonds emerald profonds |
| 950 | `#022C22` | fonds emerald très sombres |

## Échelle cyan — surface secondaire / liens (décision 2026-09-09, issue #7129)

> Référence actée : **palette cyan par défaut de Tailwind**, identique sur la vitrine web
> (`front/web/tailwind.config.ts`) et l'admin (`front/admin-dashboard/tailwind.config.js`).
> Les valeurs 50/100/200/300 du web (cyan custom désaturé) ont été alignées sur cette
> référence le 2026-09-09. Tokens Flutter déclarés dans `AppColors` (`cyan50`…`cyan950`)
> pour la parité L.07 (garde check-design-token-sync.py) — usage mobile si besoin, sinon
> échelle réservée web/admin.

| step | Hex (web & admin) | Usage typique |
|---|---|---|
| 50 | `#ecfeff` | fonds de section cyan très clair |
| 100 | `#cffafe` | fonds de chips / badges cyan |
| 200 | `#a5f3fc` | bordures douces |
| 300 | `#67e8f9` | accents sur fond clair |
| 400 | `#22d3ee` | accents |
| 500 | `#06b6d4` | cyan primaire (action secondaire) |
| 600 | `#0891b2` | hover / actif |
| 700 | `#0e7490` | texte sur fond clair |
| 800 | `#155e75` | texte / fonds sombres |
| 900 | `#164e63` | fonds sombres |
| 950 | `#083344` | fonds très sombres |

## Règles d'usage

- **Jamais de couleur hardcodée** dans un écran ou une vue. Toujours passer par les tokens.
- **Une couleur = un domaine** (L.05). Interdiction de réutiliser le vert RH pour de la finance.
- **Contraste minimum** : le texte sur un fond doit respecter WCAG AA (ratio ≥ 4.5 pour texte normal, ≥ 3 pour texte large).
## Palette du plan de sièges Travel OS (BC-24, documentée le 2026-10-17)

> États d'un siège sur le plan visuel du véhicule (front grand public +
> back-office). Chaque état est **aussi** porté par un symbole et un libellé
> texte : la couleur n'est jamais la seule information (accessibilité, daltonisme,
> impression noir & blanc). Ces teintes sont les palettes Tailwind par défaut,
> documentées ici en application de la règle **L.07**.

| État | Rôle | Hex | Tailwind |
|---|---|---|---|
| Libre | siège disponible | `#FFFFFF` | `bg-white` |
| Sélectionné | sélection en cours (vue locale) | `#2563EB` | `bg-blue-600` |
| Sélectionné (halo) | anneau de focus | `#BFDBFE` | `ring-blue-200` |
| Réservation en cours | grâce period (`reserved_until`) | `#FEF3C7` | `bg-amber-100` |
| Réservation en cours (bord) | bord de la grâce period | `#FBBF24` | `border-amber-400` |
| Réservé | en attente de paiement | `#FFEDD5` | `bg-orange-100` |
| Réservé (bord) | bord réservé | `#FB923C` | `border-orange-400` |
| Paiement en attente | statut de paiement non abouti | `#EDE9FE` | `bg-violet-100` |
| Paiement en attente (bord) | bord paiement en attente | `#A78BFA` | `border-violet-400` |
| Vendu | réservé et confirmé | `#64748B` | `bg-slate-500` |
| Bloqué | blocage opérateur | `#FEE2E2` | `bg-red-100` |
| Bloqué (bord) | bord bloqué | `#F87171` | `border-red-400` |
| Indisponible | indisponibilité documentée | `#F1F5F9` | `bg-slate-100` |
| Texte vendu | libellé sur fond vendu | `#F1F5F9` | `text-slate-100` |
| Texte bloqué | libellé bloqué | `#991B1B` | `text-red-800` |
| Texte réservé | libellé réservé | `#9A3412` | `text-orange-800` |
| Texte grâce period | libellé grâce period | `#92400E` | `text-amber-800` |

- **Mode sombre / clair par surface** : **mobile (apps Flutter) = dark par défaut**
  (expérience principale, décision PA2-MOB-012 — `app_theme.dart`), le light étant conservé
  pour previews/tests ; **web & admin = light par défaut** (Tailwind). Les tokens `Dark`
  s'appliquent au mobile et aux thèmes sombres via `Theme.of(context).brightness`. Ne pas
  annoncer « dark partout » ni « dark optionnel » : la règle dépend de la surface
  (aligné le 2026-09-09 sur PA2-MOB-012).

## Tokens de marque officiels (kit #9194)

> Source de vérité **code** : `front/web/src/modules/vitrine/lib/brand-tokens.ts`.
> Guide d'usage : `docs/brand/BRAND_GUIDELINES.md`.
> Ces valeurs sont déclarées ici parce que le garde `check-web-design-tokens.sh`
> (#7062) refuse tout hexadécimal absent de ce fichier.

### Surfaces sombres — `BRAND_SURFACE`

| Rôle | Hex | Token | Usage |
|---|---|---|---|
| Fond principal | `#0B1326` | `BRAND_SURFACE.base` | Fond de l'application en thème sombre, fond des SVG de marque |
| Fond élevé | `#31394D` | `BRAND_SURFACE.bright` | Cartes, panneaux, surfaces au-dessus du fond |
| Fond alternatif | `#2D3449` | `BRAND_SURFACE.variant` | Surface alternée (zébrage, sections) |
| Teinte d'accent | `#4EDEA3` | `BRAND_SURFACE.tint` | Accent luminescent sur fond sombre |

### Texte sur surface sombre — `BRAND_ON_SURFACE`

| Rôle | Hex | Token | Usage |
|---|---|---|---|
| Texte principal | `#DAE2FD` | `BRAND_ON_SURFACE.base` | Corps de texte sur fond sombre |
| Texte secondaire | `#BBCABF` | `BRAND_ON_SURFACE.variant` | Légendes, métadonnées |

### Accent ambre — `BRAND_AMBER`

| Step | Hex | Usage |
|---|---|---|
| 300 | `#FCD34D` | Accent clair, dégradé de l'emblème |
| 400 | `#FBBF24` | Accent principal du slogan « BUSINESS OS » |
| 500 | `#F59E0B` | Finance / avertissement (voir tableaux ci-dessus) |
| 600 | `#D97706` | Accent profond, bordure de l'emblème |
| 700 | `#B45309` | Texte ambre sur fond clair |

### Règle d'usage

1. **Importer le token**, jamais réécrire l'hexadécimal dans un composant.
2. Un nouveau besoin de couleur → d'abord l'ajouter ici **et** dans
   `brand-tokens.ts`, puis l'utiliser.
3. Une couleur purement utilitaire et ponctuelle peut être tolérée dans
   `dev-hub/tools/web-design-hex-allowlist.txt` — avec sa raison et son fichier.

## Portail grand public — surfaces sombres et erreur (Couloir 16, M1, documentée le 2026-11-10)

Le portail grand public (`front/web/src/modules/public-portal/data/design-tokens.ts`)
est la seule surface bi-thème du produit. Son mode sombre a besoin de deux
surfaces plus profondes que `slate-900` et d'une couleur d'erreur lisible sur
fond sombre, absentes de la palette ci-dessus.

| Rôle | Hex | Token | Usage |
|---|---|---|---|
| Fond sombre profond | `#020617` | `PUBLIC_COLORS.surfaceDark` | Fond de page du portail en thème sombre (slate-950) |
| Carte sombre | `#0B1220` | `PUBLIC_COLORS.cardDark` | Surface des cartes en thème sombre, légèrement au-dessus du fond |
| Erreur sur fond sombre | `#DC2626` | `PUBLIC_COLORS.error` | Message d'erreur réseau, contraste AA sur fond clair |

### Règle d'usage

Ces trois valeurs vivent dans `design-tokens.ts` (référence normative partagée
Web ↔ Flutter) et sont répercutées dans `app_colors.dart` côté mobile. Elles ne
doivent jamais être réécrites en littéral dans un composant : la garde
`check-web-design-tokens.sh` (Web) et `validate-mobile-color-tokens.ps1`
(Flutter) le refusent.

## Vitrines publiques verticales — palettes par verticale (#9577, documentée le 2026-11-17)

Chaque vitrine publique de verticale (`front/web/src/modules/public-surfaces/<vertical>/identity/`)
porte **sa propre palette**, parce qu'elle s'adresse à un public différent : un visiteur qui cherche
une table ne doit pas atterrir sur l'identité visuelle d'une pharmacie.

Ces valeurs vivent dans le `identity/` de chaque verticale et sont injectées en variables CSS par
`SurfaceShell`. Le texte posé sur `primary` (`onPrimary`) n'est **jamais** saisi : il est calculé par
`buildPalette` pour garantir le contraste WCAG AA.

| Verticale | Rôle | Hex | Token |
|---|---|---|---|
| Restaurant | Action principale | `#C2410C` | `RESTAURANT_SURFACE.palette.primary` |
| Restaurant | Accent | `#F59E0B` | `RESTAURANT_SURFACE.palette.accent` |
| Restaurant | Fond | `#FFFBF5` | `RESTAURANT_SURFACE.palette.surface` |
| Restaurant | Texte | `#1C1917` | `RESTAURANT_SURFACE.palette.onSurface` |
| Restaurant | Texte secondaire | `#78716C` | `RESTAURANT_SURFACE.palette.muted` |
| Retail | Action principale | `#4338CA` | `RETAIL_SURFACE.palette.primary` |
| Retail | Accent | `#0EA5E9` | `RETAIL_SURFACE.palette.accent` |
| Retail | Fond | `#F8FAFC` | `RETAIL_SURFACE.palette.surface` |
| Retail | Texte | `#0F172A` | `RETAIL_SURFACE.palette.onSurface` |
| Retail | Texte secondaire | `#64748B` | `RETAIL_SURFACE.palette.muted` |
| Hôtellerie | Action principale | `#0F766E` | `HOSPITALITY_SURFACE.palette.primary` |
| Hôtellerie | Accent | `#14B8A6` | `HOSPITALITY_SURFACE.palette.accent` |
| Hôtellerie | Fond | `#F7FAF9` | `HOSPITALITY_SURFACE.palette.surface` |
| Hôtellerie | Texte | `#0B1F1C` | `HOSPITALITY_SURFACE.palette.onSurface` |
| Hôtellerie | Texte secondaire | `#5F7A76` | `HOSPITALITY_SURFACE.palette.muted` |
| B2B | Action principale | `#1E3A8A` | `TRADE_SURFACE.palette.primary` |
| B2B | Accent | `#3B82F6` | `TRADE_SURFACE.palette.accent` |
| B2B | Fond | `#F8FAFC` | `TRADE_SURFACE.palette.surface` |
| B2B | Texte | `#0B1220` | `TRADE_SURFACE.palette.onSurface` |
| B2B | Texte secondaire | `#64748B` | `TRADE_SURFACE.palette.muted` |
| Billets | Action principale | `#6D28D9` | `TRAVEL_SURFACE.palette.primary` |
| Billets | Accent | `#06B6D4` | `TRAVEL_SURFACE.palette.accent` |
| Billets | Fond | `#FAF8FF` | `TRAVEL_SURFACE.palette.surface` |
| Billets | Texte | `#1B1035` | `TRAVEL_SURFACE.palette.onSurface` |
| Billets | Texte secondaire | `#6B6480` | `TRAVEL_SURFACE.palette.muted` |
| Pharmacie | Action principale | `#047857` | `PHARMACY_SURFACE.palette.primary` |
| Pharmacie | Accent | `#22C55E` | `PHARMACY_SURFACE.palette.accent` |
| Pharmacie | Fond | `#F7FBF8` | `PHARMACY_SURFACE.palette.surface` |
| Pharmacie | Texte | `#0A1F16` | `PHARMACY_SURFACE.palette.onSurface` |
| Pharmacie | Texte secondaire | `#5B7A6B` | `PHARMACY_SURFACE.palette.muted` |
| Mobilité | Action principale | `#1F2937` | `MOBILITY_SURFACE.palette.primary` |
| Mobilité | Accent | `#F59E0B` | `MOBILITY_SURFACE.palette.accent` |
| Mobilité | Fond | `#FBFAF8` | `MOBILITY_SURFACE.palette.surface` |
| Mobilité | Texte | `#111827` | `MOBILITY_SURFACE.palette.onSurface` |
| Mobilité | Texte secondaire | `#6B7280` | `MOBILITY_SURFACE.palette.muted` |
| Emploi | Action principale | `#166534` | `CAREERS_SURFACE.palette.primary` |
| Emploi | Accent | `#F59E0B` | `CAREERS_SURFACE.palette.accent` |
| Emploi | Fond | `#F7FDF9` | `CAREERS_SURFACE.palette.surface` |
| Emploi | Texte | `#052E1B` | `CAREERS_SURFACE.palette.onSurface` |
| Emploi | Texte secondaire | `#5B6B62` | `CAREERS_SURFACE.palette.muted` |

### Règle d'usage

Une verticale **ne réutilise jamais** la palette d'une autre : c'est ce qui rend chaque vitrine
reconnaissable. Ajouter une verticale = ajouter sa palette ici **et** dans son `identity/`, dans le
même commit (L.07). Le contraste AA de `onPrimary` et `onSurface` est vérifié par
`assertSurfaceIdentity` au chargement du registre — une palette illisible fait échouer les tests.
