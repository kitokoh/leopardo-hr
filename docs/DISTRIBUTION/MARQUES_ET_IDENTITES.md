# Marques et identités — une marque par groupe de parties prenantes

> **Statut :** les huit noms publics retenus sont appliqués aux vitrines web et mobiles. Zeat et Gvoyage ont été synchronisés dans les apps Flutter le 2026-12-22. La validation juridique, DNS et stores reste requise.
> **Constat central :** la stratégie multi-identités **est déjà implémentée dans
> le code**. Ce document ne la crée pas — il la rend visible côté distribution,
> dit exactement ce qui existe, et nomme ce qui reste à faire.
>
> **Sources de vérité (ne pas recopier, y renvoyer) :**
> - code des identités : `front/web/src/modules/public-surfaces/<verticale>/identity/*-identity.ts`
> - registre de gamme : `front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts`
> - état mesuré : [`docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md`](../architecture/IDENTITES_PARTIES_INDEPENDANTES.md)
> - garde exécutable : `dev-hub/tools/check-independent-identities.sh`

## 1. La réponse courte

| Question | Réponse | Preuve |
|---|---|---|
| Chaque verticale a-t-elle un nom propre ? | **Oui** | `copy/surfaces-copy.ts` → `displayName` par verticale, en 4 langues |
| Chaque verticale a-t-elle un domaine propre ? | **Oui** | `canonicalDomain` dans chaque `*-identity.ts` |
| Chaque verticale a-t-elle une identité visuelle propre ? | **Oui** | palette, icône, image Open Graph, typographie par verticale |
| Est-ce opposé par un test ? | **Oui** | `check-independent-identities.sh` + tests de cloisonnement par hôte |
| Est-ce visible côté distribution ? | **Non, avant ce document** | c'était le manque |

**En une phrase :** le produit était déjà multi-marques ; la distribution ne le
savait pas. Un commercial ne pouvait pas répondre à « quel est le site des
restaurateurs ? » en lisant `docs/DISTRIBUTION/`.

Les marques verticales ci-dessous s'adressent aux utilisateurs des vitrines
grand public. **Leopardo** reste la marque de la suite métier vendue aux
professionnels, et **Leopardo Découvrir** reste l'entrée grand public
multi-verticale. Les domaines `*.leopardo.app`, les packages et identifiants
de stores restent des références de travail; ils ne sont pas modifiés par ce
changement de nom. Les noms sont provisoires jusqu'aux recherches de marque,
domaines et stores dans les pays de lancement.

## 2. Le tableau des marques

Chaque ligne est vérifiable dans le fichier d'identité cité. Le nom affiché est
celui de la locale `fr` ; les locales `en`, `tr`, `ar` portent leur propre nom.

| Verticale | Marque (nom propre) | Domaine canonique | `basePath` | Fichier d'identité | Statut |
|---|---|---|---|---|---|
| `restaurant` | **Zeat** | `restaurants.leopardo.app` | `/restaurants` | `restaurants/identity/restaurant-identity.ts` | `implémenté` |
| `retail` | **Tijaroq** | `marche.leopardo.app` | `/boutiques` | `retail/identity/retail-identity.ts` | `implémenté` |
| `hospitality` | **Rouvana** | `sejours.leopardo.app` | `/stay` | `hospitality/identity/hospitality-identity.ts` | `implémenté` |
| `trade` | **Daryli** | `entreprises.leopardo.app` | `/entreprises` | `trade/identity/trade-identity.ts` | `implémenté` |
| `travel` | **Gvoyage** | `voyages.leopardo.app` | `/billets` | `travel/identity/travel-identity.ts` | `implémenté` |
| `pharmacy` | **Pharmax** | `pharmax.leopardo.app` | `/pharmacies` | `pharmacy/identity/pharmacy-identity.ts` | `implémenté` |
| `vtc` | **Rimaya** | `mobilite.leopardo.app` | `/operateurs` | `vtc/identity/mobility-identity.ts` | `implémenté` |
| `careers` | **Khedma** | `carrieres.leopardo.app` | `/emploi` | `careers/identity/careers-identity.ts` | `implémenté` |
| *(tout-en-un)* | **Leopardo Découvrir** | `decouvrir.leopardo.app` | `/decouvrir` | `portal/` + `brand-line.ts` | `implémenté` |

