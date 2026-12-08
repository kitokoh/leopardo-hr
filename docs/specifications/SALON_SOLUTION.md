# Solution Salon — salle de coiffure

> Verticale `salon` de la plateforme multi-tenant Leopardo.
> Code : `SALON-001` … `SALON-009` (issues #10238 → #10246).

## 1. Le besoin

Un **salon de coiffure** est un tenant : il gère son activité (prestations,
équipe, horaires, agenda, clientèle). Sa **clientèle** doit disposer de son
propre accès — réserver, consulter, déplacer, annuler un rendez-vous — sans
passer par le salon.

C'est la particularité de cette verticale : **deux publics dans un même
tenant**, avec des surfaces et des permissions distinctes.

| Public | Identité | Surface |
| --- | --- | --- |
| Équipe du salon | `employees` (guard `sanctum`) | `/salon/*` |
| Clientèle | `users` (guard `user_api`) | `/salon/me/*`, `/mes-rendez-vous` |
| Visiteur | — | `/coiffure/{slug}`, `/reservation` |

## 2. Modèle de données

Toutes les tables métier vivent dans le schéma tenant et portent
`company_id` (**le tenant = le salon**).

| Table | Rôle | Points structurants |
| --- | --- | --- |
| `salons` | identité du salon | `slug` unique (résolution publique), `timezone`, `currency` |
| `salon_profiles` | rôle d'un acteur | `user_type` (`employee`/`user`) + `role` (`owner`/`staff`/`client`), UNIQUE `(company_id, user_type, user_id)` |
| `salon_services` | catalogue | `duration_min` pilote la génération des créneaux |
| `salon_staff_members` | coiffeurs | `user_id` nullable (coiffeur sans compte possible) |
| `salon_staff_invites` | invitations | **aucun e-mail envoyé** : l'invitation est un enregistrement |
| `salon_hours` | ouverture | une ligne par jour ISO (1 = lundi), minutes depuis minuit |
| `salon_time_off` | congés | `staff_id` null = tout le salon fermé |
| `salon_appointments` | rendez-vous | machine à états + anti-chevauchement |
| `salon_client_notes` | notes internes | **jamais** renvoyées à l'espace client |

### Garanties portées par le schéma

- `company_id` **non nullable** sur chaque table métier.
- `UNIQUE (id, company_id)` sur les tables référencées, puis **FK composites**
  `(x_id, company_id) → (id, company_id)` : un enregistrement croisant deux
  tenants est **structurellement impossible**.
- `CHECK` sur `salon_profiles.role`, `salon_profiles.user_type`,
  `salon_appointments.status`, `salon_appointments.created_by`,
  `salon_hours.weekday`.

## 3. Moteur de disponibilité

Les créneaux ne sont **pas stockés** : ils sont calculés à la volée
(`SalonAvailabilityService`).

```
créneaux = horaires du jour
         − congés (salon entier ou ce coiffeur)
         − rendez-vous actifs de ce coiffeur
```

- pas de **15 minutes** entre deux départs possibles ;
- un créneau doit tenir **entièrement** dans les horaires ;
- un créneau déjà commencé n'est pas proposé ;
- `cancelled` et `no_show` **libèrent** le créneau ;
- les créneaux adjacents (fin == début) sont autorisés.

### Anti-double-réservation

`SalonAppointmentService::assertNoConflict()` s'exécute **dans une
transaction** avec `lockForUpdate()` sur les rendez-vous du coiffeur. Deux
requêtes concurrentes sur le même créneau ne peuvent pas réussir toutes les
deux : la seconde voit le rendez-vous inséré par la première et reçoit
`409 SALON_APPOINTMENT_CONFLICT`.

### Machine à états

```
pending   → confirmed | cancelled
confirmed → completed | cancelled | no_show
completed | cancelled | no_show  → (terminaux)
```

Toute autre transition renvoie `422 SALON_INVALID_TRANSITION`.

## 4. Attribution des rôles

À l'inscription, `POST /public/salon/{slug}/join` applique cet ordre :

1. **aucun gérant** dans le salon → le compte devient `owner` ;
2. l'e-mail figure dans `salon_staff_invites` → `staff` (une fiche coiffeur
   lui est rattachée) ;
3. sinon → `client`.

Aucun e-mail n'est envoyé : l'invitation prend effet à l'inscription avec la
même adresse.

## 5. API

Toutes les routes sont préfixées `/api/v1`.

### Public (sans authentification)

| Méthode | Route | Rôle |
| --- | --- | --- |
| `GET` | `/public/salon/{slug}` | vitrine : salon, prestations, équipe, horaires |
| `GET` | `/public/salon/{slug}/availability?service_id&date&staff_id` | créneaux libres |
| `POST` | `/public/salon/{slug}/appointments` | réservation (statut `pending`) |
| `POST` | `/public/salon/{slug}/join` | rattachement d'un compte connecté |

### Espace client (`auth:user_api`)

| Méthode | Route |
| --- | --- |
| `GET` | `/salon/me/salons` |
| `GET` | `/salon/me/{slug}/context` |
| `GET` | `/salon/me/{slug}/appointments?scope=upcoming\|past` |
| `POST` | `/salon/me/{slug}/appointments/{id}/cancel` |
| `GET` | `/salon/me/{slug}/appointments/{id}/slots?date` |
| `POST` | `/salon/me/{slug}/appointments/{id}/reschedule` |
| `GET`/`PUT` | `/salon/me/{slug}/profile` |

