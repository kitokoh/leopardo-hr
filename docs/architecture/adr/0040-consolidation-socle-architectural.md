# ADR 0040 — Consolidation du socle architectural : identités, parité et frontière

## Statut

**Acceptée** — 2026-12-05

**Complète** : ADR-0034 (norme du front grand public), ADR-0035 (règle de couche et identités mobiles), ADR-0038 (doctrine typographique), ADR-0039 (cloisonnement des vitrines et trajectoire de scission du dashboard).

---

## Contexte

L'audit de la base architecturale a mesuré l'écart entre la doctrine écrite et le
code réellement exécuté. Le socle est solide — API DDD modulaire, 8 vitrines
cloisonnées, 19 apps mobiles, 275 gardes — mais **quatre identités déclarées
n'étaient pas rendues**, et **une frontière de confiance n'était pas physique**.

Les écarts mesurés, chacun avec sa preuve :

| # | Écart | Preuve |
|---|---|---|
| 1 | `typographyStyle` déclaré sur les 8 vitrines, **consommé nulle part** | `grep -rn typographyStyle front/web/src` → déclarations + validateur seulement ; rendu réel = Inter partout |
| 2 | `careers` a une vitrine et une app mobile, **aucun profil de surface API** | `SurfaceProfileRegistry` sans `CareersSurfaceProfile` → repli silencieux sur `generic` |
| 3 | **Aucun provider ne tagge `branding.surface_profiles`** | `$app->tagged(...)` vide → le registre ne contenait que `generic` en production ; les 10 profils étaient du code mort |
| 4 | `fuel`, `health`, `ticketing` ont un profil API, **aucune vitrine** | écart non déclaré, donc invisible |
| 5 | **Aucun registre de gamme** reliant marque ↔ domaine ↔ attribution | le marketing ne peut pas mesurer « par où il passe » |
| 6 | `(dashboard)` = **131 routes métier** dans le même build que les vitrines publiques | ADR-0039 §3 étape 1 non réalisée |

Le point 6 est le risque nommé par le demandeur : « une seule application web
qui routait partout ». Les points 1 à 5 sont le même défaut à une autre échelle :
**une identité déclarée mais jamais appliquée est un token qui ment.**

---

## Décision

### 1. Une identité déclarée doit être servie, et une garde le prouve

Toute identité de surface (`typographyStyle`, verticale, marque) est désormais
**consommée par un adaptateur** et **vérifiée par une garde** :

- `src/lib/surface-fonts.ts` sert une famille par `typographyStyle` ;
- `PublicPortalLayout` pose `data-surface-typography` et la classe de famille
  sur le conteneur de la surface — jamais sur `<html>`, pour que le portail
  partagé et l'espace authentifié gardent Inter ;
- `check-surface-typography.sh` échoue si un style déclaré n'est pas servi.

**Conséquence** : la doctrine typographique du produit (ADR-0038) ne change pas ;
seule la gamme grand public gagne des identités distinctes, ce qui est
exactement ce que le marketing demande.

### 2. Un registre canonique par concept, et une garde de parité

Les verticales sont décrites par trois registres (web, API, profils). Ils
doivent rester alignés :

- `Careers` est ajoutée à `BrandVertical` et reçoit `CareersSurfaceProfile` ;
- `fuel`, `health`, `ticketing` sont **déclarées hors périmètre vitrine** dans
  `check-vertical-parity.sh` — un écart assumé, pas un oubli ;
- `check-vertical-parity.sh` échoue sur tout écart non déclaré.

**Conséquence** : une Brand d'une verticale sans profil ne peut plus retomber
silencieusement sur `generic`.

### 3. Le module possède le contenant ET le contenu de ses profils

`BrandingServiceProvider` tagge lui-même ses 11 profils de surface. Un module
qui livrerait un profil depuis l'extérieur garde la possibilité de tagger le
sien de la même façon.

**Conséquence** : le registre de production contient réellement les profils
spécialisés, au lieu du seul `generic`.

### 4. La gamme grand public est un registre mesurable

`kernel/domain/brand-line.ts` déclare la gamme : une marque **tout-en-un**
(« Leopardo Découvrir », `decouvrir.leopardo.app`) et une marque **spécialisée**
par verticale, chacune avec son nom, son domaine et son **attribution**
(`utm_source` canonique).

Invariants vérifiés au chargement du module et par `check-brand-line.py` :

- exactement une marque tout-en-un ;
- `attribution.source` unique — deux marques qui partagent une source sont
  indiscernables dans l'analytique ;
- chaque verticale a exactement une marque distribuée ;
- chaque domaine est déclaré dans `docs/ops/DOMAINS.md`.

**Conséquence** : le marketing peut comparer la conversion de chaque marque
spécialisée à celle de la marque tout-en-un, sous des noms et des domaines
différents, sans agrégat qui noie la mesure.

### 5. La frontière public/privé est gelée, pas encore extraite

L'extraction physique de `(dashboard)` vers `front/dashboard` (ADR-0039 §3
étape 1) reste un chantier de plusieurs semaines. En attendant,
`check-surface-boundary.py` :

- refuse tout import de l'espace privé depuis une surface publique ;
- refuse tout import de module métier privé depuis `modules/public-surfaces` ;
- **gèle le compte de routes de `(dashboard)` à 131** : il ne peut que
  décroître. Une nouvelle route métier dans `(dashboard)` fait échouer la CI et
  force la décision — la mettre dans le futur `front/dashboard`.

**Conséquence** : la dette est visible et ne peut pas grossir en silence, selon
la doctrine d'ADR-0034 §5.

---

## Alternatives écartées

**Extraire `(dashboard)` immédiatement.** Écartée pour cette mission : 131
routes, un `package.json` partagé, des cookies Sanctum sur la même origine. Une
extraction à moitié faite casserait l'authentification en production. La garde
de frontière prépare l'extraction sans la précipiter.

**Une seule fonte pour toutes les vitrines.** Écartée : c'est le défaut mesuré.
Deux vitrines qui doivent se distinguer (restaurant chaleureux vs marché
géométrique) ne peuvent pas rendre la même fonte.

**Une seule marque grand public.** Écartée : sans marques distinctes, le
marketing ne peut pas mesurer quel message convertit. La marque tout-en-un
existe précisément comme étalon.

**Ajouter `careers` sans profil, en laissant le repli `generic`.** Écartée : le
repli silencieux est le défaut, pas la solution.

---

## Conséquences

### Ce qui devient plus facile

- Ajouter une marque grand public : une entrée dans `BRAND_LINE`, la garde
  vérifie l'unicité de l'attribution et la couverture des verticales.
- Ajouter une verticale : la garde de parité signale immédiatement les trois
  registres à mettre à jour.
- Mesurer le marketing : chaque marque porte une source stable et unique.

### Ce qui devient plus difficile

- Ajouter une route métier dans `(dashboard)` : la CI refuse au-delà de 131.
  C'est voulu — la route doit aller dans `front/dashboard`.
- Déclarer un style de vitrine sans le servir : la CI refuse.

### Ce qui reste à faire

- L'extraction physique de `(dashboard)` (ADR-0039 §3 étape 1) ;
- les vitrines de `fuel`, `health`, `ticketing` si elles entrent au périmètre ;
- le raccordement DNS des domaines `target` de la gamme.

---

## Références

- ADR-0034 — norme du front grand public
- ADR-0035 — règle de couche et identités mobiles
- ADR-0038 — doctrine typographique
- ADR-0039 — cloisonnement des vitrines et trajectoire de scission du dashboard
- Issues #10273, #10274, #10275, #10276
