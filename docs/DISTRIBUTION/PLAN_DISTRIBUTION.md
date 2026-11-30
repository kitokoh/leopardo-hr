# Plan de distribution

> **Statut :** actif depuis #10067 (2026-12-01).
> **Stratégie de référence :** [`docs/GOTO_MARKET/REPOSITIONNEMENT_2026.md`](../GOTO_MARKET/REPOSITIONNEMENT_2026.md) v2.
> **Arbitrage :** [`docs/GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md`](../GOTO_MARKET/ADR_GTM_001_STRATEGIE_UNIQUE.md).
> **Qualification des leads :** [`docs/GOTO_MARKET/QUALIFICATION_LEADS.md`](../GOTO_MARKET/QUALIFICATION_LEADS.md).
>
> Ce plan **décide** la séquence. Les canaux eux-mêmes (UTM, cadence, owner) sont dans
> `docs/GOTO_MARKET/REGISTRE_CANAUX.md` — on n'en recopie rien ici, on y renvoie.

## 0. Ce qui a changé, et pourquoi

Ce plan était construit sur la stratégie PME : vagues V1-V5 faites d'annuaires
open source, de Product Hunt, de Show HN et de groupes Facebook. **Aucun de ces
canaux ne produit un rendez-vous avec un DAF**, encore moins un dossier de
sécurité validé par un RSSI. Le plan et la stratégie ne parlaient pas du même
client.

Il est réécrit pour le cycle entreprise. Les canaux self-serve ne disparaissent
pas : ils deviennent le **canal secondaire** (§5), pour les leads `cold` et
`warm` qui arrivent par recherche organique.

## 1. Objectif

Signer **un pilote payant** sur une entité d'un groupe multi-entités de 500 à
5 000 salariés, puis en faire une référence chiffrée qui ouvre le segment.

**Ce que l'on ne fait pas** : prospecter avant que les prérequis bloquants
soient livrés. Le repositionnement déclare SAML, multi-entités et audit
immuable **bloquants avant prospection** — et les trois sont absents du code
au 2026-12-01. Un pilote brûlé sur une revue DSI ferme le segment.

## 2. Prérequis bloquants (avant le premier appel)

| Prérequis | État au 2026-12-01 | Pourquoi c'est bloquant |
|---|---|---|
| **SAML 2.0** (Entra ID + ADFS) | ❌ `SSOService.php` déclare `'saml' => false` | Un DSI ne valide pas un outil sans SSO fédéré. |
| **Multi-entités** | ❌ Aucun modèle d'entité juridique | C'est le besoin n°1 du segment : une paie par entité, un total groupe. |
| **Audit immuable** | ❌ Journal applicatif, pas de piste inaltérable | Le besoin n°3 est aussi critique que la paie pour un groupe. |
| **Dossier de sécurité** (60 questions type) | ❌ Non constitué | Il est demandé avant tout pilote, pas après. |

**Règle :** tant que ces quatre lignes ne sont pas vertes, ce plan reste en
phase 0. Les actions de §3 sont prêtes, pas lancées.

## 3. Séquence entreprise

| Phase | Contenu | Sortie attendue | Durée |
|---|---|---|---|
| **P0 — Prérequis** | SAML, multi-entités, audit immuable, dossier de sécurité | Build démontrable à un DSI | 4-5 mois |
| **P1 — Ciblage** | 10 groupes nommés, cartographie DAF/DSI, thèse par compte | Liste qualifiée, pas une liste d'e-mails | 2 sem. |
| **P2 — Outbound DAF** | Séquence nominative : le DAF d'abord, jamais la DRH | 3-5 conversations qualifiées | 6 sem. |
| **P3 — Démonstration** | Démo sur **leurs** données, pas sur une base de démo | Revue technique avec le DSI | 3 sem. |
| **P4 — Pilote payant** | 12 semaines, une entité, un site, 150-400 salariés, 8-15 k€ | Contrat de pilote, critères de succès écrits | 12 sem. |
| **P5 — Référence** | Résultats chiffrés, étude de cas, ouverture du groupe | 1 référence nommable | 4 sem. |

### P1 — Les 10 groupes cibles

La liste nominative n'est pas dans ce dépôt : elle contient des noms de
sociétés et de personnes, et `dev-hub/tools/check-public-docs-no-pii.sh`
interdit les lignes nominatives non marquées fictives. Elle vit dans l'outil
CRM, avec `owner_id` renseigné (voir `QUALIFICATION_LEADS.md`).

**Critères de sélection d'un compte** (à appliquer, pas à discuter) :

1. 500 à 5 000 salariés, **au moins 3 entités juridiques** dans au moins 2 pays.
2. Une verticale packagée (voyage, restauration, commerce, hôtellerie, négoce,
   pharmacie, mobilité, éducation, santé) — pas un métier sur mesure.
3. Un DAF identifiable et joignable (LinkedIn, réseau, conférence).
4. Un outil de paie en fin de contrat ou un ERP on-premise vieillissant.
5. Un projet daté (budget voté, échéance connue).

Un compte qui échoue à un seul critère n'entre pas dans la liste. Dix comptes
qui cochent les cinq valent mieux que cent qui en cochent deux.

### P2 — La séquence outbound

