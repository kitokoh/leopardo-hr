# BC-24 Travel — Espace de pilotage du responsable d'agence (TRAVEL-MGR)

- **Statut :** LIVRÉ
- **Date :** 2026-12-05
- **Branche :** `feat/travel-manager-workspace`
- **Issues :** #10247 (API), #10248 (cockpit), #10249 (équipe), #10250 (clients), #10251 (réglages + doc)
- **Périmètre :** pilotage d'agence — cockpit actionnable, performance des collaborateurs, base clients, réglages d'exploitation

## 1. Le besoin constaté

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

## 2. Ce qui a été livré

### 2.1 API de pilotage (`TravelManagerController` + `TravelManagerService`)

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

### 2.2 Surfaces du portail gérant

| Route | Rôle |
|---|---|
| `/travel` | **Cockpit** : alertes cliquables, KPI, ventilation par bureau, navigation complétée |
| `/travel/team` | Performance par collaborateur (ventes, passagers, encaissement, annulations, dernière activité) |
| `/travel/customers` | 3 onglets : voyageurs + consentements RGPD, entreprises, fidélité |
| `/travel/settings` | Bureaux, politiques d'annulation, boutique publique (rotation confirmée), devises |

## 3. Décisions d'architecture

### ADR-1 — Agrégats en lecture, aucune nouvelle table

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

### ADR-2 — Les alertes sont calculées serveur, jamais côté client

Le client reçoit une liste déjà triée par gravité, avec un `href` vers la
surface qui traite le problème. Il ne décide de rien.

*Pourquoi :* une règle métier (« un départ sous 24 h à moins de 50 % est
actionnable ») dupliquée dans quatre clients (web, admin, mobile, kiosque)
diverge au premier changement de seuil. Le serveur est le seul endroit où la
règle existe une fois.

### ADR-3 — Une alerte n'existe que si elle est actionnable

Un trajet **annulé** ne produit jamais d'alerte d'occupation ; une réservation
**déjà confirmée** ne produit jamais d'alerte d'expiration. Le filtre est dans
la requête, pas dans l'affichage.

*Pourquoi :* un cockpit qui crie pour des choses déjà réglées est un cockpit
qu'on ignore au bout de trois jours. Le test
`test_cancelled_trip_never_produces_occupancy_alert` verrouille cette règle.

### ADR-4 — HR reste propriétaire des employés

`TravelStaffAssignment` référence `employee_id` **par valeur** et n'a
volontairement pas de relation Eloquent inverse vers `Employee`. Le service de
pilotage lit les noms via Core, en une requête bornée au tenant.

*Pourquoi :* c'est la règle posée par la spec BC-24 (§685). Une relation
inverse ferait du module travel un consommateur du modèle RH, et le couplage
deviendrait bidirectionnel.

### ADR-5 — Un collaborateur inactif est visible, avec des zéros

`/travel/manager/team` part des **affectations actives**, pas des ventes. Un
agent affecté qui n'a rien vendu apparaît avec `bookings_count: 0`.

*Pourquoi :* c'est précisément l'information que le responsable cherche. Un
`INNER JOIN` sur les réservations aurait masqué exactement les personnes à
relancer.

### ADR-6 — Montants en minor units, formatés seulement à l'affichage

Le backend sert des entiers en minor units ; le front les formate via
`formatMinor`. Aucun calcul monétaire côté client.

*Pourquoi :* un flottant JavaScript sur des montants XAF finit par produire des
écarts de caisse. La règle est déjà celle du reste du dépôt ; elle est
respectée ici sans exception.

## 4. Matrice de vérification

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

## 5. Ce qui n'est pas couvert

- **Pas de test end-to-end navigateur** : les pages sont couvertes par Jest
  (rendu, états, interactions) mais aucun parcours Playwright n'a été ajouté.
- **Pas de pagination** sur `/manager/customers` au-delà de `limit` (200 max) :
  suffisant pour une agence, à revoir pour un groupe multi-agences.
- **Pas de cache** sur les agrégats : voir ADR-1, décision assumée.
- **Les seuils d'alerte sont des constantes** (`LOW_OCCUPANCY_THRESHOLD`,
  `DEPARTURE_HORIZON_HOURS`, …). Les rendre configurables par agence serait la
  suite naturelle, mais ce n'était pas demandé et cela ajouterait une table de
  réglages à gouverner.