### Espace salon (`auth:sanctum` + tenant)

| Méthode | Route | Accès |
| --- | --- | --- |
| `GET` | `/salon/dashboard` | owner + staff |
| `GET` | `/salon/agenda?from&to&staff_id` | owner + staff |
| `POST` | `/salon/appointments` | owner + staff |
| `POST` | `/salon/appointments/{id}/status` | owner + staff |
| `GET` | `/salon/clients?q` | owner + staff |
| `GET` | `/salon/clients/{userId}` | owner + staff |
| `POST` | `/salon/clients/{userId}/notes` | owner + staff |
| `GET`/`POST`/`PUT`/`DELETE` | `/salon/services` | owner + staff (DELETE : owner) |
| `GET` | `/salon/staff` | owner + staff |
| `POST`/`PUT`/`DELETE` | `/salon/staff` | **owner** |
| `GET`/`POST`/`DELETE` | `/salon/invites` | **owner** |
| `GET` | `/salon/hours` | owner + staff |
| `PUT` | `/salon/hours` | **owner** |
| `GET`/`POST`/`DELETE` | `/salon/time-off` | **owner** |
| `GET`/`PUT` | `/salon/settings` | **owner** |

## 6. Permissions

Deny-by-default, à deux niveaux :

1. **API** — policies (`SalonAppointmentPolicy`, `SalonServicePolicy`,
   `SalonStaffMemberPolicy`, `SalonHourPolicy`, `SalonTimeOffPolicy`) +
   `SalonAccess` (résolution du rôle) ;
2. **UI** — masquage des entrées réservées au gérant, redirection d'un client
   qui ouvre `/salon/*`.

Isolation : chaque requête est filtrée par `company_id`. Une ressource d'un
autre tenant renvoie **404** (jamais 403 : on ne confirme pas son existence).

## 7. Front web

| Route | Écran |
| --- | --- |
| `/coiffure/{slug}` | vitrine publique |
| `/coiffure/{slug}/reserver` | réservation en 4 étapes |
| `/coiffure/{slug}/connexion` | connexion / inscription client |
| `/mes-rendez-vous` | espace client : à venir / passés, annuler, déplacer |
| `/mon-profil` | espace client : coordonnées |
| `/salon/tableau-de-bord` | KPI du jour, CA, remplissage |
| `/salon/agenda` | agenda jour, filtre coiffeur, création, statuts |
| `/salon/clients` | recherche, fiche, historique, notes privées |
| `/salon/prestations` | CRUD catalogue |
| `/salon/equipe` | coiffeurs + invitations (gérant) |
| `/salon/reglages` | identité, horaires, congés (gérant) |

**Pourquoi `/coiffure/{slug}` et non `/` ?** Dans une plateforme
multi-tenant, `/` est le portail de la plateforme. La vitrine d'un tenant vit
sous son préfixe métier — même convention que `/stay/{slug}` (hôtellerie) ou
`/boutiques/{slug}`. L'espace salon, lui, reste `/salon/*`.

### Direction visuelle

Noir encre `#14110F`, crème `#F7F1E8`, accent cuivre `#B87333` ; titres
serif éditorial ; cartes douces ; badges de statut. L'espace client est
**mobile d'abord** : barre d'onglets basse, cibles ≥ 44 px, `safe-area` iOS.

## 8. PWA

`/salon/manifest.webmanifest` — `display: standalone`,
`start_url: /mes-rendez-vous`, icônes 192/512 + maskable, raccourcis
« Mes rendez-vous » et « Agenda du salon ».

Le manifeste est déclaré par les layouts de `/salon/*` et de l'espace client,
**pas** par le layout racine : sans cela, une installation depuis le salon
ouvrirait la page de vente RH du produit.

## 9. Hors périmètre (assumé)

| Absent | Pourquoi |
| --- | --- |
| E-mails (confirmation, rappel, invitation) | la plateforme n'a pas de capacité d'envoi ; tout est affiché à l'écran |
| Paiement en ligne | le règlement se fait au salon |
| SMS / notifications push | hors périmètre de cette itération |
| Synchronisation Google/Outlook | non demandée |
| Application native | l'app est une PWA responsive installable |
| Stock, fidélité, paie | autres verticales |

## 10. Vérification

```bash
# API
cd api && php artisan test --filter=Salon
# 32 tests : moteur de disponibilité (10) + API (22)

# Front
cd front/web-surfaces/web-tenant-showcase && npm run typecheck && npm run lint && next build
```

Couverture des tests :

- moteur : horaires, jour fermé, rendez-vous existant, annulation, congés
  salon/coiffeur, conflit 409, créneaux adjacents, transitions, déplacement ;
- API : vitrine publique, créneaux, réservation sans compte, 409 sur créneau
  pris, **isolation client** (un client ne voit jamais le RDV d'un autre),
  **notes jamais exposées**, profil, RBAC owner/staff/client, **isolation
  cross-tenant (404)**, horaires/congés, attribution des rôles.