L'entrée est le **DAF**, jamais la DRH (`REPOSITIONNEMENT_2026.md` l. 124).
La DRH est l'utilisateur, pas le déclencheur d'achat.

| Étape | Canal | Message | Objectif |
|---|---|---|---|
| 1 | LinkedIn / e-mail nominatif | Une observation précise sur **leur** situation (entités, pays, outil) — pas un pitch | Obtenir 15 minutes |
| 2 | Appel de 15 min | Trois questions : combien d'entités, comment la paie est consolidée, quelle échéance | Qualifier ou disqualifier |
| 3 | E-mail de suivi | Une page : ce qu'on ferait sur **une** entité, en 12 semaines, pour quel prix | Proposer le pilote |
| 4 | Revue technique | DSI + DAF, dossier de sécurité en main | Lever le blocage technique |

**Ce qu'on ne fait pas :** envoyer une séquence de masse. Dix comptes, dix
messages différents, écrits à partir de ce qu'on sait d'eux.

## 4. Verticales cibles

| Verticale | Module(s) de référence | Statut produit |
|---|---|---|
| RH & paie | `HR`, `Payroll`, `Absence`, `Attendance` | noyau — priorité 1 |
| Comptabilité & dépenses | `Accounting`, `Expense`, `Billing` | livré |
| Commerce & distribution | `Trade`, `Retail`, `Catalog` | livré |
| Restauration & hôtellerie | `Restaurant`, `RestaurantManager`, `HospitalityManager` | livré (tests partiels) |
| Voyage & transport | `TravelAgency`, `Vtc`, `Fleet`, `FuelStation` | livré |
| Santé & pharmacie | `HealthManager`, `Pharmacy` | livré |
| Éducation | `EduManager` | livré |
| Agriculture | `FarmOs` | livré (sans tests dédiés) |

> **Un seul barème.** Les statuts viennent de la mesure publiée en
> `docs/ARCHITECTURE_STATUS.md` §3, et de nulle part ailleurs. Une verticale
> sans tests dédiés ne reçoit **ni** campagne payante **ni** compte cible
> entreprise avant d'être couverte. Le README ne dit plus « Pilot » là où ce
> plan dit « livré » : c'est le même mot pour le même état.

## 5. Canal secondaire — self-serve

Conservé, délimité, non prioritaire. Il sert les leads `cold` et `warm` qui
arrivent par recherche organique — pas la cible entreprise.

| Canal | Statut | Ce qu'il produit |
|---|---|---|
| SEO d'interception (« Alternative à X », « Leopardo vs X ») | Actif | Découverte organique, leads `cold`/`warm` |
| Annuaires open source, GitHub, awesome-selfhosted | Actif | Crédibilité, trafic qualifié |
| Essai gratuit 14 jours | Actif, **pour `cold`/`warm` seulement** | Conversion self-serve |
| Product Hunt, Show HN, Reddit, groupes Facebook | Occasionnel | Visibilité ponctuelle, pas une séquence |
| Cabinets comptables | Prescripteur possible | Pas un canal outillé |

**Règle d'aiguillage :** un lead `hot` (score ≥ 70, voir
`QUALIFICATION_LEADS.md`) ne reçoit **jamais** l'essai self-serve — il reçoit
le pilote payant. Un lead `cold` ne reçoit jamais un appel de prospection.

## 6. Règles de production

1. **Un brief par (catégorie × objet × cible)** — généré par
   `scripts/generate-video-brief.py`, jamais improvisé.
2. **Un texte par plateforme** — dans `REFERENCEMENT/TEXTES.md`, jamais
   copié-collé d'une plateforme à l'autre.
3. **Une ligne de suivi par action** — dans `SUIVI.md`, avec URL dès
   publication.
4. **Validation fondateur avant toute publication externe.**
5. **Aucune promesse d'essai 14 jours sur une surface destinée à la cible
   entreprise** — la promesse affichée est le pilote payant.

## 7. Ce qui compte comme succès

Pas le nombre de publications, ni le nombre de leads : le nombre de
**conversations qualifiées avec un DAF** puis de **pilotes signés**. Une vague
qui produit 20 posts et 0 conversation est un échec, et le tableau de bord
doit le montrer.

| Métrique | Cible 6 mois | Source |
|---|---|---|
| Comptes ciblés nommés | 10 | CRM (`owner_id` renseigné) |
| Conversations DAF qualifiées | 3-5 | CRM (statut `qualified`) |
| Revues techniques DSI | 1-2 | CRM |
| Pilotes payants signés | 1 | Contrat |
| Leads `hot` non rappelés sous 24 h ouvrées | 0 | `marketing:leads-sla-check` |

## 8. Risques

| Risque | Signal | Réponse |
|---|---|---|
| Les prérequis glissent | SAML non livré à M+2 | Ne pas prospecter ; le plan reste en phase 0 |
| Aucun compte ne coche les 5 critères | Liste < 5 comptes | Redescendre à l'étage C (ETI 200-500), comme le prévoit le repositionnement |
| Le pilote échoue sur la charge | Pointage non tenu à 1 000+ | Tester la charge **avant** le pilote, pas pendant |
| Le self-serve cannibalise l'attention | Leads `hot` traités comme `cold` | L'aiguillage par score est outillé, pas discrétionnaire |
