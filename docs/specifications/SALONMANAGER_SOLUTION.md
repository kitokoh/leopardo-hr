# SALONMANAGER — verticale coiffure / esthétique (SALON-001)

> Statut : **pilot** · Bounded context : **BC-42 SALON** · Feature flag : `salonmanager`
> Code : `api/app/Modules/SalonManager` · Routes : `api/routes/modules/salon_manager.php`

## 1. Positionnement

Un **salon de coiffure** ou un **institut de beauté** est un **tenant à part entière**.
Il ne s'agit pas d'un mode d'un autre métier : le salon a son propre vocabulaire
(prestation, collaborateur, créneau, battement), son propre agenda et sa propre
vitrine grand public.

La verticale **réutilise** le socle de la plateforme et n'en réimplémente rien :

| Besoin | Réutilisé |
|---|---|
| Isolation multi-tenant | `BelongsToCompany` (global scope `company`) |
| Activation par tenant | `SolutionActivator` + `ModuleRegistry` + `EmployeeModuleGrant` |
| Rôles | `Employee` (`role`, `manager_role`) — **aucun** système de rôles propre |
| Découverte publique | `PublicDiscoverableProvider` (tag `public.discoverable`) |
| Résolution tenant public | `PublicTenantResolver` (`assertAccessible` + `withinTenant`) |
| Erreurs | `App\Exceptions\DomainException` (code + statut HTTP) |

## 2. Modèle de données (6 tables, `api/database/migrations/tenant`)

| Table | Rôle | Invariants |
|---|---|---|
| `salon_services` | Prestations & tarifs | `UNIQUE(company_id, code)` · `duration_minutes > 0` · `category IN (hair, beauty, care, other)` |
| `salon_staff` | Équipe / collaborateurs | `employee_id` **facultatif** (prestataire sans compte) · `role IN (manager, stylist, esthetician, assistant)` |
| `salon_clients` | Registre clients | `UNIQUE(company_id, reference)` · PII **chiffrées au repos** · `contact_hash` (HMAC) pour la recherche |
| `salon_opening_hours` | Horaires | `weekday 0..6` · `staff_id NULL` = horaires du salon, sinon dérogation |
| `salon_appointments` | Agenda | FK **composites** `(x_id, company_id)` · `ends_at > starts_at` · `status` borné |
| `salon_public_profiles` | Vitrine | `UNIQUE(company_id)` · `UNIQUE(public_slug)` · `enabled`/`booking_enabled` à `false` par défaut |

**Pourquoi des FK composites** : `(client_id, company_id) → salon_clients(id, company_id)`
rend un rendez-vous croisant deux tenants **structurellement impossible**, pas seulement
interdit par le code applicatif.

**Pourquoi `contact_hash`** : un chiffré Laravel n'est pas déterministe, donc
`WHERE phone = ?` est impossible. On stocke un HMAC-SHA256 du contact normalisé
(`+33 6 12 34 56 78` ≡ `+33612345678`), ce qui permet de retrouver la fiche
existante à la réservation en ligne **sans jamais déchiffrer la table**.

## 3. Rôles (deny-by-default, `SalonAccess`)

| Rôle | Prestations | Équipe | Horaires | Clients | Agenda | Activité |
|---|---|---|---|---|---|---|
| Direction (`manager` principal/rh/sans sous-rôle) | CRUD | CRUD | CRUD | CRUD | tout | tout |
| Accueil (`salon_staff.role = assistant`) | lecture | lecture | lecture | CRUD | tout | tout |
| Collaborateur (`salon_staff` lié, actif) | lecture | lecture | lecture | lecture | **ses** rendez-vous | **ses** chiffres |
| Employé sans fiche `salon_staff` | — | — | — | — | — | — (403) |

L'appartenance au tenant **ne suffit pas** : sans fiche `salon_staff` ni rôle de
direction, un employé n'a aucun accès à l'agenda du salon.

## 4. API tenant — `/api/v1/salon-manager/*`

Toutes les routes sont derrière `ModuleRoutes::tenantModule()` (throttle, Sanctum,
contexte tenant) **et** `assertSolutionActive()` (403 `SALON_SOLUTION_INACTIVE`).

```
GET    /dashboard
GET    /services                     POST /services
GET    /services/{id}                PUT  /services/{id}      DELETE /services/{id}
GET    /staff                        POST /staff
GET    /staff/{id}                   PUT  /staff/{id}         DELETE /staff/{id}
GET    /opening-hours                POST /opening-hours      DELETE /opening-hours/{id}
GET    /clients                      POST /clients
GET    /clients/{id}                 PUT  /clients/{id}       DELETE /clients/{id}   (archivage)
GET    /appointments                 POST /appointments
GET    /appointments/availability    GET  /appointments/{id}
PATCH  /appointments/{id}/status
GET    /public-profile               PUT  /public-profile
```

