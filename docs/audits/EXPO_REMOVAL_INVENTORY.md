# Inventaire avant suppression — implémentation mobile Expo

> Branche : `chore/remove-mobile-expo` · Base : `main`
> Objet : supprimer `front/mobile_expo/` après migration stricte des fonctionnalités
> réellement nécessaires vers les applications Flutter canoniques (`front/mobile_apps/`).

## 1. Périmètre

| Dossier | Rôle | Décision |
|---|---|---|
| `front/mobile_apps/` | 21 packages Flutter (apps + `leopardo_core` + `leopardo_surface`) | **conservé** — pile mobile canonique |
| `front/mobile_expo/leopardo_mobile_expo/` | App Expo interne (RH + verticales) | **supprimé** après migration |
| `front/mobile_expo/leopardo_public_expo/` | App Expo grand public (9 verticales) | **supprimé** après migration |
| `front/web/`, `front/admin-dashboard/`, `front/web-offline/`, `front/zkteco-kiosk/`, `api/` | autres surfaces | **intacts** |

## 2. Références à Expo hors `front/mobile_expo/`

| Fichier | Nature | Action |
|---|---|---|
| `README.md` | « Mobile suite : Flutter apps and Expo apps », compteur « Expo apps 2 » | retirer Expo |
| `ARCHITECTURE.md` | arborescence `mobile_expo/` | retirer |
| `front/mobile_apps/README.md` | § « Doctrine app non-Flutter » + 2 sections de build EAS | retirer |
| `.github/dependabot.yml` | 2 entrées npm `front/mobile_expo/*` | retirer |
| `.github/workflows/architecture-check.yml` | étape « Mobile Expo doctrine guard » | retirer |
| `dev-hub/tools/check-mobile-expo-doctrine.sh` | garde de doctrine Expo (D1–D7) | remplacer par garde anti-Expo |
| `dev-hub/tools/check-i18n-diff.js` / `.sh` | scanne les catalogues i18n Expo | retirer la cible Expo |
| `.gitattributes` | règles de fin de ligne pour `front/mobile_expo` | retirer |
| `docs/ops/CI_PRUNE_DECISIONS.md`, `docs/specifications/FARM_OS_TOOLS_BY_ROLE.md`, `docs/specifications/SOLUTION_PRODUCTION.md` | mentions descriptives | corriger |
| `CHANGELOG.md` | entrées historiques | entrée de suppression ajoutée (historique conservé) |

Aucun `package.json` racine, `Makefile`, `melos.yaml` ni script de build ne référence Expo
(vérifié : `melos.yaml` ne liste que `front/mobile_apps/*`).

## 3. `leopardo_mobile_expo` — écrans et routes API

### 3.1 Socle RH (onglets + pile)

| Écran Expo | Route(s) API | Équivalent Flutter | Statut |
|---|---|---|---|
| `auth/LoginScreen` | `POST /auth/login` | `leopardo_core` + `leopardo_employee`/`manager`/`hr` | présente |
| `auth/TwoFactorScreen` | `POST /auth/2fa/verify` | `leopardo_core` (`/auth/2fa/verify`) | présente |
| `auth/SplashScreen` | `GET /auth/me` | `leopardo_core` | présente |
| `main/HomeScreen` | `GET /dashboard/summary`, `/dashboard/recent-activity`, `/me/daily-summary` | `leopardo_core` (`/me/daily-summary`), `leopardo_manager` (home) | présente |
| `main/AttendanceScreen` | `GET /attendance/today`, `POST /attendance/check-in|check-out`, `GET /attendance` | `leopardo_core` + `employee`/`manager`/`hr` | présente |
| `main/AbsencesScreen` | `GET/POST /absences`, `/absences/{id}/approve|reject`, `GET /me/leave-balances` | `leopardo_core` + `employee`/`manager`/`hr` | présente |
| `main/PayrollScreen` | `GET /payroll/mobile-summary`, `/me/pay-slips` | `leopardo_core` + `employee`/`hr`/`manager` | présente |
| `main/SalaryAdvancesScreen` | `GET/POST /salary-advances` | `leopardo_core` + `employee`/`hr`/`manager` | présente |
| `main/TasksScreen` | `GET /tasks/today`, `PATCH /tasks/{id}` | `leopardo_core` (`/tasks/today`) | présente |
| `main/SchedulesScreen` | `GET /schedules` | `leopardo_core` + `hr`/`manager` | présente |
| `main/TeamScreen` | `GET /employees` | `leopardo_core` + `hr`/`manager` | présente |
| `main/NotificationsScreen` | `GET /notifications`, `PATCH /notifications/{id}/read`, `POST /notifications/mark-all-read` | `leopardo_core` + `employee`/`hr`/`manager` | présente |
| `main/ProfileScreen` | `GET /auth/me` | `leopardo_core` | présente |

### 3.2 Modules métier (écran générique déclaratif `ModuleScreen` + `verticals.ts`)