**L'exemple demandé — les restaurateurs — est donc déjà une marque à part
entière :** nom propre (`Zeat`), domaine propre
(`restaurants.leopardo.app`), palette braise/ambre (`#C2410C`), icône propre,
image Open Graph propre, quatre locales. Ce n'est pas une route du site
principal : c'est une surface dont le cloisonnement par hôte est testé.

## 3. Les deux familles de marques

Le registre `brand-line.ts` distingue deux rôles, et cette distinction est
économique, pas esthétique :

| Rôle | Nombre | Rôle économique |
|---|---|---|
| **`specialised`** | 8 | une marque par problème bien défini — elle capte une intention précise (« logiciel de restaurant ») |
| **`all-in-one`** | 1 | la marque tout-en-un — elle sert d'**étalon de mesure** : on compare « le portail » aux marques spécialisées |

**Pourquoi l'étalon compte :** sans marque tout-en-un, on ne peut pas savoir si
une marque spécialisée performe *parce qu'elle est spécialisée* ou *parce
qu'elle a plus de trafic*. L'étalon rend la comparaison possible.

## 4. L'attribution — ce qui rend le marketing mesurable

Chaque marque porte un `attribution.source` **unique**, posé en `utm_source` :

| Marque | `utm_source` |
|---|---|
| Leopardo Découvrir | `leopardo-decouvrir` |
| Zeat | `leopardo-restaurants` |
| Tijaroq | `leopardo-marche` |
| Rouvana | `leopardo-sejours` |
| Daryli | `leopardo-entreprises` |
| Gvoyage | `leopardo-voyages` |
| Pharmax | `leopardo-pharmax` |
| Rimaya | `leopardo-mobilite` |
| Khedma | `leopardo-carrieres` |

**Invariant opposé par le code :** deux marques ne peuvent pas partager un
`source`. Si elles le partageaient, l'analytique ne pourrait plus dire par
quelle marque un client est arrivé — et toute la stratégie multi-marques
deviendrait un coût sans mesure.

**Règle de distribution :** un lien sortant d'une marque porte **son** `source`,
jamais celui d'une autre. Un lien « Zeat » qui porte
`utm_source=leopardo-decouvrir` fausse la mesure des deux marques.

## 5. Ce qui est implémenté, et ce qui ne l'est pas

### 5.1 Implémenté (vérifié dans le code)

- 8 identités de vitrine complètes (nom, domaine, palette, icône, OG, locales) ;
- un registre de gamme validé au chargement (`createBrandLineRegistry`) ;
- un cloisonnement par hôte : une vitrine refuse en 404 les routes des autres ;
- des icônes d'installation distinctes deux à deux (web et mobile) ;
- une garde CI qui échoue si deux vitrines partagent un visuel.

### 5.2 Non implémenté (à faire, avec son propriétaire)

| Manque | Impact distribution | Propriétaire |
|---|---|---|
| Les domaines `*.leopardo.app` sont en statut `target`, pas `live` | une marque sans domaine résolu n'est pas trouvable | Humain (DNS) |
| `trade` attend son provisionnement de déploiement | la vitrine Daryli n'est pas servie | Oui |
| L'espace authentifié `(dashboard)` partage encore l'origine des vitrines | un client d'une marque atterrit sur l'app principale | Oui (ADR-0039 étape 1) |
| Aucune page de marque dans `docs/DISTRIBUTION/` avant ce document | le commercial ne savait pas quoi vendre sous quel nom | **fait ici** |

**Ce que ce document ne prétend pas :** que les neuf marques sont en ligne ou
que leurs noms sont juridiquement libres. Les identités et libellés de travail
sont **implémentés** ; leur mise en ligne dépend d'actions DNS et de déploiement
et leur publication dépend d'une validation juridique et stores.

## 6. Comment une marque se vend

Chaque marque a son propre parcours de découverte. Les professionnels paient
l'abonnement à Leopardo; les utilisateurs finaux trouvent un établissement,
un service ou une offre depuis la vitrine de la marque.

La règle tarifaire cible est précisée par [ADR-GTM-003](../GOTO_MARKET/ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md) :
l’accès consommateur reste gratuit; le tenant vertical reçoit sa première
année de licence offerte, puis choisit le renouvellement annuel pour un service
hébergé. Une licence à vie est réservée à l’auto-hébergement et exclut les
coûts d’infrastructure et d’assistance récurrente. **Ce modèle n’est pas encore
disponible dans le checkout**; aucune vitrine ou vidéo ne doit le présenter
comme achetable avant que prix, termes et prélèvements consentis soient prêts.
Il ne modifie pas le pilote payant de l’offre entreprise Leopardo.

