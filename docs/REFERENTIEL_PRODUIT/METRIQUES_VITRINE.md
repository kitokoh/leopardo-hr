# Registre des métriques vitrine (datées)

> **Règle** : aucun chiffre public (site, README, gh-pages, stores, contenus GTM) sans une
> ligne **datée** dans ce registre. Toute métrique publiée doit être mesurable/reproductible
> avec la méthode indiquée. Les valeurs sont vérifiées sur `main` à la date de mesure.

## Mesures au 2026-12-02

| Métrique | Valeur | Mesuré le | Source / méthode de mesure |
|---|---|---|---|
| Modules DDD (`api/app/Modules/*`) | 43 | 2026-12-02 | `ls -d api/app/Modules/*/ \| wc -l` |
| Chemins dans `api/openapi.yaml` | 2 003 | 2026-12-02 | `grep -c '^  /' api/openapi.yaml` |
| Fichiers de tests backend | 1 545 (`*Test.php`) | 2026-12-02 | `find api/tests -name '*Test.php' \| wc -l` |
| Fichiers de tests Dart | 114 (`*_test.dart`) | 2026-12-02 | `find front/mobile_apps -name '*_test.dart' \| wc -l` |
| Apps mobiles Flutter | 11 apps + `leopardo_core` (12 packages CI) | 2026-12-02 | `front/mobile_apps/README.md` (canonique) ; `ls -d front/mobile_apps/leopardo_*/` renvoie 21 dossiers, dont 9 apps hors périmètre de lancement |
| Workflows CI | 89 | 2026-12-02 | `ls .github/workflows/*.yml \| wc -l` |
| Documentation Markdown | 1 295 fichiers `.md` | 2026-12-02 | `find docs -name '*.md' \| wc -l` |
| Pays couverts (règles de paie) | 21 | 2026-12-02 | `api/app/Support/CountryDefaults.php` (codes pays distincts) — **1 seul en production** |
| Essai gratuit | 14 jours | 2026-12-02 | `api/config/billing.php` (`trial_days`, défaut 14) |
| Étoiles GitHub | 15 | 2026-12-02 | `GET https://api.github.com/repos/kitokoh/leopardo-hr` (`stargazers_count`) |
| Forks GitHub | 7 | 2026-12-02 | idem (`forks_count`) |

> **Pourquoi une re-mesure au 2026-12-02.** Les valeurs publiées dataient du 2026-11-28 et
> trois d'entre elles avaient déjà bougé : 42 → **43** modules, 1 984 → **2 003** chemins
> OpenAPI, 1 537 → **1 545** fichiers de tests. Un chiffre publié qui n'est plus vrai n'est pas
> une approximation, c'est une erreur — et c'est exactement ce qu'un DSI vérifie en premier.
> Les étoiles et les forks sont ajoutés parce que le repositionnement les cite (14 stars au
> 2026-11-28) : ils doivent avoir leur ligne datée comme les autres.

> **Écart à connaître** : `ls -d front/mobile_apps/leopardo_*/` renvoie **21** dossiers,
> alors que la source canonique (`front/mobile_apps/README.md`) décrit **11 apps +
> `leopardo_core`**. Les 9 dossiers en trop (`leopardo_pos_retail`,
> `leopardo_pos_restaurant`, `leopardo_travel_app`, `leopardo_retail_app`,
> `leopardo_restaurant_app`, `leopardo_hospitality_app`, `leopardo_pharmacy_app`,
> `leopardo_mobility_app`, `leopardo_careers_app`, `leopardo_surface`,
> `leopardo_trade_app`) ne sont pas dans la matrice de distribution. **Publier
> « 11 apps »**, jamais 21 : c'est le nombre d'apps réellement distribuées.

## Écart à connaître : 55 modules activables ≠ 43 modules DDD

Deux chiffres circulent dans le dépôt et ils ne mesurent **pas la même chose**. Aucun
des deux n'est faux ; les confondre l'est.