| Module Expo | Route(s) API | Équivalent Flutter | Statut |
|---|---|---|---|
| CRM | `/crm/accounts`, `/crm/leads`, `/crm/opportunities` | `leopardo_manager` (crm_*) | présente |
| Comptabilité | `/accounting/documents`, `/accounting/balance` | `leopardo_accounting` | présente |
| Marketing | `/marketing/social-posts`, `/marketing/reports/weekly` | `leopardo_marketing` | présente |
| Restaurant | `/restaurant/branches`, `/restaurant/mobile/server/orders`, `/restaurant/mobile/manager/kpis` | `leopardo_core` + `leopardo_manager` + `leopardo_pos_restaurant` | présente |
| Travel | `/travel/trips`, `/travel/bookings` | `leopardo_travel_agent` | présente |
| Retail | `/retail/products`, `/retail/stock/alerts`, `/retail/reports/sales` | `leopardo_pos_retail` | présente |
| Santé | `/health-manager/*` | — | **absente** (voir §5) |
| Pharmacie | `/pharmacy/*` | — | **absente** (voir §5) |
| Trade | `/trade/rfqs`, `/trade/orders`, `/trade/quotes` | — | **absente** (voir §5) |
| Hospitality | `/hospitality/dashboard/kpis`, `/hospitality/properties`, `/hospitality/reservations` | `leopardo_surface` (public) | partielle (back-office absent) |
| VTC | `/vtc/dispatch/rides`, `/vtc/dispatch/drivers` | — | **absente** (voir §5) |
| Fuel | `/fuel-station/sales`, `/fuel-station/shifts` | `leopardo_manager` (fuel_station) | présente |
| Éducation | `/edu-manager/students`, `/edu-manager/classes` | — | **absente** (voir §5) |
| Bibliothèque | `/library/resources`, `/library/stats` | — | **absente** (voir §5) |
| Cagnottes | `/fundraising/fundraisers` | — | **absente** (voir §5) |
| Communication | `/communication/threads` | — | **absente** (voir §5) |
| Caméras | `/cameras` | `leopardo_cameras` | présente |
| Flotte | `/fleet/overview` | — | **absente** (voir §5) |
| Vitrine | `/showcase` | — | **absente** (voir §5) |
| **Production** | `/production/work-orders`, `/production/producers/me`, `/production/order-requests`, `/production/availability`, `/production/work-orders/{id}/tasks/{task}/complete` | — | **absente — MIGRÉE** |
| **Farm OS** | `/farm/dashboard`, `/farm/operations/today`, `/farm/operations/late`, `/farm/livestock/*`, `/farm/parcels` | — | **absente — MIGRÉE** |

### 3.3 Écrans d'écriture verticales (`verticalsWrite.ts`)

Restaurant (tables, produits, commandes, cuisine), Travel (routes, carriers, trips, bookings),
Retail (catégories, lieux, POS sessions/orders, produits, stock), Santé (patients, RDV).
→ Restaurant/Retail/Travel : couverts par `leopardo_pos_restaurant`, `leopardo_pos_retail`,
`leopardo_travel_agent`. Santé : absent (voir §5).

## 4. `leopardo_public_expo` — parcours et routes API

| Parcours Expo | Route(s) API | Équivalent Flutter | Statut |
|---|---|---|---|
| Home / Explore | `GET /public/discover` | `leopardo_surface` (`PublicDiscoveryRepository`) | présente |
| Restaurant (fiche, panier, commande, suivi) | `GET /public/restaurants/{slug}`, `POST .../orders`, `GET .../orders/{ref}?secret=` | `leopardo_surface` (`RestaurantOrderGateway`) | présente |
| Boutiques — annuaire vendeurs | `GET /public/market/sellers` | — | **absente — MIGRÉE** |
| Boutiques — catalogue | `GET /public/market/products?seller=` | `leopardo_surface` (`RetailOrderGateway`) | présente |
| Boutiques — checkout + suivi | `POST /public/market/orders`, `GET .../orders/{ref}?token=` | `leopardo_surface` | présente |
| Séjours (fiche, dispo, réservation, suivi) | `/public/hospitality/properties/{slug}`, `.../availability`, `.../reservations`, `/public/hospitality/reservations/{ref}?code=` | `leopardo_surface` (`StayReservationGateway`) | présente |
| Billets (villes, trajets, réservation) | `/public/travel/marketplace/cities|trips|bookings` | `leopardo_surface` (`TravelGateway`) | présente |
| Mobilité (opérateurs, devis, course, suivi) | `/public/vtc/marketplace/operators|estimate|rides` | `leopardo_surface` (`VtcGateway`) | présente |
| Entreprises — fiche | `GET /public/trade/companies/{slug}` | — (fiche via découverte seulement) | **absente — MIGRÉE** |
| Entreprises — catalogue produits | `GET /public/trade/companies/{slug}/products` | — | **absente — MIGRÉE** |
| Pharmacie | `GET /public/discover?type=pharmacy` | `leopardo_surface` (`PharmacyJourneyScreen`) | présente |
| Contact | `POST /public/contact-requests` | `leopardo_surface` (`ContactRequestGateway`) | présente |
| Suivi par référence/secret/token | voir lignes ci-dessus | `leopardo_surface` | présente |
| Fuel | aucune route publique (`fuel_station.php` est tenant-scoped) | — | **bloqué — état conservé** |
| Éducation (portail à jeton) | aucune route publique d'annuaire | — | **bloqué — état conservé** |
| Trade — devis structuré | aucune route publique de devis | — | **bloqué — état conservé** |

