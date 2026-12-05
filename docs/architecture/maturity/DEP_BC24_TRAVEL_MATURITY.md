# DEP-BC24 — Rapport de maturité BC-24 TRAVEL

> **Issue :** [TRAVEL-050 #5998](https://github.com/kitokoh/leopardo-hr/issues/5998)
> **Contexte :** BC-24 — TravelAgency (verticale agence de voyage : réseau, trajets, réservations, passagers, billets, paiements mobile money, locations, hôtels, rapports)
> **Date :** 2026-08-29
> **Statut :** **Code livré (branche travel, PRs #6127/#6273/#6330/#6334/#6351 + lot 3b)** — maturité à verrouiller au merge `main` et au GO pilote (gates MAT-018, `pilot-gates.json` entrée `travel`). 302 tests Feature verts, PHPStan 0 erreur, OpenAPI coverage 0 drift, Redocly 0 erreur.
> **Spécification :** `docs/specifications/SOLUTION_TRAVEL_AGENCY.md`
> **Date :** 2026-08-30
> **Statut :** **Planifié** — le module n'est pas encore sur `main` ; fondations, schéma, domaine, API back-office et extensions sont implémentés sur branches (PRs #6127/#6129, #6273, #6340). Scorecard ci-dessous = état des branches au 2026-08-30, à re-valider à l'arrivée du code sur `main`.
> **Spécification :** `docs/specifications/SOLUTION_TRAVEL_AGENCY.md` (validée propriétaire 2026-08-29)
> **Registre :** `dev-hub/governance/bounded-context-registry.json` — BC-24 = `planned`, owner @kitokoh, dépendances BC-02/03/04/11/13/20

## 1. Cartographie (état `main`)

| Élément | État |
|---|---|
| `api/app/Modules/TravelAgency` | Absent de `main` (à créer — registre BC, statut `planned`) |
| Migrations `*travel*` | Absentes de `main` (à livrer, TRAVEL-010..014) |
| Routes `/api/v1/travel/*` | Absentes (à livrer, TRAVEL-020..033) |
| Feature flag `travelagency` + middleware | À livrer (TRAVEL-002) |
| Registre BC | `BC-24` = `planned`, owner @kitokoh, dépendances BC-02/03/04/11 |
| Ancien projet source | `kitokoh/gv-back` (fork `lesphinx/gv-back-unified`) — inventaire analysé, cartographie dans la spec |

## 2. Scorecard des 12 dimensions

| Dimension | Statut | Constat |
|---|---|---|
| Architecture DDD (1) | ✅ | Module `TravelAgency` complet (Domain/Application/Infrastructure/Interfaces), Actions, Policies, outbox |
| Tests & isolation (2-3) | ✅ | 302 tests Feature Travel (654→761 assertions), tests cross-tenant 401/403/404, RBAC `travel.*` |
| API & contrats (4-5) | ✅ | OpenAPI 1009+ opérations, coverage 0 drift, Redocly 0 erreur, Postman + guide partenaires |
| Sécurité & RGPD (6) | ✅ | Audit livré (`AUDIT_SECURITE_RGPD_TRAVEL.md`), PII chiffrée, callbacks HMAC, consentements |
| Observabilité (7) | ✅ | Outbox + dead-letter, jobs planifiés (expiration, adverts, synthèse Accounting) |
| Performance (8) | ⏳ | Budgets p95 à valider au pilote (gate `performance`, MAT-014) |
| Golden journey (9) | ✅ | GJ-TRAVEL-01 vert (`TravelGoldenJourneyTest`) + tunnel public E2E |
| Runbook & pilote (10-12) | ✅ | Runbook + recette UAT + pilot gates + pilot-check livrés |
| # | Dimension | Statut | Constat / preuve |
|---|---|---|---|
| 1 | Domaine | 🏃 (branche) | Enums + Value Objects (TRAVEL-215), invariants machines à états trajet/réservation/billet/paiement/location, actions applicatives dédiées (GenerateTripSeatsAction, CreateBookingAction, CheckInTicketAction…) |
| 2 | Données | 🏃 (branche) | 14 migrations tenant réentrantes travel_* (TRAVEL-201..214) + factories & parité `CreatesMvpSchema` (TRAVEL-108/217) ; index tenant-first ; préfixes vérifiés sans collision (garde #5431) |
| 3 | Tenant | 🏃 (branche) | `company_id` partout, `BelongsToCompany` fail-closed, middleware tenant, tests isolation cross-tenant (TRAVEL-108) |
| 4 | API | 🏃 (branche) | Référentiel + routes/trajets + réservations + billetterie + locations + hôtels (TRAVEL-301..322) + shop (TRAVEL-401..413) ; Requests strictes, Resources, OpenAPI couvert (SDK régénéré) |
| 5 | Autorisation | 🏃 (branche) | Matrice permissions `travel.*` + Policies par ressource (TRAVEL-322) ; réservé managers `principal`/`rh` + rôles agence |
| 6 | Transactions | 🏃 (branche) | Génération transactionnelle des sièges (TRAVEL-208), réservation/confirm/cancel/refund (TRAVEL-312..315), verrou stock sièges, callbacks paiement idempotents (TRAVEL-409) |
| 7 | Asynchronisme | 🏃 (branche) | Outbox `travel_outbox_events` (TRAVEL-211) + intégrations événementielles (TRAVEL-033) ; idempotence des jobs |
| 8 | Sécurité | ⏳ | Audit sécurité & RGPD avant pilote prévu (TRAVEL-1013) ; PII voyageurs chiffrée (déjà sur branche), callbacks signés HMAC (TRAVEL-409) |
| 9 | Frontend | 🏃 (branche) | UI admin web verticale (TRAVEL-601..609, PR #6316) + boutique publique (TRAVEL-1001..1004 en cours) |
| 10 | Performance | ⏳ | Gate `performance` pending (budgets MAT-014, benchmarks trajets/recherche) |
| 11 | Exploitation | 🏃 (lot courant) | Runbook pilote + recette UAT (TRAVEL-050) — `docs/ops/RUNBOOK_PILOT_TRAVELAGENCY.md` + `RECETTE_UAT_TRAVELAGENCY.md` ; drill DR-26 planifié |
| 12 | Produit | ⏳ | GJ-TRAVEL-01 (TRAVEL-1007 en cours) + pilote tenant synthétique (TRAVEL-051) — GO verrouillé par `pilot-gates.json` |

## 3. Gates pilote (MAT-018 #5876)

Le go/no-go du pilote TravelAgency sera verrouillé par le registre `pilot-gates.json` (9 gates :
manifest, core flow, API/Policies, runbook, sécurité, performance, observabilité, golden journey
GJ-TRAVEL-01, recette signée TRAVEL-051). **Aucun GO prématuré possible** (garde CI).

## 4. Dépendances

- TRAVEL-001..004 : fondations (spec, squelette, registre BC, activation) — première vague.
- TRAVEL-010..014 : schéma & domaine — après fondations.
- TRAVEL-020..033 : API back-office + vente en ligne + paiements + billets.
- TRAVEL-040..043 : rapports, UI, OpenAPI, golden journey.
- TRAVEL-050..051 : maturité, runbook, pilote.
- Contrats : BC-02 (TENANT), BC-03 (IDENTITY), BC-04 (HR), BC-11 (CRM), BC-13 (COMMS), BC-20 (DOCUMENTS), BC-08 (ACCOUNTING).

## 5. Prochaine action

Valider la spécification `SOLUTION_TRAVEL_AGENCY.md` (propriétaire), puis créer/implémenter
TRAVEL-001 → TRAVEL-004 (fondations), livrer TRAVEL-010..014 (schéma), puis exécuter la scorecard
12 dimensions + mettre à jour ce rapport à l'arrivée du code sur `main`.
1. Merger sur `main` la chaîne BC-24 : #6127 (fondations/schéma/API), #6273 (shop), #6340 (extensions), puis les lots en cours (501..507, 901..913, 1001..1013).
2. Re-exécuter cette scorecard à l'arrivée du code sur `main` (verdicts définitifs par dimension).
3. Exécuter le runbook pilote + recette UAT (TRAVEL-050) et le pilote tenant synthétique (TRAVEL-051), recette signée → bascule du registre BC-24 en `status: active`.
4. Clôturer les épics 0xx superseded (TRAVEL-002/004/010..014/020..024/030..033/040..043) avec renvoi vers les tickets canoniques 1xx-4xx une fois mergés (garde anti ghost-close #4816).
> **Issue :** [TRAVEL-050 #5998](https://github.com/kitokoh/leopardo-hr/issues/5998)
> **Contexte :** BC-24 — TravelAgency (verticale agence de voyage : réseau, trajets, réservations, passagers, billets, paiements mobile money, locations, hôtels, rapports)
> **Date :** 2026-08-29
> **Statut :** **Code livré (branche travel, PRs #6127/#6273/#6330/#6334/#6351 + lot 3b)** — maturité à verrouiller au merge `main` et au GO pilote (gates MAT-018, `pilot-gates.json` entrée `travel`). 302 tests Feature verts, PHPStan 0 erreur, OpenAPI coverage 0 drift, Redocly 0 erreur.
> **Spécification :** `docs/specifications/SOLUTION_TRAVEL_AGENCY.md`
## 1. Cartographie (état `main`)
| Élément | État |
|---|---|
| `api/app/Modules/TravelAgency` | Absent de `main` (à créer — registre BC, statut `planned`) |
| Migrations `*travel*` | Absentes de `main` (à livrer, TRAVEL-010..014) |
| Routes `/api/v1/travel/*` | Absentes (à livrer, TRAVEL-020..033) |
| Feature flag `travelagency` + middleware | À livrer (TRAVEL-002) |
| Registre BC | `BC-24` = `planned`, owner @kitokoh, dépendances BC-02/03/04/11 |
| Ancien projet source | `kitokoh/gv-back` (fork `lesphinx/gv-back-unified`) — inventaire analysé, cartographie dans la spec |
## 2. Scorecard des 12 dimensions
| Dimension | Statut | Constat |
|---|---|---|
| Architecture DDD (1) | ✅ | Module `TravelAgency` complet (Domain/Application/Infrastructure/Interfaces), Actions, Policies, outbox |
| Tests & isolation (2-3) | ✅ | 302 tests Feature Travel (654→761 assertions), tests cross-tenant 401/403/404, RBAC `travel.*` |
| API & contrats (4-5) | ✅ | OpenAPI 1009+ opérations, coverage 0 drift, Redocly 0 erreur, Postman + guide partenaires |
| Sécurité & RGPD (6) | ✅ | Audit livré (`AUDIT_SECURITE_RGPD_TRAVEL.md`), PII chiffrée, callbacks HMAC, consentements |
| Observabilité (7) | ✅ | Outbox + dead-letter, jobs planifiés (expiration, adverts, synthèse Accounting) |
| Performance (8) | ⏳ | Budgets p95 à valider au pilote (gate `performance`, MAT-014) |
| Golden journey (9) | ✅ | GJ-TRAVEL-01 vert (`TravelGoldenJourneyTest`) + tunnel public E2E |
| Runbook & pilote (10-12) | ✅ | Runbook + recette UAT + pilot gates + pilot-check livrés |
## 3. Gates pilote (MAT-018 #5876)
Le go/no-go du pilote TravelAgency sera verrouillé par le registre `pilot-gates.json` (9 gates :
manifest, core flow, API/Policies, runbook, sécurité, performance, observabilité, golden journey
GJ-TRAVEL-01, recette signée TRAVEL-051). **Aucun GO prématuré possible** (garde CI).
## 4. Dépendances
- TRAVEL-001..004 : fondations (spec, squelette, registre BC, activation) — première vague.
- TRAVEL-010..014 : schéma & domaine — après fondations.
- TRAVEL-020..033 : API back-office + vente en ligne + paiements + billets.
- TRAVEL-040..043 : rapports, UI, OpenAPI, golden journey.
- TRAVEL-050..051 : maturité, runbook, pilote.
- Contrats : BC-02 (TENANT), BC-03 (IDENTITY), BC-04 (HR), BC-11 (CRM), BC-13 (COMMS), BC-20 (DOCUMENTS), BC-08 (ACCOUNTING).
## 5. Prochaine action

## 6. Espace de pilotage du responsable (TRAVEL-MGR, #10247..#10251)

> **Statut :** LIVRÉ — branche `feat/travel-manager-workspace`, 2026-12-05.
> **Périmètre :** cockpit actionnable, performance des collaborateurs, base clients, réglages d'exploitation.

- **Statut :** LIVRÉ
- **Date :** 2026-12-05
- **Branche :** `feat/travel-manager-workspace`
- **Issues :** #10247 (API), #10248 (cockpit), #10249 (équipe), #10250 (clients), #10251 (réglages + doc)
- **Périmètre :** pilotage d'agence — cockpit actionnable, performance des collaborateurs, base clients, réglages d'exploitation

### 6.1 Le besoin constaté

Le module BC-24 exposait déjà **~288 routes `/travel/*`** et une quinzaine de
surfaces (réseau, trajets, réservations, rapports, équipe, portail). Le
responsable d'agence, lui, n'avait **aucune surface de pilotage** :

| Constat | Conséquence pour le responsable |
|---|---|
| `GET /travel/reports/dashboard` ne renvoyait que 6 compteurs du jour | Il voyait un chiffre, pas ce qu'il devait **faire** |
| Aucune alerte calculée serveur | Les départs sous-remplis, les réservations expirant dans 2 h et les caisses oubliées ne remontaient nulle part |
| Aucune performance par collaborateur | Impossible de savoir qui vend, qui encaisse, qui est inactif |
| Contacts, comptes corporate et fidélité exposés en API mais **aucune page** | La base clients était invisible dans le portail gérant |
| Réglages (bureaux, politiques, boutique publique, devises) accessibles **uniquement par API** | Toute configuration passait par un appel technique |

Le besoin n'était donc pas « plus de fonctionnalités » : c'était **une couche
de pilotage** qui transforme l'existant en décisions.

### 6.2 Ce qui a été livré

#### 6.2.1 API de pilotage (`TravelManagerController` + `TravelManagerService`)

Trois lectures agrégées, toutes bornées au tenant de l'acteur et gardées par la
Gate existante `travel.reports` (fail-closed) :

| Endpoint | Contenu |
|---|---|
| `GET /travel/manager/overview` | KPI du jour, **alertes actionnables**, ventilation par bureau de vente |
| `GET /travel/manager/team` | Performance par collaborateur affecté sur une période, filtrable par bureau |
| `GET /travel/manager/customers` | Fiche client 360 : voyageurs + consentements, comptes corporate, fidélité |

**Alertes émises** (chacune porte `code`, `severity`, `count`, `label`, `href`) :

| Code | Gravité | Déclencheur |
|---|---|---|
| `booking_pending_expiring` | critical | Réservation `pending` expirant sous 2 h |
| `trip_without_price` | critical | Trajet publié à venir sans aucun tarif |
| `trip_low_occupancy` | warning | Départ sous 24 h avec occupation < 50 % |
| `cash_session_stale` | warning | Session de caisse ouverte depuis > 12 h |
| `ticket_unpaid` | warning | Billet émis sur une réservation non encaissée |

#### 6.2.2 Surfaces du portail gérant

| Route | Rôle |
|---|---|
| `/travel` | **Cockpit** : alertes cliquables, KPI, ventilation par bureau, navigation complétée |
| `/travel/team` | Performance par collaborateur (ventes, passagers, encaissement, annulations, dernière activité) |
| `/travel/customers` | 3 onglets : voyageurs + consentements RGPD, entreprises, fidélité |
| `/travel/settings` | Bureaux, politiques d'annulation, boutique publique (rotation confirmée), devises |

### 6.3 Décisions d'architecture

#### ADR-1 — Agrégats en lecture, aucune nouvelle table

Les trois endpoints agrègent le schéma existant (`travel_bookings`,
`travel_payments`, `travel_trips`, `travel_staff_assignments`,
`travel_customer_contacts`, `travel_corporate_accounts`,
`travel_loyalty_accounts`). **Aucune migration.**

*Pourquoi :* le besoin est de **lire** ce qui existe, pas de dupliquer un état
qui deviendrait faux. Une table de KPI matérialisée aurait exigé une
invalidation à chaque vente, annulation, remboursement et clôture de caisse —
quatre chemins d'écriture à ne jamais oublier. Le coût de lecture est borné par
le tenant et la période.

*Ce qu'on accepte :* les agrégats sont recalculés à chaque appel. À l'échelle
d'une agence (milliers de réservations, pas des millions), c'est négligeable.
Si le volume explose, la sortie est un cache court par `(company_id, période)`,
pas un changement de contrat.

#### ADR-2 — Les alertes sont calculées serveur, jamais côté client

Le client reçoit une liste déjà triée par gravité, avec un `href` vers la
surface qui traite le problème. Il ne décide de rien.

*Pourquoi :* une règle métier (« un départ sous 24 h à moins de 50 % est
actionnable ») dupliquée dans quatre clients (web, admin, mobile, kiosque)
diverge au premier changement de seuil. Le serveur est le seul endroit où la
règle existe une fois.

#### ADR-3 — Une alerte n'existe que si elle est actionnable

Un trajet **annulé** ne produit jamais d'alerte d'occupation ; une réservation
**déjà confirmée** ne produit jamais d'alerte d'expiration. Le filtre est dans
la requête, pas dans l'affichage.

*Pourquoi :* un cockpit qui crie pour des choses déjà réglées est un cockpit
qu'on ignore au bout de trois jours. Le test
`test_cancelled_trip_never_produces_occupancy_alert` verrouille cette règle.

#### ADR-4 — HR reste propriétaire des employés

`TravelStaffAssignment` référence `employee_id` **par valeur** et n'a
volontairement pas de relation Eloquent inverse vers `Employee`. Le service de
pilotage lit les noms via Core, en une requête bornée au tenant.

*Pourquoi :* c'est la règle posée par la spec BC-24 (§685). Une relation
inverse ferait du module travel un consommateur du modèle RH, et le couplage
deviendrait bidirectionnel.

#### ADR-5 — Un collaborateur inactif est visible, avec des zéros

`/travel/manager/team` part des **affectations actives**, pas des ventes. Un
agent affecté qui n'a rien vendu apparaît avec `bookings_count: 0`.

*Pourquoi :* c'est précisément l'information que le responsable cherche. Un
`INNER JOIN` sur les réservations aurait masqué exactement les personnes à
relancer.

#### ADR-6 — Montants en minor units, formatés seulement à l'affichage

Le backend sert des entiers en minor units ; le front les formate via
`formatMinor`. Aucun calcul monétaire côté client.

*Pourquoi :* un flottant JavaScript sur des montants XAF finit par produire des
écarts de caisse. La règle est déjà celle du reste du dépôt ; elle est
respectée ici sans exception.

### 6.4 Matrice de vérification

| Critère d'acceptation | Preuve | État |
|---|---|---|
| 403 sans `travel.reports` sur les 3 endpoints | `test_manager_endpoints_are_forbidden_without_travel_reports` | ✅ |
| Aucun employé d'un autre tenant dans `/manager/team` | `test_team_never_leaks_another_tenant_employee` | ✅ |
| Collaborateur sans vente présent avec des zéros | `test_team_lists_assigned_members_including_zero_sales` | ✅ |
| Un trajet annulé ne produit pas d'alerte d'occupation | `test_cancelled_trip_never_produces_occupancy_alert` | ✅ |
| Trajet publié sans tarif signalé | `test_overview_flags_published_trip_without_price` | ✅ |
| Caisse ouverte > 12 h signalée | `test_overview_flags_stale_cash_session` | ✅ |
| Recherche clients bornée au tenant | `test_customers_search_is_tenant_scoped` | ✅ |
| Période inversée refusée (422) | `test_team_rejects_inverted_period` | ✅ |
| Chaque alerte du cockpit est cliquable | `cockpit-page.test.tsx` — vérifie `href` et l'ordre critique→warning | ✅ |
| Rotation du jeton : annulée = aucun appel | `settings-page.test.tsx` | ✅ |
| Rotation du jeton : confirmée = jeton affiché une fois | `settings-page.test.tsx` | ✅ |
| `tsc --noEmit` | 0 erreur | ✅ |
| `eslint` sur le périmètre travel | 0 erreur | ✅ |
| Jest travel | 12 suites / 85 tests verts | ✅ |
| PHPUnit `TravelManagerApiTest` | 10 tests / 34 assertions verts | ✅ |

### 6.5 Ce qui n'est pas couvert

- **Pas de test end-to-end navigateur** : les pages sont couvertes par Jest
  (rendu, états, interactions) mais aucun parcours Playwright n'a été ajouté.
- **Pas de pagination** sur `/manager/customers` au-delà de `limit` (200 max) :
  suffisant pour une agence, à revoir pour un groupe multi-agences.
- **Pas de cache** sur les agrégats : voir ADR-1, décision assumée.
- **Les seuils d'alerte sont des constantes** (`LOW_OCCUPANCY_THRESHOLD`,
  `DEPARTURE_HORIZON_HOURS`, …). Les rendre configurables par agence serait la
  suite naturelle, mais ce n'était pas demandé et cela ajouterait une table de
  réglages à gouverner.