| Marque publique | Public de la vitrine | Ce qu'il trouve | Domaine cible |
|---|---|---|---|
| Zeat | restaurateur, groupe de restauration | planning, pourboires, pointage cuisine | `restaurants.leopardo.app` |
| Tijaroq | commerçant, supérette | caisse, stock, équipe | `marche.leopardo.app` |
| Rouvana | hôtelier, gestionnaire | planning saisonnier, extras | `sejours.leopardo.app` |
| Daryli | PME B2B, négoce | devis, chantiers, paie | `entreprises.leopardo.app` |
| Gvoyage | agence de voyage | réservations, commissions | `voyages.leopardo.app` |
| Pharmax | pharmacien | gardes, planning, paie | `pharmax.leopardo.app` |
| Rimaya | opérateur VTC/taxi | courses, chauffeurs, paie | `mobilite.leopardo.app` |
| Khedma | recruteur, candidat | offres, candidatures | `carrieres.leopardo.app` |
| Leopardo Découvrir | visiteur qui ne sait pas encore | la vue d'ensemble | `decouvrir.leopardo.app` |

**Conséquence pour la distribution :** une campagne de découverte grand public
affiche le nom de la vitrine concernée. Une campagne qui vend l'abonnement
métier au professionnel reste sous Leopardo et montre la vitrine indépendante
comme bénéfice apporté à ses clients. La marque tout-en-un sert de point
d'entrée à l'audience qui n'a pas encore de besoin nommé.

## 7. Ce que la distribution doit faire de ce document

1. **Nommer la marque dans chaque action de `SUIVI.md`.** Une action « vidéo
   restauration » est une action de la marque *Zeat*, pas de
   « Leopardo ».
2. **Utiliser le `utm_source` de la marque** dans tout lien sortant.
3. **Ne pas promettre un domaine qui n'est pas `live`.** Tant que
   `restaurants.leopardo.app` n'est pas résolu, on renvoie vers le `basePath`
   servi, pas vers le domaine cible.
4. **Signaler tout écart** entre ce tableau et le code : c'est un bug de
   distribution, pas une nuance.

**Ce que la garde ne couvre pas :** la cohérence entre ce document et le code
était un contrôle humain. Elle ne l'est plus : `check-distribution-brands.py`
(issue #10369) la vérifie à chaque merge.

## 8. La garde

`dev-hub/tools/check-independent-identities.sh` échoue si :

1. deux vitrines partagent un `iconPath` ou un `ogImagePath` ;
2. une vitrine n'a pas ses cinq PNG d'installation ;
3. une surface réutilise les icônes du produit RH ;
4. deux apps mobiles dédiées partagent leur icône de lancement.

Elle a un `--self-test` : une duplication injectée doit être détectée, sinon la
garde est cassée et le dit.

### 8.1 La cohérence document ↔ code est désormais opposable

`dev-hub/tools/check-distribution-brands.py` (issue #10369) ferme le trou que
cette section nommait. Il **dérive** le tableau du code et vérifie cinq choses :

| # | Vérification | Ce qu'elle empêche |
|---|---|---|
| 1 | chaque marque de `brand-line.ts` figure dans ce document | une marque invisible pour un commercial |
| 2 | chaque domaine cité ici existe dans le code, et inversement | une promesse de domaine qui n'existe pas |
| 3 | chaque `attribution.source` du code figure ici | un lien sortant non attribuable |
| 4 | le nombre de marques annoncé est le nombre réel | « 8 marques » alors que le code en a 9 |
| 5 | la couverture paie de `INTERNATIONAL.md` correspond au résolveur | « 21 pays » alors que le code en résout 26 |

**Ce que la garde a trouvé en s'installant :** `INTERNATIONAL.md` annonçait
21 pays quand le résolveur en enregistre **26**, et marquait `[à vérifier]` le
Sénégal, qui est le seul pays en `production`. Le document sous-estimait le
produit — un commercial vendait moins que ce qu'il pouvait vendre. Corrigé au
§1.1 de `INTERNATIONAL.md`.

**Ce qu'elle ne couvre pas :** la résolution DNS réelle des domaines. C'est une
action propriétaire, hors dépôt ; `check-canonical-domain-live.sh` en a la
charge quand un environnement est disponible.

