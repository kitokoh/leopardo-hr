# ADR 0040 — Consolidation du socle architectural : identités, parité et frontière

## Statut

**Acceptée** — 2026-12-05

**Mise à jour des noms publics** — 2026-12-22 : restaurant = Zeat, voyage = Gvoyage. Les routes, profils verticaux, domaines techniques et identifiants d'apps restent inchangés.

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


---

# Annexe — Gamme de marques grand public

> Registre de référence (issue #10276). Source de vérité machine :
> `front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts`.
> Garde : `dev-hub/tools/check-brand-line.py`.

## Pourquoi une gamme, et pas une marque

Le marketing a besoin de deux choses à la fois :

1. **des marques spécialisées** — une identité personnelle par problème bien
   défini, pour parler à une audience précise ;
2. **une marque tout-en-un** — la solution qui résout presque tout, pour servir
   d'**étalon de mesure**.

Distribuées sous des **noms et des domaines différents**, elles permettent de
mesurer « par où passe le marketing » : chaque marque est un canal observable,
pas une variante de la même marque. Sans cette séparation, toutes les campagnes
se noient dans un agrégat et l'on ne sait jamais quel message convertit.

---

## La gamme

| Marque | Domaine | Rôle | Audience | Verticale | Problème résolu | `utm_source` |
|---|---|---|---|---|---|---|
| **Leopardo Découvrir** | `decouvrir.leopardo.app` | tout-en-un | grand public | — (toutes) | Trouver un professionnel, un service ou une offre sans savoir à quelle verticale il appartient | `leopardo-decouvrir` |
| **Zeat** | `restaurants.leopardo.app` | spécialisée | grand public | restaurant | Trouver une table, consulter la carte et réserver en deux gestes | `leopardo-restaurants` |
| **Tijaroq** | `marche.leopardo.app` | spécialisée | grand public | retail | Voir le catalogue des boutiques près de chez soi et commander | `leopardo-marche` |
| **Rouvana** | `sejours.leopardo.app` | spécialisée | grand public | hospitality | Trouver une disponibilité et réserver un hébergement en direct | `leopardo-sejours` |
| **Daryli** | `entreprises.leopardo.app` | spécialisée | professionnel | trade | Identifier des fournisseurs et négociants vérifiés et demander un devis | `leopardo-entreprises` |
| **Gvoyage** | `voyages.leopardo.app` | spécialisée | grand public | travel | Comparer des trajets datés et réserver une place | `leopardo-voyages` |
| **Pharmax** | `pharmax.leopardo.app` | spécialisée | grand public | pharmacy | Trouver une officine, ses horaires et sa garde | `leopardo-pharmax` |
| **Rimaya** | `mobilite.leopardo.app` | spécialisée | grand public | vtc | Comparer des opérateurs et obtenir un chauffeur maintenant | `leopardo-mobilite` |
| **Khedma** | `carrieres.leopardo.app` | spécialisée | grand public | careers | Trouver les offres des entreprises qui recrutent et postuler | `leopardo-carrieres` |

Les huit noms spécialisés sont les identités publiques retenues; la marque Leopardo reste celle de la plateforme professionnelle. L'hébergement par sous-domaines `leopardo.app` et les sources analytiques `leopardo-*` sont encore des choix techniques provisoires, pas des identités web indépendantes déjà publiées. Tous les hôtes restent en statut `target`; la réservation de domaines propres et la vérification juridique des marques sont à traiter avant publication. Le portail tout-en-un Leopardo Découvrir est conservé pour le test marketing comparatif.

---

## Règles d'attribution

Chaque marque porte un identifiant de source **stable et unique** :

- `utm_source` = `attribution.source` de la marque ;
- `utm_medium` = `attribution.medium` (`referral` pour une marque spécialisée,
  `portal` pour la marque tout-en-un) ;
- `utm_campaign` = `attribution.campaign` (`gamme-grand-public`).

**L'identifiant ne change jamais après publication.** Le changer efface
l'historique de mesure de la marque — c'est un invariant vérifié par la garde
(unicité) et par le commentaire du type `BrandLineAttribution`.

### Ce que la mesure doit répondre

| Question | Comparaison |
|---|---|
| Quelle marque spécialisée convertit le mieux ? | `utm_source` par marque, même `utm_campaign` |
| La marque tout-en-un convertit-elle mieux qu'une spécialisée ? | `leopardo-decouvrir` vs la source analytique de chaque marque spécialisée |
| Quel message (problème) parle le plus ? | `problem` de chaque marque, croisé au taux de conversion |

---

## Invariants (vérifiés en CI)

`check-brand-line.py` échoue si :

1. la gamme ne contient pas **exactement une** marque tout-en-un ;
2. une marque n'a pas de `displayName`, de `domain` ou d'`attribution.source` ;
3. deux marques partagent une `attribution.source` (indiscernables) ;
4. une verticale du registre des vitrines n'a **aucune** marque distribuée ;
5. un domaine n'est pas déclaré dans `docs/ops/DOMAINS.md`.

---

## Ce qui reste à faire

- **Raccordement DNS** : les domaines sont `target` dans `DOMAINS.md` ; le DNS
  sera raccordé à la mise en ligne de chaque marque.
- **Vitrines manquantes** : `fuel`, `health`, `ticketing` ont un profil API mais
  aucune vitrine — hors périmètre assumé (voir `check-vertical-parity.sh`).
  Si elles entrent au périmètre, ajouter une marque ici et une vitrine.
- **Mesure** : brancher les `utm_*` sur les liens sortants de chaque marque et
  vérifier la remontée dans l'analytique.

---

## Références

- ADR-0034 — norme du front grand public
- ADR-0035 — règle de couche et identités mobiles
- ADR-0038 — doctrine typographique
- ADR-0039 — cloisonnement des vitrines et trajectoire de scission du dashboard
- Issues #10273, #10274, #10275, #10276
