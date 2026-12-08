# Plan de partage et de distribution — organisation, planning, indicateurs

> **Statut :** actif depuis la mission du 2026-12-06 (issue #10358).
> **Ce que ce document est :** le **plan de partage**. Il décide qui partage
> quoi, quand, sur quel canal, et à quelle cadence on révise.
> **Ce qu'il n'est pas :** le registre d'état. L'état vit dans
> [`SUIVI.md`](SUIVI.md) ; la mesure est produite par
> [`scripts/distribution-status.py`](scripts/distribution-status.py).
>
> **La séparation en une phrase :** ce plan **décide**, `SUIVI.md`
> **enregistre**, le script **mesure**. Un plan qui enregistre son propre
> avancement finit par se déclarer vert.

## 0. Pourquoi un plan de partage séparé du suivi

`SUIVI.md` répond à « où en est-on ? ». Il ne répond pas à « qui partage quoi
cette semaine, et comment sait-on que ça a marché ? ». Les deux questions ont
des propriétaires différents et des cadences différentes :

| Question | Document | Cadence | Propriétaire |
|---|---|---|---|
| Que doit-on faire, dans quel ordre ? | ce plan | mensuelle | Oui |
| Où en est chaque action ? | `SUIVI.md` | à chaque action | Oui |
| Les compteurs sont-ils cohérents ? | `distribution-status.py` | à chaque merge | CI |
| Est-ce que ça marche ? | §5 de ce plan | hebdomadaire | Humain |

### 0.1 Le plan est mesuré, pas seulement écrit

Depuis l'issue #10366, le planning du §2 et les indicateurs du §4 ont une
**forme machine** : [`plan-registre.json`](plan-registre.json). Ce fichier ne
décide rien — il porte l'état des jalons et la valeur des indicateurs, et
`distribution-status.py` le valide.

```bash
python3 docs/DISTRIBUTION/scripts/distribution-status.py --plan    # avancement, jalons bloqués, indicateurs
python3 docs/DISTRIBUTION/scripts/distribution-status.py --check   # garde CI
```

**Pourquoi un JSON et pas un tableau de plus dans ce document :** le budget
documentaire du dépôt est saturé (`dev-hub/governance/docs-budget.json`,
1922/1922). Un `.md` supplémentaire serait refusé par
`check-docs-inventory.py`. Le JSON a un second avantage : il est lisible par le
script sans analyse de tableau Markdown, donc une cellule mal alignée ne peut
pas fausser la mesure.

**Les quatre règles que la garde oppose :**

| # | Règle | Ce qu'elle empêche |
|---|---|---|
| 1 | un jalon `fait` sans `preuve` est signalé | une déclaration d'intention déguisée en fait |
| 2 | un jalon `en cours` ou `fait` dont une dépendance n'est pas `fait` est signalé | démarrer S8 avant que P0 soit vert — le pilote brûlé |
| 3 | un indicateur sans `mesure_le` est signalé | un indicateur qu'on croit suivi et qui ne l'est pas |
| 4 | statut hors vocabulaire, propriétaire inconnu, dépendance inexistante | un registre qui se lit mal et se corrige jamais |

**Ce que le registre ne fait pas :** il ne remplace pas `SUIVI.md`. Une action
(« la fiche G2 est-elle publiée ? ») vit dans `SUIVI.md` ; un jalon (« S3 est-il
atteint ? ») vit ici. Les deux ne se recopient pas.


## 1. Organisation

### 1.1 Les deux rôles

| Rôle | Qui | Ce qu'il possède | Ce qu'il ne fait pas |
|---|---|---|---|
| **Oui** | l'agent | produire, mesurer, publier ce qui est publiable, tenir le registre | décider d'un prix, signer un contrat, parler à un client réel |
| **Humain** | le propriétaire | décider, signer, prospecter, valider un contenu nominatif | saisir un compteur à la main |

**Règle d'attribution :** une action sans `Owner` renseigné dans `SUIVI.md`
n'existe pas. Une action `Humain` qui traîne trois semaines est un signal : soit
elle n'est pas prioritaire, soit elle bloque tout le reste.

### 1.2 Ce qui se décide où

| Décision | Où elle se prend | Où elle s'écrit |
|---|---|---|
| Cible, ticket, mode d'entrée | ADR-GTM-001 | `docs/GOTO_MARKET/ADR_GTM_001_*` |
| Prix et plans | ADR-0014 | `docs/architecture/adr/0014-*` |
| Séquence de distribution | `PLAN_DISTRIBUTION.md` | `docs/DISTRIBUTION/` |
| Économie, revenus, coûts | `BUSINESS_PLAN.md` | `docs/DISTRIBUTION/` |
| Marques et domaines | `MARQUES_ET_IDENTITES.md` + code | `docs/DISTRIBUTION/` + `front/web-surfaces/web-tenant-showcase` |
| Canaux et messages | `ACQUISITION.md` | `docs/DISTRIBUTION/` |
| Marchés et angles | `INTERNATIONAL.md` | `docs/DISTRIBUTION/` |
| État de chaque action | `SUIVI.md` | `docs/DISTRIBUTION/` |

**Aucune décision ne vit dans deux documents.** Si un chiffre apparaît à deux
endroits, l'un des deux est une copie et va dériver.

## 2. Planning de partage — 12 semaines

Le point de départ est **S1 = la semaine qui suit la livraison de cette
mission**. Les semaines sont relatives : un planning daté en absolu devient faux
au premier glissement, et personne ne le corrige.

### 2.1 Vue d'ensemble

| Semaine | Objet | Sortie attendue | Dépend de |
|---|---|---|---|
| S1 | Socle documentaire + marques | 5 documents livrés, README à jour | — |
| S2 | Prérequis P0 — état réel | tableau P0 à jour, écarts nommés | S1 |
| S3 | Cibles entreprise | grille de sélection appliquée, 10 comptes au CRM | S2 |
| S4 | Cartographie DAF/DSI | 10 fiches de compte complètes | S3 |
| S5 | Messages nominatifs | 10 messages écrits, un par compte | S4 |
| S6 | Canaux à froid — socle | vitrine + 3 pages SEO + 1 article | S1 |
| S7 | Canaux à froid — social | 1 vidéo pilier + 3 formats courts | S6 |
| S8 | Outbound DAF | 10 envois, 3-5 conversations visées | S5, P0 |
| S9 | Démonstration | scénario de démo sur données anonymisées | S8 |
| S10 | Revue technique DSI | dossier de sécurité en main | S9 |
| S11 | Pilote | contrat de pilote prêt à signer | S10 |
| S12 | Revue de cycle | décision : continuer / corriger / arrêter | S1-S11 |

### 2.2 Ce que le planning interdit

- **Démarrer S8 avant que P0 soit vert.** Un pilote brûlé sur une revue DSI
  ferme le segment — c'est la règle de `PLAN_DISTRIBUTION.md` §2.
- **Lancer S6 et S8 la même semaine avec la même personne.** Le froid et le
  chaud demandent deux registres ; les mélanger produit des messages génériques.
- **Sauter S12.** Un cycle sans revue est un cycle qu'on répète par habitude.

### 2.3 Le chemin critique

```
P0 (SAML, multi-entités, SCIM, dossier sécurité)
  └─> S3 ciblage ─> S4 DAF ─> S5 messages ─> S8 outbound ─> S9 démo ─> S11 pilote
```

Tout le reste (S6, S7 — le froid) est **parallèle** et ne bloque pas le chemin
critique. C'est pour cela que le froid peut démarrer en S6 même si P0 glisse :
il ne dépend pas de P0.

## 3. Le plan de partage, canal par canal

« Partager » ne veut pas dire « publier partout ». Chaque canal a un objet, une
cadence et un propriétaire.

| Canal | Ce qu'on partage | Cadence | Owner | Mesure |
|---|---|---|---|---|
| LinkedIn (page + profils) | positionnement, cas d'usage, vidéos piliers | 2/semaine | Oui | impressions, clics UTM, leads |
| YouTube | films piliers par verticale | 1/mois | Oui | vues, taux de complétion, clics |
| TikTok / Reels / Shorts | formats 9:16, pointage terrain | 3/semaine | Oui | vues, partages, clics |
| X / Twitter | threads techniques, décisions d'architecture | 1/semaine | Oui | impressions, clics |
| GitHub (README, topics) | le produit lui-même | continu | Oui | étoiles, clones, issues |
| Annuaires open source | fiche produit | une fois, puis mise à jour | Oui | clics référents |
| Vitrine SEO | pages verticale, comparatifs, alternatives | 2 pages/mois | Oui | positions, clics organiques |
| Communautés (FB/WhatsApp DZ/MA/TN/SN/CI) | offre PME, démonstration | 1/semaine | Humain | messages entrants |
| Outbound DAF | message nominatif | 10 comptes / cycle | Humain | réponses, rendez-vous |
| Partenaires / revendeurs | offre + marge | trimestriel | Humain | leads apportés |

**Règle de partage :** un contenu partagé sans UTM n'est pas mesurable, donc il
n'a pas été partagé — il a été publié. La convention est
[`CONVENTION_UTM.md`](../GOTO_MARKET/CONVENTION_UTM.md).

## 4. Indicateurs de suivi

### 4.1 Les indicateurs qui décident

Ce sont les seuls qui peuvent arrêter ou relancer le plan.

| # | Indicateur | Définition | Source | Fréquence | Seuil d'alerte |
|---|---|---|---|---|---|
| 1 | Prérequis P0 verts | lignes `fait` en §1.1 de `SUIVI.md` | `distribution-status.py` | hebdo | < 7/7 = pas d'outbound |
| 2 | Comptes ciblés nommés | comptes avec `owner_id` au CRM | CRM | mensuel | < 10 = ciblage incomplet |
| 3 | Conversations DAF qualifiées | statut `qualified` au CRM | CRM | mensuel | 0 sur 6 semaines = message ou cible faux |
| 4 | Revues techniques DSI | revue tenue, dossier en main | CRM | mensuel | 0 = blocage technique non levé |
| 5 | Pilotes signés | contrat signé | contrat | mensuel | 0 sur 2 cycles = arrêter et réviser |
| 6 | Leads `hot` non rappelés < 24 h | SLA de rappel | `marketing:leads-sla-check` | quotidien | > 0 = fuite de chaleur |

`[sourcé]` `SUIVI.md` §3 et `QUALIFICATION_LEADS.md`.

### 4.2 Les indicateurs de canal

Ils expliquent **pourquoi** les indicateurs de §4.1 bougent. Ils ne décident
pas seuls.

| Indicateur | Source | Fréquence | Ce qu'il révèle |
|---|---|---|---|
| Portée par canal | UTM | mensuel | quel canal apporte du volume |
| Taux de clic (CTR) | UTM | mensuel | quel message accroche |
| Coût par lead | dépense / leads | mensuel | quel canal est soutenable |
| Taux froid → chaud | CRM (score) | mensuel | si le contenu qualifie |
| Essais créés | `trial_provisionings` (statut `provisioned`) | hebdo | si le self-serve fonctionne |
| Essai → payant | facturation | mensuel | si le produit convertit |
| Churn PME | facturation | mensuel | si la rétention tient |

### 4.3 Les indicateurs qu'on ne suit pas

- **Nombre de publications.** Une vague de 20 posts et 0 conversation est un
  échec ; un compteur de posts le montrerait comme un succès.
- **Nombre d'abonnés.** Il ne paie pas.
- **Impressions seules.** Elles mesurent la distribution, pas l'intérêt.

`[sourcé]` `SUIVI.md` §3 : « Pas le nombre de publications : le nombre de
conversations qualifiées avec un DAF puis de pilotes signés. »

## 5. Cadence de revue

### 5.1 Revue hebdomadaire (30 min)

Ordre du jour fixe, dans cet ordre :

1. **P0** — qu'est-ce qui est passé de `bloqué` à `fait` cette semaine ?
2. **Chemin critique** — où en est-on sur S3 → S11 ?
3. **Chaud** — combien de leads `hot`, combien rappelés sous 24 h ?
4. **Froid** — qu'est-ce qui a été partagé, avec quel UTM, quel signal ?
5. **Décision** — une seule : continuer, corriger un canal, ou arrêter un canal.

**Sortie :** les lignes de `SUIVI.md` mises à jour, et rien d'autre. Une revue
qui produit un compte rendu sans mise à jour du registre n'a pas eu lieu.

### 5.2 Revue mensuelle (90 min)

1. Les 6 indicateurs de §4.1 contre leur cible ;
2. le coût par lead par canal ;
3. la cohérence avec `BUSINESS_PLAN.md` §5 (les hypothèses tiennent-elles ?) ;
4. une décision de réallocation : quel canal reçoit le temps du mois suivant.

### 5.3 Revue de cycle (S12)

Trois issues possibles, et une seule est choisie :

| Issue | Condition | Action |
|---|---|---|
| **Continuer** | ≥ 3 conversations qualifiées, ≥ 1 pilote en cours | reconduire le cycle |
| **Corriger** | du volume mais pas de qualification | changer le message ou la cible, pas le canal |
| **Arrêter** | 0 conversation sur 2 cycles | arrêter le canal, réallouer |

## 6. Articulation avec les autres documents

| Question | Document |
|---|---|
| Quelle est la séquence entreprise P0-P5 ? | [`PLAN_DISTRIBUTION.md`](PLAN_DISTRIBUTION.md) |
| Quelle est l'économie du plan ? | [`BUSINESS_PLAN.md`](BUSINESS_PLAN.md) |
| Quelles marques, quels domaines ? | [`MARQUES_ET_IDENTITES.md`](MARQUES_ET_IDENTITES.md) |
| Quels canaux, chaud ou froid ? | [`ACQUISITION.md`](ACQUISITION.md) |
| Quels marchés, quels angles ? | [`INTERNATIONAL.md`](INTERNATIONAL.md) |
| Où en est chaque action ? | [`SUIVI.md`](SUIVI.md) |
| Les compteurs sont-ils cohérents ? | `scripts/distribution-status.py --check` |

## 7. Ce que ce plan ne fait pas

- Il ne remplace pas `SUIVI.md` : il ne contient aucun état.
- Il ne fixe pas de date absolue : les semaines sont relatives au démarrage.
- Il ne promet pas de résultat : il fixe des seuils d'alerte, pas des objectifs
  de vente.