| Chiffre | Ce qu'il compte | Source | Mesuré le |
|---|---|---|---|
| **55 modules** | Entrées du **catalogue marketing** : ce qu'un client peut activer et ce qu'un commercial peut vendre. 8 en `socle`, 47 en `catalogue`. | `docs/marketing/profils-modules.json` (`modules[]`) | 2026-12-05 |
| **43 modules** | Dossiers de **code** sous `api/app/Modules/*` : l'unité d'architecture (bounded context DDD). | `ls -d api/app/Modules/*/ \| wc -l` | 2026-12-02 |

**Pourquoi l'écart.** La correspondance mesurée au 2026-12-05 répartit les 55 entrées du
catalogue en trois groupes :

- **33 slugs** portent le nom exact d'un dossier DDD (`payroll` → `Payroll`,
  `attendance` → `Attendance`, `retail` → `Retail`, …).
- **8 slugs** désignent le même module sous un nom commercial différent :
  `travel` → `TravelAgency`, `fuel` → `FuelStation`, `hospitality` → `HospitalityManager`,
  `health` → `HealthManager`, `edu` → `EduManager`, `farm` → `FarmOs`,
  `edge` → `EdgeSync`, `search` → `SearchIntelligence`.
- **14 slugs** sont des **capacités transverses de plateforme**, pas des bounded contexts :
  `iam`, `kiosque`, `tenant`, `i18n`, `api`, `mobile`, `desktop`, `ai`, `contracts`,
  `audit`, `exports`, `growth`, `training`, `public`. Elles s'appuient sur des services
  partagés (`api/app/Support`, `api/app/Platform`, packages front) et n'ont pas — et ne
  doivent pas avoir — de dossier `Modules/` propre.

Soit 33 + 8 + 14 = **55 entrées**, adossées à **41 dossiers DDD distincts**. Côté code,
**43 dossiers** existent : les 41 ciblés, plus **2 sans entrée catalogue** — `Production`
(orchestration interne, non vendue) et `RestaurantManager` (le slug `restaurant` pointe
vers le dossier `Restaurant`, pas vers celui-ci).

**Règle de publication.**

- Une surface **commerciale** (page produit, argumentaire, script vidéo) dit
  **« 55 modules activables »** — c'est le nombre de choses qu'un client peut allumer.