### Machine à états des rendez-vous

```
requested ──► confirmed ──► checked_in ──► completed
    │             │
    └──► cancelled└──► cancelled | no_show
```

Toute transition hors de ce graphe → **422 `SALON_INVALID_TRANSITION`**.
Chevauchement d'un collaborateur → **409 `SALON_APPOINTMENT_CONFLICT`**.
Suppression d'une prestation/collaborateur déjà planifié → **422 `SALON_RESOURCE_IN_USE`**
(il faut désactiver, pas supprimer : l'historique référence la ligne).

## 5. Calcul des disponibilités (`SalonAvailabilityService`)

Ordre d'application, pour un jour et une prestation :

1. **Horaires** — dérogation du collaborateur, sinon horaire du salon. Aucune ligne
   → **fermé** (fail-closed : on n'invente pas d'ouverture).
2. **Durée bloquée** — `duration_minutes + buffer_minutes` doit tenir avant la fermeture.
3. **Conflits** — tout créneau chevauchant un rendez-vous actif du collaborateur est retiré.
4. **Préavis** — en ligne, un créneau plus proche que `lead_time_minutes` est retiré.

Pas de **15 minutes** : c'est le grain réel d'un agenda de salon ; plus fin ne
gagne aucune capacité et produit une liste illisible.

## 6. Surface publique — `/api/v1/public/salons/*`

Groupe **isolé** : `throttle:shop-public`, **aucune** auth, **aucun** middleware tenant.

```
GET  /public/salons/{slug}                 fiche + prestations + horaires + équipe
GET  /public/salons/{slug}/availability    créneaux d'une journée
POST /public/salons/{slug}/bookings        demande de rendez-vous
```

Garde-fous :

- **opt-in** : `enabled` **et** profil complet (`isPubliclyVisible()`), sinon **404 uniforme**
  (jamais 403 : un 403 révélerait l'existence du salon) ;
- **réservation** : `booking_enabled` exigé en plus de la publication ;
- **contexte tenant** : `PublicTenantResolver::withinTenant()` pose le scope — aucune
  requête ne peut sortir du salon résolu ;
- **créneau revalidé** : le `starts_at` envoyé par le navigateur est confronté aux
  disponibilités **recalculées** ; un créneau absent → 422 `SALON_SLOT_UNAVAILABLE` ;
- **anti-double-réservation** : re-vérification du conflit **dans la transaction** ;
- **statut `requested`** : la réservation en ligne n'est **pas** confirmée d'office —
  le salon confirme (il peut avoir une contrainte que l'agenda ignore). Le message
  affiché au client le dit explicitement.

### Découverte cross-verticale

`SalonDiscoverableProvider` (type `salon`, actions `booking` + `contact`) alimente
`GET /api/v1/public/discover?type=salon`. Le provider ne remonte que les profils
opt-in et complets, et n'expose **jamais** `company_id`, clients, rendez-vous ni CA.

## 7. Front

| Chemin | Rôle |
|---|---|
| `front/web/src/app/(dashboard)/salon/` | hub + agenda, clients, prestations, équipe, horaires, vitrine |
| `front/web/src/app/salons/` | annuaire public |
| `front/web/src/app/salons/[slug]/` | fiche publique + `SalonBookingWidget` (réservation) |
| `front/web/src/lib/salon-api.ts` | client typé de l'API tenant |
| `front/web/src/lib/salons-public-api.ts` | lecture SSR de la surface publique |

`/salon` est dans `protected-prefixes.ts` (données personnelles + CA) ; `/salons`
reste public.

## 8. Limites connues / suite

- **Notifications** : aucune confirmation e-mail/SMS n'est envoyée. Le module
  `notifications` est déclaré requis dans le manifest mais le branchement
  (confirmation, rappel J-1) reste à faire.
- **Paiement / encaissement** : le prix est porté par le rendez-vous, mais aucun
  encaissement n'est enregistré (pas de lien avec `Paiements`/`accounting`).
- **Récurrence** : pas de rendez-vous récurrents (client qui vient toutes les 6 semaines).
- **Multi-sites** : un tenant = un salon. Une enseigne à plusieurs adresses
  nécessiterait une table `salon_locations` et un `location_id` sur les rendez-vous.
- **Fuseau horaire** : les horaires sont interprétés dans le fuseau de l'application,
  pas dans celui du salon. À corriger si des salons hors du fuseau de la plateforme
  sont ouverts.
- **Tests** : la suite `api/tests/Feature/Salon/` couvre manifest, RBAC, CRUD,
  conflits, transitions et surface publique ; elle n'a pas été exécutée dans
  l'environnement de rédaction (pas de PostgreSQL disponible) — à valider en CI.