## 5. Fonctionnalités absentes de Flutter et décision

| Feature | Contrat API | Décision |
|---|---|---|
| Production (producteur terrain) | `/production/*` (privé, `module.production`) | **migrée** vers `leopardo_core` + routée dans les 3 apps (§7) |
| Farm OS (terrain) | `/farm/*` (privé, `module:farm_os`) | **migrée** vers `leopardo_core` + routée dans les 3 apps (§7) |
| Boutiques — annuaire vendeurs | `GET /public/market/sellers` | **migrée** vers `leopardo_surface` |
| Trade — fiche + catalogue | `GET /public/trade/companies/{slug}[/products]` | **migrée** vers `leopardo_surface` |
| Santé (back-office) | `/health-manager/*` | **non migrée** — aucun écran Flutter, hors périmètre RH ; documentée comme reste connu |
| Pharmacie (back-office) | `/pharmacy/*` | **non migrée** — idem |
| Trade (back-office) | `/trade/rfqs|orders|quotes` | **non migrée** — idem |
| VTC (dispatch) | `/vtc/dispatch/*` | **non migrée côté mobile** — **repli web existant** : console dispatch `front/dashboard` (`/vtc`, `/vtc/drivers`, VTC-07/#8363) |
| Éducation (back-office) | `/edu-manager/*` | **non migrée** — idem |
| Bibliothèque, Cagnottes, Communication, Flotte, Vitrine | `/library/*`, `/fundraising/*`, `/communication/*`, `/fleet/*`, `/showcase` | **non migrées** — idem |

> Les modules « non migrés » sont des back-offices de verticales qui n'ont **aucune**
> application Flutter dédiée (contrairement à restaurant/retail/travel/pharmacy public).
> Les migrer supposerait de créer de nouvelles applications, ce qui dépasse le périmètre
> « supprimer Expo sans perte de fonctionnalité produit nécessaire ». Ils sont listés
> explicitement dans la PR comme reste connu, avec leurs routes, pour arbitrage produit.
>
> **Correction (suivi #10469)** : la version initiale de cet inventaire indiquait que
> VTC dispatch n'avait « aucun écran web ». C'est inexact — la console dispatch web
> existe dans `front/dashboard/src/app/(dashboard)/vtc/` (page + `/vtc/drivers`,
> adossée aux endpoints VTC-06 `GET /vtc/dispatch/rides|drivers`). La perte est donc
> **mobile-only**, comme les 9 autres verticales, et non « sans repli ». Le repli web
> est un back-office dashboard, pas une surface mobile.

## 6. Ce qui n'est PAS migré (infrastructure, pas produit)

React Navigation, React hooks, composants React Native, thème Expo, EAS Build,
`app.json`/`eas.json`, `package-lock.json` Expo, catalogues i18n Expo.

## 7. Suivi post-fusion (#10469) — verticales terrain routées

La PR #10469 a fusionné la suppression d'Expo, mais deux écrans Flutter migrés
(`ProductionScreen` BC-42, `FarmDashboardScreen` Farm OS) étaient présents dans
`leopardo_core` **sans être branchés dans aucun routeur** : la suppression avait
donc retiré le seul accès mobile à ces deux parcours en laissant du code mort.

Correctif (branche `fix/mobile-expo-removal-followup`) :

| Élément | Avant | Après |
|---|---|---|
| `ProductionScreen` | défini, non routé | route `/production` dans `leopardo_employee`, `leopardo_manager`, `leopardo_hr` |
| `FarmDashboardScreen` | défini, non routé | route `/farm` dans les 3 apps |
| Manifeste mobile | modules absents | modules `production` / `farm_os` exposés (section `base`), **feature-flagged** (`production`, `farm_os`) — fail-closed |
| Icônes | — | `production` → `precision_manufacturing`, `farm_os` → `agriculture` |
| Test | — | `leopardo_manager/test/features/verticals/terrain_verticals_navigation_test.dart` |

Place dans le socle commun du manifeste (liste plate, **avant** la branche
`isPrincipal()`) et non dans le bloc principal : le producteur terrain et le
responsable d'exploitation sont des **collaborateurs**, pas forcément des
managers — le web
les autorise déjà (`client-features.ts`, `allowedRoles` inclut `employee`) et la
Policy serveur (`ProductionWorkOrderPolicy`) vérifie la fonction et le périmètre
d'atelier, pas le rôle manager. Un employé non producteur voit un état explicite
dans l'écran, pas une erreur.

