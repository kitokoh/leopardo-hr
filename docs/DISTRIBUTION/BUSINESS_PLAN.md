# Business plan de la distribution

> **Statut :** actif depuis la mission du 2026-12-06 (issues #10357 → #10362).
> **Arbitrages de référence :** [`ADR-GTM-001`](../GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md)
> (cible entreprise, pilote payant) et [`ADR-0014`](../architecture/adr/0014-plan-pricing-canonical-decisions.md)
> (plans et prix canoniques).
> **Étude de marché :** [`ETUDE_MARCHE_GRAND_COMPTE_2026.md`](../GOTO_MARKET/ETUDE_MARCHE_GRAND_COMPTE_2026.md).
>
> **Ce document décide l'économie.** Il ne recopie ni le pitch
> (`docs/REFERENTIEL_PRODUIT/MESSAGE.md`), ni les canaux
> (`docs/GOTO_MARKET/REGISTRE_CANAUX.md`), ni l'état d'avancement (`SUIVI.md`) :
> il y renvoie.

## 0. Règle de vérité de ce document

Un business plan qui mélange un chiffre mesuré et une intuition devient un
document de communication. Ici, **chaque chiffre porte sa provenance** :

| Marque | Signification |
|---|---|
| **`[sourcé]`** | Le chiffre existe dans le dépôt, avec son fichier et sa date. Il est vérifiable. |
| **`[hypothèse]`** | Le chiffre est une hypothèse de travail, posée pour être contestée. Il n'a aucune valeur de preuve. |
| **`[à mesurer]`** | Le chiffre n'existe pas encore. Il est nommé pour être instrumenté, pas estimé. |

Aucun chiffre `[hypothèse]` ne peut être publié sur une surface commerciale. Un
chiffre `[à mesurer]` ne peut pas devenir un objectif avant d'avoir une source.

---

## 1. Résumé exécutif

Leopardo est une suite de gestion pour entreprises de terrain (RH, paie,
pointage, absences, CRM, comptabilité, opérations), distribuée en web, mobile et
borne, en cloud ou auto-hébergée.

Le plan repose sur **trois moteurs de revenus** qui ne se cannibalisent pas :

1. **Le pilote entreprise** — un groupe multi-entités de 500 à 5 000 salariés,
   entrée par le DAF, pilote payant de 12 semaines sur **une** entité, puis
   extension au groupe. C'est la stratégie de référence (ADR-GTM-001).
2. **L'abonnement PME** — une entreprise de 5 à 250 salariés qui s'inscrit
   elle-même, sur les plans canoniques Free / Pilot / Operations (ADR-0014).
3. **Le self-serve international** — la même offre PME, vendue hors du Maghreb
   par la langue, l'auto-hébergement et les partenaires.

**La thèse économique en une phrase :** le ticket entreprise (30-80 k€/an) paie
l'acquisition et finance le produit ; le volume PME (1,5-6 k€/an) paie la
croissance et prouve l'usage ; le self-serve international fait du volume sans
coût d'acquisition marginal.

**Ce que le plan refuse :** vendre au volume sur le segment entreprise (le CAC
dépasse le ticket), et promettre une conformité validée qui n'existe pas.

---

## 2. Marché

### 2.1 Marché mondial — contexte, pas cible

| Indicateur | Valeur 2026 | Provenance |
|---|---|---|
| Marché HCM mondial | 44,3 à 46,9 Md$ | `[sourcé]` `ETUDE_MARCHE_GRAND_COMPTE_2026.md` §2.1 |
| Croissance | 8,1 à 8,7 %/an jusqu'en 2031-2032 | `[sourcé]` idem |
| Part de la paie dans le HCM | 43,8 à 47,3 % | `[sourcé]` idem |
| Paie multi-pays | 12,06 Md$ (2026) → 20,55 Md$ (2031) | `[sourcé]` idem |
| Concentration paie multi-pays | Top 5 = 40-45 % | `[sourcé]` idem |

**Lecture :** la paie est la plus grosse sous-catégorie du marché, et c'est
exactement là que Leopardo a un moteur qui tourne. Ce n'est pas un hasard si le
pack de lancement est la paie.

### 2.2 Marché adressable — segment entreprise

Méthode posée pour être contestable (`[sourcé]` `ETUDE_MARCHE_GRAND_COMPTE_2026.md` §2.2) :

| Étape | Hypothèse | Valeur |
|---|---|---|
| Groupes privés 500-5 000 salariés, DZ + MA + TN | densité de l'emploi formel privé | ~2 500 |
| Taux équipables à 3 ans | 30 % | 750 |
| ARPU moyen (500-2 000 salariés, 2,5-3 €/salarié/mois) | ~30 000 €/an | 30 k€ |
| **SAM entreprise** | 750 × 30 k€ | **≈ 22 M€/an** |

**Le chiffre est modeste, et c'est le point.** Le SAM entreprise est plus petit
que le SAM PME, mais l'économie par client est radicalement différente :

| | PME de terrain | Groupe multi-entités |
|---|---|---|
| Ticket annuel | 1 500 - 6 000 € | **30 000 - 80 000 €** |
| Cycle de vente | 2-6 semaines | **6-12 mois** |
| Décideurs | 1 (le dirigeant) | **5-8** |
| Coût d'acquisition | Faible | **Élevé** (15-30 k€) |
| Valeur de référence | Faible | **Très forte** (un groupe en ouvre dix) |
| Rétention attendue | 70-80 % | **90-95 %** |

`[sourcé]` idem §2.2.

### 2.3 Marché adressable — segment PME

Le segment PME n'a pas d'étude dédiée dans le dépôt. Ce qui est connu :

- le plan canonique `Operations` couvre **200 employés** (ADR-0014) ;
- le plan `Free` couvre **5 employés** — c'est le levier d'acquisition
  organique documenté par l'ADR-0014 ;
- le ticket PME observé dans le repositionnement est de **1,5-6 k€/an**
  `[sourcé]` `REPOSITIONNEMENT_2026.md` ;
- le nombre de PME adressables par pays est **`[à mesurer]`** — il n'existe
  aucune source dans le dépôt, et l'inventer serait exactement le défaut que
  l'audit du 2026-12-01 a condamné.

**Conséquence :** le plan PME est piloté par le **coût d'acquisition** et le
**taux de conversion**, pas par une taille de marché annoncée.

### 2.4 Marché servi à 3 ans (SOM)

`[sourcé]` `ETUDE_MARCHE_GRAND_COMPTE_2026.md` §2.2 : **5 à 8 groupes signés →
400 000 à 700 000 € ARR**. Atteignable avec 2 commerciaux et 2 références
publiables. Ce n'est pas un marché de volume, c'est un marché de **comptes**.

---

## 3. Offres et prix

### 3.1 Catalogue canonique (ADR-0014)

| Code API | Nom affiché | Prix mensuel | Prix annuel | Employés inclus |
|---|---|---|---|---|
| `free` | Free | 0 € | 0 € | 5 max |
| `pilot` | Pilot | 29 €/mois | 290 €/an | 30 max |
| `operations` | Operations | 79 €/mois | 790 €/an | 200 max |
| `enterprise` | Enterprise | Sur devis | Sur devis | Illimité |

`[sourcé]` `docs/architecture/adr/0014-plan-pricing-canonical-decisions.md`.

**Règles opposables :**

- `Starter` et `Business` sont des alias legacy : **interdits** sur toute
  surface neuve.
- Le plan Free est **public** et sélectionnable — c'est le levier d'acquisition.
- Essai : 30 jours sur Free, 14 jours sur les plans payants.

### 3.2 L'offre entreprise (hors catalogue)

Le segment entreprise ne s'achète pas au plan : il s'achète au **pilote**.

| Élément | Valeur | Provenance |
|---|---|---|
| Durée | 12 semaines | `[sourcé]` ADR-GTM-001 |
| Périmètre | **une** entité, un site, 150-400 salariés | `[sourcé]` `PLAN_DISTRIBUTION.md` §3 |
| Prix du pilote | 8-15 k€ | `[sourcé]` idem |
| Critères de succès | 3 paies sans erreur, 100 % des heures prouvées | `[sourcé]` `SUIVI.md` §1.5 |
| Conversion cible | contrat annuel 30-80 k€ | `[sourcé]` ADR-GTM-001 |

**Pourquoi un pilote payant et pas un essai gratuit :** un essai gratuit sur un
groupe ne produit pas de décision — il produit une évaluation sans sponsor. Le
pilote payant engage un budget, donc un propriétaire interne, donc une décision.

### 3.3 Ce que l'offre ne promet jamais

- une conformité légale « validée » — les référentiels de paie sont en statut
  `pilot` ;
- SOC 2 ou ISO 27001 avant le pilote — non détenus ;
- un déploiement groupe d'emblée — le plan commence par **une** entité ;
- l'essai 14 jours à une cible entreprise — c'est le pilote qui est le produit
  d'appel.

`[sourcé]` `PLAN_DISTRIBUTION.md` §3 (disqualifiants) et `MESSAGE.md`.

---

## 4. Modèle de revenus

### 4.1 Les trois moteurs

| Moteur | Unité de vente | Prix | Cycle | Rôle économique |
|---|---|---|---|---|
| **Pilote entreprise** | un groupe, une entité | 8-15 k€ puis 30-80 k€/an | 6-12 mois | paie l'acquisition, crée la référence |
| **Abonnement PME** | une entreprise | 290-790 €/an | 2-6 semaines | volume, preuve d'usage, cash récurrent |
| **Self-serve international** | une entreprise | 290-790 €/an (ou auto-hébergé) | immédiat | volume sans CAC marginal |

### 4.2 Ce qui fait grandir chaque moteur

| Moteur | Levier de croissance | Levier de rétention |
|---|---|---|
| Pilote entreprise | une référence nommable ouvre le groupe et le secteur | coût de sortie élevé (paie + pointage + audit) |
| Abonnement PME | passage Free → Pilot → Operations quand l'effectif grandit | usage quotidien (pointage) |
| Self-serve international | langue + auto-hébergement + partenaires | communauté open source, MIT |

### 4.3 Revenu récurrent vs revenu de service

Le pilote est un **revenu de service** (12 semaines, accompagné). Le contrat qui
suit est du **revenu récurrent**. Le business plan ne compte jamais un pilote
comme de l'ARR : un pilote non converti est un coût d'acquisition, pas un
revenu.

---

## 5. Hypothèses de revenus à 3 ans

> **Tout ce tableau est `[hypothèse]`.** Il n'existe aucune donnée de vente
> réelle dans le dépôt au 2026-12-06 (`SUIVI.md` §3 : 0 pilote, 0 conversation
> qualifiée). Ces chiffres servent à dimensionner l'équipe et la trésorerie, pas
> à communiquer.

| Ligne | Année 1 | Année 2 | Année 3 |
|---|---|---|---|
| Pilotes signés | 1 | 3 | 6 |
| Revenu de pilote (10 k€ moyen) | 10 k€ | 30 k€ | 60 k€ |
| Groupes convertis en contrat | 0 | 2 | 5 |
| ARR entreprise (40 k€ moyen) | 0 | 80 k€ | 200 k€ |
| PME payantes (fin d'année) | 15 | 60 | 150 |
| ARR PME (600 € moyen) | 9 k€ | 36 k€ | 90 k€ |
| **Revenu total année** | **≈ 19 k€** | **≈ 146 k€** | **≈ 350 k€** |
| **ARR de sortie** | **≈ 9 k€** | **≈ 116 k€** | **≈ 290 k€** |

**Cohérence avec le SOM :** 5 groupes à 40 k€ = 200 k€ d'ARR entreprise en
année 3, dans la fourchette 400-700 k€ seulement si l'ARPU monte à 60-80 k€
(groupes de 2 000+ salariés). Le scénario central suppose donc des groupes
**plus petits** que le SOM. C'est volontaire : un plan qui atteint son SOM dès
l'année 3 n'est pas un plan, c'est une promesse.

### 5.1 Ce qui doit être vrai pour que ces chiffres tiennent

| Condition | Vérifiable par | État |
|---|---|---|
| Les 7 prérequis P0 sont verts | `SUIVI.md` §1.1, `distribution-status.py` | 1/7 au 2026-12-03 |
| 10 comptes nommés et qualifiés | CRM, `owner_id` renseigné | 0 |
| 3-5 conversations DAF | CRM, statut `qualified` | 0 |
| 1 pilote signé | contrat | 0 |
| Taux de conversion pilote → contrat ≥ 50 % | CRM | `[à mesurer]` |
| Churn PME ≤ 25 %/an | facturation | `[à mesurer]` |

**Règle :** si une condition de cette table est fausse, le scénario correspondant
tombe. Un plan qui ne dit pas ce qui doit être vrai est un souhait.

---

## 6. Structure de coûts

| Poste | Nature | Ordre de grandeur | Provenance |
|---|---|---|---|
| Produit (ingénierie) | fixe | 2-3 ETP | `[hypothèse]` |
| Vente entreprise | fixe + variable | 2 commerciaux | `[sourcé]` cible SOM « 2 commerciaux » |
| Acquisition entreprise (CAC) | variable | 15-30 k€ par groupe | `[sourcé]` `ETUDE_MARCHE` §2.2 |
| Hébergement | variable | Render / Vercel, par tenant | `[à mesurer]` |
| Conformité (si SOC 2 visé) | ponctuel | 25-60 k€ | `[sourcé]` `ETUDE_MARCHE` §8 |
| Paiement | variable | commission Stripe / Chargily | `[sourcé]` intégrations présentes |
| Support / CS | fixe | 1 ETP pour 20 comptes entreprise | `[hypothèse]` |

**Le poste qui décide de la survie n'est pas le produit, c'est le CAC avancé.**
Un CAC de 25 000 € doit être payé **avant** le premier encaissement du contrat.
C'est un problème de trésorerie, pas de marge.

---

## 7. Unit economics

### 7.1 Groupe entreprise (2 000 salariés, 3 €/salarié/mois)

| Étape | Calcul | Valeur |
|---|---|---|
| ARR | 2 000 × 3 € × 12 | **72 000 €** |
| Durée de vie | rétention 95 %/an | ~5 ans |
| LTV | 72 000 × 5 × 0,95 (approx.) | **≈ 340 000 €** |
| CAC | acquisition + avant-vente | **25 000 €** |
| Payback | 25 000 / (72 000/12) | **≈ 4,2 mois** |
| Ratio LTV/CAC | 340 000 / 25 000 | **≈ 13,6** |

`[sourcé]` `ETUDE_MARCHE_GRAND_COMPTE_2026.md` §2.3.

**Lecture :** le ratio est excellent, le payback est court — **mais** il faut
avancer 25 000 € et attendre 6-12 mois de cycle avant le premier euro. Un ratio
LTV/CAC de 13 ne sauve pas une entreprise qui n'a pas de trésorerie.

### 7.2 PME (plan Operations, 79 €/mois)

| Étape | Calcul | Valeur |
|---|---|---|
| ARR | 79 × 12 | **948 €** |
| Marge brute | ~80 % (hébergement + paiement) | 758 €/an |
| Durée de vie | churn 25 %/an → 4 ans | 4 ans |
| LTV | 758 × 4 | **≈ 3 030 €** |
| CAC self-serve | contenu + essai | **`[à mesurer]`** |
| CAC outbound PME | 1 commercial, 2-6 semaines | **`[hypothèse]` 400-900 €** |

**Le point critique :** si le CAC outbound PME dépasse ~900 €, le canal PME
outbound ne se rembourse pas. C'est pourquoi le PME doit venir **de lui-même**
(recherche organique, annuaires, réseaux sociaux) — c'est exactement l'objet de
`ACQUISITION.md`.

### 7.3 Seuil de rentabilité

`[hypothèse]` avec une équipe de 5 ETP à 60 k€ chargés = 300 k€/an de coûts
fixes :

- il faut **≈ 4 groupes à 72 k€** ou **≈ 400 PME à 758 € de marge** ;
- le mix réaliste (2 groupes + 200 PME) donne 144 k€ + 152 k€ = 296 k€ — à la
  limite ;
- **conclusion :** la rentabilité passe par le mix, pas par un seul moteur.

---

## 8. Scénarios

| Scénario | Hypothèse centrale | ARR année 3 | Conséquence |
|---|---|---|---|
| **Bas** | P0 glisse de 6 mois, 2 groupes, 80 PME | ≈ 130 k€ | sous le seuil : besoin de financement ou réduction d'équipe |
| **Central** | P0 vert mi-2027, 5 groupes, 150 PME | ≈ 290 k€ | proche du seuil, croissance autofinancée |
| **Haut** | 8 groupes dont 2 grands comptes, 300 PME, self-serve international | ≈ 600 k€ | dans le SOM, recrutement possible |

**Le facteur qui déplace le plus le résultat n'est pas le prix : c'est la date
de livraison des prérequis P0.** Chaque mois de retard sur SAML et
multi-entités décale toute la séquence entreprise, et un pilote brûlé ferme le
segment.

---

## 9. Trésorerie et financement

| Besoin | Montant | Quand |
|---|---|---|
| Avance de CAC (2 groupes en parallèle) | 50 k€ | avant le premier contrat |
| Conformité (si SOC 2 visé) | 25-60 k€ | après 2 références |
| Fonds de roulement (12 mois de coûts fixes) | 300 k€ | continu |

`[hypothèse]` — aucune donnée de trésorerie n'existe dans le dépôt.

**Trois voies, à arbitrer :**

1. **Autofinancement par le PME** — lent, mais aucun actionnaire ;
2. **Revenue-based financing** sur les contrats signés — possible dès 2
   références ;
3. **Levée** — seulement après 2 références publiables, sinon la valorisation
   est fixée par le doute.

---

## 10. Risques

| Risque | Probabilité | Impact | Mitigation |
|---|---|---|---|
| P0 non livré → prospection impossible | moyenne | **fatal** | suivre `SUIVI.md` §1.1 chaque semaine |
| Pilote brûlé sur une revue DSI | moyenne | **fatal pour le segment** | dossier de sécurité avant le premier appel |
| CAC entreprise sous-estimé | moyenne | trésorerie | plafonner à 2 comptes en parallèle |
| Churn PME > 25 % | moyenne | LTV | instrumenter l'usage, pas la satisfaction |
| Concurrence mondiale baisse ses prix | faible | marge | ne pas se battre sur le prix, se battre sur la paie locale |
| Référentiel de paie invalidé | faible | crédibilité | validation par un conseil local avant publication |

---

## 11. Ce que ce plan ne dit pas

- **Aucun chiffre de vente réel** : il n'y en a pas encore.
- **Aucune taille de marché PME** : elle n'est pas mesurée.
- **Aucun coût d'hébergement unitaire** : il n'est pas instrumenté.
- **Aucune prévision de churn** : elle est posée en hypothèse, pas observée.

Un business plan honnête est un plan dont on peut nommer les trous. Ceux-ci sont
nommés, et chacun a un propriétaire dans `PLAN_PARTAGE_ET_SUIVI.md`.