- Une surface **technique** (revue d'architecture, dossier DSI, README développeur) dit
  **« 43 modules DDD »** — c'est le nombre d'unités de code.
- **Ne jamais** écrire « 55 modules DDD » ni « 43 modules activables » : les deux sont
  faux, et un DSI qui compte les dossiers le verra en dix secondes.

> **Mesure du 2026-12-05** : `python3 -c` sur `profils-modules.json` (55 entrées, 8 `socle`
> + 47 `catalogue`) croisé avec `ls -d api/app/Modules/*/` (43 dossiers). Correspondance :
> 33 exacts, 8 variantes de nom, 14 capacités transverses, 2 dossiers non vendus.

## Mesures au 2026-11-28 (historique)

| Métrique | Valeur | Mesuré le | Source / méthode de mesure |
|---|---|---|---|
| Modules DDD (`api/app/Modules/*`) | 42 | 2026-11-28 | `ls -d api/app/Modules/*/ \| wc -l` |
| Chemins dans `api/openapi.yaml` | 1 984 | 2026-11-28 | `grep -c '^  /' api/openapi.yaml` |
| Fichiers de tests backend | 1 537 (`*Test.php`) | 2026-11-28 | `find api/tests -name '*Test.php' \| wc -l` |
| Fichiers de tests Dart | 114 (`*_test.dart`) | 2026-11-28 | `find front/mobile_apps -name '*_test.dart' \| wc -l` |
| Apps mobiles Flutter | 11 apps + `leopardo_core` (12 packages CI) | 2026-11-28 | `front/mobile_apps/README.md` (canonique) |
| Workflows CI | 89 | 2026-11-28 | `ls .github/workflows/*.yml \| wc -l` |
| Documentation Markdown | 1 289 fichiers `.md` | 2026-11-28 | `find docs -name '*.md' \| wc -l` |
| Pays couverts (règles de paie) | 21 | 2026-11-28 | `api/app/Support/CountryDefaults.php` — **1 seul en production** |
| Essai gratuit | 14 jours | 2026-11-28 | `api/config/billing.php` (`trial_days`, défaut 14) |
| Étoiles GitHub | 14 | 2026-11-28 | `GET https://api.github.com/repos/kitokoh/leopardo-hr` |

## Mesures au 2026-09-18 (historique)

| Métrique | Valeur | Mesuré le | Source / méthode de mesure |
|---|---|---|---|
| Modules DDD (`api/app/Modules/*`) | 27 | 2026-09-18 | `ls -d api/app/Modules/*/ \| wc -l` |
| Chemins dans `api/openapi.yaml` | 798 | 2026-09-18 | `grep -c '^  /' api/openapi.yaml` |
| Fichiers de tests backend | 1045 (`*Test.php`) | 2026-09-18 | `find api/tests -name '*Test.php' \| wc -l` |
| Fichiers de tests Dart | 58 (`*_test.dart`) | 2026-09-18 | `find front/mobile_apps -name '*_test.dart' \| wc -l` |
| Apps mobiles Flutter | 7 apps + `leopardo_core` | 2026-09-18 | `ls -d front/mobile_apps/leopardo_*/` (canonique : `front/mobile_apps/README.md`) |
| Workflows CI | 69 | 2026-09-18 | `ls .github/workflows/*.yml \| wc -l` |
| Documentation Markdown | ≈ 1002 fichiers `.md` | 2026-09-18 | `find docs -name '*.md' \| wc -l` |
| Pays supportés (API) | 21 | 2026-09-09 | `GET /api/v1/supported-countries` (instance de référence — non re-mesuré au 2026-09-18) |

## Mesures au 2026-09-09 (commit `015f16c0e`) — historique

| Métrique | Valeur | Mesuré le | Source / méthode de mesure |
|---|---|---|---|
| Modules DDD (`api/app/Modules/*`) | 27 | 2026-09-09 | `ls -d api/app/Modules/*/ \| wc -l` |
| Bounded contexts au registre | 28 (BC-01..BC-28) | 2026-09-09 | `dev-hub/governance/bounded-context-registry.json` |
| Chemins dans `api/openapi.yaml` | 738 | 2026-09-09 | `grep -c '^  /' api/openapi.yaml` |
| Apps mobiles Flutter | 7 apps + `leopardo_core` | 2026-09-09 | `ls -d front/mobile_apps/leopardo_*/` (canonique : `front/mobile_apps/README.md`) |
| Fichiers de tests backend | 990 (`*Test.php`) | 2026-09-09 | `find api/tests -name '*Test.php' \| wc -l` (≈4 000 cas, cf. `docs/testing/`) |
| Fichiers de tests Dart | 58 (`*_test.dart`) | 2026-09-09 | `find front/mobile_apps -name '*_test.dart' \| wc -l` |
| Pays supportés (API) | 21 | 2026-09-09 | `GET /api/v1/supported-countries` (instance de référence) |

## Métriques à ne PAS publier sans mesure

- « 18 modules » (périmé : 42 mesurés au 2026-11-28) — **interdit sans re-mesure**.
- « 700+ endpoints » — remplacer par la valeur mesurée (1 984 au 2026-11-28) ou « 700+ » avec la date.
- « 1 900+ tests » — périmé (1 537 fichiers mesurés au 2026-11-28) — re-mesurer avant publication.
- « 5 apps Flutter » — périmé (11 apps + core).
- « 7 apps Flutter » — périmé (11 apps + core, cf. `front/mobile_apps/README.md`).
- « 21 apps Flutter » — **interdit** : 21 est le nombre de dossiers, pas d'apps distribuées.
- « 21 pays en production » — **interdit** : 21 pays couverts, **1 seul en production**.
- Toute métrique sans date de mesure → ne pas publier (cf. `docs/REFERENTIEL_PRODUIT/STATUTS.md` pour les statuts « live »).

## Liens

- Surfaces publiques à auditer : `README.md` (badges), `site/gh-pages/index.html`, vitrines Next.js (`front/web-surfaces/web-tenant-showcase/src/`), `docs/REFERENTIEL_PRODUIT/APV.md` (wording).
- Issu de la moisson 2026-09-09 (issue #7081).