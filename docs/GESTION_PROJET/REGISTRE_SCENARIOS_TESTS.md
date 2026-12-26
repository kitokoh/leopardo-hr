## 2026-12-19 — Onglet actif de `HrMainShell` pour les sous-routes (#10453)

**Surface** : `front/mobile_apps/leopardo_hr/lib/features/home/screens/hr_main_shell.dart` ; `front/mobile_apps/leopardo_hr/test/features/hr_main_shell_test.dart`.

**Scénario** : les routes secondaires gardent leur onglet parent actif dans la barre de navigation — `/history`, `/me/monthly`, `/manager/attendance` → `/attendance`, `/organigramme` → `/team`. Sans ce mappage, une sous-route n'allumait aucun onglet de la barre du bas (#10453).

**Couverture exécutée** — test widget `hr_main_shell_test.dart` (résolution de l'onglet actif par route).

## 2026-12-09 — Erreurs payroll sans `e.toString()`, premier test `HrMainShell`, contrat de routes des verticales (#10451, #10453, #10400)

## 2026-12-12 — Rejeu du pointage et permissions des surfaces

Note 2026-12-18 (PR #10597, parcours publics Salon / Restaurant) : **réservation publique par slug et déplacement d’un rendez-vous** — `POST /api/v1/public/restaurants/{slug}/reservations` réserve sans compte et renvoie une référence opaque; les reprises avec la même clé d’idempotence retournent la réservation existante. Le profil restaurant doit être publié et actif, les créneaux respectent capacité et conflits, et aucune coordonnée du client ni aucun identifiant interne ne sort dans la réponse. Le déplacement Salon (`POST /api/v1/salon/me/{slug}/appointments/{appointment}/reschedule` et route d’équipe correspondante) revalide la prestation, le membre d’équipe actif et la disponibilité dans le fuseau du salon.
- **Scénarios couverts** : `api/tests/Feature/Restaurant/RestaurantPublicReservationTest.php` vérifie réservation publique sans fuite de PII et visibilité dans le back-office; `api/tests/Feature/Salon/SalonAvailabilityTest.php` couvre la replanification et les créneaux; le contrat de routes et l’OpenAPI documentent les deux surfaces.

- Pointage mobile : conserver la clé pour la même tentative. Après une réponse perdue, le serveur doit renvoyer le premier résultat et conserver une seule écriture. Si le compte est suspendu entre les deux appels, la route doit retourner 403 sans ancien résultat.
- Restaurant grand public : commander sur une fiche publiée via le slug, sans jeton boutique. Les tests HTTP couvrent l’appartenance des articles à la branche, le suivi par secret et le rejeu de la commande. La modification du registre Flutter actualise l’explication du contrat existant.
- Administration, Salon et Paiements : une étape CI dédiée exécute les matrices d’autorisation et les tests d’isolation. Les résultats vérifiés et le périmètre par domaine figurent dans le [tableau des 44 BC](../architecture/BC-CARTOGRAPHY-AUDIT.md#7-vérification-des-api-par-domaine-métier-2026-12-12).

**Surface** : `front/mobile_apps/leopardo_hr/lib/features/payrolls/screens/payroll_list_screen.dart` ; `front/mobile_apps/leopardo_hr/test/features/hr_main_shell_test.dart` (nouveau) ; `api/tests/Feature/Modules/Verticales/VerticalesRouteContractTest.php` (nouveau) ; `api/phpunit.xml` (suite `Modules`).

**Pourquoi c'est un scénario de test** — trois surfaces livrées sans garde qui aurait échoué au moment du défaut.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| une erreur de chargement de paie affiche un message traduit, jamais `e.toString()` | l'URL d'API, le code HTTP et le détail serveur étaient rendus à l'utilisateur dans le `SnackBar` (#10451) |
| `HrMainShell` rend ses cinq onglets, monte son enfant et résout l'onglet actif depuis la route | le shell de navigation de l'app RH n'avait aucun test : une régression de navigation passait inaperçue (#10453) |
| chaque contrôleur Salon/Retail/RestaurantProductAllergen est atteignable et porte la pile tenant commune | onze contrôleurs fusionnés sans test : une route perdant `tenant` répond `403 COMPANY_NOT_FOUND` sur toute la surface, et le ratchet de couverture les voyait comme dette (#10400) |
| l'espace client Salon reste sur `user_api` sans contexte tenant, la vitrine publique est throttlée et non authentifiée | un client rattaché à un tenant, ou une vitrine publique exigeant une authentification, cassait le parcours public |

**Couverture exécutée** — équilibre syntaxique des fichiers PHP/Dart, `yaml.safe_load` des workflows touchés.

**Non couvert** — `flutter test`/`flutter analyze` et la suite PHPUnit ne tournent pas dans le sandbox de rédaction (ni Flutter ni `php`/`vendor/`) : la mesure est le run CI de la PR #10487.


## 2026-12-08 — Remise au vert de `main` : registre de modules, parité flags, tests payroll, docblocks

**Surface** : `api/app/Core/Tenant/Domain/Models/Company.php` (`KNOWN_MODULES`) ; `api/config/feature-flags.php` (description `events`) ; `api/tests/Unit/Payroll/InternationalExpansionRulesUnitTest.php` ; `api/tests/Feature/Modules/FarmOs/FarmOsRouteProtectionTest.php` ; `api/tests/Feature/Catalog/CatalogApplicationActionsTest.php` ; `api/tests/Feature/CRM/CrmChannelCrudTest.php` ; `api/app/Modules/FuelStation/Infrastructure/Services/MeterOcrService.php` ; `api/routes/modules/farm_os.php` ; `front/dashboard/src/app/(dashboard)/fuel/**` ; `front/web/src/app/agenda/**`.

**Pourquoi c'est un scénario de test** — quatre défauts de surface, aucun couvert : `salon` était déclaré **deux fois** dans `KNOWN_MODULES` (résidu de merge), ce qui décalait les positions contractuelles des 16 modules suivants ; la description `events` de `config/feature-flags.php` était restée à **BC-43** alors que `ModuleRegistry` et les trois documents d'architecture disent **BC-44** ; trois assertions payroll figeaient l'ancien régime (GPSSA/GOSI national, CRA nigériane) alors que le code documente le **régime expatrié par défaut** et le **barème NTA 2025** ; deux docblocks consécutifs avant `writeRoute()` laissaient le premier ignoré par PHPStan.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `ModuleRegistryTest::test_known_modules_derivation_matches_legacy_const` compare `Company::KNOWN_MODULES` au registre | un doublon dans `KNOWN_MODULES` décale les positions contractuelles et l'admin plateforme reconstruit `features` sur une liste fausse |
| `ModuleRegistryTest::test_flags_projection_is_byte_identical_to_legacy_config` compare `config/feature-flags.php` au registre | une description qui dérive (BC-43 vs BC-44) casse la parité dual-read sans qu'aucun test ne le voie |
| `InternationalExpansionRulesUnitTest` vérifie le régime expatrié par défaut et le barème NTA 2025 | une assertion figée sur l'ancien régime rend `main` rouge en permanence et masque une vraie régression de calcul |
| `check-double-docblock.py --base origin/main` refuse toute nouvelle annotation désarmée | un `@param` placé dans un docblock séparé est ignoré par PHPStan : `PHPStan — Strict` (requis) échoue sans cause lisible |
| `pint --test` sur `CatalogApplicationActionsTest` | un import inutilisé fait échouer `Backend Quality` |
| `CrmChannelCrudTest` ne déclare chaque méthode qu'une fois | une méthode dupliquée est un PHP fatal : la suite s'arrête avant d'écrire `clover.xml` |

**Couverture exécutée** — `ModuleRegistryTest` (8 tests), `InternationalExpansionRulesUnitTest` (10 tests), `PaginationBoundsTest`, `CrmChannelCrudTest` (10 tests), `CatalogApplicationActionsTest` + `FarmOsRouteProtectionTest` (31 tests), suite **Unit** complète (1406 passés / 4 skipped / 0 échec), suite **Arch** (17 passés), `pint --test`, `check-double-docblock.py --base origin/main`, dashboard `tsc` + `eslint --max-warnings 0` + Jest (334 tests) + `next build`.

**Non couvert** — la suite Feature complète (~9000 tests, >2 h) ne tourne pas dans le sandbox de rédaction : la mesure est le run CI de la PR #10460.
## 2026-12-08 — Contrat d'erreur API : 405 stable et localisé, locale 401/404/405 cohérente, registre de modules réaligné (#10441, #10442, #10443, #10444, #10445, #10447, #10448)

**Surface** : `api/bootstrap/app.php` (renderer `HttpExceptionInterface`) ; `api/lang/{fr,en,ar,tr}/errors.php` ; `api/app/Core/Tenant/Domain/Models/Company.php` (`KNOWN_MODULES`) ; `api/app/Core/Feature/Domain/ModuleRegistry.php` (`known_order` + description `events`) ; `api/app/Modules/Platform/Infrastructure/Services/TenantDeletionService.php` (`PUBLIC_TENANT_TABLES`) ; `api/tests/Feature/Security/ErrorLocaleConsistencyTest.php` (nouveau) ; `api/tests/Feature/Platform/ModuleRegistryDualReadTest.php` ; `api/tests/Feature/Solutions/SolutionManifestConformanceTest.php` ; `api/tests/Feature/{Travel/TravelVerticalPermissionDelegationTest,Hospitality/HospitalityRentalsTest,HR/CareerEventTest,HR/OrgReferentialCrudTest,HR/EmployeeDepartureTest}.php` ; `front/mobile_apps/leopardo_core/test/widgets/design_system_ux_test.dart`.

**Pourquoi c'est un scénario de test** — sept défauts de contrat, aucun couvert par un test qui aurait échoué au moment de l'introduction.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un 405 porte `error`/`message` = `METHOD_NOT_ALLOWED` et un `localized_message` traduit | 405 absent du `match` du renderer : il tombait dans `default => 'HTTP_ERROR'` et le message brut du framework (« The DELETE method is not supported for route api/v1/health. Supported methods: GET, HEAD. ») était **exposé tel quel** — code machine instable, message non localisé, et fuite des méthodes autorisées + du chemin de route (reconnaissance) |
| un 405 ne contient ni `Supported methods` ni le chemin de la route | la réponse énumère la surface d'API à un client non authentifié |
| 401 et 404 répondent dans la même langue pour un même `Accept-Language` (`fr`/`en`/`tr`/`ar`) | `SetLocale` est dans le groupe `api` et ne s'exécute que si une route est trouvée : 404 et 405 étaient rendus **avant** lui, donc en anglais, alors que le 401 répondait en français |
| un 404 sans `Accept-Language` retombe sur `fr` (défaut applicatif) | `I18nCatalog::normalizeLocale('')` retombe sur **son** défaut, pas sur celui de l'application : le renderer doit traiter le cas explicitement |
| `Company::KNOWN_MODULES` ne contient aucun doublon et `ModuleRegistry::knownModules()` en dérive 28 entrées dans le même ordre | `'salon'` figurait deux fois (artefact de conflit #10397/#10399) : `known_order` était décalé d'un rang pour tout ce qui suivait (`travelagency` 12→13, `events` 28→29) |
| la projection `ModuleRegistry::flags()` est identique octet par octet à `config/feature-flags.php` (29 clés, même ordre) | la description `events` divergeait (`BC-44` vs `BC-43`, texte court vs long, apostrophes typographiques vs droites) : `test_flags_projection_is_byte_identical_to_legacy_config` échoue |
| `event_public_links` est classée dans `PUBLIC_TENANT_TABLES` | la table porte `company_id` sans FK ni cascade : en mode `purge`, les liens publics d'événements survivaient à la suppression du tenant — une page publique restait servie pour une société supprimée (interdit par la purge RGPD) |
| une ressource d'un autre tenant rend 404, jamais 403 | le scope global `BelongsToCompany` ne charge pas la ressource (`ModelNotFoundException`) : un 403 confirmerait l'**existence** de l'identifiant, un 404 ne divulgue rien. Cinq tests exigeaient encore 403 |
| `flutter analyze` strict passe sur `design_system_ux_test.dart` | import `package:flutter/semantics.dart` inutilisé (#10448) |

**Couverture exécutée** — `php -l` sur les 8 fichiers PHP modifiés ; dérivation `knownModules()` recalculée hors Laravel (28 modules, ordre identique à `Company::KNOWN_MODULES`) ; projection `flags()` recalculée (29 clés, ordre et contenu identiques à `config/feature-flags.php`) ; description `events` comparée caractère par caractère. `ErrorLocaleConsistencyTest` couvre les 5 cas de contrat d'erreur.

**Non couvert** — la suite Pest et PHPStan ne tournent pas dans le sandbox de rédaction (ni `php` ni `vendor/`) : la mesure est le run CI de la PR #10446.

## 2026-12-07 — Remise au vert de `main` : gardes, structure, PHPStan, budget CI

**Surface** : `dev-hub/tools/check-distribution-brands.py`, `check-surface-boundary.py` ; `api/app/Modules/FuelStation/Infrastructure/Services/MeterOcrService.php` + `MeterOcrValueParser.php` (nouveau) ; `api/tests/Feature/{Salon/SalonControllersTest,Retail/RetailSupplyChainTest,HealthReadyMailProbeCacheTest}.php` ; `api/phpunit.xml` ; `.github/workflows/guards-fast.yml` ; `front/mobile_apps/leopardo_core/lib/features/auth/providers/auth_provider.dart` ; `front/mobile_apps/leopardo_pos_retail/lib/features/pos/stock_only_home_screen.dart` ; `front/web/src/lib/mobile-distribution-status.ts`.

**Pourquoi c'est un scénario de test** — sept gates étaient rouges sur `main` pour des causes distinctes, dont trois checks **requis** par la protection de branche. Aucun n'était couvert par un test qui aurait échoué au moment de l'introduction du défaut.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `check-canonical-domains.sh` ne voit aucun domaine de fixture dans `check-distribution-brands.py` | un littéral de domaine de test est lu comme un domaine projet inconnu : `Hygiene Guards` (requis) reste rouge |
| `context-coupling-report.py --check` tient le budget de 16 fichiers > 25 Ko | `MeterOcrService.php` regrossit au-delà de 25 Ko et `Module Structure Validator` (requis) échoue |
| PHPStan strict niveau 8 passe sur les trois fichiers de test | un accès de clé optionnelle, une propriété morte ou un `getContent()` non casté font échouer `PHPStan — Strict` (requis) |
| `check-phpunit-file-paths.py` résout les 2 788 entrées `<file>` et couvre les 1 576 fichiers de test | un fichier de test absent de toute suite n'est jamais exécuté en CI — c'est ainsi que les trois fichiers PHPStan ci-dessus sont restés invisibles |
| `check-ci-workflow-budget.py` tient 89 workflows | un workflow ajouté sans regroupement fait échouer `Budget CI` |
| `check-surface-boundary.py` ne signale aucune fuite et tient le plafond `(dashboard)` | la verticale Salon est reprise pour une fuite public→privé, et le plafond calibré sur un arbre incomplet bloque toute PR |
| `check-mobile-distribution-status.py` confronte la table au dernier run `mobile-distribute-main.yml` | un canal redevenu vert reste déclaré `failed` : `Statut de distribution cohérent` (requis) échoue, et la fiche annonce — ou cache — une app à tort (#6697) |

**Couverture exécutée** — `check-canonical-domains.sh`, `context-coupling-report.py --check` (16/16), `check-phpunit-file-paths.py` (A 2 788 + B 1 576), `check-ci-workflow-budget.py` (89/89), `check-surface-boundary.py` (+ auto-test), `check-typography.py`, `check-surface-typography.sh`, `check-vertical-parity.sh`, `check-brand-line.py`, `check-search-path-guard.py`, `check-form-request-guard.py`, `check-mobile-distribution-status.py` (4 canaux).

**Non couvert** — PHPStan n'a pas pu être exécuté dans le sandbox de rédaction (ni `php` ni `vendor/`) : la mesure est le run CI de la PR. Les checks de déploiement (`Alerte prod derrière main > 1 h`, `Déploiement aligné (dev/prod)`, `Drift front Vercel`) ne dépendent pas du code et aucun n'est requis par la protection de branche.

## 2026-12-06 — Farm OS : pile tenant, RBAC des écritures, pagination bornée, canal CRM (#10329, #10330, #10331)

**Surface** : `api/routes/modules/farm_os.php` (83 déclarations, 73 URI) ; `App\Shared\Support\Pagination` (nouveau) et `PaginationDTO` ; 15 sites d'appel `per_page` ; `api/routes/modules/crm.php` (5 routes à paramètre `{channel}`).

**Pourquoi c'est un scénario de test** — trois défauts de surface, aucun couvert : le groupe Farm OS ne portait que le gate `module.farm_os`, donc `TenantMiddleware` n'était jamais exécuté et `EnsureFarmOsModuleMiddleware` répondait `403 COMPANY_NOT_FOUND` sur les 83 routes (module livré, inutilisable, et surface non authentifiée) ; `per_page` n'était borné nulle part (`per_page=0` → division par zéro → 500, `per_page=100000` → table entière) ; `whereUuid('channel')` sur un paramètre de route rendait un 500 `SQLSTATE[22P02]` au lieu d'un 404.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| toute route `api/v1/farm/*` porte `throttle:api`, `auth:sanctum`, `token.refresh`, `tenant`, `throttle:api-plan`, `module.farm_os` | sans `tenant`, `current_company` reste absent : 403 sur toute la verticale, et la surface n'est pas authentifiée |
| la verticale expose au moins 80 routes (comptées par couple verbe/URI, pas par URI unique) | une route supprimée par mégarde passerait inaperçue ; compter les URI uniques sous-estime de 10 (GET+POST partagent `/sites`, `/inputs`, `/equipment`, …) |
| les 33 écritures de pilotage (sites, parcelles, cycles, intrants, matériel, cheptel, récoltes, finance, conflits de sync) portent `api.manager:principal,module:farm_os` | un employé simple pourrait écrire dans la finance et le cheptel de l'exploitation |
| l'exécution terrain (`/operations/{operation}/start|complete|skip|cancel|progress|report-problem`, `/sync/operations`) reste ouverte aux employés | le travail de l'ouvrier agricole exigerait un rôle de responsable : la verticale serait inutilisable sur le terrain |
| `Pagination::clamp()` ramène `per_page` dans `[1, 100]` et `per_page=0`/négatif/absent sur la valeur par défaut | `per_page=0` provoque une division par zéro (500) et `per_page=100000` charge la table entière |
| un `{channel}` non-UUID rend 404, jamais 500 | `whereUuid` laissait passer la valeur jusqu'à PostgreSQL : `SQLSTATE[22P02]` remontait en 500 et fuitait le détail SQL |

**Couverture exécutée** — `FarmOsRouteProtectionTest` (4 tests statiques sur la table de routes, sans base) ; `PaginationTest` (7 tests) ; test de non-régression dans `CrmChannelCrudTest` ; `check-module-route-middleware.sh`, `check-route-owner-guard.sh`, `check-phpunit-file-paths.py` et `check-docs-inventory.py --check` verts.

**Non couvert** — la suite Pest complète ne tourne pas dans le sandbox de rédaction (PHP 8.4 + PostgreSQL absents) : la mesure est le run CI sur la PR.

## 2026-12-05 — Mobile : retour au vert de `main` (design system, ARB, planner d'entretien) (#10233)

**Surface** : `front/mobile_apps/leopardo_core/lib/core/theme/app_spacing.dart` (nouveau, `AppSpacing`/`AppRadius`/`AppTouchTarget`/`AppMotion`), `.gitignore` (exception sur les `lib/core/` des apps Flutter), catalogues ARB de `leopardo_core` (resynchronises), `SetupInterviewPlanner` (API, prereglage d'audience fail-closed), `mobile-distribution-status.ts` (etat reel des 4 canaux).

**Pourquoi c'est un scenario de test** — trois defauts distincts ont laisse `main` rouge et aucun n'etait couvert : un fichier du design system absent du depot (import introuvable a la compilation), des catalogues ARB desynchronises (le sync CI echoue sur `git diff --exit-code`), et une regression du planner qui activait vitrine + CRM pour un entretien sans audience declaree.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| `flutter analyze` et les tests de `leopardo_core` compilent avec `app_spacing.dart` present | un fichier du design system ignore par `.gitignore` casse tous les builds Flutter de `main` |
| `node shared/i18n/sync/sync-mobile.js` ne produit aucun diff sur les 4 ARB | une cle ajoutee hors de sa place triee fait echouer `validate-and-sync` |
| un entretien sans audience declaree n'active ni vitrine ni CRM | `normalizeAudience()` ramene l'absence sur `b2c` : le prereglage activait des modules non demandes (invariant fail-closed #7493) |
| une priorite explicite (`cameras`) n'est jamais completee par le prereglage B2B | le test utilisait `marketing`, hors allowlist : il ne pouvait jamais passer |
| la table de distribution declare `failed` un canal reellement en echec | le catalogue annoncerait une app non distribuable (regle d'honnetete #6697) |

**Couverture executee** — `dart format --set-exit-if-changed` sur les 4 fichiers signales ; `node shared/i18n/sync/sync-mobile.js` sans diff ; `check-mobile-distribution-status.py` vert (4 canaux verifies) ; `_local_governance_check.py` vert.

**Non couvert** — la suite Flutter complete et la suite Pest ne tournent pas dans le sandbox de redaction (Flutter SDK partiel, PHP 8.4 + PostgreSQL absents) : la mesure est le run CI sur la PR.

## 2026-12-04 — Restaurant : réservation client, pourboires par collaborateur, briefing du responsable (#10165, #10166, #10167)

**Surface** : `GET|POST /api/v1/public/restaurants/{slug}/reservations[/availability]` (public, sans auth) ; `GET /api/v1/restaurant/tips/summary` ; `GET /api/v1/restaurant/dashboard/briefing`. Migration tenant `2026_12_04_000100_10166` (`restaurant_orders.served_by_employee_id`). `CreateOrderAction` (attribution du serveur), `RestaurantTipReportService`, `RestaurantBriefingService`, `RestaurantPublicReservationController`, `RestaurantTipReportController`, `RestaurantBriefingController`, 3 FormRequest dédiés, `RestaurantReservationPanel` (web public), `RestaurantTipsSection` et `RestaurantDailyBriefing` (web dashboard).

**Pourquoi c'est un scénario de test** — les trois manques répondent aux trois personnes d'un service (client, collaborateur, responsable) et deux d'entre eux touchent de l'argent et des données personnelles : une réservation publique sans garde-fou est une porte d'écriture anonyme, et un pourboire mal attribué est un litige salarial.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un visiteur voit les créneaux libres d'une branche publiée et réserve sans compte | la page publique n'offrait aucun moyen de réserver : le client devait téléphoner |
| un slug inconnu ou non publié rend 404, jamais 403 | un 403 distinguerait « existe mais privé » de « n'existe pas » et laisserait énumérer les restaurants |
| la réponse de réservation ne contient aucune PII (référence `RSV-…` seulement) | renvoyer le contact ou les identifiants internes exposerait des données personnelles à un appelant anonyme |
| un rejeu avec le même `idempotency_key` rend la même réservation (200, `created=false`) | un double clic créerait deux tables réservées pour un seul client |
| un créneau complet rend 409 | deux clients se présenteraient pour la même table |
| le throttle `restaurant-reservations-public` borne l'écriture par IP | la route publique est un point d'écriture anonyme : sans limite, elle sert de spam |
| `GET /restaurant/tips/summary` répartit les pourboires par serveur et isole la part non attribuée | le total existait, la personne à qui il revient n'existait pas : impossible de répondre « combien ai-je gagné ce service ? » |
| une commande publique ou historique sans serveur reste comptée en « non attribué » | l'absence d'attribution est un cas légitime, pas une perte de pourboire |
| `GET /restaurant/dashboard/briefing` rend les cinq blocs en un appel | le responsable devait ouvrir cinq écrans avant le service |
| une branche sans données rend une structure complète à zéro, jamais 500 | un restaurant qui ouvre sans historique verrait un écran d'erreur le premier jour |
| `branch_id` hors périmètre de l'acteur rend 403 sur les deux routes privées | un responsable verrait les pourboires et le chiffre d'affaires d'une autre branche |
| sans la permission `restaurant.reports`, les deux routes privées rendent 403 | les pourboires nominatifs et le CA sont des données sensibles |

**Couverture exécutée** — `php -l` sur tous les fichiers PHP touchés ; gardes du dépôt vertes (FormRequest, search_path, RBAC `check-vertical-controller-policies`, collisions/orphelins/alter-before-create de migrations, structure des modules, `check-phpunit-file-paths.py` 1550/1550, `ARCHITECTURE_STATUS.md` régénéré, i18n ×4 resynchronisé) ; `tsc --noEmit` et ESLint sur les 6 fichiers front ; Jest sur `RestaurantReservationPanel`.

**Non couvert** — la suite Pest complète ne tourne pas dans le sandbox de rédaction (PHP 8.4 + PostgreSQL absents) : la mesure est le run CI `Backend` sur la PR.

## 2026-12-03 — Durcissement PostgreSQL : purge audit par lots, migrations serialisees (#10133..#10138)

**Surface** : `api/routes/console.php` (commande `audit:purge` — option `--chunk` ajoutee, `--dry-run` conserve), `api/app/Core/Audit/.../PurgeAuditLogsCommand.php` (purge par `chunkById` au lieu d'un `DELETE` massif), `api/app/Support/SchemaName.php` (helper unique de validation du nom de schema), `api/app/Http/Middleware/RetryTransientDatabaseErrors.php` (`DB::purge()`), 2 migrations tenant (`USING NULL` remplace par une assertion de vacuite), runner de migrations tenant (`pg_advisory_lock`), 8 fichiers de `SET search_path` (interpolation -> `set_config(?, false)`).

**Pourquoi c'est un scenario de test** — cinq defauts de l'audit PostgreSQL n'etaient couverts par aucun test, et trois d'entre eux peuvent detruire des donnees ou bloquer la production.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| `audit:purge` supprime les entrees plus vieilles que la retention, par lots, et rend le total | un `DELETE` sans `LIMIT` sur une table append-only a forte croissance prend un verrou long et bloque les ecritures d'audit pendant la purge |
| `audit:purge --dry-run` ne supprime rien et annonce le volume | une purge irreversible lancee pour verifier la retention detruit l'audit |
| une migration de conversion `uuid`/`integer` echoue bruyamment si des lignes ne sont pas convertibles | `USING NULL` annulait TOUTES les valeurs de la colonne, pas seulement les orphelins : perte de donnees silencieuse |
| deux runners de migration tenant concurrents ne se chevauchent pas (`pg_advisory_lock`) | deux deploiements simultanes appliquaient la meme migration deux fois |
| un nom de schema invalide est refuse par `SchemaName::assertValid` | 8 validations divergentes (`/^[a-z]/` contre `/^[A-Za-z_]/`) laissaient passer un nom qui finissait interpole dans `SET search_path` |
| `SET search_path` n'apparait que dans les fichiers proprietaires (test d'architecture) | une nouvelle occurrence hors `TenantManager` contournait la centralisation |

**Couverture executee** — `check-form-request-guard.py` 390 (contre 392, dette en baisse) ; `check-search-path-guard.py` 0 nouvelle occurrence ; `generate-architecture-status.py --check` a jour ; `php -l` sur tous les fichiers touches.

**Non couvert** — `phpunit` ne tourne pas dans le sandbox de redaction (PostgreSQL absent) : la mesure est le run CI `Backend` / `Backend Coverage`.

## 2026-12-01 — Doctrine typographique opposable (#10082..#10094)

**Surface** : `front/mobile_apps/leopardo_core/lib/core/theme/app_typography.dart` (famille `packages/leopardo_core/Inter`), `leopardo_core/pubspec.yaml` (double bundling retiré), 6 `pubspec.yaml` d'apps (déclarations de police redondantes supprimées), 11 écrans Dart (17 `fontSize:` littéraux remplacés par l'échelle), `front/admin-dashboard/src/style.css` + `index.html` (Inter auto-hébergée), `front/zkteco-kiosk/index.html` (Inter réellement chargée), `front/web-offline/src/app/globals.css` (Inter auto-hébergée), `front/web/src/app/globals.css` (token mono honnête), `dev-hub/tools/check-typography.py` (nouvelle garde), `docs/architecture/adr/0038-doctrine-typographique.md`.

**Pourquoi c'est un scénario de test** — la doctrine typographique n'était jusqu'ici qu'une convention : rien ne rendait son contournement coûteux. Trois surfaces web déclaraient une police qu'elles ne servaient pas, et le mobile portait 10,2 Mo de doublons. Sans scénario, la prochaine app réintroduit sa variante.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| une app Flutter dépendant de `leopardo_core` rend du texte en Inter, pas en Roboto | la famille était déclarée `Inter` alors que Flutter enregistre une police de package sous `packages/<pkg>/<famille>` : le nom nu ne résout pas, et 16 apps retombaient silencieusement sur Roboto |
| `leopardo_core` n'embarque les TTF qu'une fois dans l'APK | `assets/fonts/` figurait à la fois dans `assets:` et `fonts:` : chaque TTF partait deux fois |
| l'admin-dashboard sert Inter depuis sa propre origine, sans appel à Google Fonts | le `<link>` runtime transférait l'IP du visiteur à Google (RGPD) et contredisait la CSP self-host du web Next.js |
| le kiosque ZKTeco affiche Inter sur une tablette Android | la police était déclarée sans `@font-face` : le rendu réel était Roboto sur une surface physique en contact avec les employés |
| la PWA web-offline garde Inter hors ligne | la pile système remplaçait la police de marque, précisément sur la surface où le self-host est le plus utile |
| `check-typography.py` échoue sur un `fontSize:` littéral ajouté hors de `app_typography.dart` | l'échelle déclarait 6 tailles, le code en portait 22 : sans garde, la dérive reprend au premier contributeur |
| `check-typography.py` échoue sur un `font-family` hors des fichiers de tokens | une surface peut redéclarer sa police dans un composant, comme `App.vue` le faisait |
| `check-typography.py` échoue sur un `@font-face` pointant un fichier absent | une police déclarée mais non servie est indiscernable d'une police servie, à la lecture du CSS |
| le PDF arabe embarque Almarai (test existant, préservé) | la règle RTL repose sur l'embedding binaire, pas sur un `font-family` dans le HTML |

**Couverture exécutée** — `check-typography.py --self-test` → détections et faux positifs OK ; `check-typography.py` sur le dépôt → baseline respectée ; `dart format --language-version 3.3 --set-exit-if-changed` sur les 15 fichiers Dart touchés → 0 changement ; `tsc --noEmit` sur `theme.ts` → OK ; `next build` de `web-offline` → `out/fonts/inter-latin-var.woff2` présent ; kiosque → 40 tests verts + Chromium `document.fonts.check('16px Inter') === true` ; admin → CSP générée `font-src 'self' data:`.

**Non couvert** — `flutter analyze` et `flutter test` ne tournent pas dans le sandbox de rédaction (Flutter absent) : la mesure est le run CI `Analyze leopardo_*`. Les 340 `fontSize:` littéraux restants sont figés par la baseline (ratchet) et se résorbent par lots, pas d'un coup.

## 2026-11-29 — Production sur commande (BC-42) et les trois parcours de livraison (#10050..#10060)

**Surface** : 19 routes `api/v1/production/*` + 2 routes publiques `api/v1/public/production/{slug}/order-requests[/{reference}]` ; 4 routes `api/v1/trade/orders/{order}/shipments`, `api/v1/trade/shipments/{shipment}[/transition]` ; `POST /api/v1/public/restaurants/{slug}/orders` (champ `delivery_address`). Migrations tenant `2026_11_29_000100_10051` (10 tables `production_*`), `2026_11_29_000200_10056` (adresse de livraison sur la demande), `2026_11_29_000300_10060` (adresse sur `restaurant_orders`).

**Pourquoi c'est un scenario de test** — le besoin metier va de la declaration du producteur jusqu'a la livraison suivie. Trois maillons n'etaient couverts par AUCUN test parce que le code n'existait pas : le decoupage en ordre de production, le relais `ProductionReleased` -> Delivery, et l'expedition B2B (table et machine a etats presentes depuis #8479, aucune route).

| Scenario | Ce qui serait casse sans lui |
|---|---|
| un collaborateur se declare producteur, prend une commande, la decoupe, demarre, termine ses taches, passe le controle qualite et libere | le parcours complet du besoin n'est jamais exerce de bout en bout ; une garde (taches obligatoires, qualite `passed`) pourrait etre absente sans que rien ne le signale |
| une demande publique cree une demande en `received` et JAMAIS un ordre de production | le decoupage est une decision interne : une fuite ici laisserait un visiteur creer du travail d'atelier |
| le honeypot `website` repond 201 sans rien creer | refuser en 422 apprendrait la regle a un robot |
| `ProductionReleased` cree une livraison `source=production` avec l'adresse de la demande | le relais etait emis dans le vide : la livraison n'existait pas |
| une production SANS adresse ne cree AUCUNE livraison | le listener ne doit pas inventer une adresse de destination |
| le relais est idempotent par `(company_id, source, source_reference)` | un rejeu creerait deux courses pour une seule production |
| une expedition B2B se cree sur une commande `confirmed`/`preparing`/`ready`/`shipped` et pas ailleurs | `trade_shipments` existait sans route : une commande pouvait passer `shipped` sans numero de suivi |
| une expedition `delivered` fait passer la commande `shipped -> delivered` | le suivi de livraison B2B s'arretait a l'expedition |
| une commande restaurant `order_type=delivery` exige une adresse, un retrait n'en exige pas | exiger l'adresse partout rendrait le retrait impossible ; ne l'exiger nulle part laissait le livreur sans destination |
| le livreur recoit l'ADRESSE de la commande, pas le nom de la zone | `present()` renvoyait `zone?->name` : le livreur partait avec « Plateau » |
| isolation tenant : un ordre, une tache ou un employe d'un autre tenant rend 404 | une fuite exposerait le carnet de commandes et les prix fournisseurs d'un autre atelier |

**Couverture executee** — `--filter=Production` → **88 tests** ; `--filter=Delivery` → **222** ; `--filter=Trade` → **215** ; `--filter=Restaurant` → **484** ; `phpstan -c phpstan.ci.neon` niveau 8 → 0 erreur sur les fichiers touches ; `pint --test` → PASS ; gardes BC, isolation, purete des couches, routes, parite front, FormRequest, RLS, couplage, OpenAPI, parite docs → vertes.

**Non couvert** — le suivi public du statut de COURSE cote restaurant (le suivi public expose le statut de la COMMANDE, pas celui de la `RestaurantDelivery`) ; et l'execution reelle d'un transporteur (aucun adaptateur n'est integre, `tracking_reference` et `eta` sont saisis).

## 2026-11-26 — CI : `main` repasse au vert, et les checks silencieux deviennent requis (#2011)

Surface : `api/routes/modules/travelagency.php` (3 routes dédupliquées), `api/database/migrations/public/2026_05_02_000002_add_ordinary_role_and_nullable_company.php` (DDL compatible RLS), `api/tests/Feature/HrAppRoutesTest.php` (2 payloads), `api/composer.lock` (9 advisories Symfony), `api/phpunit.xml` (shards régénérés), `.github/workflows/mobile-distribution-status-guard.yml` (filtre `paths:` retiré), `dev-hub/tools/branch-protection-canonical.json` + `.github/BRANCH_PROTECTION_REQUIRED.md` (canonique resynchronisé).

**Pourquoi c'est un scénario de test** : `main` n'était pas vert — `Tests - Leopardo` échouait sur **10 runs consécutifs** et `Branch Protection Guard` était rouge en permanence. Aucun de ces échecs n'était visible au merge, parce que les jobs concernés n'étaient pas requis. Le vrai défaut n'était donc pas un test cassé, mais **l'absence de gate** : un job qui échoue à chaque push sans bloquer ne signale plus rien.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `DELETE /travel/webhook-subscriptions/{...}` n'est déclaré qu'une fois dans le groupe `travel` | Laravel ne garde que la dernière déclaration : la première implémentation est inatteignable, et le contrat réellement servi dépend de l'ordre du fichier |
| `PUT`/`DELETE /travel/tourist-sites/{...}` ne sont déclarés qu'une fois | idem — la route répond, mais pas forcément par le contrôleur attendu |
| `RouteCollisionGuardTest` reste vert sur les 3 clés | une réintroduction du doublon passerait inaperçue jusqu'à ce qu'un client appelle la mauvaise implémentation |
| la migration `000002` rejouée dans une transaction ouverte ne lève pas `0A000` | `->change()` sur `employees.company_id` est refusé par PostgreSQL dès qu'une policy RLS référence la colonne (#9897) : l'échec avorte la transaction et se manifeste en cascade `25P02`, qui **masque la cause réelle** |
| `employees.company_id` est nullable et `role` garde son défaut `'employee'` après la migration | le DDL brut doit produire le même effet que le `->change()` qu'il remplace — sinon la migration « passe » sans rien faire |
| la policy `employees_tenant_isolation` existe toujours après la migration | un correctif qui supprimerait la policy pour faire passer le DDL rétablirait la fuite cross-tenant que #9897 ferme |
| la contrainte `employees_role_check` est recréée de façon idempotente | un second `up()` lèverait 42710, et la migration est justement rejouée telle quelle par `test_migration_guards_are_idempotent_when_re_run` |
| `HrAppRoutesTest` n'envoie que des `salary_type` de l'enum (`fixed`/`hourly`/`daily`) | `monthly` n'existe pas en base : le test validait un contrat que le serveur refuse, et masquait le vrai comportement (422) |
| `composer audit --no-dev` ne remonte aucune advisory | 9 CVE Symfony publiées le 2026-11-25 touchaient `7.4.23` ; sans gate, elles seraient parties en production |
| `check-phpunit-file-paths.py` ne trouve aucun fichier de test orphelin | `ConnectorAiModelsTest.php` n'était exécuté par **aucune** testsuite lancée en CI : un test qui existe mais ne tourne jamais donne l'illusion d'une couverture |
| `Statut de distribution cohérent` s'exécute sur **toutes** les PR vers `main` | avec un filtre `paths:`, le check requis est absent des PR qui ne touchent pas ces 4 fichiers : GitHub le laisse en « Expected » et **bloque la fusion sans qu'aucun job ne tourne** |
| `check-branch-protection.sh` compare le canonique à la protection réelle | le canonique déclarait 4 contexts et `strict:true` alors que la protection en a 6 et `strict:false` : la garde comparait deux états différents et ne pouvait jamais passer au vert (défaut exact de #7480) |

**Couverture exécutée** — `RouteCollisionGuardTest` + `HrAppRoutesTest` → **11 passed (36 assertions)** ; `MigrationSchemaPlacementTest` → **7 passed (17 assertions)** ; `tests/Feature/Security` → **330 passed, 8 skipped (964 assertions)** ; `check-branch-protection.sh` → conforme, **6 contexts** ; `check-branch-protection-test.sh` → **7/7** ; `check-phpunit-file-paths.py --verbose` → **OK A (2728 entrées) + OK B (1533 fichiers couverts)** ; `pint --test` → **PASS** (3 fichiers) ; `php -l` → OK ; `composer audit --no-dev` → **No security vulnerability advisories found**.

**Défauts révélés par le diagnostic** — (1) le rapport de `MigrationSchemaPlacementTest` affichait `25P02 current transaction is aborted` à `Connection.php:425`, ce qui ne désigne aucune cause : en rejouant la migration dans une transaction ouverte (le contexte exact de `RefreshDatabase`), la vraie erreur apparaît — `SQLSTATE[0A000] cannot alter type of a column used in a policy definition`, `DETAIL: policy employees_tenant_isolation on table employees depends on column "company_id"`. (2) `ConnectorAiModelsTest.php` existait sur disque mais n'était dans aucune testsuite : `phpunit.xml` n'avait pas été régénéré après son ajout.

**Non couvert** — le verdict CI complet de ce lot (la mesure est le run sur la PR #9971) ; les 4 gardes d'infrastructure (`Canonical Domain Guard`, `Launch Observability Smoke`, `Deploy Drift Guard`, `Prod Keepalive & Watchdog`) restent rouges pour des causes externes (services Render suspendus, DNS `leopardo-rh.com` en NXDOMAIN, front Vercel en 402) et ne sont **pas** rendues requises : un check requis qui dépend d'une action de facturation bloquerait toutes les fusions.

## 2026-11-24 — Travel : délai de correspondance par gare, inventaire hôtelier et écran de réglage (M5/M4)

Surface : `api/database/migrations/tenant/2026_11_23_000200_add_min_connection_minutes_to_travel_stations.php`, `.../Application/Services/ConnectionDelayResolver.php` (nouveau), `.../Application/Services/TravelConnectionService.php`, `.../Application/Actions/ConnectionSearchAction.php`, `.../Domain/Models/TravelStation.php`, `.../Interfaces/Api/V1/Controllers/TravelConnectionController.php`, `.../Interfaces/Api/V1/Controllers/TravelTripController.php`, `.../Requests/{Store,Update}TravelStationRequest.php`, `.../Resources/TravelStationResource.php`, `api/config/travel.php`, `api/lang/{fr,en,ar,tr}/travel.php`, `api/tests/Feature/Travel/TravelConnectionDelayTest.php` (nouveau, 12 tests), `api/tests/Feature/Travel/TravelHotelInventoryConcurrencyTest.php` (nouveau, 2 tests), `api/tests/Support/travel_hotel_race_worker.php` (nouveau).

**Pourquoi c'est un scénario de test** : le délai minimal de correspondance était figé à **deux endroits** — la constante `MIN_CONNECTION_MINUTES = 45` et un littéral `45` dans `TravelConnectionController`. C'est pourtant une donnée d'exploitation : une gare de brousse où l'on traverse la ville n'a pas le même besoin qu'un terminal où l'on change de quai. Un réglage figé fait soit vendre des correspondances infaisables, soit refuser des trajets possibles.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| une gare à 90 min exclut une correspondance de 60 min que le défaut acceptait | l'exploitant réglerait sa gare et le moteur continuerait à vendre l'itinéraire infaisable |
| une gare à 15 min accepte une correspondance de 20 min que le défaut refusait | le réglage ne pourrait jamais assouplir, seulement durcir |
| une gare sans réglage (`NULL`) retombe sur le défaut du tenant | toute gare non configurée deviendrait invendable |
| la gare la plus contraignante gagne quand plusieurs gares desservent la ville | un itinéraire infaisable depuis la gare exigeante serait vendu via une autre |
| une surcharge `?min_connection_minutes=` hors bornes rend 422 | l'appelant imposerait un délai absurde sans contrôle |
| la contrainte CHECK 15..240 refuse 14 / 241 / 0 en base | une écriture hors passerelle HTTP contournerait le réglage |
| deux processus OS simultanés sur la dernière chambre : exactement un 201 et un 409 | une implémentation sans `FOR UPDATE` passerait le test séquentiel et surréserverait en production |
| capacité 2 : deux processus réussissent tous les deux | un verrou trop large (sérialisant tout) passerait pour un correctif |
| l'inventaire consommé une seule fois, la réservation unique en base | une double décrémentation passerait inaperçue derrière deux réponses 201 |

**Couverture exécutée** — `php artisan test tests/Feature/Travel/TravelConnectionDelayTest.php` → **12 passed (40 assertions)** ; `TravelHotelInventoryConcurrencyTest` en séquentiel **2 passed (8 assertions)** et en `--parallel --processes=2` **2 passed** ; suite `tests/Feature/Travel` complète → **793 passed, 2 696 assertions, 0 échec** ; `phpstan-strict.neon` sur les 2 tests → **0 erreur** ; `pint --test` → PASS ; `ControllerCoverageRatchetTest` → 3 passed ; `check-hardcoded-accented-messages.sh` → PASS.

**Défauts révélés par l'écriture des tests** — (1) le worker de course lisait `env()`, qui renvoie `null` quand la config est en cache : en CI les processus enfants se connectaient à une base sans la `Company` du test, d'où un 500 `ModelNotFoundException` au lieu du 409 attendu ; corrigé en lisant la connexion PDO réellement ouverte et en passant la base en argument. (2) `ControllerCoverageRatchetTest` restait rouge parce que `TravelConnectionController`, désormais couvert, figurait encore dans la baseline. (3) Un message français était codé en dur dans `TravelTripController` au lieu de `__('travel.connections.invalid_delay')`.

**Non couvert** — le test de course n'a pas été observé sur un runner CI après correctif (processus `php` enfants). Le build `next build` de production n'est pas rejoué dans cette entrée.

## 2026-11-23 — Mobile : le placeholder `{class}` cassait la génération l10n (#9872)

Surface : `shared/i18n/locales/{fr,en,tr,ar}.json` (clé `eduFeechargesBatchclassbanner`), catalogues générés `front/mobile_apps/leopardo_core/lib/l10n/app_*.arb`, `front/web/src/locales/*`, `api/lang/*`.

**Pourquoi c'est un scénario de test** : le build Flutter échouait à la génération des localisations, avant toute compilation, avec `'class' can't be used as an identifier because it's a keyword`. La clé `eduFeechargesBatchclassbanner` (#9792) portait un placeholder nommé `{class}` ; `gen-l10n` le transforme en **paramètre Dart** nommé `class`, qui est un mot réservé du langage. Le message d'erreur ne nomme ni la clé ni la locale : sans ce scénario, la cause se cherche dans le code Dart alors qu'elle est dans un catalogue JSON.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| aucun placeholder de `shared/i18n` ne porte un nom réservé Dart (`class`, `switch`, `default`, `new`, `var`, `final`, `const`, `if`, `else`, `for`, `while`, `return`, `this`, `super`, `void`, `int`, `double`, `bool`, `true`, `false`, `null`, `enum`, `extends`, `implements`, `with`, `is`, `as`, `in`, `do`, `try`, `catch`, `throw`, `break`, `continue`, `assert`, `static`, `abstract`, `operator`, `typedef`, `late`, `required`, `covariant`, `external`, `factory`, `get`, `set`, `mixin`, `part`, `show`, `hide`, `export`, `import`, `library`, `on`, `rethrow`, `yield`, `await`, `async`, `sync`) | `gen-l10n` produit du Dart invalide et **tout** le build mobile échoue, sur les 5 apps |
| le placeholder renommé `{className}` est présent dans les **4** locales, pas seulement celle où l'erreur est apparue | une locale oubliée casse le build de son ARB, et le message d'erreur ne dit pas laquelle |
| les catalogues générés (ARB mobile, web, admin, backend) sont resynchronisés après le renommage | `validate-and-sync` échoue sur `git diff --exit-code` : les surfaces générées divergent de la source |
| aucune occurrence de `{class}` ne subsiste dans les ARB ni dans `shared/i18n` | une réintroduction par un futur sync repasserait inaperçue jusqu'au build |

**Couverture exécutée** — `grep -rn "{class}"` sur `front/mobile_apps/leopardo_core/lib/l10n/*.arb` et `shared/i18n/locales/*.json` → **0 occurrence** ; `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `check-i18n-catalog-parity.sh` → parité OK ; `sync-mobile/web/backend` → idempotents (une seconde exécution ne produit plus de diff).

**Non couvert** — le build Flutter lui-même n'a pas été exécuté dans le sandbox (pas de SDK Dart) : la mesure est le run CI `Mobile Smoke Build`.

## 2026-11-23 — École : reçu PDF par encaissement de lot et lot depuis la fiche d'un élève (#9793)

Surface : `api/database/migrations/tenant/2026_11_23_000100_9793_add_batch_id_to_edu_fee_payments.php` (nouveau), `.../Infrastructure/Services/EduFeeBatchReceiptPdfRenderer.php` (nouveau), `api/resources/views/pdf/edu-fee-batch-receipt.blade.php` (nouveau), `.../Application/Actions/RecordEduFeeBatchPaymentsAction.php` (`batch_id`), `.../Infrastructure/Services/EduFeeService.php` (`batch_id` à l'écriture), `.../Domain/Models/EduFeePayment.php` (`batch_id` fillable), `.../Controllers/EduFeePaymentController.php` (`batchReceipt`), `.../Controllers/EduFeeChargeController.php` (`forStudent`), `api/routes/modules/edu_manager.php` (`GET /fee-payments/batches/{batch}/receipt.pdf`, `GET /students/{student}/fee-charges`), `api/lang/{fr,en,ar,tr}/pdf.php`, `api/tests/Feature/EduManager/EduFeeBatchReceiptTest.php` (nouveau, 6 tests), `front/web/src/app/(dashboard)/edu-manager/fee-charges/batch/page.tsx` (lot depuis un élève + lien reçu), `.../students/page.tsx` (action « encaisser en lot »), `.../__tests__/edu-fee-student-batch-receipt.test.tsx` (nouveau, 2 tests), `shared/i18n/locales/{fr,en,ar,tr}.json` + catalogues générés.

**Pourquoi c'est un scénario de test** : le guichet encaissait une classe entière en une saisie, puis devait remettre une pièce au payeur — le caissier recopiait la liste des élèves et le total à la main, et un parent n'avait rien à produire en cas de contestation. Un lot n'était d'ailleurs identifiable que par le préfixe de `external_id`, et seulement quand l'appelant en fournissait un : deux dépôts anonymes étaient indistinguables, donc le reçu introuvable. Par ailleurs l'encaissement en lot partait d'une classe, jamais d'un élève, alors qu'un parent règle scolarité + cantine + transport en une fois.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un lot expose `summary.batch_id` et chaque encaissement porte ce `batch_id` | le reçu ne serait pas réimprimable, et deux dépôts anonymes resteraient indistinguables |
| un lot SANS `external_id` reçoit quand même un `batch_id` (UUID) | le reçu d'un dépôt sans bordereau serait introuvable |
| `GET /fee-payments/batches/{batch}/receipt.pdf` rend 200, `application/pdf`, `attachment;` et un corps `%PDF` | le guichet n'aurait aucune pièce à remettre au payeur |
| le reçu d'un lot d'une autre école rend 404 | fuite inter-tenants : montants et noms d'élèves d'une autre école |
| un lot inexistant rend 404, jamais un PDF vide | un PDF vide ferait croire à un encaissement nul |
| `GET /students/{student}/fee-charges` ne rend que les charges de CET élève, et exclut les terminales par défaut | le caissier composerait un lot que le serveur refuserait ligne par ligne |
| `include_terminal=1` fait réapparaître la charge soldée, jamais celle d'un autre élève | l'écran mentirait sur l'historique de l'élève |
| un élève d'une autre école rend 404 | fuite d'existence d'un élève hors tenant |
| `?student_id=` pré-sélectionne une ligne par charge au solde restant | le caissier ressaisirait chaque montant à la main |
| le lien de reçu n'apparaît qu'APRÈS un encaissement réussi et pointe sur le `batch_id` rendu | un lien affiché trop tôt mènerait à un 404 au guichet |

**Couverture exécutée** — `php8.4 vendor/bin/pest --filter=EduFeeBatchReceiptTest` → **6 passed (32 assertions)** ; `--filter=EduFee` → **43 passed (298 assertions)** de non-régression ; `phpstan analyse -c phpstan-strict.neon app/Modules/EduManager` → **0 erreur** ; `pint` → 0 style issue ; `check-module-isolation.sh` → aucun nouvel import croisé ; `check-i18n-catalog-parity.sh` → parité OK (4 langues) ; `validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `_local_governance_check.py` → PASS ; `tsc --noEmit` → 0 erreur ; `eslint --max-warnings 0` → 0 erreur ; `jest` → **9 passed** (dont 2 nouveaux).

**Non couvert** — la suite Feature complète n'a pas été relancée (blocage de migration PostGIS dans le sandbox, cf. entrées précédentes) : la mesure reste le run CI. Le rendu navigateur du reçu PDF n'a pas été ouvert dans un lecteur : le test vérifie l'en-tête `application/pdf` et la signature `%PDF`, pas la mise en page.
## 2026-11-23 — Trade OS : vérifier et archiver une contrepartie depuis l'écran vendeur (PR #9798, #9780)

Surface : `front/web/src/app/(dashboard)/trade-os/components/CounterpartyList.tsx`, `types.ts`, `front/web/src/app/(dashboard)/trade-os/page.tsx`, `front/web/src/app/(dashboard)/trade-os/__tests__/counterparties.test.tsx`, `shared/i18n/locales/{fr,en,tr,ar}.json`.

**Pourquoi c'est un scénario de test** : deux opérations existaient côté API sans aucun point d'entrée à l'écran. `POST /v1/trade/counterparties/{id}/verify` est derrière `trade.role:admin` et exige un motif — le bouton était monté pour personne (`canVerify={false}` en dur). Et l'action de la liste s'appelait « Supprimer » alors que le serveur fait une suppression **douce** (`deleted_at`) : le mot promettait une destruction qui n'a pas lieu.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un manager `dept` ne voit **pas** le bouton « Vérifier » | il cliquerait et recevrait 403 — l'écran promettrait ce qu'il ne peut pas tenir |
| un manager `principal` voit le bouton « Vérifier » | l'admin de la verticale n'aurait aucun moyen de vérifier une fiche |
| un employé portant le grant `trade.admin` voit le bouton | la délégation BOS-013 serait inopérante à l'écran |
| cliquer « Vérifier » envoie `POST /trade/counterparties/{id}/verify` avec `status: verified` et le motif saisi | la décision ne serait pas tracée avec son auteur et sa date |
| annuler le prompt de motif n'envoie **aucune** requête | une vérification sans motif serait enregistrée, ou une décision vide |
| refuser la confirmation d'archivage n'envoie **aucun** `DELETE` | une contrepartie quitterait le répertoire sur un clic de trop |
| confirmer l'archivage envoie `DELETE /trade/counterparties/{id}` | la fiche resterait dans le répertoire malgré la confirmation |
| après archivage, la fiche quitte la liste et les autres sont intactes | l'écran mentirait sur l'état du répertoire, ou retirerait la mauvaise ligne |
| le message d'archivage parle d'archivage, pas de suppression définitive | l'utilisateur croirait avoir détruit l'historique des dossiers |
| un archivage en échec affiche l'erreur et **garde** la fiche | l'écran afficherait une disparition qui n'a pas eu lieu |

**Non couvert** — le rendu navigateur réel des deux boutons : la mesure est le run CI.

## 2026-11-22 — Plateforme : bannissement de compte exposé en API (issue #9815)

Surface : `api/routes/api.php` (groupe `platform` : `POST|DELETE|GET /v1/platform/accounts/{type}/{id}/ban`), `api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformAccountBanController.php` (nouveau), `api/app/Modules/Platform/Interfaces/Api/V1/Requests/BanAccountRequest.php` (nouveau), `api/app/Core/Auth/Infrastructure/Services/TokenRevocationService.php` (constantes), `api/openapi.yaml`, `api/tests/Feature/Security/PlatformAccountBanApiTest.php` (nouveau), `dev-hub/tools/check-platform-mfa-coverage.py`.

**Pourquoi c'est un scénario de test** : le bannissement existait depuis #9808 mais **uniquement** via `php artisan auth:ban-account`. Le docblock de cette commande annonçait déjà un `PlatformAccountBanController` qui n'existait pas — la documentation décrivait une surface absente. Un opérateur plateforme ne pouvait donc couper un accès compromis qu'en ouvrant un shell sur le serveur, ce qui exclut toute réponse à incident depuis la console.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `POST …/ban` avec `hours: 24` puis `GET …/ban` → `banned: true`, `until` renseigné | un bannissement temporaire non daté est indistinguable d'un permanent |
| `POST …/ban` sans `hours` → permanent (`until: null`) | la durée par défaut doit être explicite, pas un défaut implicite de 24 h |
| le jeton du compte banni est refusé à la requête **suivante** | le bannissement doit couper l'accès, pas seulement s'afficher |
| `DELETE …/ban` → l'accès revient à la requête suivante | un bannissement irréversible obligerait à recréer le compte |
| `DELETE …/ban` sur un compte non banni → **200** (idempotent) | un 404 forcerait l'appelant à interroger l'état avant un geste déjà sans effet |
| `GET …/ban` ne sérialise **ni nom ni e-mail** | l'endpoint de sécurité ne doit pas devenir un annuaire de comptes |
| `type` inconnu (`typo`) → **422 sans clé fantôme** | une clé `auth:banned:typo:42` ne serait jamais relue par `AccountStatusGuard` : bannissement silencieusement sans effet |
| un rôle sans `accounts.ban` (`finance`) → 403 | bannir est un geste de sécurité distinct de `users.manage` |
| `support` et `ops` peuvent bannir | la réponse à incident ne doit pas exiger le rôle `super_admin` |

**Couverture exécutée** — `php -l` sur les 5 fichiers PHP (0 erreur) ; `check-openapi-route-coverage.py` → exit 0 (les 3 routes documentées) ; `yaml.safe_load(api/openapi.yaml)` OK ; `check-platform-mfa-coverage.py --self-test` → 6/6 ; `check-form-request-guard.py` → exit 0 (dette figée 434) ; `check-routes-tenant-platform.sh` → 2 544 routes, aucune fuite R1/R2/R3 ; `check-unrouted-controllers.sh` → 0 orphelin ; `check-phpunit-file-paths.py` → 2 659 entrées, 0 orpheline ; shards régénérés (le test est listé) ; `check-i18n-catalog-parity.sh` → OK (4 langues).

**Non couvert** — exécution locale de PHPUnit (pas de `vendor/` ni de PostgreSQL dans l'espace de travail) : `PlatformAccountBanApiTest` (9 cas) est la mesure du run CI.

## 2026-11-22 — Facturation des abonnements : deux tables `invoices` divergentes (issue #9806)

Surface : `api/database/migrations/public/2026_11_22_000100_9806_align_public_invoices_with_billing_schema.php`, `api/tests/Feature/Billing/PublicInvoicesSchemaParityTest.php`. Aucun changement de route, de contrat d'API ni de comportement produit hors correction.

**Pourquoi c'est un scénario de test** : `billing:generate-invoices` échouait hors CI (`column "subscription_id" does not exist`) et ne produisait donc **aucune** facture d'abonnement. La cause n'est pas le job mais la **divergence de deux tables homonymes** : le modèle `Invoice` n'épingle aucun schéma et résout par le `search_path`, qui vaut `shared_tenants` en CI (table riche, 17 colonnes) et `public,shared_tenants` en dev/production (table pauvre, 13 colonnes trouvée en premier, ce qui fait **sauter** la migration tenant). La garde `if (! schemaTableExists('invoices'))` testait l'**existence**, pas la **conformité**.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `public.invoices` porte toutes les colonnes écrites par le modèle | la facturation reste muette en production tout en étant verte en CI |
| le modèle résout une table conforme sous le `search_path` de **production** | la parité de colonnes seule ne prouve pas que le chemin réel fonctionne |
| `billing:generate-invoices` produit une facture (numéro, `subscription_id`, `total`) | le correctif pourrait aligner les colonnes sans débloquer la commande |
| `total` backfillé depuis `amount` pour les lignes héritées | les factures historiques resteraient à `total = null` |
| la migration est additive et idempotente | rejouer la migration ne doit ni perdre ni dupliquer de données |

**Couverture exécutée** — `php -l` sur la migration ; `PublicInvoicesSchemaParityTest` → **3 passed (13 assertions)** ; **contrôle négatif : correctif retiré → 3/3 échecs**, dont la reproduction exacte du bug (`0 invoice`) ; non-régression `GenerateMonthlyInvoicesTest` → **14/14**. Vérification en HTTP réel sur l'API locale (PHP 8.4.28, PostgreSQL 15 + PostGIS) : facture `LEO-2026-0001` / 79,00 EUR générée, `POST /api/v1/billing/checkout` → **200** avec appel sortant réel, webhook signé `invoice.paid` → statut `paid` et paiement 79,00 EUR `completed`, rejeu du webhook idempotent (`replayed: true`, un seul paiement).

**Non couvert** — la suite Backend complète et `phpstan analyse` sur tout le dépôt (OOM killer, 2 Go de RAM) : la mesure est le run CI. La convergence de `/health` vers `main` en production n'a pas pu être observée (service Render suspendu, projet Vercel désactivé).

## 2026-11-22 — École : encaissement en lot et exports CSV du guichet (PR #9792, #9791)

Surface : `api/app/Modules/EduManager/Application/Actions/RecordEduFeeBatchPaymentsAction.php` (nouveau), `.../Interfaces/Api/V1/Requests/StoreEduFeeBatchPaymentRequest.php` (nouveau), `.../Infrastructure/Exports/FeePaymentsCsvExporter.php` (nouveau), `.../FeeAccountingEntriesCsvExporter.php` (nouveau), `.../Controllers/EduFeeChargeController.php` (`batchPayment`), `.../EduFeePaymentController.php` (`export` + requête filtrée partagée), `.../EduAccountingEntryController.php` (`export` + requête filtrée partagée), `api/routes/modules/edu_manager.php` (`POST /fee-charges/batch-payments`, `GET /fee-payments/export.csv`, `GET /fee-accounting-entries/export.csv`), `api/tests/Feature/EduManager/EduFeeBatchAndExportTest.php` (nouveau, 9 tests), `front/web/src/app/(dashboard)/edu-manager/fee-charges/batch/page.tsx` (nouveau), `.../fee-charges/page.tsx` (export + lien lot), `.../fee-accounting-entries/page.tsx` (export), `.../__tests__/edu-fee-batch-export.test.tsx` (nouveau, 5 tests), `shared/i18n/locales/{fr,en,ar,tr}.json` + catalogues générés.

**Pourquoi c'est un scénario de test** : le guichet encaissait une charge à la fois et ne sortait rien du produit. À la rentrée, une classe entière règle le même jour — le caissier rouvrait la modale trente fois, et rien ne garantissait que le moyen de paiement ou la référence de bordereau fussent identiques d'une ligne à l'autre. Côté comptabilité, l'écran de rapprochement affichait un contrôle d'équilibre mais aucun fichier ne sortait : l'expert-comptable ne pouvait pas récupérer les lignes, et le contrôle n'était vérifiable qu'à l'œil, page par page.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un lot de 3 lignes valides enregistre 3 encaissements et rend `summary.recorded`/`total_amount` | le guichet ne saurait pas ce qui a été encaissé |
| les statuts suivent le cumul (soldé / partiel) et `remaining_amount` est juste par ligne | le solde affiché divergerait dès le premier règlement partiel |
| une seule ligne en surdébit annule le lot ENTIER et rend 422 avec `errors[0].index` | un lot à moitié appliqué laisserait des écritures comptables orphelines et un état de caisse faux |
| les refus métier (terminale, introuvable, doublon, devise) sont tous détectés AVANT écriture et indexés | le caissier chercherait laquelle, parmi trente, a échoué |
| une charge d'un autre tenant rend `EDU_FEE_CHARGE_NOT_FOUND` et n'écrit rien | fuite inter-tenants par le lot |
| rejouer le même `external_id` de lot ne double aucun encaissement | un rejeu de bordereau doublerait la caisse |
| employé lambda 403, non authentifié 401 sur le lot | montants et PII d'élèves exposés hors périmètre |
| l'export du journal porte BOM UTF-8, en-tête, lignes et ligne `TOTAL` | Excel lirait « Élève » en mojibake, et l'état de caisse serait sans total |
| l'export du journal d'un tenant ne contient jamais les lignes d'un autre | une fuite par export serait invisible à l'écran |
| l'export du rapprochement porte `TOTAL` ET `EQUILIBRE` (écart débit − crédit) | le contrôle d'équilibre ne survivrait pas à l'export |
| les deux exports sont réservés à la direction | un employé lambda exporterait la comptabilité |
| le sélecteur de moyen de paiement affiche « Espèces », pas `cash` | un caissier lirait un code technique |
| la page de lot ne propose que les charges encore encaissables | le serveur refuserait les charges soldées, ligne par ligne |

**Défaut révélé par le contrôle visuel** — le sélecteur de moyen de paiement affichait `cash`, `transfer`, `mobile_money` : des codes techniques en minuscules. Le défaut existait aussi sur la page de facturation livrée au tour précédent. Corrigé par une table de correspondance unique (`methodLabel`) partagée par les deux pages, avec libellés fr/en/ar/tr.

**Couverture exécutée** — `php8.4 artisan test --filter=EduFeeBatchAndExportTest` → **9 passed (75 assertions)** ; `--filter=EduFeeTest` → **10 passed (114 assertions)** de non-régression ; `phpstan analyse -c phpstan-strict.neon app/Modules/EduManager` → **0 erreur** ; `pint --test` → 0 style issue ; `check-module-isolation.sh` → aucun nouvel import croisé ; `check-i18n-catalog-parity.sh` → parité OK (4 langues) ; `_local_governance_check.py` → PASS ; `tsc --noEmit` → 0 erreur ; `eslint --max-warnings 0` → 0 erreur ; `jest` → **20 passed** (dont 5 nouveaux).

**Contrôle visuel navigateur** — Chromium réel, serveur Next.js local, API mockée : `/edu-manager/fee-charges/batch` (charges encaissables, solde restant, total du lot, « Espèces »), `/edu-manager/fee-charges` (bouton « Exporter en CSV » + « Encaisser en lot ») et `/edu-manager/fee-accounting-entries` (bouton d'export). 3/3 pages vertes, aucune erreur console.

**Non couvert** — la suite Feature complète n'a pas été relancée (blocage de migration PostGIS dans le sandbox, cf. entrée précédente) : la mesure reste le run CI. Les états d'erreur des exports ne sont pas vus à l'écran (couverts par Jest).

## 2026-11-22 — École : facturation et encaissement (PR #9792, #9790)

Surface : `api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduFeeChargeController.php` (index + show ajoutés), `.../EduFeePaymentController.php` (nouveau), `api/routes/modules/edu_manager.php` (`GET /fee-charges`, `GET /fee-charges/{charge}`, `GET /fee-payments`), `api/tests/Feature/EduManager/EduFeeTest.php` (3 tests), `front/web/src/app/(dashboard)/edu-manager/fee-charges/page.tsx` (nouveau), `.../fees/page.tsx` (nouveau), `.../fee-accounting-entries/page.tsx` (nouveau), `.../edu-manager/page.tsx` (raccourcis), `.../__tests__/edu-tools-journey.test.tsx` (5 tests), `shared/i18n/locales/{fr,en,ar,tr}.json` + catalogues générés.

**Pourquoi c'est un scénario de test** : les endpoints de frais existaient (EDU-016, #5832) mais **seules les routes d'ÉCRITURE** étaient câblées — `POST /fee-charges`, `POST /fee-charges/{id}/payments`, `POST /fee-charges/{id}/waive`. Aucune lecture : l'écran de facturation ne pouvait ni lister les charges, ni connaître le solde restant d'une charge (le service ne l'expose nulle part), ni relire les encaissements du guichet. Un directeur pouvait donc facturer à l'aveugle, sans jamais vérifier ce qu'il restait à encaisser.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /fee-charges` expose `paid_amount` et `remaining_amount` justes après un encaissement partiel | le guichet afficherait un solde faux dès le premier règlement partiel |
| le solde est calculé en SQL (`withSum`), pas en PHP sur les paiements hydratés | une charge à 50 encaissements chargerait 50 lignes pour un seul chiffre |
| les filtres `status` / `student_id` / `fee_type_id` / `academic_year_id` bornent la liste | un filtre absent obligerait à tout charger côté client |
| `GET /fee-charges/{charge}` expose les encaissements de la charge | impossible de justifier un solde auprès d'un parent |
| une charge d'un autre tenant rend 404 (jamais 403) sur `show` | on révélerait l'existence d'une facture d'une autre école |
| `GET /fee-payments` liste et filtre les encaissements (charge, méthode, élève, période) | un caissier ne pourrait pas vérifier sa journée |
| employé lambda 403, non authentifié 401 sur les trois routes | montants et PII d'élèves exposés hors périmètre |
| `/edu-manager/fee-charges`, `/fees`, `/fee-accounting-entries` rendent leurs états vide/chargement/erreur | écrans inaccessibles ou muets |
| le montant d'encaissement proposé par défaut est le solde restant | risque de surdébit systématique (422) |
| le code métier `EDU_FEE_OVERPAYMENT` est traduit à l'écran | l'utilisateur verrait un code technique brut |
| le rapprochement comptable signale l'équilibre débit/crédit | une écriture déséquilibrée passerait inaperçue |

**Couverture exécutée** — `php8.4 artisan test --filter=EduFeeTest` → **10 passed (114 assertions)**, dont les 3 nouveaux scénarios de lecture ; `php8.4 vendor/bin/phpstan analyse -c phpstan-strict.neon app/Modules/EduManager` → **0 erreur** ; `pint --test` → 0 style issue ; `check-module-isolation.sh` → aucun nouvel import croisé ; `check-i18n-catalog-parity.sh` → parité OK (4 langues) ; `validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `tsc --noEmit` → 0 erreur ; `eslint --max-warnings 0` → 0 erreur ; `check-orphan-pages.mjs` → vert ; `jest --ci` → **15 passed** (dont 5 nouveaux).

**Non couvert** — la suite Feature complète n'a pas été exécutée (blocage de migration PostGIS dans le sandbox, cf. entrée précédente) : la mesure reste le run CI. Le contrôle visuel navigateur des trois nouvelles pages n'a pas été refait dans ce tour.

## 2026-11-22 — École : espace, collaborateurs, public, élèves (PR #9792, #9785 #9786 #9787 #9788 #9789)

Surface : `front/web/src/app/(dashboard)/edu-manager/fee-types/page.tsx` (nouveau), `.../guardians/page.tsx` (nouveau), `.../reports/page.tsx` (nouveau), `.../edu-manager/page.tsx` (raccourcis), `front/web/src/app/business/ecole/page.tsx` (nouveau), `front/web/src/modules/vitrine/components/pack/PackLandingPage.tsx` (nouveau), `front/web/src/modules/vitrine/data/pack-pages.ts`, `front/web/src/modules/vitrine/domain/pack-signup.ts`, `front/web/src/modules/vitrine/components/Navbar.tsx`, `api/app/Modules/EduManager/Application/Actions/SeedMinimalEduManagerAction.php`, `api/app/Modules/EduManager/Infrastructure/Services/EduDemoDataKit.php` (nouveau), `api/app/Modules/EduManager/Infrastructure/Services/EduOnboardingStepPredicate.php` (nouveau), `api/app/Shared/Onboarding/StepPredicateRegistry.php` (nouveau), `api/lang/{fr,en,ar,tr}/edu.php` (nouveau).

**Pourquoi c'est un scénario de test** : la promesse « une école crée son espace et dispose de tous ses outils » n'était tenue qu'à moitié — l'amorçage ne créait ni matière ni type de frais (une classe ne pouvait pas être affectée, aucune facture émise), trois étapes d'onboarding étaient purement déclaratives (le bouton « Suivant » les validait sans action réelle, faussant `go_live_ready`), et trois écrans existaient côté API sans page (tarifs, responsables légaux, rapports).

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| l'activation crée ≥ 6 matières et ≥ 4 types de frais, montants à 0, devise du tenant | sans matière, `edu_teacher_subjects` refuse l'affectation ; sans type de frais, `edu_fee_charges` refuse la facturation |
| rejouer l'amorçage ne crée aucun doublon (matières, frais, campus) | un second passage dupliquerait le référentiel |
| l'amorçage d'un tenant n'écrit rien chez un autre | fuite inter-tenants |
| le kit de démo installe 3 classes, 6 élèves `DEMO-*`, 3 responsables, inscriptions et rattachements | l'espace reste vide : le directeur ne peut juger ni les classes ni le portail |
| le kit est idempotent et strictement tenant-scoped | doublons au rejeu, fuite inter-tenants |
| les élèves de démo portent tous un numéro `DEMO-` | aucune PII réelle ne doit entrer dans un espace de démonstration |
| `edu_setup_campus` / `edu_setup_classes` / `edu_first_students` renvoient `false` sans donnée réelle, `true` avec | le bouton « Suivant » validait une étape sans action → `go_live_ready` faux |
| une étape d'une autre verticale n'est pas capturée par le prédicat école | le registre partagé doit rester fail-closed |
| `/edu-manager/fee-types`, `/guardians`, `/reports` et `/business/ecole` rendent leurs états vide/chargement/erreur | écrans inaccessibles ou muets |
| le contact d'un responsable n'est jamais renvoyé en clair | donnée personnelle exposée |

**Couverture exécutée** — `php -l` sur les fichiers PHP touchés (0 erreur) ; `pint --test` → 0 style issue ; `phpstan analyse -c phpstan-strict.neon app/Modules/EduManager` → **0 erreur** ; `check-module-isolation.sh` → aucun nouvel import croisé ; `check-i18n-catalog-parity.sh` → parité OK (4 langues) ; `validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `check-hardcoded-accented-messages.sh` → aucune nouvelle chaîne accentuée ; `check-tests-no-frozen-dates.sh` → aucune date figée ; `tsc --noEmit` → 0 erreur ; `eslint --max-warnings 0` → 0 erreur ; `jest --ci` → suites vertes.

**Contrôle visuel navigateur** — les 4 pages ont été ouvertes dans Chromium (serveur Next.js local, API mockée) et leurs captures lues : `/edu-manager/fee-types` (tableau des 4 types de frais, colonnes Code/Libellé/Montant/Fréquence/Actions), `/edu-manager/guardians` (3 responsables, colonnes Nom/Lien de parenté/Contact/Actions, contact masqué), `/edu-manager/reports` (blocs Présence et Inscriptions remplis) et `/business/ecole` (vitrine pack école). Aucun défaut de rendu. Ce contrôle a révélé un défaut réel corrigé depuis : l'en-tête « Statut » s'affichait au-dessus d'une colonne vide sur les référentiels sans statut (`CrudPage`).

## 2026-11-22 — Trade OS : édition d'une contrepartie depuis l'écran vendeur (PR #9798, #9780)

Surface : `front/web/src/app/(dashboard)/trade-os/components/CounterpartyForm.tsx`, `CounterpartyList.tsx`, `front/web/src/app/(dashboard)/trade-os/page.tsx`, `front/web/src/app/(dashboard)/trade-os/__tests__/counterparties.test.tsx`.

**Pourquoi c'est un scénario de test** : l'UI vendeur des contreparties ne savait que créer. Corriger une faute de frappe, un email ou un rôle imposait de supprimer la fiche et de la recréer — or la fiche recréée est une AUTRE fiche, avec un autre identifiant : les dossiers, RFQ et offres passés restaient rattachés à l'ancienne. `PUT /v1/trade/counterparties/{counterparty}` existait depuis #9780 et n'était appelé par aucun écran.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| ouvrir « Modifier » pré-remplit nom, pays, ville, email et les rôles cochés | un formulaire vide en édition écraserait la fiche par des valeurs par défaut |
| le bouton d'envoi dit « Modifier » en édition, « Enregistrer » en création | l'utilisateur ne sait pas si son clic crée une fiche ou en corrige une |
| l'envoi en édition est un `PUT /trade/counterparties/{id}`, jamais un `POST` | un `POST` créerait un doublon au lieu de corriger la fiche |
| le corps du `PUT` ne contient ni `verification_status` ni `company_id` | on s'auto-déclarerait vérifié, ou on choisirait son tenant d'écriture |
| le corps du `PUT` ne contient ni `verified_at` ni `verified_by_employee_id` | la trace de vérification (qui, quand) serait réécrite par le client |
| les rôles pré-remplis repartent sans doublon | le tableau jsonb n'a pas de contrainte d'unicité |
| après un `PUT` réussi, la liste affiche la nouvelle valeur et plus l'ancienne | l'écran mentirait sur l'état réel de la fiche |
| après un `PUT` réussi, les autres fiches sont intactes | une mise à jour en place mal ciblée écraserait la mauvaise ligne |
| un `PUT` en échec affiche l'erreur et **conserve la saisie** | une erreur réseau ferait perdre ce que l'utilisateur vient de taper |
| un `PUT` en échec ne modifie pas la liste | l'écran afficherait une modification qui n'a pas été enregistrée |
| « Nouvelle contrepartie » après une édition repasse en création | le formulaire enverrait un `PUT` sur la fiche précédemment éditée |
| décocher un rôle que la fiche possède déjà affiche « Rôles retirés à l'enregistrement : … » | l'utilisateur retirerait un rôle sans voir ce qu'il perd |
| refuser la confirmation de retrait n'envoie **aucune** requête | un rôle serait retiré en silence, sur un simple clic de trop |
| confirmer le retrait envoie le `PUT` **sans** le rôle retiré | le rôle retiré repartirait, ou un rôle non voulu serait ajouté |
| décocher **tous** les rôles affiche l'erreur de validation locale | une fiche sans rôle ne peut être ni invitée à une RFQ, ni destinataire d'une offre, ni sollicitée pour un transport |
| décocher **tous** les rôles n'envoie **ni `PUT` ni `POST`** | la fiche serait enregistrée dans un état inutilisable, ou une nouvelle fiche serait créée |
| décocher **tous** les rôles ne déclenche **pas** la confirmation de retrait | demander « confirmer le retrait ? » pour un retrait déjà refusé est une question sans objet |

## 2026-11-22 — Trade : contreparties, recherche transverse, kit de promotion (PR #9791, #9780 #9781 #9783)

Surface : `api/routes/modules/trade.php` (`GET|POST /v1/trade/counterparties`, `GET|PUT|DELETE /v1/trade/counterparties/{counterparty}`, `POST /v1/trade/counterparties/{counterparty}/verify`, `GET /v1/trade/search`, `GET /v1/trade/promotion-kit`), `api/app/Modules/Trade/Interfaces/Api/V1/Controllers/TradeCounterpartyController.php` (nouveau), `TradeSearchController.php` (nouveau), `TradePromotionKitController.php` (nouveau), `Requests/StoreTradeCounterpartyRequest.php` / `UpdateTradeCounterpartyRequest.php` / `VerifyTradeCounterpartyRequest.php` (nouveaux), `Resources/TradeCounterpartyResource.php` (nouveau), `api/app/Modules/Trade/Infrastructure/Services/TradeSearchService.php` (nouveau), `TradePromotionKitBuilder.php` (nouveau), `api/lang/{fr,en,tr,ar}/trade.php`, `api/openapi.yaml`.

**Pourquoi c'est un scénario de test** : `trade_counterparties`, son modèle, sa factory et ses enums existaient depuis TRADE-003/#8478, mais **aucune route ne les exposait** — `grep -rn "Counterpart" api/routes/` ne rendait rien. Un tenant activé sur `trade` pouvait émettre des RFQ et des offres **sans jamais pouvoir créer un fournisseur ni un client**, et `trade_deal.trade_counterparty_id` comme `trade_rfq_invitations.trade_counterparty_id` ne pouvaient jamais être renseignés : le cycle commercial s'arrêtait à la première étape. Deux manques s'y ajoutaient — aucun moyen de retrouver une entité en une recherche, et aucun calculateur import-export dans la Toolbox.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `POST /v1/trade/counterparties` avec `roles: []` répond 422 | une contrepartie sans rôle ne peut être ni invitée à une RFQ, ni destinataire d'une offre, ni sollicitée pour un transport |
| `roles: ["pirate"]` répond 422 (`roles.0`) | un rôle hors registre serait ignoré silencieusement |
| `roles: ["supplier","supplier","buyer"]` rend `["supplier","buyer"]` | le tableau jsonb n'a pas de contrainte d'unicité |
| une contrepartie créée a `verification_status: "none"` et `verified_at: null` | on ne doit pas pouvoir s'auto-déclarer vérifié en créant sa fiche |
| `POST …/verify` avec `status: "verified"` sans `note` répond 422 | une affirmation sans motif n'est pas une vérification, c'est une case cochée |
| `POST …/verify` trace `verified_by_employee_id` et `verified_at` | `verified` doit dire QUI a vérifié et QUAND — jamais « vérifié automatiquement » |
| `POST …/verify` avec `status: "pending"` efface la décision précédente | un retour à l'instruction ne doit pas laisser une trace de décision |
| `POST …/verify` par un rôle `comptable` répond 403 | la vérification est un acte réservé à l'admin de la verticale |
| la contrepartie d'un AUTRE tenant répond **404**, jamais 403 (GET/PUT/DELETE) | l'API ne doit pas révéler l'existence d'une ressource d'un autre tenant |
| `DELETE` pose `deleted_at` et la ligne survit | les dossiers, RFQ et offres passés référencent la contrepartie |
| `q=100%` ne ramène pas tout le répertoire | un `%` saisi était un joker `LIKE` non échappé |
| `role=supplier` ramène une contrepartie `["manufacturer","supplier"]` | `roles` est un tableau : le filtre doit être une appartenance, pas une égalité |
| `GET /v1/trade/search?q=a` répond 422 | une recherche d'un caractère ramènerait presque tout le répertoire — c'est un export déguisé |
| `GET /v1/trade/search?q=acier` rend les 3 groupes peuplés | la recherche ne doit pas oublier silencieusement un référentiel |
| la recherche ne rend jamais une contrepartie d'un autre tenant | le scope `BelongsToCompany` est la seule barrière — un `where` oublié serait invisible en production |
| `limit=9999` est ramené au plafond de 50 | un écran de recherche n'est pas un export |
| `GET /v1/trade/promotion-kit` ne publie rien | la publication reste l'acte séparé `PUT /v1/trade/profile/publication` |
| le kit rend `publication.url: null` quand `is_public` est faux | un lien qui ne mène nulle part |
| l'accroche du brouillon vient de `public_name`, jamais de la raison sociale | `legal_name` est documenté comme non publiable |
| un profil vide ne produit ni accroche ni points forts inventés | le kit ne doit pas combler un champ vide par une phrase générique |

**Défauts révélés par l'écriture des tests**

- Les tests d'isolation cross-tenant étaient **faux** : le hook `creating` de `BelongsToCompany` réécrit `company_id` vers le tenant courant (#7646), donc les « données étrangères » étaient créées dans le bon tenant et le test ne prouvait rien. Ils basculent désormais le contexte tenant (`forgetInstance('current_company')`) avant de créer la donnée étrangère.
- Le taux de marque à prix de vente nul affichait « 0 % » alors qu'il est **indéfini** : il vaut `null`, affiché « — ».

**Couverture exécutée** — `phpunit` sur PostgreSQL 15 réel : **31 tests, 132 assertions, verts** (12 Unit `TradePromotionKitBuilderTest` + 11 `TradeCounterpartyApiTest` + 8 `TradeSearchApiTest`) ; `phpstan` level 8 sur les 9 fichiers nouveaux → **0 erreur** ; `yaml.safe_load(api/openapi.yaml)` OK ; `check-openapi-route-coverage.py --strict-staleness` → **0 nouvelle route non couverte** ; gardes `search_path` (dette 0), `form-request` (434 figées), `strict_types` (9/9), `accented-messages` (0 nouvelle), `module-route-middleware` → exit 0.

**Non couvert** — `pint` (exige PHP ≥ 8.3, indisponible sur Debian 12 dans le sandbox) ; le rendu navigateur réel des 5 formulaires Toolbox.

## 2026-11-22 — Vendeur B2B : pipeline CRM en écriture et 13 routes Trade sans contrat (PR #9784, issues #9777, #9778, #9779, #9790)

Surface : `api/routes/modules/crm.php` (`PATCH /v1/crm/opportunities/{opportunity}/stage`, `whereNumber`), `api/routes/modules/trade.php` (contreparties, commandes, documents — 13 opérations), `api/app/Modules/CRM/Interfaces/Api/V1/Controllers/CrmOpportunityController.php`, `api/app/Modules/Trade/Interfaces/Api/V1/Controllers/{TradeCounterpartyController,TradeOrderController,TradeDocumentController}.php`, `api/openapi.yaml`, `front/web/src/app/(dashboard)/trade-os/page.tsx` (onglets Commandes, Contreparties).

**Pourquoi c'est un scénario de test** : `GET /crm/opportunities` alimentait un kanban par `stage`, mais hors `ConvertLeadAction` **aucune route n'écrivait** dans `crm_opportunities` — le pipeline était en lecture seule, une affaire convertie restait figée et rien ne pouvait être marqué gagné ou perdu. Côté Trade, trois outils vendeur (contreparties, commandes, documents) avaient table + modèle + factory et **aucune route** : sans contreparties créables, `POST /trade/rfqs/{rfq}/send` (qui exige `counterparty_ids`) était inutilisable par un tenant réel.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `PATCH /crm/opportunities/{id}/stage` avec une étape hors whitelist → 422 | `CrmOpportunityStage` n'était validée sur aucun chemin d'écriture : la colonne n'était qu'un `string(80)` |
| `status` **dérivé** de `stage` (`won`/`lost` → `closed`) | deux vérités dans la même ligne : un `status` fourni par le client pourrait contredire l'étape |
| `won`/`lost` **terminaux** (rejouer → 422) | rouvrir réécrirait l'historique commercial : un CA déjà compté redeviendrait « en cours » |
| retour en arrière permis dans le parcours **ouvert** | un client qui revient sur son budget forcerait le commercial à mentir sur l'étape |
| `lost_reason` exigé et conservé avec l'étape précédente | une affaire perdue sans motif ne dit rien, et l'étape d'origine serait perdue |
| contrepartie d'un AUTRE tenant → **404**, jamais 403 | l'API ne doit pas révéler l'existence d'une ressource d'un autre tenant |
| `POST /trade/rfqs/{rfq}/send` avec `counterparty_ids` d'un tenant réel → 200 | la diffusion d'une demande de prix, cœur du sourcing B2B, restait impossible |
| `TradeProductApiTest` déclaré dans une testsuite de `phpunit.xml` | un test jamais exécuté donne l'illusion d'une garantie (garde anti-test-orphelin) |

**Couverture exécutée** — `php -l` sur les fichiers touchés ; Pint `--test` (0 écart) ; `check-openapi-route-coverage.py` (0 nouvelle route non couverte) ; `tsc --noEmit` 0 erreur ; le workflow `Trade B2B CI` mesure la suite (177 passes, 0 échec, 845 assertions au dernier run).

**Non couvert** — exécution locale de PHPUnit (pas de PostgreSQL dans l'espace de travail) et le rendu navigateur des deux nouveaux onglets (vérifié par TypeScript, pas visuellement).

## 2026-11-22 — Quota par plan : une fenêtre réelle de 60 s rendait le test instable (issue #9793)

Surface : `api/tests/Feature/Security/ApiVersionAndPlanRateLimitTest.php` uniquement. Aucun changement de produit, de route ni de contrat d'API.

**Pourquoi c'est un scénario de test** : le test vérifiait le bon contrat (« la 3e requête est refusée ») mais mesurait aussi la vitesse du runner. `RateLimiter::tooManyAttempts()` ne compare pas seulement le compteur : si la clé `:timer` posée par `hit()` (TTL = `Limit::perMinute()` = 60 s) a expiré, il **remet les tentatives à zéro**. Trois requêtes HTTP réelles qui s'étalent sur plus de 60 s — runner saturé, workers paratest sur le même PostgreSQL — repartent donc de zéro et la 3e répond 200 : la classe échouait dans 2 des 3 mesures d'un même commit (`56114ff5a`, `79ec3813a`).

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| horloge gelée avant les trois requêtes, 3e = 429 | la fenêtre de 60 s expire et le test rouge ne dit rien du produit |
| `RateLimiter::limiter('api-plan')` rend `maxAttempts = 2` | un repli Free (60/min) ou « employé non reconnu » (100/min par IP) produisait le même 200 muet |
| la clé vaut `plan:pilot:company:<id>` | une clé sans plan ne prouve plus que le quota suit le plan de la société |
| 1re et 2e requêtes = 200 | une garde trop stricte casserait les appels légitimes |

**Couverture exécutée** — `php -l` sur le fichier de test ; la mesure est le run CI (pas de `vendor/` ni de PostgreSQL dans l'espace de travail, `api/vendor` symlinké).

**Non couvert** — exécution locale de PHPUnit ; contrôle négatif (retrait de `freezeTime()`, ou `pilot_per_minute` modifié sans toucher au test) à faire sur un poste outillé.

## 2026-11-22 — Login super-admin : le canal `structured` est partagé, la mesure du test ne l'était pas (issue #9794)

Surface : `api/tests/Feature/PlatformWebAuthValidationContractTest.php` uniquement. Aucun changement de produit, de route ni de contrat d'API.

**Pourquoi c'est un scénario de test** : le contrat vérifié (#9698 — une `ValidationException` doit remonter, pas être absorbée par le `catch (\Throwable)` du contrôleur) était bon ; la **mesure** ne l'était pas. Le test comparait `filesize()` du fichier `structured-<date>.log` avant et après l'appel. Or `structured` est un canal `daily` (`api/config/logging.php`) : un seul fichier par jour, écrit par tous les processus de la suite (`tenant.context.missing`, `TenantEventDispatcher`, `CrmConsentGate`…). Un worker paratest qui écrit entre les deux lectures fait croître le fichier et le test accuse le contrôleur — exactement le piège « mesure d'un état global pour prouver un comportement local ».

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| le canal est isolé dans `structured-test-<uuid>.log` (`single`) | la taille du fichier quotidien partagé bouge sans rapport avec l'endpoint |
| `LogManager::forgetChannel('structured')` après la surcharge | le canal déjà résolu garde l'ancien chemin et le test mesure le mauvais fichier |
| le fichier isolé ne contient pas `platform.login.unexpected_error.web` | une saisie invalide absorbe de nouveau la `ValidationException` (#9698) |
| e-mail vide → `errors` sur `email` et `password`, sans `INTERNAL_ERROR` | le message de champ est remplacé par une erreur interne |

**Couverture exécutée** — `php -l` sur le fichier de test ; la mesure est le run CI (pas de `vendor/` ni de PostgreSQL dans l'espace de travail, `api/vendor` symlinké).

**Non couvert** — exécution locale de PHPUnit ; contrôle négatif (réintroduire un `catch (\Throwable)` avant le rethrow ciblé) à faire sur un poste outillé.


## 2026-11-22 — Trade : catalogue produits B2B (API interne + catalogue public + UI vendeur) (PR #9769, #9767, #9768)

Surface : `api/routes/modules/trade.php` (`GET|POST /v1/trade/products`, `GET|PUT /v1/trade/products/{product}`, `POST /v1/trade/products/{product}/archive`), `api/routes/modules/trade_public.php` (`GET /v1/public/trade/companies/{slug}/products`), `api/app/Modules/Trade/Interfaces/Api/V1/Controllers/TradeProductController.php`, `TradePublicProfileController::products()`, `Requests/StoreTradeProductRequest.php`, `Requests/UpdateTradeProductRequest.php`, `Resources/TradeProductResource.php`, `Resources/PublicTradeProductResource.php`, `front/web/src/app/(dashboard)/trade-os/page.tsx` (onglet Catalogue), `front/web/src/app/entreprises/[slug]/page.tsx` (section Produits), `front/web/src/lib/trade-public-api.ts`.

**Pourquoi c'est un scénario de test** : `TradeProduct`, sa table (`2026_10_14_000102_8477`) et sa factory existaient depuis TRADE-002/#8477, mais **aucune route ne les exposait** — un modèle orphelin. Un vendeur activé sur la verticale `trade` pouvait émettre des offres et répondre à des RFQ sans jamais pouvoir créer un produit, et les lignes de RFQ/offres acceptent un `trade_product_id` qui ne pouvait jamais être renseigné. Côté public, la fiche n'affichait que des **catégories** : un acheteur professionnel ne voyait jamais ce que le vendeur vend.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `POST /v1/trade/products` sans `hs_code` répond 201 avec `hs_code: null` | le système ne doit **jamais deviner** un classement douanier : une valeur inventée ferait croire à une conformité qui n'existe pas |
| `hs_code: "090"` (3 chiffres) répond 422 | un code à 3 chiffres est un **chapitre**, pas un classement ; sans la règle 6–10, un code invalide entrait en base |
| `PUT /v1/trade/products/{id}` avec `status: "archived"` laisse le produit `active` | archiver est un **acte distinct** ; un `PUT` ne doit pas pouvoir archiver par inadvertance |
| `POST /v1/trade/products/{id}/archive` deux fois répond 200 les deux fois | l'archivage est idempotent : l'écran peut réessayer sans risque |
| le produit d'un AUTRE tenant répond **404**, jamais 403 | l'API ne doit pas révéler l'existence d'une ressource d'un autre tenant |
| `GET /v1/public/trade/companies/{slug}/products` ne sérialise jamais `hs_code` ni `status` | `hs_code` est une donnée de conformité interne, pas un argument de vente |
| un produit `archived` est absent du catalogue public | un produit retiré du catalogue ne doit pas rester visible |
| un profil non publié répond **404 uniforme** | impossible de distinguer « slug inexistant » de « dépublié » (anti-énumération) |
| le catalogue public lit le schéma du tenant **propriétaire du slug** | `trade_products` est une table TENANT : sans bascule de `search_path`, la lecture renvoyait 0 ligne (ou les produits d'un autre tenant) |
| `q=100%` ne ramène pas tout le catalogue | un `%` saisi était un joker `LIKE` non échappé |
| la fiche `/entreprises/{slug}` n'affiche **aucun** bouton de commande | `TradeDiscoverableProvider::supportedActions()` ne déclare que `contact` |

**Couverture exécutée** — `php -l` sur les 9 fichiers PHP (0 erreur) ; `check-openapi-route-coverage.py --strict-staleness` → **0 nouvelle route non couverte** ; `yaml.safe_load(api/openapi.yaml)` OK ; `tsc --noEmit` sur la fiche, le dashboard et le client API → 0 erreur ; `jest src/app/entreprises` → **10 passed** ; `validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `check-i18n-catalog-parity.sh` → parité OK ; gardes `search_path` (dette 0), `form-request` (434 figées), `without-global-scope` (253) → exit 0.

**Non couvert** — `php artisan test` (pas de `vendor/` ni de PostgreSQL dans le sandbox) : `TradeProductApiTest` (8 cas) est écrit et sera la mesure du run CI. Le rendu navigateur réel de la fiche n'a pas été ouvert.

## 2026-11-22 — Outils vendeur : délégation comptable, pipeline CRM, partage de document (PR #9766, #9763 #9764 #9765)

Surface : `api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/Concerns/ResolvesAccountingActor.php` (nouveau trait), `AccountingDocumentController.php`, `AccountingPaymentController.php`, `AccountingAuditController.php`, `ShareAccessController.php`, `Requests/ShareDocumentRequest.php` (nouveau), `api/routes/modules/accounting.php` (route `POST /accounting/documents/{document}/share`), `api/app/Modules/CRM/Application/Services/CrmDashboardReadModel.php`, `api/database/seeders/CrmPipelineStagesSeeder.php` (nouveau), `api/openapi.yaml`, `api/lang/{fr,ar,en,tr}/accounting.php`.

**Pourquoi c'est un scénario de test** : trois défauts qui ne se voient ni dans un diff de route ni dans un test de contrat — un contrôle d'autorisation dupliqué qui annule une délégation, une jointure sur une colonne jamais écrite, et une fonctionnalité implémentée à moitié dont le point d'entrée manquait.

1. **Délégation annulée.** `EnsureApiManagerMiddleware` (#7761) ouvre un module à un non-manager porteur d'un grant `employee_module_grants`, et le vérifie **avant** l'exigence manager. Quatre contrôleurs refaisaient `if (! $actor->isManager()) { abort(403); }` : le grant `crm` passait (200), le grant `accounting` était refusé (403). Le trait `ResolvesAccountingActor` applique la règle du middleware à un seul endroit.
2. **Pipeline toujours à zéro.** `crm_opportunities` porte `stage` (varchar, écrit par `ConvertLeadAction`, lu par le kanban) **et** `stage_id` (bigint, jamais renseigné). Le read model joignait en **INTERNE** sur `s.id = o.stage_id` : aucune ligne, dashboard à 0 alors que le kanban affichait les opportunités. `crm_pipeline_stages` était en plus vide (0 ligne, aucun seeder).
3. **Partage à moitié implémenté.** Modèle `AccountingDocumentShare`, `DocumentShareService::createShare()`, portail public et audit RGPD existaient ; **aucune route** ne créait le jeton (`POST …/share` → 404). Le vendeur ne pouvait jamais envoyer un devis à son client.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un non-manager avec le grant `accounting` crée un devis (201) | le `isManager()` en dur renvoyait 403 |
| le même crée une facture (201, numéro `FAC-…`) | idem |
| le même lit `GET /accounting/audit-logs` (200) | idem |
| un non-manager **sans** grant reçoit 403 | une correction trop large ouvrirait le module à tous |
| un grant `crm` n'ouvre **pas** `accounting` (403) | confusion entre grants de modules |
| `comptable` et `principal` conservent l'accès | régression sur les rôles historiques |
| une opportunité avec `stage` seul (stage_id NULL) est comptée | la jointure interne la faisait disparaître |
| `stage` seul et `stage_id` renseigné donnent le même total | les deux chemins divergeaient |
| `won`/`lost` dérivés de `stage` quand `stage_id` est NULL | les totaux gagné/perdu restaient à 0 |
| une étape d'un **autre** tenant ne qualifie jamais l'opportunité | jointure sans `company_id` = fuite cross-tenant |
| dashboard et kanban affichent le même montant | c'était précisément la divergence signalée |
| `POST …/share` renvoie 201 + jeton de 64 caractères + expiration | la route n'existait pas (404) |
| le lien public sert le document **sans authentification** | le portail existait mais aucun jeton ne pouvait être créé |
| `expires_in_days` borné 1..365 (0 et 366 → 422) | un partage immortel ou instantané |
| un document d'un autre tenant → 404 | isolation tenant fail-closed |
| un employé sans grant → 403 | le partage est une opération sensible |
| un partage expiré n'est plus servi (404) | un lien périmé resterait actif |
| `CrmPipelineStagesSeeder` rejoué ne duplique rien | 18 lignes (3 tenants × 6 étapes) avant comme après |

**Couverture exécutée** — `AccountingModuleGrantDelegationTest` **8 passed** (4 échouent sans le correctif) ; `CrmDashboardStageFallbackTest` **5 passed** (5/5 échouent sans) ; `AccountingDocumentShareTest` **6 passed** (5/6 échouent sans la route) ; `CrmDashboardTest` **7 passed** ; suite comptable élargie **44 passed** ; `LangCatalogParityTest` vert ; PHPStan Strict **No errors** sur les fichiers touchés ; `check-layer-purity` **0 violation nouvelle** ; `check-form-request-guard.py` exit 0 (dette **434**, inchangée) ; `check-openapi-route-coverage.py` **0 nouvelle route non couverte**.

**Non couvert** — `phpstan analyse` sur la totalité du dépôt (OOM killer dans le sandbox, 2 Go de RAM) et la suite Feature complète ; la mesure de référence est le run CI.

## 2026-11-21 — Fixture de promotion déterministe : une garde fige le contrat de la factory (issue #9744)

Surface : `api/database/factories/RestaurantPromotionFactory.php` (correctif livré en parallèle par #9761 — cette tranche en apporte la **garde**) et `api/tests/Feature/Restaurant/RestaurantPromotionTest.php`. Aucune route, aucune migration, aucun contrat d'API modifié.

**Ce que la garde empêche** : que le correctif se défasse. `RestaurantPromotionFactory` ne doit tirer aucune contrainte métier au hasard ; réintroduire un `optional()` sur `min_order_minor`, `max_uses`, `starts_at` ou `ends_at` rend `test_factory_imposes_no_business_constraint` rouge immédiatement, au lieu de laisser le flake revenir dans un test sans rapport avec la fixture.

**Pourquoi c'est un scénario de test** : l'instabilité était dans la **fixture**, pas dans le produit — et elle frappait un test qui n'avait jamais fixé le seuil qu'il subissait.

1. `RestaurantPromotionCrudTest::test_valid_promotion_applies_and_increments_usage` échouait sur `main` en **422 au lieu de 200** (run `44897018984`, `c02e29f96`) et passait sur un autre commit voisin (run `44915609227`, `94add907c`).
2. Cause : `RestaurantPromotionFactory` tirait `min_order_minor` avec `optional()->numberBetween(500, 20000)` ; la commande du test vaut 10 000 → `BillCalculator::resolvePromotion()` refuse en 422 « Order does not reach the promotion minimum. » dans ~24 % des exécutions.
3. #9714 avait corrigé le cas `RestaurantOrderBillTest` **dans le test**, laissant la factory tirer les quatre contraintes métier au hasard : la dette restait armée pour tout nouveau test.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| une promotion créée par la factory est applicable sans contrainte (seuil, plafond, fenêtre à `null`) | la moitié des fixtures héritent d'un seuil tiré entre 500 et 20 000 : tout test qui ne le fixe pas échoue en 422 de façon intermittente (~1 fois sur 4), et un rouge de fixture se lit comme une régression produit |
| elle est **active** par défaut | même famille pour `is_active` : la factory tirait `boolean(80)` avant #8660, ~1 échec sur 5, sans qu'aucun code n'ait changé |
| un test qui veut un seuil, un plafond ou une fenêtre le déclare explicitement | un test de refus (expirée, épuisée, sous le minimum) qui s'appuierait sur un tirage aléatoire ne testerait pas le cas qu'il annonce |

**Couverture exécutée** — `php -l` sur les fichiers touchés. **Non couvert** — exécution locale de PHPUnit (pas de PostgreSQL dans l'espace de travail, `api/vendor` symlinké) : la mesure est le run CI.

## 2026-11-21 — Dette backend : Audit, Platform, Support, Travel, doublons de listeners (PR #9750, #9741)

Surface : `api/routes/modules/hr_extended.php` (redéclarations `GET /audit-logs` et `/audit-logs/{id}` supprimées), `api/app/Core/Auth/Interfaces/Api/V1/Controllers/AuditLogController.php` + `Requests/AuditLogIndexRequest.php` + `Requests/AuditLogExportRequest.php`, `api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformCompanyFeatureController.php` + `Requests/UpdateCompanyFeaturesRequest.php`, `api/app/Modules/Platform/Infrastructure/Services/WebhookEventRegistry.php`, `api/app/Http/Middleware/Travel/TravelPartnerAuthMiddleware.php`, `api/app/Modules/Trade/Interfaces/Api/V1/Controllers/TradeCompanyProfileController.php`, `api/app/Modules/CRM/Infrastructure/Services/CrmConsentGuard.php`, `api/app/Providers/EventServiceProvider.php`, `api/bootstrap/app.php`.

**Pourquoi c'est un scénario de test** : quatre causes racines qui ne se voient pas dans un diff de test, plus une qui touchait la production en silence.

1. **Redéclaration de route.** `hr_extended.php` redéclarait `GET /audit-logs` et `/audit-logs/{id}`. Laravel indexe par `(méthodes, uri)` : la dernière déclaration gagne. L'implémentation Core — détail, `meta.retention_months`, filtre `?module=`, policy manager RH — était donc morte, et le détail répondait 404.
2. **Découverte d'événements doublée.** `Application::configure()` active la découverte par défaut (Laravel 11) alors que le dépôt enregistre tous ses listeners dans `$listen` : **12 listeners s'exécutaient deux fois** — deux reçus de paiement par facture payée, deux commissions, deux leads CRM pour une demande de contact publique.
3. **Scope tenant sur le chemin d'authentification.** `TravelPartnerAuthMiddleware` lisait la clé API via un modèle `BelongsToCompany` : le global scope exigeait un contexte tenant que la clé sert justement à résoudre. **401 sur tout appel transporteur.**
4. **Ordre du spread.** `TradeCompanyProfileController` plaçait `...$attributes` APRÈS les valeurs de repli : un `hq_country` absent écrasait `'DZ'` par `null` sur une colonne NOT NULL → 500.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /audit-logs/{id}` renvoie le détail et `meta.retention_months` | la route était écrasée par une redéclaration : 404 |
| `GET /audit-logs?module=payroll` filtre | le filtre n'existait que dans l'implémentation morte |
| un manager RH autorisé par l'ancien contrôleur garde l'accès | la policy Core le refusait |
| une facture payée n'envoie **qu'un** reçu | la découverte doublait le listener |
| une demande de contact publique crée **un** lead CRM | idem, deux leads par demande |
| un transporteur s'authentifie avec sa clé API | le scope tenant rendait la clé illisible : 401 |
| créer un profil Trade sans `hq_country` répond 201 avec `DZ` | le spread écrasait le repli : 500 |
| un `public_slug` déjà pris dans un AUTRE tenant répond 422 | la vérification était scopée au tenant, la contrainte est globale |
| un `contact_id` non numérique répond 422, pas 500 | Postgres levait `22P02` sur une colonne bigint |
| le rejeu d'un webhook porte `replayed: true` | `replayBody()` renvoyait le corps d'origine sans les clés de contexte |

**Couverture exécutée** — `tests/Feature/Audit` **29 passed (82 assertions)** ; `AuditLogExportTest` + `PlatformCompanyFeatureApiTest` **10 passed (46 assertions)** ; `tests/Feature/Travel` **772 passed** ; `TradeCompanyProfileTest` **11 passed** ; `PaymentWebhookControllerTest` + `QueuedListenersTest` **17 passed** ; `TenantIsolationTest`, `LeavePendingReservationTest`, `CrmChannelAdapterTest`, `MarketingOsPlatformTest` verts ; PHPStan Strict sur les fichiers touchés **0 erreur** ; `check-form-request-guard.py` exit 0 (baseline 437 → 434) ; `check-without-global-scope.sh` exit 0.

**Non couvert** — suite Feature complète (dépasse la mémoire du sandbox) ; la mesure de référence est le run CI. Restent en échec, hors périmètre de cette passe : `HealthEndpointTest` (APP_KEY retirée en cours de test), `HealthReadyCriticalDepsTest`, `AuthGoogleSignInTest`, `SSOOidcFlowTest` (RS384), `WebhookRetryAndDeactivationTest` (DNS), `ProvisionDemoTenantJobTest`, `ApiFrLiteralsCatalogedTest`, `CrmMigrationsTest`, `MigrationSchemaPlacementTest`.

## 2026-11-21 — MCP : verticales Travel/Restaurant, test stdio, outils d'action avec confirmation (PR #9754, #9751–#9753)

Surface : `dev-hub/tools/generate-mcp-openapi-tools.py`, `dev-hub/mcp-server/manifest/openapi-tools.json`, `dev-hub/mcp-server/src/` (`manifest.ts`, `tools/execute.ts`, tests), `api/routes/ai.php` (1 route), `api/app/AI/Interfaces/Api/V1/Controllers/AIActionProposalController.php`, `api/app/AI/Interfaces/Api/V1/Requests/ProposeAIActionRequest.php`, `api/app/Modules/Payroll/Domain/Support/PayrollReadToolCatalog.php`, `api/openapi.yaml`.

**Pourquoi c'est un scénario de test** : trois propriétés de sécurité du pont MCP ne sont visibles dans aucun test de contrat REST — elles portent sur ce que le serveur MCP *refuse* de faire.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `tools/call` sur un outil d'action appelle `/ai/actions/propose` et **jamais** l'endpoint métier | un agent déclencherait une approbation de congé sans confirmation humaine |
| une proposition refusée par le RBAC ne crée **aucun** pending | un pending fantôme serait confirmable plus tard, hors du contrôle de rôle |
| proposer un outil de lecture renvoie 422 | la proposition n'a de sens que pour write/send ; un 201 sur une lecture trompe l'appelant |
| proposer un outil sans handler de confirmation renvoie 422 | l'utilisateur confirmerait une action qui ne peut pas s'exécuter |
| un pending créé est invisible depuis un autre tenant | fuite inter-tenant à la confirmation |
| `tools/list` expose des schémas JSON valides pour **tous** les outils | `payroll_current_status` déclarait `"properties": []` : un client MCP strict rejetait l'intégralité de `tools/list` |
| le transport stdio répond à un vrai client SDK (handshake, tools/list, resources/read) | le transport des IDE n'était couvert par aucun test d'intégration |
| la génération OpenAPI est déterministe et la garde CI compare avec `--include-actions` | une dérive permanente rendrait la garde inutile |

**Couverture exécutée** — `tsc --noEmit` 0 erreur ; **55 tests vitest verts** (dont 10 d'intégration stdio sur le vrai binaire compilé et 5 sur les outils d'action) ; génération déterministe (md5 identique sur deux runs) ; garde `check-mcp-openapi-tools-drift.sh` verte (278 outils) ; test stdio **vu mordant** (transport non connecté → 10 échecs) ; `php -l` sur les 7 fichiers PHP ; `check-form-request-guard.py` OK (dette figée 437).

**Non couvert** — tests Feature PHP (pas de `vendor/` dans le sandbox) ; transport contre une API Laravel réelle (serveur HTTP local de test).
## 2026-11-21 — Parcours d'essai découpé par cas d'usage, 5 contrôleurs en FormRequest (PR #9734)

Surface : `api/app/Modules/Billing/Interfaces/Api/V1/Controllers/SelfServiceTrialController.php` (955 → 350 lignes), `api/app/Modules/Billing/Application/Actions/` (`SignupTrial`, `ProvisionTrialSandbox`, `ActivateTrialInRequest`, `GetTrialStatus`, `VerifyTrialAndProvision`), `api/app/Modules/Billing/Application/Services/TrialEmailHash.php`, `api/app/Modules/Billing/Interfaces/Api/V1/Requests/` (`SignupTrialRequest`, `VerifyTrialRequest`, `SetTrialPasswordRequest`), `api/app/Modules/FarmOs/Interfaces/Api/V1/Requests/` (15 classes), `api/app/Modules/Recruitment/Interfaces/Api/V1/Requests/` (7), `api/app/Core/Auth/Interfaces/Api/V1/Requests/` (7), `api/app/Modules/HR/Interfaces/Api/V1/Requests/` (6), `dev-hub/tools/form-request-guard-baseline.txt` (434 → 399). Chemins, méthodes HTTP et permissions inchangés.

**Pourquoi c'est un scénario de test** : un découpage de contrôleur et une conversion de validation peuvent changer un comportement métier sans changer aucune signature de route — donc sans qu'aucun test de contrat ne s'en aperçoive.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un e-mail déjà manager reçoit la même réponse uniforme, sans second provisioning | l'anti-énumération (#3945) : la réponse révélerait l'existence du compte |
| un double POST réutilise la ligne `pending` existante | l'idempotence (#3951) : deux tenants créés pour une intention |
| une course sur l'insert (`23505`) rejoue la ligne gagnante, jamais un 500 | le retry réseau concurrent produirait une erreur serveur |
| mailer KO → activation directe synchrone, espace réellement créé | #9305/#9323 : le prospect restait provisionné sans aucun moyen d'entrer |
| `provisioned_at` (string) n'est jamais passé à `->toIso8601String()` | #2903 : 500 sur `/trial/status` |
| `activation_url` exposé tant que `password_set` est faux | #9306 : espace provisionné mais inaccessible |
| un échec d'auto-connexion n'empêche pas la réponse 201 | le compte EST créé ; absorber l'erreur évite de perdre le provisioning |
| `POST /trial/signup` avec `Idempotency-Key` rejoue la première réponse 2xx | un double clic créait deux demandes et deux OTP |
| `exists('employees','id')` est scopé `company_id` | on pouvait désigner comme formateur l'employé d'un autre tenant |
| `statuses` accepte `[]` (règle `present`, pas `required`) | #5540 : impossible de retirer tous ses statuts personnels |
| la cohérence marché↔profil est vérifiée après les règles de forme | #8625 : une intention absurde (« grossiste » sur un marché international) passait |

**Couverture exécutée** — `php -l` sur tous les fichiers ; **PHPStan level 8 → 0 erreur** sur `Billing`, `FarmOs`, `Recruitment`, `HR`, `Core/Auth/Interfaces` ; `pint --test` PASS (426 fichiers) ; 7 gardes d'architecture exit 0 (`layer-purity`, `module-isolation`, `search_path` dette 0, `form-request` 399 figées, `unrouted-controllers`, `tenancy-schema-mode`, `canonical-domains`).

**Non couvert** — suite PHPUnit complète (OOM sandbox) ; PHPStan sur l'arbre entier (OOM) ; endpoints non exercés de bout en bout. Une erreur `trait.unused` sur `ChecksResourceScopedAccess` apparaît quand on inclut `Core/Auth/Domain` : trait **non touché par ce diff**, préexistant.

## 2026-11-21 — Marketing découpé par ressource, sondes Health extraites, garde FormRequest (PR #9731, #9732)

Surface : `api/routes/api.php` (routes marketing réenregistrées vers 4 contrôleurs dédiés, chemins et méthodes inchangés), `api/app/Modules/Marketing/Interfaces/Api/V1/Controllers/` (`MarketingCampaignsController`, `MarketingAssetsController`, `MarketingPublicationsController`, `MarketingVisibilityController`, trait `ResolvesMarketingTenant`), `api/app/Modules/Platform/Infrastructure/Services/HealthProbeService.php`, `api/app/Modules/Platform/Interfaces/Api/V1/Controllers/HealthController.php`, `dev-hub/tools/check-form-request-guard.py` + `form-request-guard-baseline.txt`.

**Pourquoi c'est un scénario de test** : un découpage de contrôleur peut casser silencieusement une garde transverse (pagination, échappement `LIKE`, rattachement tenant) sans changer aucune signature de route — donc sans qu'aucun test de contrat ne s'en aperçoive.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /marketing/campaigns?per_page=100000` est borné | sans plafond, une seule requête chargeait toute la table |
| une recherche `q=100%` ne ramène pas tout le catalogue | un `%` saisi était un joker `LIKE` non échappé |
| une idée ne peut pas pointer la campagne d'un autre tenant | la garde de rattachement vivait dans le contrôleur monolithique ; un découpage naïf la duplique ou la perd |
| les 4 contrôleurs exposent les mêmes chemins et méthodes qu'avant | un découpage qui renomme une route casse tous les clients |
| `GET /health` garde la même politique (quel check est critique, quelle surface est publique) | les sondes sont sorties dans `HealthProbeService` ; la politique doit rester dans le contrôleur |
| `HealthRedisPredisTest` cible `isPongResponse()` à son emplacement réel | le test visait le contrôleur par réflexion : après extraction il ne testait plus rien |
| une nouvelle validation `$request->validate()` en ligne fait échouer `Module Structure Validator` | c'est le cliquet : sans lui, la dette remonte lot après lot |

**Couverture exécutée** — `php -l` sur tous les fichiers ; **PHPStan level 8 → 0 erreur** ; `pint --test` PASS (16 fichiers) ; `actionlint` exit 0 ; 6 gardes d'architecture exit 0 (`search_path` dette 0, `form-request` 437 figées, `validation-catch`, `unrouted-controllers`, `tenancy-schema-mode`, `canonical-domains`) ; cliquet PHPStan 2651 → 2651 ; `tests/Arch` 5 passed ; **27 tests Marketing verts (159 assertions)** ; **7 tests Health verts**.

**Non couvert** — suite PHPUnit complète (dépasse la mémoire du sandbox) ; endpoints marketing non exercés de bout en bout. Deux échecs **préexistants** vérifiés par `git stash` sur `main` : `MarketingOsPlatformTest` (validation MIME d'un fichier factice) et `HealthMailerMuetTest::test_health_matrix_also_exposes_mail` (erreur SQL).

## 2026-11-21 — RestaurantManager : observabilité, modération des avis, kit de recette R2–R11 (PR #9727)

Surface : `api/routes/modules/restaurantmanager.php` (4 routes), `api/app/Modules/RestaurantManager/` (contrôleurs métriques + modération, modèle `RestaurantReview`), `api/database/migrations/tenant/2026_11_21_000100_9713_add_reply_to_restaurant_reviews.php`, `api/database/seeders/RestaurantUatSeeder.php`, `front/web/src/app/(dashboard)/restaurant/online/page.tsx`, `front/admin-dashboard/src/i18n/locales/`, `front/mobile_apps/leopardo_core/lib/l10n/`, `shared/i18n/locales/`.

**Pourquoi c'est un scénario de test** : trois manquements du pilote, dont deux où la documentation affirmait une couverture qui n'existait pas, et un bug bloquant que la suite complète a révélé.

1. **Gate `observability` adossé à une preuve d'une autre verticale.** Le registre `pilot-gates.json` citait `FuelObservabilityApiTest` pour RestaurantManager, qui n'exposait **aucun** endpoint de métriques. Un gate « validé » sur une preuve empruntée ne mesure rien.
2. **Modération des avis absente côté gestion.** Le parcours client (dépôt, publication, note moyenne) existait et était testé ; le restaurateur ne pouvait ni retirer un avis publié par erreur, ni y répondre.
3. **Création de livraison cassée.** `POST /restaurant/orders/{restaurantOrder}/delivery` renvoyait 422 sur **toute** création : le paramètre de route n'est pas implicitement lié, donc Laravel le livre en chaîne, et le contrôleur ne testait que le cas modèle avant de retomber sur `order_id`, absent du corps.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /restaurant/health/metrics` renvoie 401 sans authentification | l'endpoint exposerait la santé technique du tenant à un anonyme |
| un opérateur de salle reçoit 403 sur les métriques | la file outbox, les jobs en échec et les commandes bloquées sont des données d'exploitation : un serveur n'a pas à les lire |
| le gérant du tenant B voit `reviews_pending = 0` alors que A en a 1 | sans le filtre `company_id`, les métriques d'un restaurant fuiteraient chez son voisin |
| `outbox_dead_letter` compte les échecs ayant épuisé `MAX_ATTEMPTS`, pas tous les échecs | un échec transitoire (2 tentatives) serait signalé comme perdu et déclencherait une alerte inutile |
| `orders_stuck_kitchen` ne compte que les commandes en cuisine depuis plus de 45 min | une commande de 5 minutes serait signalée bloquée : l'alerte perdrait tout sens |
| `unpublish` ramène un avis publié à `pending` et le retire du canal public | c'est le manquement d'origine : un avis publié par erreur ne pouvait plus être retiré sans être définitivement rejeté |
| la réponse du restaurateur apparaît sur `/public/restaurants/{slug}/reviews` | une réponse écrite mais jamais publiée ne sert à rien |
| la réponse publique n'expose **pas** `replied_by` | l'identité de l'employé qui a rédigé la réponse fuiterait sur une page publique |
| un avis `rejected` ne publie jamais sa réponse | rejeter un avis laisserait sa réponse visible : le rejet serait contourné |
| `PUT .../reply` avec une réponse vide renvoie 422 | une réponse vide s'afficherait comme une réponse |
| le gérant d'un autre tenant reçoit 404 (et non 403) sur `reply` | un 403 révélerait l'existence de l'avis d'un autre restaurant |
| `POST /restaurant/orders/{id}/delivery` crée la livraison (201) | c'est le bug bloquant : la livraison était inutilisable, aucune commande ne pouvait y entrer |
| le corps ne peut pas contredire la commande de la route | accepter `order_id` du corps permettrait de créer une livraison sur la commande d'un autre |
| `pilot:seed resto` est idempotent (2 exécutions → même état) | une recette rejouée sur un état modifié ne serait plus reproductible |
| le jeu de recette contient une commande bloquée, un produit en rupture et un avis dans chaque statut | les scénarios R2–R11 n'auraient pas de point de départ garanti et dépendraient de la saisie manuelle de l'opérateur |

**Couverture exécutée** — `CI=true php artisan test tests/Feature/Restaurant` **407 passed (1 572 assertions), 0 échec** (contre 7 échecs avant) ; `RestaurantObservabilityApiTest` 4 tests ; `RestaurantReviewModerationTest` 6 tests ; PHPStan Strict sur `app/Modules/RestaurantManager` 0 erreur ; Pint PASS sur les fichiers modifiés ; `check-pilot-gates.sh` exit 0 ; `check-openapi-route-coverage.py` drift 0 ; `tsc --noEmit` 0 erreur ; `jest --maxWorkers=1` **299 suites / 2 813 tests, 0 échec** ; `shared/i18n/validators/validate.js` PASS (4 locales).

**Non couvert** — p95 sur volumes réels (environnement de recette) ; compilation Flutter (pas de SDK dans l'espace de travail) ; signature de la recette R2–R11 (action humaine). Le gate `recette` reste `pending` : le kit rend la recette exécutable, il ne l'exécute pas.

## 2026-11-21 — Fiches détail des 8 verticales : pagination + recherche, et guards RBAC du router admin (PR #9716)

Surface : `front/web/src/modules/public-surfaces/` (noyau `kernel/domain/list-filter.ts`, 6 fiches détail, 3 composants de verticale), `front/admin-dashboard/src/router/` (`guards.js`, `index.js`), `front/admin-dashboard/src/views/auth/ForbiddenView.vue`. Aucune route backend, aucune migration, aucun contrat d'API modifié.

**Pourquoi c'est un scénario de test** : deux défauts de la même famille — un contrôle qui existe mais n'est monté nulle part, et une garde qui existe mais n'est jamais lue.

1. **Fiches détail sans contrôle.** Les annuaires ont reçu recherche et pagination en #9657/#9697 ; les fiches détail sont restées sans champ. Les adaptateurs acceptaient `q`/`page` et les pages les lisaient depuis l'URL, mais **aucun contrôle à l'écran** : le filtre n'était atteignable qu'en éditant l'URL à la main, et une liste de 60 lignes s'affichait d'un bloc.
2. **Guard RBAC qui ignore `meta.permission`.** Les routes déclarent `meta.permission` (`recruitment.view`, `search_intel.view`…) depuis #7553 et `stores/auth.js` expose `hasPermission()`, mais le `router.beforeEach` ne lisait que `requiresAuth`. Un compte connecté sans la permission atteignait l'écran par URL directe et ne se fermait qu'au premier 403 de l'API — après montage du composant, avec un écran vide plutôt qu'un refus clair. Le filtrage du menu masquait le lien : le défaut ne se voyait qu'en tapant l'URL ou en suivant un favori.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `filterByQuery` trouve « Crèmerie » sur la requête « cremerie » | la comparaison sans normalisation NFD échoue sur tout accent : un visiteur qui tape sans accent — le cas le plus fréquent sur mobile — obtient zéro résultat |
| `filterByQuery` renvoie la liste **telle quelle** sur une requête vide | un annuaire vierge serait filtré par accident et paraîtrait vide |
| `paginateList` ramène `?page=9` sur une liste de 3 pages à la page 3 | un lien périmé afficherait un écran blanc au lieu de la dernière page |
| `paginateList` rend `lastPage = 1` sur une liste vide, jamais 0 | `SurfacePagination` ne s'affiche que si `lastPage > 1` : un 0 ferait disparaître le contrôle ou produirait « Page 1 sur 0 » |
| les 6 fiches à liste montent `SurfaceSearchBar` **et** `SurfacePagination` | c'est le défaut d'origine : les primitives existaient et étaient testées, mais 4 verticales ne les montaient pas — un test de rendu sur les composants aurait passé sans jamais voir les pages qui ne les utilisent pas |
| les 6 fiches calculent leur découpage avec `paginateList` (côté serveur) | une pagination calculée dans le navigateur laisserait la page 2 invisible pour un crawler et cassée sans JavaScript |
| `travel` et `vtc` ne montent **aucun** contrôle de filtre | ces fiches n'ont pas de collection (`/billets/{id}` est un itinéraire avec un plan de sièges, `/operateurs/{slug}` expose 4 champs scalaires) : un champ y serait un contrôle qui ne filtre rien. La garde échoue si une liste y apparaît un jour, forçant à câbler les primitives au lieu de les oublier |
| le guard redirige vers `/login` un anonyme sur une route protégée | sans `checkAuth` sur un token présent mais une session non établie, l'admin resterait sur un écran vide |
| le guard redirige vers `/forbidden` un connecté **sans** `meta.permission` | c'est le manquement corrigé : l'écran se montait, appelait l'API, et n'échouait qu'au 403 |
| le guard renvoie un anonyme vers `/login` et **pas** `/forbidden` sur une route à permission | une route publique déclarant une permission par erreur enverrait un visiteur non connecté vers un écran « accès refusé » : il n'est pas refusé, il n'est pas connecté |
| le guard ne consulte pas `hasPermission` sur une route sans `meta.permission` | un appel superflu ferait dépendre d'une permission l'accès à un écran qui n'en déclare aucune |

**Couverture exécutée** — `tsc --noEmit` PASS ; `eslint --max-warnings 0` PASS (web + admin-dashboard) ; `jest src/modules/public-surfaces` **396 passed** (dont 35 nouveaux : `list-filter.test.ts` 29, `detail-surface-wiring.test.ts` 6) ; `vitest run` admin-dashboard **100 passed** (dont 15 nouveaux : `router/__tests__/guards.test.js`) ; `check-mojibake` PASS ; `check-i18n-diff` PASS ; `shared/i18n/validators/validate.js` PASS (4 locales).

**Non couvert** — e2e Playwright (backend Laravel + base requis) : la mesure est le run CI. Le job `Backend Coverage` reste rouge sur `main` depuis `b79e89873` — préexistant, hors checks requis, suivi par #9715.

## 2026-11-21 — Portail public : flux XML et listing indépendants du catalogue plateforme (issue #9696)

Surface : `api/tests/Feature/PublicCareerControllerTest.php`. Aucun code applicatif, aucune route, aucune migration, aucun contrat modifié.

**Pourquoi c'est un scénario de test** : troisième reste de la dette des comptages globaux (#9685, #9689), dans l'autre classe qui mesure les mêmes deux surfaces. `PublicCareerController::index()` concatène dans `data` les offres du tenant **et** le catalogue plateforme du pays, et `buildXmlFeed()` fait de même dans `feed.xml`. Un test qui compte les entrées mesure donc deux sources et dépend de ce que les autres classes du worker ont laissé en base sur le pays tiré au hasard par `CompanyFactory`. Mesure : `main` `44847706518` (SHA `d1eb10e`) — `Failed asserting that actual size 2 matches expected size 1`, `PublicCareerControllerTest.php:189`.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `feed.xml` contient le `referencenumber` de l'offre du tenant **exactement une fois** | `assertCount(1, $xml->job)` compte les offres du tenant **plus** les offres agrégées préfixées `ext-` : il échoue dès qu'une autre classe a laissé une `external_job_offers` visible sur le même pays, hors de tout diff Recruitment |
| le listing d'une société expose `meta.counts.company === 1` et l'offre créée (`id` + titre) | `assertJsonCount(1, 'data')` et `data.0.title` supposaient que le catalogue plateforme était vide pour ce pays — même non-déterminisme, même classe |
| une société sans offre n'expose aucune offre d'une autre société : `meta.counts.company === 0` et le titre étranger absent | `assertJsonCount(0, 'data')` échouait dès qu'une offre agrégée du pays était présente, alors que l'isolation tenant, elle, était correcte |

**Couverture exécutée** — `php -l` PASS sur le fichier de test ; aucun test exécuté localement.

**Non couvert** — suite Feature exécutée par le job Backend en CI (pas de PostgreSQL local) : la mesure est le run CI, `PublicCareerControllerTest` verte y compris en présence d'offres agrégées en base.

## 2026-11-21 — Portail public : publication d'une offre indépendante du catalogue plateforme (issue #9689)

Surface : `api/tests/Feature/Recruitment/PublicPortalEndToEndTest.php`. Aucun code applicatif, aucune route, aucune migration, aucun contrat modifié.

**Pourquoi c'est un scénario de test** : `GET /api/v1/public/careers/{slug}` et `feed.xml` ne servent pas seulement les offres du tenant — `PublicCareerController` y concatène le catalogue plateforme du pays (`PublicJobCatalog::externalOffers`, `public.external_job_offers`). Un test qui compte les entrées de `data` ou de `<job>` mesure donc **deux** sources à la fois, et dépend de ce que les autres classes du worker ont laissé en base sur le pays tiré au hasard par `CompanyFactory` : il passe isolément et échoue dans la suite complète. #9685 l'avait corrigé pour la fermeture d'offre ; l'assertion de publication était restée sur le même défaut.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| après publication, `meta.counts.company === 1` et l'offre créée figure dans `data` avec son titre | `assertJsonCount(1, 'data')` compte les offres du tenant **plus** les offres agrégées : il échoue dès qu'une autre classe a créé une `external_job_offers` visible sur le même pays, hors de tout diff Recruitment |
| `feed.xml` contient le `referencenumber` de l'offre du tenant exactement une fois | `assertCount(1, $xml->job)` compte les mêmes deux familles ; le flux Google Jobs/Indeed n'a pas vocation à être globalement à une entrée |
| un brouillon reste invisible : `meta.counts.company === 0` avant publication | c'est l'intention d'origine, conservée telle quelle |

**Couverture exécutée** — `php -l` PASS sur le fichier de test ; aucun test exécuté localement.

**Non couvert** — suite Feature exécutée par le job Backend en CI (pas de PostgreSQL local) : la mesure est le run CI, `PublicPortalEndToEndTest` verte y compris en présence d'offres agrégées en base.

## 2026-11-20 — Colonnes/tables inexistantes et route statique masquée (issues #9676-#9680, PR #9681)

Surface : `api/routes/modules/travelagency.php`, `api/app/Modules/Recruitment/Interfaces/Api/V1/Controllers/RecruitmentController.php`, `api/app/Modules/FarmOs/Interfaces/Api/V1/Controllers/FarmDashboardController.php`, `api/app/Modules/CRM/Infrastructure/Services/CrmConsentGuard.php`, `api/app/Policies/RecruitmentPolicy.php`, `api/app/Providers/AppServiceProvider.php`. Aucune migration, aucun contrat externe modifié.

**Pourquoi c'est un scénario de test** : cinq défauts de la même famille que #9669 (`termination_date`) — une requête qui référence une colonne ou une table qui n'existe pas dans le schéma réel. Le code **paraît** correct, aucun test ne l'appelait, et le défaut ne se manifeste qu'à l'exécution réelle. Méthode : schéma réel extrait de PostgreSQL (619 tables, 2 228 colonnes), scan statique de `app/` (4 405 fichiers PHP), triage des alias SQL et des `Collection::where`, puis **balayage HTTP réel des 918 routes GET** avec un jeton manager valide.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /travel/tourist-sites/search` atteint bien `search()` et non `show()` avec `travelTouristSite = "search"` | la route statique était déclarée **après** `{travelTouristSite}` : Laravel la capturait et passait la chaîne `search` au route-model-binding comme un `id` bigint → **500** `SQLSTATE[22P02] invalid input syntax for type bigint: "search"` |
| `GET /recruitment/stats` répond 200 pour un manager `rh` et calcule un délai d'embauche non nul | la Gate `recruitment.view` n'était **jamais définie** : `cannot()` renvoie toujours vrai pour une ability inconnue, donc l'endpoint répondait **403 à tout le monde** |
| `RecruitmentController::stats()` ne référence plus `applicants.hired_at` | colonne inexistante → `SQLSTATE[42703]` dès qu'un candidat a le statut `hired` |
| `FarmDashboardController::inputQuantity()` agrège `farm_input_lots.quantity` | `farm_inputs.quantity_on_hand` n'existe pas → `SQLSTATE[42703] column "quantity_on_hand" does not exist` sur le dashboard FarmOS |
| `CrmConsentGuard` lit `crm_consents` (`status = 'granted' AND revoked_at IS NULL`) | la table `crm_contact_consents` et la colonne `opted_in` n'existent pas ; la garde `consentsTableExists()` testait cette même table fantôme, donc le garde retombait **toujours** sur le repli `deny` et aucun opt-in réel n'était jamais lu |

**Couverture exécutée** — `CI=true php artisan test` sur `tests/Feature/Travel/TravelTouristSiteApiTest.php`, `tests/Feature/Travel/TravelTouristSiteTest.php`, `tests/Feature/RecruitmentControllerTest.php`, `tests/Feature/CRM/CrmConsentTest.php`, `tests/Feature/Modules/FarmOs/` : **138 passed, 1 failed** (360 assertions). L'unique échec (`TravelTouristSiteApiTest::test_site_can_be_created_and_searched_by_city`, alias `community/tourist-sites`) est **préexistant** : reproduit à l'identique sur `main` en stashant les changements. Chaque test de non-régression a été **vérifié en régression** : réintroduire le défaut fait passer le test au rouge avec l'erreur d'origine, puis au vert après restauration. PHPStan Strict sur les 5 fichiers modifiés : 0 erreur.

**Non couvert** — suite Feature complète (1 496 fichiers, plusieurs heures en CI) : la mesure est le run CI. Les 6 autres 500 du balayage provenaient de paramètres factices (`00000000-…`), pas du code.

## 2026-11-19 — search_path : restauration garantie des actions biométrie et kiosk (issue #9574, PR #9663)

Surface : `api/app/Http/Controllers/Web/BiometricAdminController.php`, `api/app/Http/Controllers/Web/KioskController.php`, `dev-hub/tools/search-path-guard-baseline.txt`. Aucune route, aucune migration, aucun contrat externe modifié.

**Pourquoi c'est un scénario de test** : les deux contrôleurs posaient `SET search_path TO …` sans jamais restaurer l'état d'entrée de la connexion. Le défaut est invisible en test isolé — chaque requête a l'air correcte — et ne se manifeste que sur une connexion **réutilisée** (PHP-FPM, worker de file, suite qui enchaîne les classes) : la session reste sur le schéma du tenant, la requête suivante cherche une table dans le mauvais schéma (`42P01`) et toute instruction suivante de la transaction échoue en `25P02`.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| deux actions biométrie enchaînées sur la même connexion (index puis approve) → les deux lisent le schéma attendu | la seconde peut hériter du `search_path` de la première ; en production l'ordre des requêtes n'est pas choisi |
| la page kiosk puis le pointage (`show` → `punch`) laissent la session sur `shared_tenants,public` après la réponse | un punch ultérieur sur la même connexion cherche `attendance_kiosks` dans le mauvais schéma : `42P01`, puis `25P02` en cascade |
| une exception ou un `abort(403)` au milieu de l'action (session kiosk absente) restaure quand même le `search_path` | sans `finally`, le chemin d'erreur — le plus fréquent en test — laissait la connexion polluée |
| une nouvelle occurrence de `DB::statement('SET search_path …')` nue fait échouer `check-search-path-guard.py` | c'est le mécanisme de régression : la dette est un ratchet (26 → 18), jamais un ajout |

**Couverture exécutée** — `python dev-hub/tools/check-search-path-guard.py` PASS (dette figée à 18), `php -l` PASS sur les deux contrôleurs, `phpstan`/`pint` PASS en CI.

**Non couvert** — aucun test Feature exécuté en local (pas de PostgreSQL) : les scénarios ci-dessus sont mesurés par les suites kiosk/biométrie existantes dans le job Backend.

## 2026-11-19 — Palette Emploi : parité COULEURS.md ↔ Flutter ↔ Tailwind (issue #9636, PR #9639)

Surface : `front/mobile_apps/leopardo_core/lib/core/theme/app_colors.dart` (5 constantes ajoutées), `docs/REFERENTIEL_PRODUIT/COULEURS.md` (section Emploi, #9629). Aucune route, aucun contrôleur, aucune migration.

**Pourquoi c'est un scénario de test et pas une simple retouche de thème** : la palette Emploi a été ajoutée au référentiel par #9629 sans être propagée au thème Flutter. `check-sync` est passé au rouge sur `main` — la garde a fait son travail, mais elle ne l'a fait qu'après le merge. Le scénario verrouille le fait qu'une palette de verticale ne peut plus exister dans le référentiel sans exister côté mobile.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| une palette de verticale ajoutée à `COULEURS.md` sans entrée dans `app_colors.dart` → `check-sync` **rouge** | c'est exactement la dérive de #9629 : le référentiel annonçait une identité que le mobile ne pouvait pas rendre |
| les 5 hex Emploi (`#166534`, `#F7FDF9`, `#052E1B`, `#5B6B62`, `#F59E0B`) sont identiques dans le référentiel et dans `app_colors.dart` | une valeur recopiée « à peu près » produit une identité visuelle qui dérive d'une verticale à l'autre sans qu'aucun test ne le voie |
| une verticale ajoutée au registre `public-surfaces` sans palette dans le référentiel → revue bloquée | la verticale se déploierait avec les couleurs d'une autre, faute de définition |

## 2026-11-12 — BC-02 TENANT : parité web / mobile des sous-rôles manager (issue #9334, PR #9428)

Surface : écran Équipe mobile (`leopardo_core/lib/features/team/`), formulaire collaborateur du web, validation `manager_role` de l'API.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un manager principal attribue « Manager marketing » **depuis le mobile** → le rôle est proposé et l'enregistrement passe | le mobile proposait 4 sous-rôles sur 5 : `marketing` était **inattribuable** depuis l'application alors que l'API et le web l'acceptaient (#9334) |
| le web et le mobile proposent **le même ensemble** de sous-rôles | c'est la dérive mesurée avant ce lot : contrainte SQL 10 valeurs, API 6, web 5, mobile 4 |
| les libellés des sous-rôles suivent la locale de l'appareil (fr / en / ar / tr) | les libellés étaient écrits en dur (`'Departement'`, `'Comptable'`, `'Superviseur'`) : un utilisateur arabophone voyait du français |
| un rôle ajouté à `ASSIGNABLE_MANAGER_ROLES` sans mise à jour des clients → garde `check-team-role-parity.py` **rouge** | une énumération répartie sur trois langages dérive toujours : c'est exactement ce qui a produit #9334 |
| un FormRequest recopie `in:principal,rh,…` en dur → garde **rouge** | cause racine du défaut : deux copies en dur dans l'API, donc deux occasions de rater un ajout |
| le menu déroulant se remplit depuis `kAssignableManagerRoles`, jamais depuis une liste locale au widget | une liste dans le widget redevient invisible pour la garde, donc non verrouillable |

## 2026-11-10 — BC-02 TENANT : audit de l'espace locataire — navigation des verticales, panneau verrouillé, hub Paramètres (issues #9328/#9329/#9330, PR #9335)

**Surface** : `front/web/src/lib/client-features.ts` (matrice `MANAGER_MODULE_ROLES`), `front/web/src/app/(dashboard)/layout.tsx` (`FeatureLockedPanel`), `front/web/src/app/(dashboard)/settings/page.tsx` (ex-redirection), `front/web/src/components/layout/Sidebar.tsx`, plus le namespace i18n `settingsHub` propagé aux 4 catalogues `shared/i18n/locales` et régénéré vers le web, le backend et les ARB mobile. **Aucune route, aucun contrôleur, aucune migration.**

**Pourquoi ce sont des scénarios de test et pas une simple retouche d'UI** : les trois défauts partagent la même forme — un invariant est **écrit** quelque part (une matrice, un commentaire, une redirection) et le **comportement réel** s'en écarte silencieusement, sans erreur ni test rouge. C'est exactement la classe de régression qu'une suite de tests doit intercepter, parce qu'aucune ne se voit à l'écran d'un développeur qui a les droits.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| un tenant active la verticale Commerce et son responsable est `manager_role = dept` → la carte métier apparaît et `/commerce` s'ouvre | le refus par défaut (#7762) **cache** le métier : accès serveur réel, aucune porte de navigation (le symptôme exact de #9328) |
| le même tenant **sans** la verticale active → la carte reste absente (`reason = feature_locked`) | ouvrir la matrice rendrait visibles des modules non souscrits : le flag tenant doit rester la seconde barrière |
| `edu_manager` et `health*` restent `role_locked` pour un `dept` | « ouvrir les verticales » déborderait sur les verticales de direction — moindre privilège perdu |
| une verticale ajoutée au catalogue `CLIENT_MODULES` sans entrée dans la matrice → test rouge | c'est la dérive qui a produit #9328 ; sans garde, la prochaine verticale rejoue le même scénario |
| module bloqué par le RôLE → badge de rôle, CTA vers `/employees`, **aucun** lien `/contact?topic=upgrade` | on propose à un utilisateur d'**acheter** un module que son entreprise possède déjà (#9329) |
| module bloqué par le PLAN/flag → parcours commercial conservé (`/contact?topic=upgrade`) | la correction inverse casserait le seul chemin légitime de montée en gamme |
| `data-reason` expose `role_locked` vs `feature_locked` | les deux causes deviennent indiscernables dans l'analytics : on ne peut plus mesurer laquelle domine |
| employé → 5 tuiles personnelles du hub (dont `/modules`), aucune tuile d'administration | le hub propose des liens qui aboutissent sur « accès réservé », ou masque ce à quoi il a droit (#9330) |
| `dept` → + Équipe et Modules, mais **ni** encaissements, ni facturation, ni intégrations, ni image de marque | une tuile dont la page cible refuse le rôle est un faux lien (les gardes réelles divergent de la matrice) |
| `rh` → + image de marque ; `principal` → tout | la garde `principal|rh` du PATCH branding n'est pas la même que celle des encaissements (`principal` seul) |
| aucun groupe du hub n'est rendu vide | un en-tête « Plateforme » sans tuile pour un employé |
| les 11 tuiles ont des destinations distinctes | deux tuiles vers la même route = doublon découvert depuis deux endroits |
| `/settings/*` marque l'entrée sidebar active | aucune entrée n'était active sur `/settings/branding` : l'utilisateur perd le fil |

**Automatisé** : `front/web/src/lib/__tests__/client-features-manager-matrix.test.ts` (10 cas — garde anti-orphelin, verticales direction fermées, flag tenant comme seconde barrière) ; `front/web/src/app/(dashboard)/__tests__/layout-feature-locked-panel.test.tsx` (3 cas — branche rôle, branche plan, distinction analytics) ; `front/web/src/lib/i18n/__tests__/settings-hub.test.ts` (7 cas — filtrage par rôle, pas de groupe vide, pas de doublon) ; `check-i18n-catalog-parity.sh`, `shared/i18n/validators/validate.js` et `check-i18n-diff.js` (parité ×4 et zéro chaîne en dur).

**Non couvert** : aucun test d'intégration bout-en-bout sur les 4 verticales réelles (il faudrait un tenant de chaque type provisionné) ; la suite Flutter ne tourne pas dans le sandbox — la parité des sous-rôles web/mobile est spécifiée en #9334 mais pas encore verrouillée par un test.
## 2026-11-10 — BC-HR ONBOARDING : lien d'activation collaborateur exposé quand le mailer échoue (issue #9322)

**Surface API** : `POST /v1/employees` (+ `invitation_activation_url`, `invitation_mail_sent`, `invitation_expires_at` dans `data`), `POST /v1/invitations/{invitation}/resend` (+ `activation_url`, `mail_sent`, `expires_at`), `GET /v1/invitations` (+ `mail_delivered` par ligne). **Aucune route ajoutée, renommée ni retirée** — seuls des champs de réponse sont ajoutés, et sous condition.

**Pourquoi c'est un scénario de test et pas un simple ajout de champ** : ces champs décident si un manager peut ouvrir un compte à un collaborateur, et ils exposent un jeton d'activation. Une régression ici se voit mal — elle renvoie un `201` parfaitement normal et laisse l'invitation intransmissible (le collaborateur n'active jamais, le manager démarre seul), ou au contraire divulgue le jeton sur un envoi réussi, ce qui transforme la liste des invitations en canal de reprise de compte.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| création, mailer KO → `data.invitation_activation_url` présent et **son jeton correspond au `token_hash` persisté** | le manager relaie un lien mort ; ou le lien ne correspond à rien en base |
| création, envoi réussi → `invitation_activation_url` **absent** | le jeton en clair devient un canal de reprise de compte (#9114/#9117) |
| `POST /invitations/{id}/resend`, mailer KO → `activation_url` présent et **différent de l'ancien jeton** | le renvoi ré-émet un jeton sans exposer le bon lien ; l'ancien lien reste valide |
| `resend`, envoi réussi → `mail_sent: true` et `activation_url` **absent** | succès affiché alors que rien ne part, ou jeton divulgué |
| invitation déjà consommée → ni jeton, ni lien, ni courriel | un compte actif est « réinvité » et son accès rouvert |
| `GET /invitations` porte `mail_delivered: false` après un échec | l'UI affiche un envoi réussi et le manager ne relaie rien |
| `metadata.last_mail_delivered` écrit à chaque tentative | la liste mentirait indéfiniment sur l'état réel |

**Automatisé** : `api/tests/Feature/HR/InvitationActivationLinkExposureTest.php` (6 cas : lien à la création, absence de lien sur succès, lien au renvoi avec rotation du jeton, absence de lien sur renvoi réussi, invitation consommée sans rien, `mail_delivered` dans la liste) ; `front/web/src/app/(dashboard)/employees/__tests__/employees-page.test.tsx` (bannière affichée quand le mail échoue, aucune sur succès — 13 tests).

**Non couvert** : la suite PHPUnit ne tourne pas dans le sandbox (ni `vendor/`, ni `composer`, ni PostgreSQL) — elle est exécutée par la CI. Le transport réel (`resend`) n'est jamais appelé : le test provoque l'échec par configuration, pas par un vrai refus fournisseur.

## 2026-11-10 — BC-31 TRAVEL : garde de collision de routes réparée, 17 redéclarations supprimées (issue #9098, PR #9321)

**Surface API** : `api/routes/modules/travelagency.php` — **aucune route ajoutée ni retirée** (282 clés `(méthode, URI)` avant/après, identiques). 17 déclarations **dupliquées** dans le même groupe `travel` sont supprimées, et `api/tests/Feature/Security/RouteCollisionGuardTest.php` est corrigé.

**Pourquoi c'est un scénario de test et pas un simple nettoyage** : la garde qui devait empêcher ce genre de défaut était elle-même aveugle. Elle ne lisait que `->prefix('x')` et ignorait `ModuleRoutes::tenantModule('x', …)` (#7959), où le préfixe vit dans le **premier argument** : elle croyait que `rh.php`, `crm.php`, `health_manager.php`, `accounting.php`, `cabinet.php`, `pharmacy.php` déclaraient tous à la racine `v1` et inventait 22 collisions. Elle affectait aussi le préfixe **après** l'ouverture du groupe, donc un `Route::prefix('community')->group(function () {` sur une seule ligne voyait ses routes attribuées au préfixe parent. Une garde qui crie au loup est pire qu'aucune garde : elle a masqué 17 vraies redéclarations.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /travel/articles/{id}/engagement` sert `aggregates` (`average_rating`) | le contrat servi dépend de l'ordre du fichier — `summary` (`rating_avg`) gagnait, `TravelContentTest` échouait |
| `GET /travel/community/articles/{id}/engagement` sert `summary` (`rating_avg`) | l'alias rétro-compatible #8127 change de contrat et casse `TravelEngagementApiTest` |
| les 282 clés `(méthode, URI)` de `travelagency.php` sont inchangées | une déduplication naïve supprime une route réellement unique |
| `tenantModule('health-manager', …)` compte comme préfixe | collisions fantômes `GET api/v1/departments` entre `rh.php` et `health_manager.php` |
| `tenantModule('', …)` n'ajoute aucun segment | `rh.php` et `hr_extended.php` seraient préfixés à tort |
| `Route::prefix('community')->group(function () {` sur une ligne | routes attribuées au préfixe parent → collisions fantômes `/travel/articles/…` |

**Automatisé** : `api/tests/Feature/Security/RouteCollisionGuardTest.php` (0 collision sur 2 510 déclarations) ; `api/tests/Feature/Travel/TravelContentTest.php` et `TravelEngagementApiTest.php` (contrats des deux chemins d'engagement).

**Non couvert** : la suite PHPUnit ne tourne pas dans le sandbox (ni `vendor/`, ni PostgreSQL) — elle est exécutée par la CI.

## 2026-11-10 — BC-40 LIBRARY / BC-38 PAIEMENTS : achat à l'unité, vente en gros, accès payant (issue #9238, PR #9291)

**Surface API** : 5 routes nouvelles sous `/v1/library` (groupe auth tenant) — `POST /library/resources/{resource}/purchases`, `GET /library/purchases`, `POST /library/purchases/{purchase}/confirm`, `GET /library/resources/{resource}/access`, `GET /library/resources/{resource}/download`. Toutes documentées dans `api/openapi.yaml` (0 route non couverte).

**Pourquoi c'est un scénario de test et pas un simple ajout de routes** : ces routes portent de l'argent et décident d'un droit de lecture. Une régression ici ne se voit pas à l'écran — elle vend un livre deux fois, accorde un accès non payé, ou facture un abandon de panier.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| achat `pending` → `can_read = false`, téléchargement 403 | un contenu payant est lisible sans avoir payé |
| `confirm` avec transaction `processing` → 409 et aucune facture | un faux retour client ouvre l'accès et consomme un numéro fiscal |
| `confirm` rejoué deux fois → une seule facture | double facturation d'un même achat au rejeu du webhook |
| deux `POST /purchases` même `idempotency_key` → une seule vente | un double clic crée deux ventes et deux droits |
| 10 unités d'un palier `10` → prix de gros ; 9 unités → prix unitaire | le client paie le prix de gros sans atteindre le palier |
| un achat d'un autre employé du tenant → 403 ; ressource d'un autre tenant → 404 | un employé lit ou télécharge l'achat d'un collègue / d'un autre tenant |
| ressource `read_only` → `can_download = false` même si `allow_download` | une licence « consultation seule » fuit en fichier téléchargeable |
| prix calculé côté serveur (montant jamais lu du payload) | un client forge un montant à 0 |

**Automatisé** : `api/tests/Feature/Library/LibraryPurchaseTest.php` (achat à l'unité + gros, fail-closed avant paiement, confirmation idempotente, isolation cross-employé/cross-tenant, refus de téléchargement `read_only`) ; `api/tests/Unit/Library/LibraryPricingTest.php` (paliers + ventilation TVA net/TVA/TTC) ; `dev-hub/tools/check-openapi-coverage.sh` et `check-mvp-schema-parity` (Hygiene Guards).

**Non couvert** : aucun test d'intégration avec un vrai fournisseur de paiement — la relecture de statut est vérifiée sur le contrat `CashInGatewayInterface`, pas sur un sandbox opérateur.

## 2026-11-09 — BC-17 STOCK multi-tenant : clés i18n du stock mobile dans le catalogue admin (refs #9272–#9275, PR #9277)

**Surface Web admin** : `front/admin-dashboard/src/i18n/locales/{fr,en,ar,tr}.json` — ajout du bloc `stockMobile*` (46 clés par locale). Aucune route, aucun composant, aucun contrat API modifié : c'est un **catalogue de libellés**, pas une vue.

**Pourquoi c'est un scénario de test et pas un simple ajout de traductions** : ces clés sont la contrepartie web de l'écran stock mobile. La règle produit du lot est que **le mobile reste une option** — chaque opération de stock exposée sur mobile doit avoir une surface web documentée. Si une clé `stockMobile*` disparaît ou se désynchronise d'une locale, la parité web/mobile se casse silencieusement : l'écran mobile retombe sur la clé brute (ou sur l'anglais) sans qu'aucun test d'écran ne le voie.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| les 4 locales portent le même jeu de clés `stockMobile*` | une locale retombe sur la clé brute à l'écran |
| une clé `stockMobile*` retirée du catalogue canonique | l'écran mobile affiche `stockMobileSave` au lieu de « Enregistrer » |
| arabe toujours RTL avec les nouvelles clés | la mise en page du stock se casse en arabe |
| `check-mobile-stock-parity.sh` voit chaque endpoint mobile documenté | un endpoint mobile de stock sans surface web passe inaperçu |

**Automatisé** : `shared/i18n` — parité ×4 (littéraux + clés) ; `front/admin-dashboard` — `eslint .` et `vite build` ; `dev-hub/tools/check-mobile-stock-parity.sh` (parité web/mobile du stock).

**Non couvert** : revue visuelle des libellés par un locuteur natif — l'audit reste statique.

## 2026-11-08 — Remédiation POS (BC-17 RETAIL + BC-25 RESTAURANT) : RBAC retail, remboursements, tiroir-caisse, rapports, deux apps tablette (refs #9207–#9215)

**Surface API** : 7 nouvelles routes sous `/v1/retail` (groupe auth tenant + flag
`retail`) — `GET|POST /retail/pos/sessions/{session}/cash-movements`,
`POST /retail/pos/orders/{order}/refund`, `GET /retail/reports/{sales,top-products,sessions,stock-valuation}`.
Toutes documentées dans `api/openapi.yaml` (0 nouvelle route non couverte).

**Surface mobile** : deux applications Flutter natives offline-first ajoutées
sous `front/mobile_apps/` — `leopardo_pos_restaurant` (caisse restaurant :
ouverture de caisse, plan de salle, caisse 3 colonnes) et `leopardo_pos_retail`
(caisse retail : session, panier, encaissement multi-moyens, remboursement,
tiroir-caisse). Base locale Hive + file d'encaissement idempotente.

**Pourquoi c'est un scénario de test et pas un simple ajout de routes** : ces
routes portent de l'argent (remboursement, écart de caisse) et des permissions
qui n'existaient pas. Une régression sur le RBAC ou sur le cumul des
remboursements ne se voit pas à l'écran — elle se voit dans la caisse.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| vendeur assigné `retail_location` niveau `operate` → ouvre une caisse et encaisse | le caissier ne peut pas travailler sans recevoir la paie et les RH |
| vendeur sans assignation → **403** sur `retail.pos` (fail-closed) | un employé hors boutique accède à la caisse |
| gérant assigné `manage` → voit les rapports de **sa** boutique | un gérant lit les chiffres d'une autre boutique |
| remboursement partiel répété → cumul borné au total encaissé (**422** au-delà) | remboursement au-delà du montant vendu (perte sèche) |
| remboursement sans `reason` → **422** | trou d'audit sur les sorties d'espèces |
| remboursement avec `idempotency_key` rejoué → un seul remboursement | double remboursement sur retry réseau |
| mouvement de tiroir `in|out|drop` → `expected_cash_minor` recalculé | écart de caisse faux à la clôture |
| `restock_lines` fourni → stock remis, mouvements `return` tracés | stock fantôme après un retour |
| rapport `?format=csv` → export téléchargeable | le commerçant ne peut pas sortir ses chiffres |
| isolation tenant → un rapport du tenant B n'apparaît pas chez A | fuite inter-tenants sur les chiffres de vente |
| tablette hors ligne → encaissement mis en file puis rejoué à la reconnexion | vente perdue en cas de coupure réseau |

**Automatisé** : `api/tests/Feature/Retail/RetailPosRbacAndReportsTest.php` —
**20 tests** (RBAC vendeur/gérant, remboursements, mouvements de caisse,
rapports, isolation tenant) ; `phpstan-strict.neon` niveau 8 : **0 erreur** ;
`pint --test` : OK ; garde de couverture OpenAPI : **0 nouvelle non couverte** ;
`flutter analyze` + `flutter test` sur les deux apps tablette
(`leopardo_pos_restaurant`, `leopardo_pos_retail`) : **0 issue**, **41 tests**.

**Non couvert** : le scan code-barres natif (caméra) et l'impression ESC/POS
côté tablette retail — les deux apps encaissent hors ligne et impriment via le
pont existant, mais le scan caméra reste à câbler.

## 2026-11-07 — #9150 : correctifs UX (accessibilité, états, typographie) — front/web et front/admin-dashboard

**Surface Web admin** : composants et vues de `front/admin-dashboard/src/` modifiés
(sémantique de tableau, états de chargement/vide/erreur, hiérarchie de titres,
plancher typographique, `overflow-x-auto`). Aucune route ni contrat API modifié.

**Pourquoi c'est un scénario de test et pas un simple réglage** : les correctifs
touchent des états que l'œil ne distingue pas d'une panne. Un tableau sans
`scope` reste lisible à l'écran mais devient inexploitable au lecteur d'écran ;
un état vide non homogène se confond avec une erreur de chargement ; un `<h1>`
manquant casse la navigation par titres. Ces régressions sont invisibles en
revue visuelle — elles doivent être verrouillées par des scénarios.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| tableau de données → chaque `<th>` porte `scope="col"` | le lecteur d'écran annonce des cellules sans en-tête |
| `DataTable` en chargement → squelette aux dimensions des lignes | le tableau « saute » à l'arrivée des données (CLS) |
| `DataTable` en erreur → `ErrorState` avec reprise | une panne API se confond avec un tableau vide |
| `DataTable` vide → `EmptyState` homogène | l'absence de données se confond avec une erreur |
| page admin → **un seul** `<h1>` | la navigation par titres devient ambiguë |
| `<label>` de pagination → `for`/`id` associés | le champ n'est pas annoncé à son libellé |
| tableau large → conteneur `overflow-x-auto` | le tableau déborde et casse la mise en page mobile |
| texte d'interface → taille ≥ 12 px | micro-polices illisibles (8-11 px) |

**Automatisé** : `front/admin-dashboard` — `eslint .` et `vite build` (garde CSP) ;
`front/web` — `tsc --noEmit`, `eslint src --max-warnings 0`, `jest --ci`
(198 suites, 1688 tests), gardes `check:mojibake`, `check:french-copy`,
`check:orphans`, `check:assets`.

**Non couvert** : vérification lecteur d'écran réelle (NVDA/VoiceOver) et mesure
Lighthouse — l'audit reste statique.

## 2026-11-07 — #9142 (Couloir 16, M3-bis) : habitude quotidienne — notification de réponse commerçant et suivi de commande

**Surface API** : 3 routes nouvelles, aucune renommée ni retirée.
`GET /api/v1/user/notifications` ; `POST /api/v1/user/notifications/read-all` ;
`POST /api/v1/user/notifications/{notification}/read` (toutes sous `auth:user_api`
+ `throttle:shop-public`).

**Pourquoi c'est un scénario de test et pas un simple réglage** : c'est le seul
levier de rétention du couloir. Sans notification, le client n'a aucune raison de
rouvrir l'app après avoir écrit à un commerçant — il doit deviner qu'une réponse
est arrivée. Trois états se ressemblent à l'écran et n'ont pas la même cause : une
boîte vide, une notification non lue, et une notification qui ne m'appartient pas.
Les confondre ferait afficher une pastille fantôme, ou pire, laisserait croire à
une panne.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| réponse de manager → **1** notification pour le client | le client ne saurait jamais qu'on lui a répondu |
| deux réponses sur le même fil → **1** notification | la pastille gonflerait à chaque message |
| changement de statut de commande → notification | le suivi de commande serait aveugle |
| commande **sans** client public → **0** ligne | le cas majoritaire (comptoir) créerait du bruit |
| notification d'autrui → **404**, jamais 403 | un 403 confirmerait son existence et permettrait d'énumérer |
| marquage lu **idempotent** (date de 1ʳᵉ lecture) | relire déplacerait la mesure du retour à J7 |
| corps **sans PII** (ni `@`, ni montant, ni devise) | un numéro ou un prix fuiterait dans la notification |
| contrat `PublicClientNotifier` résolu | la verticale notifierait dans le vide, silencieusement (best-effort) |
| `GET` sans jeton → **401** | la boîte d'un client serait lisible par n'importe qui |

**Automatisé** : `api/tests/Feature/LeopardoPublic/PublicNotificationTest.php`
(14 tests, 40 assertions — autorisation avec vrai jeton + `Auth::forgetGuards()`,
404 sur la notification d'autrui, dédoublonnage, absence de PII, résolution du
contrat partagé).

**Non couvert** : le push FCM/APNs (`public_device_tokens`) reste en M2 (#9104),
bloqué par la porte (b) — ici tout est in-app.

## 2026-11-01 — #9102 (Couloir 16) : canal grand public — catégories dynamiques et seuil réglable

**Surface API** : 3 routes nouvelles, aucune renommée ni retirée.
`GET /api/v1/public/discovery/categories` (public, sans authentification) ;
`GET` et `PUT /api/v1/admin/platform/discovery/settings` (super-admin,
permission `settings.manage`).

**Pourquoi c'est un scénario de test et pas un simple réglage** : le seuil
décide de ce que le grand public VOIT. Trois états se ressemblent à l'écran et
n'ont pas la même cause — une catégorie sous le seuil, une catégorie sans
données, et une catégorie absente du référentiel. Les confondre ferait afficher
un vide inexplicable au visiteur, ou pire, ferait croire à une panne.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| catégorie sous le seuil → **listée** avec `visible:false` | le vide deviendrait indistinguable d'une absence de données |
| seuil **0** refusé (422) | un seuil à 0 afficherait TOUTES les catégories, y compris vides |
| seuil non entier refusé | un `"5.5"` ferait basculer la comparaison en flottant |
| `PUT` **idempotent** (même valeur) | rejouer la requête écrirait un audit trompeur |
| ancienne valeur dans `audit_logs` | une baisse de seuil élargirait l'affichage public sans trace |
| réglage absent → défaut **5**, jamais 0 | une base non migrée publierait tout |
| `PUT` sans `settings.manage` → 403 | n'importe quel employé changerait la vitrine publique |
| `GET` public sans jeton → 200 | l'Accueil de la PWA ne pourrait pas se charger avant connexion |

**Automatisé** : `api/tests/Feature/LeopardoPublic/DiscoveryCategoryThresholdTest.php`,
`PlatformDiscoverySettingsTest.php` (autorisation avec vrai jeton +
`Auth::forgetGuards()`), `PublicIdentityBridgeTest.php` (8 cas du pont
d'identité, groupe `audit`), et côté Flutter
`front/mobile_apps/leopardo_public/test/integration/accueil_fiche_contact_test.dart`
(6 tests : Accueil → Fiche → Contact, bouton « Contacter » **désactivé** en M1
car aucun contrat de réservation n'existe — un bouton actif serait le bouton
mort interdit par le cahier des charges).

**Résultats réels** : `LeopardoPublic --exclude-group=audit` → **48 passed
(274 assertions), 0 échec** ; `--group=audit` → 28 passed (87 assertions) ;
`flutter test` → 42 tests ; `flutter analyze` core + public → No issues found ;
`phpstan level 8` → No errors ; `pint --test` → PASS ;
`check-openapi-route-coverage.py --strict-staleness` → drift 0.

**Piège d'environnement** : `search_path` vaut `shared_tenants,public`. Une
table créée sans qualification atterrit dans le schéma TENANT — un test de
seuil passait alors au vert pour la mauvaise raison (le dépôt rendait son
défaut parce qu'il ne voyait pas la table).

## 2026-10-28 — #8231 (BOS-043) : ecran Lea, description libre -> resume -> confirmation

**Surface** : front uniquement pour le parcours (aucune route nouvelle), plus **un champ ajoute**
a `GET /auth/me` (`data.company.lea_enabled`).

**Pourquoi c'est un scenario de test et pas un simple ecran** : les trois etats du parcours n'ont pas
la meme consequence serveur. `interpret` **propose** (aucune activation), `confirm` **active**.
Confondre les deux, c'est activer un perimetre que l'utilisateur n'a jamais valide. Les scenarios
verrouillent donc les transitions, pas le rendu :

| Scenario | Ce qui serait casse sans lui |
|---|---|
| jeton transmis **tel quel** a `confirm` | on activerait un plan different de celui affiche |
| `outcome: fallback` -> formulaire | l'utilisateur resterait bloque sur un ecran inerte |
| **404** -> formulaire | on afficherait une erreur pour un interrupteur volontairement OFF |
| clarification **bornee a 2 tours** | la meme question serait reposee indefiniment |
| **409** -> re-verification | on pretendrait avoir active un plan perime |
| sortie formulaire a **chaque** etape | un modele qui se trompe enfermerait l'utilisateur |
| `lea_enabled` absent -> `false` | un parcours IA s'activerait par omission de configuration |

**Automatise** : `front/web/src/modules/onboarding/components/__tests__/LeaOnboarding.test.tsx`
(7 tests), `api/tests/Feature/Onboarding/LeaFlagExposureTest.php` (3 tests, dont le **defaut ferme**).

> **MAJ 2026-10-28 — Architecture backend, ARK-02 (#7959, point 4) : pile de middlewares tenant unique.** 
> Surface **API** : **aucune route ajoutee, retiree ni renommee** — les 16 fichiers `api/routes/modules/*.php` 
> (`absence`, `accounting`, `billing`, `cabinet`, `crm`, `dashboard`, `edu_manager`, `expense`, `fuel_station`, 
> `health_manager`, `hospitality_manager`, `hr_extended`, `integrations`, `pharmacy`, `rh`, `tracking`) remplacent la 
> pile litterale `Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan'])` 
> par `ModuleRoutes::tenantModule()`. 
> **Pourquoi c'est un scenario de test** : la pile de middlewares **est** la surface d'autorisation. Une route dont un 
> middleware a ete omis reste joignable mais **moins protegee** que ses voisines, sans aucun changement d'URL — un 
> scenario qui n'exerce que les chemins ne peut pas le voir. La pile est donc desormais **unique** 
> (`ModuleRoutes::TENANT_MIDDLEWARES`), et la garde `dev-hub/tools/check-module-route-middleware.sh` **refuse** la 
> reintroduction de la pile litterale dans `routes/modules/` : la 42e recopie ne peut plus arriver.
> Scenarios automatises : garde `check-module-route-middleware.sh` (**exit 0** sur les 16 fichiers convertis), 
> `check-openapi-route-coverage.py` (**exit 0**, y compris `--strict-staleness`, apres avoir appris au parseur a lire 
> `ModuleRoutes::tenantModule()` — sans quoi les 16 modules disparaissaient du coverage et la garde devenait 
> faussement verte), `ModuleRoutes` preserve **exactement** la pile historique (aucune autorisation modifiee, 
> `billing` et `dashboard` conservent une racine `v1` sans prefixe). 
> **Limite assumee** : la conversion ne couvre que 16 des 41 fichiers de routes ; les 25 restants gardent la pile 
> litterale et restent donc hors de la garde — conversion a poursuivre fichier par fichier (chacun est un diff 
> mecanique de 1 ligne, sans effet fonctionnel).
> **MAJ 2026-10-27 — Restaurant OS, REST-OS-8 : reçu client conforme + vue consolidée groupe (issue #8610).**
> Surface **API** (`api/routes/modules/restaurantmanager.php`, module RestaurantManager) : nouvelle route
> `GET /api/v1/restaurant/reports/group` — vue consolidée **groupe** en **lecture seule**, permission
> `restaurant.reports` (niveau `manage` sur au moins une succursale assignée lorsque le scoping est actif).
> Le périmètre est dérivé des **assignations de ressources** `restaurant_branch` de l'acteur, **jamais** d'un
> paramètre de requête : un responsable ne peut pas élargir son périmètre en modifiant l'appel. Chaque agrégat est
> calculé **par établissement** puis additionné, donc le total groupe est par construction égal à la somme des
> lignes — aucun mélange d'opérations entre succursales. Les établissements sans activité sont **listés à zéro**,
> jamais omis ; le panier moyen du groupe est recalculé sur les totaux (pas une moyenne de moyennes).
> Second volet, **sans nouvelle route** : le rendu d'impression dispatche désormais sur le `ticket_kind`
> (`RenderPrintJobPayloadAction`), qui était **stocké mais ignoré** — un travail `CUSTOMER_RECEIPT` imprimait un
> ticket **CUISINE**. Le dispatch est explicite et **fail-closed** (aucun repli par défaut, qui reproduirait le bug).
> Scénarios automatisés : `tests/Feature/Restaurant/RestaurantCustomerReceiptTest.php` (**11 tests**) et
> `tests/Feature/Restaurant/RestaurantGroupConsolidationTest.php` (**9 tests**) — **30 passed / 81 assertions** avec
> la suite bridge. Cas couverts : un reçu client ne produit **pas** un ticket cuisine (et réciproquement) ; un
> paiement `pending`/`failed` n'est **jamais** compté comme encaissé (`*** NON ACQUITTE ***` + reste à payer) ;
> mentions légales par juridiction (FR → TVA intracommunautaire, TR → VKN, CEMAC/CEDEAO → N° contribuable) et
> **aucune mention inventée** sans identifiant fiscal configuré ; total groupe = somme des lignes ; chaque ligne ne
> contient que ses propres opérations ; panier moyen pondéré par le volume ; succursale sans activité listée à zéro ;
> responsable scopé ne voit que ses succursales ; un paramètre de requête ne peut pas élargir le périmètre ;
> employé sans permission → **403** ; consolidation **sans effet de bord** (données identiques avant/après) ;
> isolation cross-tenant. **Preuve d'exécution** : `CI=true php artisan test` → **30 passed / 81 assertions** ;
> sur le code d'avant correctif, **5 des 11 tests de reçu échouent** ; PHPStan strict niveau 8 → **0 erreur** ;
> `pint` → **OK** ; `check-openapi-route-coverage.py` → **exit 0**, y compris `--strict-staleness`.
> **Limite assumée** : les écrans Vue de la vue groupe relèvent d'un périmètre front séparé (comme #8521) et ne
> sont pas inclus dans ce lot backend.
> **MAJ 2026-10-27 — HospitalityManager, HOSP-005 (#7947, BC-32) : gestion locative.**
> Surface **API** (`api/routes/modules/hospitality_manager.php`, module HospitalityManager) : **8 routes** ajoutees et
> documentees dans `api/openapi.yaml` — `GET|POST /hospitality/properties/{property}/leases`,
> `GET|PATCH /hospitality/leases/{lease}`, `POST /hospitality/leases/{lease}/terminate`,
> `POST /hospitality/leases/{lease}/generate-periods`, `GET /hospitality/rent-payments`,
> `POST /hospitality/rent-payments/{payment}/record`. Tenant re-verifie sur chaque route (404 fail-closed).
> Comportements reels documentes plutot que lisses : **`billing_day` ramene au dernier jour du mois** (un bail « au 31 »
> echu en fevrier tombe le 28, jamais reporte en mars) ; **`late` est DERIVE et recalcule a la lecture** — aucune
> commande planifiee ne conditionne la justesse du statut ; **un encaissement qui depasse le du est REFUSE (422)**, jamais
> tronque ; **un bail se resilie, il ne se supprime pas** (aucune route DELETE) et devient immuable une fois terminal ;
> **la generation d'echeances est idempotente** par `UNIQUE(lease_id, period)` et s'arrete a `ends_on`.
> Codes d'erreur verifiables : `INVALID_LEASE_TRANSITION` (409), `RENT_AMOUNT_EXCEEDS_OUTSTANDING` (422),
> `RENT_ALREADY_SETTLED` (422), `RENT_AMOUNT_INVALID` (422).
> Scenarios automatises : `php artisan test tests/Feature/Hospitality` (**106 tests / 408 assertions**),
> `dev-hub/tools/check-openapi-route-coverage.py --strict-staleness` (exit 0) et
> `dev-hub/tools/check-i18n-catalog-parity.sh` (4 langues). Gouvernance : `pint --test` PASS, PHPStan niveau 8 `No errors`.
> **Limite assumee** : la flotte Flutter n'est pas concernee (module backend) ; aucune verification manuelle de l'UI
> metier n'a ete faite — l'ecran locatif n'existe pas encore.

> **MAJ 2026-10-26 — Growth & Search Intelligence (GSI) : contrat OpenAPI des 26 routes du module (issues #8512, #8513, #8515, #8516, #8517, #8518, #8522).**
> Surface **API (`api/routes/modules/search_intelligence.php`, module SearchIntelligence, BC GROWTH)** : les **26 routes**
> du module sont desormais **documentees** dans `api/openapi.yaml` (elles etaient mergees sans contrat, ce qui faisait
> echouer le check requis `Route -> OpenAPI coverage guard`). Prefixe `/api/v1/platform/search-intel`, garde
> `auth:super_admin_api` portee par le groupe `platform`, permission route par route : **lecture** `search_intel.view`,
> **ecriture** `search_intel.manage`. Aucune route n'est exposee a un tenant (agregats cross-tenant par nature : le parc
> de sites public est unique ; un token Sanctum employee n'a pas le guard `super_admin_api` -> 401 systematique).
> Comportements reels documentes plutot que lisses : **AEO** — revision humaine obligatoire, la validation **fige** la
> reponse, workflow `draft -> submitted -> approved -> published`, `to-update` renvoie une reponse publiee en revision ;
> **GEO** — l'historique des checks est **immuable** (aucun PATCH/DELETE expose), methode de preuve et date obligatoires ;
> **contenu** — `/content/export` declare avant `/content/{content}` pour ne pas etre capture par le parametre de route,
> export en `text/csv` ; **concurrents** — une observation sans source datee est refusee (422) ; **SEO** — transition non
> autorisee par l'etat courant -> 409 ; **scan** — refuse de tourner sans cible declaree (`SEARCH_INTEL_SCAN_BASE_URL`),
> 409 plutot qu'une URL devinee.
> Scenarios automatises : `dev-hub/tools/check-openapi-route-coverage.py --strict-staleness` (garde de couverture, exit 0,
> **0 nouveau drift**, **0 nouveau drift de nom de parametre**) et `dev-hub/tools/test_openapi_route_coverage_orphans.py`
> (**13/13 verifications**). Gouvernance : `check-bounded-context-registry.sh` exit 0 (38 BCs, SearchIntelligence rattache
> a GROWTH), `check-route-owner-guard.sh` exit 0, `check-env-example-parity.sh` exit 0 (451 cles).
> **Limite assumee** : aucun PHP ni `vendor` dans l'environnement d'execution — `phpunit`/`pint` non lances localement ;
> l'execution reelle est laissee aux checks CI requis.

> **MAJ 2026-10-27 — Restaurant OS, REST-OS-7 : mode hors ligne — idempotence, conflits, reprise (issue #8609).**
> Surface **API** (`api/routes/modules/restaurantmanager.php`, module RestaurantManager) : 5 nouvelles routes —
> `POST /api/v1/restaurant/sync/operations` (pousser un lot d'opérations hors réseau), `GET /api/v1/restaurant/sync/status`,
> `GET /api/v1/restaurant/sync/errors`, `GET /api/v1/restaurant/sync/conflicts`,
> `POST /api/v1/restaurant/sync/conflicts/{conflict}/resolve`. Permissions : `restaurant.server` en écriture,
> `restaurant.reports` pour lire/arbitrer les conflits (arbitrer engage la responsabilité du restaurateur).
> Le périmètre hors ligne est un **registre fermé** (`RestaurantOfflineOperationType`) : toute opération absente est
> **refusée** (`rejected`) et **conservée** avec un code stable, jamais appliquée « au mieux ». `client_operation_id`
> est unique par entreprise (index unique) : le rejeu est **idempotent**. `terminal_id` + `target_entity_type`/
> `target_entity_id` permettent la détection de **conflit inter-terminaux** : deux postes déconnectés ne peuvent pas
> confirmer silencieusement des opérations incompatibles sur la même entité. Encaissements et mouvements de stock
> partent en `manual_review` (aucun écrasement silencieux) ; les opérations additives sont tranchées localement.
> Scénarios automatisés : `tests/Feature/Modules/RestaurantManager/RestaurantOfflineSyncTest.php` (**16 tests**).
> Cas couverts : nouvelle opération en `pending` ; rejeu identique → `replayed: true` et **une seule** ligne en base ;
> même identifiant + contenu différent → conflit d'identifiant ; **deux terminaux déconnectés avec des contenus
> incompatibles sur la même entité → conflit, les deux valeurs conservées, aucun écrasement** ; deux terminaux
> confirmant le **même** contenu → pas de conflit (convergence) ; le **même** terminal peut corriger sa séquence ;
> encaissement divergent → `manual_review` ; mouvement de stock divergent → `manual_review` ; opération additive →
> résolution locale ; opération visant une entité sans la nommer → refusée (fail-closed) ; opération hors registre →
> `rejected` + visible dans l'historique des erreurs ; conflits visibles puis résolus explicitement ; conflit déjà
> résolu → jamais re-résolu ; opération en échec → reste visible et cesse d'être rejouée après 5 tentatives ;
> isolation par entreprise (une opération d'un autre tenant n'est ni visible ni modifiable) ; résumé d'état de la file.
> **Preuve d'exécution** : `CI=true php artisan test` → **16 passed / 48 assertions** ; PHPStan strict niveau 8 →
> **0 erreur** ; `pint` → **OK** ; `check-openapi-route-coverage.py` → **exit 0**, y compris `--strict-staleness`.
> **Limite assumée** : le client local (file d'attente sur le poste, écran des opérations en attente) relève du front
> et n'est pas inclus dans ce lot backend.

> **MAJ 2026-10-24 — Restaurant OS, REST-OS-5 : UI impression de l'écran cuisine (issue #8607).**
> Surface **front/web** (`src/app/(dashboard)/restaurant/kitchen/page.tsx`) : l'écran cuisine affiche désormais un **bandeau d'état
> d'imprimante** (prête / hors ligne / non configurée) et permet la **réimpression** d'un ticket.
> L'état est **dérivé des travaux d'impression** de la branche (`GET /restaurant/print-jobs?branch_id=X`) — le bridge
> `GET /restaurant/printing/bridge/health` est authentifié par jeton d'appareil et n'est pas exposé au navigateur. Dérivation
> dans `front/web/src/lib/restaurant/printer-status.ts` : `ready` (au moins un `printer_ref`, aucun ticket bloqué), `offline`
> (ticket `pending`/`claimed` > 5 min sans accusé), `not_configured` (aucun `printer_ref`) — **fail-closed**, jamais `ready`
> sans preuve. Réimpression = `POST /restaurant/print-jobs/{id}/requeue` → **nouvelle révision** côté serveur (jamais
> automatique). i18n : 22 clés `restaurant.printing.*` dans les 4 catalogues partagés (fr/en/ar/tr), propagées aux cibles
> web, admin-dashboard, mobile (ARB) et backend.
> Scénarios automatisés : `front/web/src/lib/restaurant/__tests__/printer-status.test.ts` (10 cas) et
> `front/web/src/app/(dashboard)/restaurant/kitchen/__tests__/restaurant-kitchen-page.test.tsx` (9 cas, dont les 3 états et
> les deux actions de réimpression). Preuve : `jest` 19/19, `tsc --noEmit` exit 0, `eslint` exit 0,
> `shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`.

> **MAJ 2026-10-24 — Business OS, écart O-03 : le provisioning superadmin crée l'établissement principal (issue #8623).**
> Surface **API (`api/app/Http/Controllers/Web/PlatformCompanyController.php`, module Platform)** : `POST /api/v1/platform/companies`
> accepte désormais `site_name` (`nullable|string|max:150`) et sa réponse expose `primary_site_id`.
> `CompanyProvisioningService::provisionSharedCompany()` crée l'établissement principal **dans la même transaction** que
> l'entreprise (`code = 'PRINCIPAL'`, `site_type = 'office'`, `status = 'active'`) — un tenant ne peut plus naître sans lieu
> d'exploitation (aucun `site_id` à référencer pour le pointage géolocalisé, le stock ou une vente). Idempotence par
> `company_id` : un rejeu de provisioning retourne l'établissement existant au lieu d'en créer un second. Le nom vient de
> `site_name` s'il est fourni, sinon du nom de l'entreprise (le contrat « payload minimal » de l'app mobile reste valide).
> Scénarios automatisés : `api/tests/Feature/PlatformCompanyProvisioningTest.php` (+3 cas : création nominale — exactement
> 1 site, nom/code/statut, `primary_site_id` cohérent ; payload sans `site_name` → nom = entreprise ; idempotence du rejeu —
> même id retourné, 1 seul site en base).
> **Limite assumée** : aucun PHP ni `vendor` dans l'environnement d'exécution — `phpunit`/`pint`/`phpstan` non lancés
> localement ; l'exécution réelle est laissée aux checks CI requis.

> **MAJ 2026-10-17 — Business OS, Lot 6 : console de provisionnement superadmin — PR #8668.**
> Surface **API (`api/routes/api.php`, module Platform)** : nouvelle route
> `GET /api/v1/platform/provisioning` (`PlatformProvisioningController`, middleware
> `platform.permission:companies.view`) — étapes de provisionnement franchies par tenant
> (`blocked_no_site` / `site_ready` / `onboarding_started` / `operational`), erreurs d'onboarding
> avec **email masqué** (minimisation RGPD) et message borné à 300 caractères, tenants sans
> établissement, catalogue des verticales avec leur maturité réelle. Faits de provisionnement
> uniquement, **aucun agrégat métier client**. Documentée dans `api/openapi.yaml`
> (`/platform/provisioning`).
> Surface **API (module EdgeSync)** : `GET /api/v1/edge-node/{nodeId}/sync-diagnostic` — file de
> synchronisation par statut, âge du plus ancien item en attente, échecs et conflits **avec leur
> cause** ; le heartbeat ne masque plus les `failed`/`conflict`. Colonnes `idempotency_key`,
> `last_error`, `last_attempt_at`, `conflict_at` sur `sync_queue` (migrations miroir tenant + edge).
> Documentée dans `api/openapi.yaml`.
> Scénarios automatisés : `api/tests/Feature/Platform/PlatformProvisioningApiTest.php`
> (**6 tests / 65 assertions**), `api/tests/Feature/EdgeSync/EdgeSyncDiagnosticsTest.php` +
> `EdgeSchemaParityTest.php` (**6 tests / 47 assertions**), `tests/Feature/BusinessOs`
> (**27 tests / 76 assertions**, non-régression). Garde de couverture OpenAPI
> (`check-openapi-route-coverage.py --strict-staleness`) → **exit 0**.

> **MAJ 2026-10-20 (#3) — passerelle publique : capacités métier déclarées par le backend `meta.actions` (PR #8763, issue #8761).**
> Le frontend portait un `BOOKING_TYPES` codé en dur : il dérivait dès qu'une verticale changeait de capacité et pouvait
> afficher un bouton inopérant. La source de vérité est désormais **le backend** : `PublicDiscoverableProvider::supportedActions()`
> (nouvelle méthode du contrat) déclarée par chaque verticale, agrégée par `PublicDiscoveryService::actionsByType()` et exposée
> dans `meta.actions`. Valeurs actuelles — `restaurant` : `contact`,`order`,`booking` ; `showcase` : `contact` ;
> `hospitality_property` : `contact`,`booking`. Aucun moteur universel, aucun service dupliqué : le CTA pointe vers le flux
> métier réel déjà en place (`POST /api/v1/restaurant/public/orders`, fiche publique d'hébergement). Fail-closed : sans
> `meta.actions`, le frontend n'affiche **aucune** action métier ; un type sans action déclarée affiche l'état explicite
> « indisponible » jamais un bouton mort. Ajout d'un CTA `order` distinct du `booking`.
> Scénarios automatisés : `api/tests/Feature/Platform/PublicDiscoveryTest.php` (+2 cas : `meta.actions` réel par type ;
> couverture de tous les `meta.types`) ; `front/web/src/app/decouvrir/__tests__/discovery-explorer.test.tsx`
> (+4 cas : CTA depuis les actions serveur, aucun CTA si actions vides, **fail-closed sans `meta.actions`**, réservation
> limitée aux verticales qui la déclarent).
> **Résultats réels** : `php artisan test --filter=PublicDiscovery` **9/9 (47 assertions)** ; `jest src/app/decouvrir`
> **20/20 (3 suites)** ; `tsc --noEmit` **0 erreur** ; `eslint --max-warnings 0` **0 warning** ; `check:mojibake` / `check:orphans` /
> `check:french-copy` **OK** ; `validate.js` → `I18N_VALIDATION_OK (4 locales)`.

> **MAJ 2026-10-20 (#2) — passerelle publique : contact client → professionnel `POST /api/v1/public/contact-requests` (PR #8763, issue #8760).**
> Surface **backend (`api`) + web grand public (`front/web`)** : le CTA « Contacter » de `/decouvrir` ouvre un formulaire
> public qui route vers le **tenant propriétaire** du profil. Réutilisation stricte de l'existant — aucun moteur nouveau :
> contrat `PublicProfileResolver` + `PublicProfileLocator` (même inversion de dépendance que `PublicDiscoverableProvider`),
> gardes fail-closed **identiques** à la découverte (`status=published`, `is_public`, société non `suspended`/`expired`,
> feature verticale active), flux Événement → listener calqué sur `CatalogInquiryReceived` (lead CRM BC-11 + notification
> BC-13 via `CommunicationService`), idempotence par `idempotency_key` unique. Table **plateforme** `public_contact_requests`
> (schéma public, **sans `company_id`** : le visiteur n'appartient à aucun tenant, comme `travel_customer_accounts`) ;
> le tenant est résolu **côté serveur**, jamais accepté en entrée. Séparation stricte avec Léa : aucune table `ai_*`,
> aucun service IA. Anti-spam : honeypot + `throttle:shop-public`. RGPD : consentement horodaté, IP **hashée**, rétention bornée.
> Scénarios automatisés : `api/tests/Feature/Platform/PublicContactRequestTest.php` (**10 cas** : acceptation + lead CRM
> tenant-scopé, notification manager, **404 uniforme** pour profil `draft`/feature absente/slug inexistant, société
> suspendue, **isolation cross-tenant** (2 tenants, aucun lead ni notification chez le non-visé), **aucune écriture `ai_*`**,
> rejeu idempotent sans doublon, `target_type` inconnu → 422, consentement manquant → 422, honeypot → succès factice sans
> persistance) ; `front/web/src/app/decouvrir/__tests__/contact-dialog.test.tsx` (**4 cas** : envoi avec **seuls**
> `target_type`/`target_slug` (aucun `company_id`), 404 → état indisponible **sans faux succès**, panne réseau → erreur
> réessayable, **même clé d'idempotence** conservée entre deux tentatives).
> **Résultats réels** : `php artisan test --filter=PublicContactRequestTest` **10/10 (37 assertions)** ;
> `jest src/app/decouvrir` **17/17 (3 suites)** ; `tsc --noEmit` **0 erreur** ; `eslint src --max-warnings 0` **0 warning** ;
> `check:mojibake` / `check:assets` / `check:orphans` / `check:french-copy` **OK** ; `validate.js` → `I18N_VALIDATION_OK (4 locales)` ;
> `check-i18n-catalog-parity.sh` **OK** ; `check-i18n-diff.js main HEAD` **aucune chaîne hardcodée nouvelle**.

> **MAJ 2026-10-20 — passerelle publique « Leopardo Public » : page `/decouvrir` sur `GET /api/v1/public/discover` — PR #8763.**
> Surface **web grand public (`front/web`)** : nouvelle page SSR indexable `/decouvrir` (recherche métier/service/nom,
> ville, catégorie, pagination) consommant l'agrégateur cross-verticale **déjà existant** (`PublicDiscoveryService`,
> SUPERAPP-P0 #8611) — **aucun BC créé, aucun fichier backend modifié**. Catégories dérivées de `meta.types` ;
> géolocalisation **sur action explicite** avec repli saisie manuelle ville/zone (aucune collecte en arrière-plan,
> position jamais dans l'URL SSR) ; chaque résultat pointe vers la fiche publique verticale fournie par l'API
> (`item.url`) ; CTA réservation uniquement pour les verticales qui la prennent en charge, sinon état explicite.
> Surface **i18n** : 31 clés `discovery.*` dans `shared/i18n/locales/{fr,en,ar,tr}.json`, propagées par
> `sync-web`/`sync-mobile`/`sync-backend` — **aucun catalogue généré modifié à la main** ; les ARB mobile reçoivent
> les mêmes clés par propagation automatique (d'où la mise à jour de ce registre, exigée par la garde de gouvernance
> dès qu'une surface `front/mobile_apps/` ou `front/admin-dashboard/` bouge).
> Scénarios automatisés : `front/web/src/app/decouvrir/__tests__/public-discovery-api.test.ts` (**7 cas** : query vide,
> encodage `q`/`city`, `type` inconnu **jamais transmis** (l'API répond 422), type canonique transmis, rayon borné et
> envoyé seulement avec une position, `per_page` plafonné à 50, `page=1` omis) ;
> `front/web/src/app/decouvrir/__tests__/discovery-explorer.test.tsx` (**6 cas** : rendu multi-verticales, lien de sortie
> propre à chaque verticale, état vide, état erreur + réessai, **aucun identifiant interne** dans le HTML rendu,
> action de réservation présente uniquement pour les verticales qui la supportent). **Résultats réels** :
> `jest src/app/decouvrir` **13/13** ; `jest src/modules/vitrine src/app/restaurants src/app/__tests__`
> **713/713 (66 suites)** ; `tsc --noEmit` **0 erreur** ; `eslint src --max-warnings 0` **0 warning** ;
> `check:mojibake` / `check:assets` / `check:orphans` / `check:french-copy` **OK** ;
> `shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)` ; `check-i18n-catalog-parity.sh` → parité
> fr/en/ar/tr ; `check-i18n-diff.js main HEAD` → aucune chaîne hardcodée nouvelle ; `next build` **compilé**
> (`/decouvrir` dans `app-path-routes-manifest.json`).
> **Non couvert par tests** : la phase « Collecting page data » du build n'a pas pu s'exécuter dans le sandbox
> (cgroup 2 Gio, 47 workers → OOM) — la compilation et le typecheck passent, la génération statique complète reste
> à valider par la CI du dépôt ; les parcours E2E navigateur (géolocalisation réelle, refus d'autorisation) ne sont
> pas exécutés localement.

> **MAJ 2026-10-19 — #8741, BC-38 Paiements : permissions dédiées payments.view et payments.manage.**
> Surface **API (`api/app/Core/Tenant/Domain/Enums`)** : création de `PlatformPermission::PaymentsView` et
> `PlatformPermission::PaymentsManage`, intégration à `PlatformRole::permissions()` pour `Finance` (avec `Admin`
> et `SuperAdmin`), restriction des endpoints Superadmin `/api/v1/platform/payments/*` dans `api/routes/api.php`.
> Scénarios automatisés : `api/tests/Feature/Platform/PlatformPermissionMatrixDeploymentTest.php` (+1 test dédié
> `test_payments_endpoints_require_payments_view_and_manage`, 9 routes vérifiées dans le DataProvider, assertions
> de matrice pour tous les rôles plateforme).
>
> **MAJ 2026-10-17 — #8652, #8653, #8654, #8655, Travel OS : sièges physiquement absents, cohérence disposition ↔ inventaire, rafraîchissement du plan — PR #8656.**
> Surface **API (`api/app/Modules/TravelAgency`)** : `SeatLayout` accepte `absent_seats` (entiers positifs, uniques,
> bornés par la capacité) et expose `sellableCapacity()` ; `GenerateTripSeatsAction` ne crée **aucune** ligne
> `travel_trip_seats` pour un siège physiquement absent — l'inventaire correspond au bus réel, pas au nombre de
> places déclaré. Nouvelle `ValidateSeatLayoutCoherenceAction` (lecture seule) : refus **422** motivé d'une
> disposition incohérente, jamais de correction silencieuse ; refuse aussi de rendre absent un siège **déjà
> réservé**, en listant les sièges en conflit. `StoreTravelVehicleRequest` / `UpdateTravelVehicleRequest` valident
> `seat_layout.absent_seats` (entiers, distincts). Migration **idempotente** `2026_10_17_140000_8652` :
> `absent_seats` vit dans le JSONB `seat_layout` existant, aucune colonne nouvelle, aucune ligne réécrite.
> Surface **web grand public (`front/travel-web`)** : `buildSeatMapLayout` reconstruit la séquence **physique**
> complète quand le véhicule déclare des sièges absents — chaque siège absent occupe sa place réelle en case non
> cliquable, au lieu d'être omis (ce qui **décalerait** tous les sièges suivants) ; état `absent` avec symbole
> dédié, libellé texte et style barré (jamais la couleur seule) ; `resolveSeatLayout` normalise `absent_seats`.
> `booking-flow.tsx` rafraîchit périodiquement le plan (30 s), annule au démontage, et **désélectionne + signale**
> un siège devenu indisponible — aucun temps réel simulé, la disponibilité définitive reste tranchée par le
> serveur à la confirmation.
> Surface **web admin (`front/admin-dashboard`)** : `TravelSeatMap.vue` rend les sièges absents (case non
> cliquable, légende conditionnelle) ; `TravelBookingsView.vue` affiche un bandeau `role="note"` signalant qu'un
> changement de disposition **ne déplace pas** les passagers déjà réservés.
> Surface **i18n** : sources `shared/i18n/locales/{fr,en,tr,ar}.json` éditées puis propagées par
> `sync-web`/`sync-backend`/`sync-mobile` — **aucun catalogue généré modifié à la main**. Les ARB mobile reçoivent
> `travelSeatsStateAbsent` / `travelSeatsLayoutnotice` (propagation automatique du catalogue partagé).
> Scénarios automatisés : `api/tests/Feature/Travel/TravelAbsentSeatsTest.php` (**12 tests / 24 assertions** :
> `sellableCapacity`, siège absent hors capacité → disposition inexploitable, inventaire sans siège absent,
> véhicule non configuré inchangé, refus 422 hors capacité / doublon, refus de rendre absent un siège réservé avec
> liste des conflits, acceptation d'un siège absent libre, véhicule non configuré accepté sans géométrie) ;
> `front/travel-web/src/lib/seat-layout.test.ts` (**+4 cas** : siège absent à sa place réelle sans décalage,
> aucune case absente sans déclaration, normalisation, forme inexploitable ignorée). Suites Travel : **40/40
> verts** ; `travel-web` vitest **37/37** ; PHPStan niveau 8 → **No errors** ; idempotence de la migration vérifiée
> sur la base réelle. **Non-régression mesurée** : `tests/Feature/Travel` complet comparé à un worktree propre de
> `origin/main` → **16 erreurs / 83 échecs des deux côtés**, +12 tests (les nouveaux) : **0 régression**.

> **MAJ 2026-10-17 — vague 6 (correctif a11y), vitrine : constellation atteignable au clavier, focus restitué à l'étoile.**
> Surface **web (`front/web/src/modules/vitrine/components/hero`)** : les étiquettes d'étoiles de `HeroBusinessOS3D`
> passent de `<div>` décoratifs (`pointer-events-none`, aucun `tabindex`) à de **vrais `<button>` focusables**
> (`aria-label`, `tabindex 0`, anneau `focus-visible`) — la fiche s'ouvre au clavier (Entrée/Espace) comme à la
> souris ; le survol souris **ou** le focus clavier allume l'étoile ; une étiquette hors cadre passe en
> `visibility:hidden` + `tabindex -1` (plus de boutons invisibles dans l'ordre de tabulation) ; `aria-hidden` est
> retiré en mode interactif (il aurait masqué de vrais contrôles) ; `HeroScene3DPanel` donne `tabindex -1` à la
> scène, cible de restitution du focus quand la fiche a été ouverte à la souris (l'étoile est un pixel de canvas).
> **Défaut mesuré en navigateur sur `main` (7859b93c4)** : aucun chemin clavier vers la fiche, focus retombant sur
> `<body>` à la fermeture. Scénarios automatisés : nouveau
> `front/web/src/modules/vitrine/components/hero/__tests__/HeroScene3DPanel-a11y.test.tsx` (**4 cas** : étiquette
> focusable par solution, ouverture clavier + fermeture Échap, scène `tabindex -1`, `role=dialog` + `aria-modal`).
> Suite vitrine complète : **57 suites / 662 tests** verts. Aucune clé i18n ajoutée, aucun catalogue généré modifié.

> **MAJ 2026-10-17 — vague 6, vitrine : direction artistique premium du héros `stage`.**
> Surface **web (`front/web/src/modules/vitrine` + `front/web/src/app/globals.css`)** : couche de profondeur
> (`.hero-stage-base` bleu nuit/graphite, `.hero-stage-halo` derrière la scène, `.hero-stage-vignette`, voile
> `.hero-stage-title-scrim`) ; pile inchangée et explicite — cartes `z-[1]` < titre `z-[5]` < constellation `z-10`
> < vignettage `z-[11]` < CTA `z-20` ; arc géographique recalé (`--geo-r: min(30vw, 21vh)`, `--geo-apex: 54%`)
> pour que son sommet tombe sur le cœur de la scène et non sur la phrase ; `HeroScene3DPanel` porte la scène à
> 86 % de la hauteur pour rapprocher le CTA unique ; indicateur de défilement retiré du layout `stage` (il occupait
> exactement la place du CTA). Scénarios couverts par le nouveau `HeroStageDepth.test.tsx` (9 cas) : présence et
> `aria-hidden` des trois plans, ordre des couches titre/scène/vignettage, absence de l'indicateur, règles CSS du
> fond (dégradés + bleu nuit `rgb(8 14 26)`), du halo et du vignettage, neutralisation de `hero-halo-breathe` hors
> `no-preference`, calage de l'arc (`--geo-apex`, `--geo-r`) et courbe d'échelle `0.68 → 1 → 0.68`. Suite vitrine
> complète : **56 suites / 658 tests** verts. Aucune clé i18n ajoutée, aucun catalogue généré modifié.

> **MAJ 2026-10-17 — #8638, vitrine : retours vague 5 (fiche accessible, CTA unique, cartes derrière la constellation) — PR #8637.**
> Surface **web (`front/web/src/modules/vitrine`)** : `HeroSolutionsCTA` ne rend plus qu'**un seul** lien
> (« Découvrir nos solutions » → `/packs`, `?lang=` préservé), rendu par `HeroScene3DPanel` donc **sous** la
> scène ; `SolutionCard` passe en `createPortal(document.body)` avec overlay `fixed inset-0 z-[100]`
> (fermeture X / fond / Échap, focus piégé puis restitué à l'étoile) ; `GeoBackdrop` passe en `z-[1]`
> (11 cartes en demi-cercle, continents puis pays, intérieur vide, échelle 0,68→1→0,68) ; pile explicite
> cartes `z-[1]` < titre `z-[5]` < constellation `z-10` ; constellation agrandie (échelle 3D 1,12→1,3) ;
> libellés d'étoiles bornés à 15 % du cadre. Copie allégée : `hero3d.hint` (« Modules to explore »),
> titre/sous-titre CTA et réassurance commerciale retirés ; `nav.packs` → « Pack ».
> Surface **i18n** : sources `shared/i18n/locales/{fr,en,tr,ar}.json` éditées puis propagées aux cibles
> générées (`sync-web`, `sync-mobile`, `sync-backend`) — **aucun catalogue généré modifié à la main**.
> Scénarios automatisés : `front/web/src/modules/vitrine/components/hero/__tests__/mission-leopardo.test.tsx`
> (fiche : ouverture, fermeture X/fond/Échap, focus piégé et restitué ; CTA unique ; cartes derrière la
> constellation) — **55 suites / 649 tests verts** sur `src/modules/vitrine`.
> Vérifié localement : `npx tsc --noEmit` exit 0, `npx eslint src/modules/vitrine --max-warnings 0` exit 0,
> gardes `check:french-copy` / `check:mojibake` / `check:orphans` / `check:assets` vertes.
> `next build` **non concluant en local** (exit 137 — OOM, cgroup 2 Gio du sandbox) : à valider en CI.
> Surface **API** : aucun changement de route, de contrôleur ni de contrat.
> **MAJ 2026-10-17 — #8584, #8585, #8586, #8578, Fuel Station OS : cle d'idempotence du lot de releves, test outbox sans consommateur, endpoints dedies resolve/close.**
> Surface **API (api/app/Modules/FuelStation/Interfaces/Api/V1/Controllers/FuelIncidentController.php)** :
> les endpoints dedies `POST /fuel-station/incidents/{incident}/resolve` et `.../close` n'exigent plus
> les notes (`RESOLUTION_NOTES_REQUIRED` / `CLOSURE_NOTES_REQUIRED` supprimes) — l'exigence reste portee
> par le workflow strict `POST /fuel-station/incidents/{incident}/transition` (cible `resolved` sans notes
> → 422). Les deux chemins sont desormais **satisfaisables simultanement** ; aucune route ajoutee, aucun
> contrat de reponse modifie.
> Surface **API (api/app/Modules/FuelStation/Interfaces/Api/V1/Requests/SyncFuelReadingsRequest.php)** :
> la cle d'idempotence du **lot** de releves recoit la meme contrainte que le releve unitaire
> (`StoreMeterReadingRequest`) — `regex:/^[A-Za-z0-9\-_.]{8,191}$/`. Une cle trop courte provoquait des
> **collisions de deduplication** (deux releves distincts ecrases l'un par l'autre, donc des releves de
> compteur perdus silencieusement) ; hors format → 422.
> Surface **API (api/app/Modules/FuelStation/Infrastructure/Services/FuelIncidentService.php)** :
> `assign()` conserve `in_progress` — **contradiction de test documentee, non contournee** :
> `FuelIncidentApiTest:149` attend `in_progress` et `:257` attend `assigned` pour la **meme** operation,
> aucune implementation ne peut satisfaire les deux (arbitrage produit rattache a #8578).
> Scenarios automatises : `tests/Feature/Fuel/FuelOutboxApiTest.php`
> (`test_dispatch_without_consumer_dead_letters_and_can_retry` substitue desormais un registre de
> consommateurs **vide** pour ce test uniquement — la premisse « aucun consommateur enregistre » etait
> fausse, `FuelStationServiceProvider::boot` enregistre `FuelAccountingOutboxConsumer` ; le chemin
> dead-letter est donc reellement exerce **sans desenregistrer un consommateur de production**),
> `tests/Feature/Fuel/FuelReadingSyncApiTest.php` (cle d'idempotence trop courte → 422) et
> `tests/Feature/Fuel/FuelIncidentApiTest.php` (resolve/close sans notes → 200).
> Verifie localement (PHP 8.4.26 + PostgreSQL 15.19 + PostGIS 3, `CI=true`) : suite Fuel complete
> **266 tests / 1063 assertions / 11 echecs** contre un baseline de **266 / 1064 / 13** — diff des listes
> numerotees : seuls les **2 tests corriges**, **aucun ajout**, **0 regression**, aucun test desactive.
> PHPStan strict niveau 8 sur `app/Modules/FuelStation` → `[OK] No errors` ; `pint --test` sur les
> 4 fichiers du lot → PASS ; garde Route → OpenAPI → exit 0 ; garde de parite MVP → OK (350 tables).
> Surface **docs** : `CHANGELOG.md` (entree dans `[Unreleased]` existant, aucun nouveau header).
>
> **MAJ 2026-10-17 — #8633, mission Business OS : statut hors-ligne honnête dans le centre « Mes logiciels » (gap F-01).**
> Surface **web (`front/web/src/lib/software-catalog.ts`)** : le booléen `offline` purement déclaratif
> est remplacé par `OfflineMode = 'verified' | 'implemented' | 'absent'`. Vérification du câblage réel :
> `/restaurant/kitchen` et `/commerce/pos` passent par `dispatch()` de `useOfflineSync` (file réelle),
> le kiosque ZKTeco possède un pont local `/local/punch` ; en revanche `/restaurant/pos`, `/kiosk` et
> `/fuel` émettent leurs POST **directement** — ils ne revendiquent plus de continuité hors-ligne.
> `verified` exige une référence de scénario CI, sinon retombe fail-closed sur `implemented` ;
> `absent` n'affiche **aucun** badge (`isOfflineClaimed()` centralise la règle, consommée par
> `/mon-logiciel`). Résultat : 3 apps `implemented`, 9 `absent` — **recul de promesse assumé**.
> Scénarios automatisés : `front/web/src/lib/__tests__/software-offline-honesty.test.ts`
> (6 cas : aucun badge pour `absent`, `verified` sans preuve refusé, liste fermée des apps revendiquant
> le hors-ligne = `commerce-pos`, `desktop-attendance`, `restaurant-kds`, et les trois surfaces à POST
> directs ne revendiquent rien) plus `software-catalog.test.ts` (10 cas) et
> `front/web/src/app/(dashboard)/mon-logiciel/__tests__/page.test.tsx` (6 cas) — **16/16 + 6/6 verts**.
> Vérifié localement : `npx tsc --noEmit` exit 0, `npx eslint` exit 0 sur les 3 fichiers touchés,
> `check-web-design-tokens.sh` vert, `check-i18n-catalog-parity.sh` vert (4 langues).
> Surface **i18n** : clés `software.offlineBadgeVerified` et `software.offlineImplementedHint` ajoutées
> dans `shared/i18n/locales/*.json` puis propagées aux cibles générées (`sync-web`, `sync-backend`,
> `sync-mobile`) — voir la note du même jour dans `SCENARIOS_TEST_MOBILE_FLUTTER.md`.
> Surface **API** : aucun changement de route, de contrôleur ni de contrat.
>
> **MAJ 2026-10-17 — #8603-#8610, Restaurant OS : impression thermique ESC/POS + RBAC d'impression.**
> Surface **API (api/routes/modules/restaurantmanager.php)** : 11 routes ajoutees, toutes
> documentees dans `api/openapi.yaml` (garde Route -> OpenAPI, drift 0).
> **4 routes tenant** (`auth:sanctum` + tenant + `api.manager`) : `POST /restaurant/orders/{order}/print-jobs`,
> `GET /restaurant/print-jobs`, `GET /restaurant/print-jobs/{job}`,
> `POST /restaurant/print-jobs/{job}/requeue` — permissions `restaurant.print_jobs.operate`
> (cuisine/service) et `restaurant.print_jobs.manage` (direction/gerance).
> **7 routes bridge** (`/restaurant/printing/bridge/*` : health, jobs, claim, ack, fail,
> payload, preview) — **auth dediee** par jeton partage **hache SHA-256** en variable
> d'environnement (`X-Restaurant-Print-Bridge-Token`) + `X-Company-Id`, **fail-closed 404**
> si `RESTAURANT_PRINT_BRIDGE_ENABLED` n'est pas true ou si le hash est absent ; **aucun
> acteur Sanctum** sur ces routes (allowlist explicite du garde
> `check-vertical-controller-policies`, avec justification dans le script).
> **Invariants couverts** : idempotence d'enfilement (UNIQUE `company_id, order_id,
> ticket_kind, revision` — double POST -> un seul travail), reclamation **atomique**
> (second claim -> 409), `printed` **uniquement** sur accuse du bridge, `attempts`
> incremente a chaque tentative, 404 cross-tenant sur les 11 routes.
> **Scenarios de test** : `tests/Unit/Restaurant/EscPosOrderTicketRendererTest.php`,
> `tests/Unit/Restaurant/RestaurantPermissionsTest.php`,
> `tests/Feature/Restaurant/RestaurantPrintJobTest.php`,
> `tests/Feature/Restaurant/RestaurantPrintBridgeTest.php`,
> `tests/Feature/Restaurant/RestaurantPrintJobPersistenceTest.php`.
> **Total : 27 tests / 95 assertions**, executes en local sur PostgreSQL (`CI=true`).
> **Configuration** : `RESTAURANT_PRINT_BRIDGE_ENABLED` (defaut `false`),
> `RESTAURANT_PRINT_BRIDGE_TOKEN_HASH`, `RESTAURANT_PRINT_PAPER_WIDTH` (58|80),
> `RESTAURANT_PRINT_CLAIM_LEASE_MINUTES` — documentes dans `api/.env.example`.
> **Limite connue** : l'impression PHYSIQUE (octets reellement remis a l'imprimante) exige
> du materiel ESC/POS 58/80 mm et le daemon bridge local ; non verifiable en CI.

> **MAJ 2026-10-17 — #8581 + #8583, Fuel Station OS : convention monétaire additive, logo de station et vue comparative inter-stations.**
> Surface **API (api/routes/modules/fuel_station.php)** : trois nouvelles routes,
> documentées dans `api/openapi.yaml` (garde Route → OpenAPI, drift 0) —
> `GET /fuel-station/reports/station-comparison` (manager, `FuelReportPolicy::viewAny`),
> `POST /fuel-station/stations/{station}/logo` et `DELETE /fuel-station/stations/{station}/logo`
> (manager, `FuelStationPolicy::update`, `throttle:fuel-sensitive`).
> **Piège de routage** : `station-comparison` est enregistré **avant** `/reports/{type}` —
> Laravel résout par ordre d'enregistrement, sinon le segment générique capture le chemin
> (404 `SNAPSHOT_TYPE_UNKNOWN`).
> **P1-c — convention monétaire (#8581)** : la bascule destructive des colonnes
> `decimal(14,2)` vers des entiers en unités mineures casserait l'app mobile gelée ; la
> convention cible est donc exposée de façon **additive** — `FuelSale::amountMinor()`,
> `unitPriceMinor()`, `quantityMinor()` (arrondi au centime / au milli-litre) et colonne
> `fuel_sales.currency` (devise ISO 4217 explicite par vente). Les champs historiques
> (`amount`, `unit_price`, `quantity`) ne sont **jamais retirés**.
> **P1-e — logo de station (#8583)** : `fuel_stations.logo_path|logo_disk|logo_url` +
> `FuelStationLogoService`, qui **réutilise le stockage du branding société** (disque
> `public`, chemin par tenant) — aucun stockage parallèle. Chemin toujours préfixé par
> `company_id` ; le logo d'un autre tenant est indiscernable d'un inexistant (404).
> **P1-f — vue comparative inter-stations (#8583)** : `FuelReportingService::compareStations()`
> — une ligne par station du tenant (ventes, quantité, montant, écarts de rapprochement,
> état des cuves, cuves basses) + totaux ; les stations **sans activité sont incluses à zéro**.
> Scénarios PHPUnit : `tests/Feature/FuelStation/FuelStationLot6Test.php`
> (10 cas / 50 assertions — unités mineures exposées sans casser les champs historiques,
> arrondi au centime, upload logo stocké sous le préfixe tenant et retourné, PDF refusé 422,
> isolation tenant du logo (404), suppression du logo (fichier + colonnes), agrégation par
> station avec tri par nom, station muette incluse à zéro, isolation tenant de la comparaison,
> opérateur refusé 403). Non-régression : suite Fuel complète **266 tests / 1064 assertions /
> 13 échecs** contre un baseline de **256 / 1014 / 13** — liste d'échecs strictement identique
> (diff des listes numérotées) : **0 régression**. Colonnes vérifiées en base
> (`information_schema`).
>
> **MAJ 2026-10-17 — BC-24 TRAVEL OS, clôture #8546 / #8547 / #8548 (contrôle billets, impression QR, historique télémétrie).**
> Surface **API** : trois surfaces TravelAgency complétées, **sans reconstruire
> l'existant** (`VerifyTicketAction` #8538, `CheckInTicketAction` #8539,
> `TravelTicketQrCode`, `TravelTicketPdfGenerator`, `RecordVehiclePositionAction`
> #8540, `VehiclePositionFreshness`, `BuildTravelFleetTrackingAction`, PostGIS +
> module core `Geo` réutilisés tels quels).
> **(1) #8546** — `POST /api/v1/travel/tickets/lookup` : recherche **manuelle par
> référence**, secours quand la caméra est indisponible. **LECTURE SEULE** — ne
> consomme jamais le billet, ne divulgue aucun code de contrôle, identité du
> passager réservée à `travel.checkin`, cross-tenant → 404.
> **(2) #8547** — preuve que le QR du billet est **réellement scannable depuis le
> PDF livré** : `TravelTicketQrDecoder` (décodeur QR en PHP pur, vérifie les
> syndromes de Reed-Solomon et **refuse** une image dégradée plutôt que de
> deviner) + `PdfEmbeddedImageExtractor` (lit l'image telle qu'embarquée par
> dompdf : FlateDecode + inversion du prédicteur PNG).
> **(3) #8548** — `GET /api/v1/travel/vehicles/{id}/positions` : **historique des
> positions réellement transmises** (table `travel_vehicle_position_logs`,
> append-only, isolation `company_id`), instantané **et** historique dans la
> **même transaction**, `recorded_at` borné (`before_or_equal:now`,
> `after:-30 days`), **liste VIDE** si aucun dispositif — jamais de points
> fabriqués.
> Scénarios PHPUnit : `api/tests/Feature/Travel/TravelTicketLookupTest.php`
> (9 cas : lecture seule, aucun code divulgué, 403 non habilité, 404
> cross-tenant, statut `void` remonté), `TravelTicketPrintingTest.php` (10 cas :
> QR décodé **depuis le PDF**, charge utile sans PII, payloads distincts,
> refus d'une image illisible/blanche, PDF valide, une seule image couleur),
> `TravelVehiclePositionHistoryTest.php` (17 cas : instantané + historique
> atomiques, horodatage de mesure conservé, date future/trop ancienne refusée,
> source inconnue refusée, coordonnées hors bornes refusées, historique vide
> sans dispositif, ordre antéchronologique, fenêtre temporelle, `limit` plafonné,
> estimation jamais `is_measured`, 404 cross-tenant, 403 non habilité, périmètre
> par véhicule). **36 tests / 88 assertions, 0 échec** (PHP 8.4.26 + PostgreSQL +
> PostGIS + Redis) ; PHPStan strict niveau 8 → 0 erreur ; non-régression
> `tests/Feature/Travel` : `main` 561 succès / 100 échecs → branche **611 succès /
> 100 échecs**, noms des échecs **byte-identiques** (aucune régression).
> **Limites assumées** : scan caméra et impression thermique ESC/POS nécessitent
> un **appareil réel** (aucune compatibilité affirmée) ; le **suivi GPS temps
> réel n'est pas déclaré opérationnel** (aucun fournisseur de télémétrie
> n'alimente le système, aucune position simulée) ; détection de retard non
> livrée. Documentation : `docs/ops/TRAVEL_IMPRESSION_BILLETS.md`,
> `docs/ops/TRAVEL_SUIVI_FLOTTE.md`.
> **MAJ 2026-10-17 — #8579 + #8580, Fuel Station OS : moyens de paiement et annulation compensatoire des ventes.**
> Surface **API (api/routes/modules/fuel_station.php)** : nouvelle route
> `POST /fuel-station/sales/{sale}/cancel` (bloc manager, `throttle:fuel-sensitive`),
> documentée dans `api/openapi.yaml` (garde Route → OpenAPI, drift 0).
> **P1-a — moyens de paiement** : `fuel_sales` ne portait aucune colonne de règlement
> (`source` décrit la provenance de la saisie, pas la nature du règlement) ; migration
> additive/idempotente `2026_10_17_100000_9003` ajoutant `payment_method` (défaut `cash`,
> CHECK `cash|card|account|voucher|other`), `payment_reference` (référence externe opaque,
> jamais un PAN) et l'index de ventilation `(company_id, payment_method)` ; validation
> `StoreFuelSaleRequest` (valeur hors liste → 422) ; colonnes miroir dans
> `CreatesMvpSchema` (garde #5443).
> **P1-b — annulation compensatoire** : `FuelSaleService::cancel()` est une **écriture
> compensatoire** — la ligne d'origine est **conservée** et marquée `cancelled` (aucun
> DELETE), montant/quantité/opérateur restent lisibles ; refusée (422) si la session de
> caisse est déjà `closed`/`approved` ou si la vente est déjà annulée ; ré-incrémente la
> cuve du produit annulé et publie `fuel.sale.cancelled.v1` ; trace `audit_logs` ;
> `FuelSalePolicy::cancel()` réserve l'acte à la supervision (manager), croisé avec
> l'accès ressource-scopé par station (#7600).
> Scénarios PHPUnit : `tests/Feature/Fuel/FuelSalePaymentAndCancellationTest.php`
> (10 cas / 40 assertions — mode de paiement enregistré et exposé, défaut `cash`, valeur
> inconnue rejetée 422, annulation manager sans DELETE avec montant/opérateur conservés,
> événement outbox `fuel.sale.cancelled.v1` publié, opérateur refusé 403, motif obligatoire
> 422, session de caisse clôturée refusée 422, double annulation refusée 422, cross-tenant
> 404). Non-régression : suite Fuel complète **256 tests / 1014 assertions / 13 échecs**
> contre un baseline de **246 / 974 / 13** — liste d'échecs strictement identique
> (0 régression) ; PHPStan strict niveau 8 → `[OK] No errors`.
> **MAJ 2026-10-17 — #8597 (BOS-045), fiches applications du centre « Mon Logiciel ».**
> Surface **web (front/web)** : le hub `/mon-logiciel` expose désormais, pour
> chaque application, une fiche complète (rôle, profils concernés,
> fonctionnalités principales, prérequis, méthode de connexion, permissions
> nécessaires, étapes de mise en service) et un **statut de disponibilité
> dérivé des cibles réelles** (`softwareAvailability()` : `published` /
> `pilot` / `not_distributed`) — jamais déclaré à la main, donc jamais menteur.
> Fiche dépliable accessible (`aria-expanded` / `aria-controls`), texte 100 %
> i18n. Scénarios Jest : `lib/__tests__/software-catalog.test.ts` (10 cas —
> dont statut dérivé, complétude des fiches, absence de cible cliquable pour
> une app non distribuée) et `mon-logiciel/__tests__/page.test.tsx` (6 cas —
> dont rendu de la fiche et badge de disponibilité). Libellés fr/en/ar/tr
> ajoutés dans `shared/i18n/locales/*.json` puis propagés par
> `shared/i18n/sync/*` (web, admin, `api/lang`, ARB mobile) — parité #7089
> vérifiée.
> **MAJ 2026-10-16 — Mission vitrine : constellation, fiche solution, CTA, cartes géo (LEO-VIT-01→05).**
> Surface **web vitrine (front/web)** : constellation = solutions métier réelles
> (`modules/vitrine/data/solution-catalog.ts`, source unique réutilisant `PACK_PAGES`),
> fiche interactive au clic (`hero/SolutionCard.tsx`, `role="dialog"` + focus piégé),
> CTA sous la constellation (`hero/HeroSolutionsCTA.tsx`), cartes géographiques animées
> (`hero/GeoBackdrop.tsx` + `data/geo/map-paths.ts`, `prefers-reduced-motion` respecté),
> entrée « Trade » retirée de la navbar et repositionnée dans `/packs` (route `/trade`
> inchangée). Scénarios Jest : `hero/__tests__/mission-leopardo.test.tsx` (fiche, CTA,
> cartes, non-régression navbar) ; suite vitrine complète 55 suites / 638 tests.
> Surface **admin-dashboard** : correction d'une sur-promesse i18n — la clé
> `packsTravelDesc` (×4 locales) annonçait des « commissions » pour l'agence de voyage
> alors que le module `TravelAgency` n'en porte pas (le modèle `Commission` appartient au
> programme partenaire) ; remplacée par « paiements / règlements des ventes suivis ».
> Source corrigée dans `shared/i18n/locales/*.json` puis propagée par `sync-web.js`
> (catalogues web + admin + `versions.json`), conformément à #4805.
> **MAJ 2026-10-15 — #8476→#8486 (PR #8487), verticale « International Trade OS » (BC-36 TRADE).**
> Surface **API HTTP** (`api/routes/modules/trade.php`, gate `module.trade` fail-closed + `trade.role:*`) :
> noyau commercial **partagé** entre les deux espaces — `GET/POST /v1/trade/rfqs`,
> `POST /v1/trade/rfqs/{rfq}/send` (liens de réponse retournés en clair **une seule fois**),
> `GET /v1/trade/quotes`, `POST /v1/trade/quotes/{quote}/accept` (l'acceptation
> crée la commande), `GET/POST /v1/trade/cost-estimates`, `GET /v1/trade/customs/checklist`,
> et `GET /v1/trade/meta/integrations` (état RÉEL des 4 adaptateurs externes).
> **?direction=incoming|outgoing** sélectionne la vue acheteur/vendeur sur les
> MÊMES objets : pas deux implémentations, et une même entreprise peut importer
> ET exporter sans rôle irréversible. Isolation tenant par `BelongsToCompany` :
> une ressource d'une autre entreprise est **introuvable (404), jamais 403**.
> Honnêteté du calcul : chaque poste porte sa `source`
> (`confirmed|estimated|user_input|unavailable`) et `duty_rate_available` reste
> `false` tant qu'aucune source de tarifs n'est configurée — la capacité est
> INDISPONIBLE, jamais « estimée à 0 ».
> Surface **API superadmin** (`api/routes/api.php`, groupe `/platform`) :
> `GET /platform/trade/overview` (compteurs agrégés par tenant — entreprises
> portant le flag `trade`, répartition par statut des deals/RFQ/offres/commandes)
> et `GET /platform/trade/integrations` (état des adaptateurs + identité du
> manifest). **Compteurs uniquement** : aucun contenu commercial privé (prix,
> offres, messages, documents) n'est exposé à l'administration plateforme.
> Surface **web tenant** (`front/web`) : route protégée `/trade` — onglets
> « Vue d'ensemble », « Sourcing & demandes de prix » (acheteur),
> « Ventes & offres » (vendeur), « Coûts & douane » (avec disclaimer de
> non-responsabilité douanière) ; 403 `MODULE_DISABLED` → état dédié.
> Surface **web admin** (`front/admin-dashboard`) : `views/trade/TradeOverviewView.vue`
> (route `/trade`, nav groupe « Clients & croissance », perm `companies.view`),
> tableau des intégrations avec badge « Opérationnelle » / « Non configurée ».
> Couverture : `api/tests/Unit/Trade/TradeSurveyTest.php` (11 tests — les 3
> critères d'acceptation du périmètre, parité i18n, garde anti-sur-promesse
> `mobile_field`), `TradeVerticalConsistencyTest.php` (conformité manifest,
> données sensibles déclarées, les 3 points d'enregistrement obligatoires dont
> `Company::KNOWN_MODULES`, bijection rôles ↔ permissions),
> `api/tests/Feature/Security/TradeTenantIsolationTest.php` (6 tests d'isolation
> inter-entreprise). **Aucun service payant souscrit, aucune clé inventée** :
> les 4 adaptateurs sont en mode dégradé explicite (`manual`/`null`) et déclarés
> non configurés — voir `docs/architecture/TradeIntegrationAdapters.md`.
> **MAJ 2026-10-13 — #8447 + #8451, « Mon Logiciel » et checklists par profil métier.**
> Surface **web (front/web)** : nouvelle route protégée `/mon-logiciel` (hub
> d'installation des apps du tenant, filtrée par solutions activées via
> `lib/software-catalog.ts` + `getClientModuleAccess`), scène 3D
> `SoftwareConstellation3D` (dynamic import ssr:false), QR d'installation
> (`qrcode`), module de navigation `mon_logiciel` (groupe `general`) et carte
> d'accès sur `/dashboard`. Scénarios Jest : `software-catalog.test.ts`
> (7 cas : filtrage strict par verticale, honnêteté des cibles link/pilot/soon),
> `mon-logiciel/__tests__/page.test.tsx` (4 cas : restaurateur, sans verticale,
> « Bientôt disponible » sans lien mort, modale QR) ; `NextStepsCard.test.tsx`
> étendu (2 cas : liens d'action par étape → écran réel, aucun lien mort pour
> une étape inconnue). Surface **API** : `SeedDefaultSteps` généralise les
> checklists par profil — station-service (station → équipe → rotation → vente,
> étapes équipe réservées aux profils `team`), retail (catalogue → caisse →
> vente), scolarité (campus/année → classes → élèves) + étape optionnelle
> `install_apps` pour les verticales à écrans métier ; clés i18n ×4
> (`api/lang/*/onboarding.php`). Scénario PHPUnit :
> `SetupInterviewVerticalChecklistsTest` (7 cas : ordres d'étapes, détection
> par flag déclaré ou opérationnel, solo sans étapes d'équipe, absence chez un
> tenant sans verticale). Parité i18n ×4 vérifiée par `sync-web.js`
> (I18N_SYNC_WEB_OK).
> **MAJ 2026-10-13 — #8440/#8441, espace « Prendre des parts » + contexte entreprise du paramétrage fundraising.**
> Surface **API HTTP** : type `marketing_leads` `equity_interest` (CHECK étendue,
> migration publique `2026_10_13_000100_8440`) capturé par `POST /marketing/leads`
> (canal serveur-à-serveur vitrine, inchangé) ; `GET /platform/marketing/leads`
> (+ alias `/admin`) expose `meta.type_status_counts` quand `type` est filtré ;
> nouveau `PATCH /platform/marketing/leads/{id}` (+ alias `/admin`) — qualification
> (statut `new/contacted/qualified/converted/rejected` + note interne), garde
> `crm.view`. Scénarios automatisés : `EquityInterestLeadApiTest` (8 tests —
> capture, rejet de type inconnu, compteurs scopés vs globaux, transitions,
> 422/404, RBAC 401/403).
> Surface **API HTTP (#8441)** : `GET/PUT /platform/companies/{company}/fundraising/settings`
> (groupe `auth:super_admin_api`, `platform.permission:companies.manage`) —
> lecture/écriture de la ligne du tenant ciblé via `TenantManager::withinTenant()`,
> fail-closed 403 verticale inactive / 404 entreprise inconnue. Scénarios :
> `PlatformFundraisingSettingsApiTest` (6 tests — défauts sans persistance,
> écriture dans le schema cible, isolation réelle entre deux entreprises,
> 403/404, RBAC).
> Surface **web vitrine** (`front/web`) : page `(landing)/investir` (×4 locales
> inline + SEO `getPageMetadata('investir')`, cadrage non-offre-publique,
> formulaire zod `equityFormSchema`, honeypot + `/api/forms/equity`) ; entrée
> footer discrète « Devenir actionnaire » (`getFooterHref(3,3)`, libellés ×4
> `vitrine-locale.ts`). Scénarios Jest : `validation.test.ts` (equityFormSchema
> ×4 locales : tranche liste fermée, consentement, messages localisés) et
> `footer-links.test.ts` (href 3-3).
> Surface **web admin** (`front/admin-dashboard`) : écran
> `views/equity/EquityInterestsView.vue` (route `/equity-interests`, nav groupe
> « Entreprises », perm `crm.view`) — onglets statut à compteurs scopés type,
> recherche email, lignes extensibles (message, note interne, transitions) ;
> `FundraisingSettingsView.vue` consomme `?company=` (endpoints platform avec
> contexte, routes tenant sans contexte). i18n ×4 (`navigation.equityInterests`
> + bloc `equityInterests.*`). Parité i18n vérifiée par sync-web/sync-mobile +
> `versions.json` recalculé.
> **MAJ 2026-10-13 — #8435, espace station-service (BC-15 FUEL) : hub web + CRUD responsable.**
> Surface **web (front/web)** : nouvelle route protégée `/fuel` (hub) et sous-routes
> `/fuel/stations`, `/fuel/team`, `/fuel/rotations`, `/fuel/stock`, `/fuel/sales`
> (`front/web/src/app/(dashboard)/fuel/**`), branchées sur l'API existante
> `/fuel-station/*` (stations, shifts + affectations, stock, caisse/ventes) ;
> `/fuel/pump` (poste pompiste) conservé. Scénarios Jest : `fuel-home-page.test.tsx`
> (tuiles + état vide ; KPIs stations/shifts/incidents), `fuel-pump-page.test.tsx`
> (conservé). Parité i18n ×4 (`fuel.*` fr/en/ar/tr) vérifiée par `shared/i18n/validators/validate.js`.
> Aucun changement d'API : le backend FuelStation était déjà complet (gate `module.fuel`).
> **MAJ 2026-10-11 — #8394, vague vitrine « retours propriétaire » (#8384-#8392).**
> **MAJ 2026-10-11 — #8423 (PR #8425), marketplace publique VTC/taxi + corrections BC-34/35 (lot 2 geo/VTC).**
> Surface **API HTTP** (`api/routes/modules/vtc.php`) : groupe public `throttle:shop-public`
> `/v1/public/vtc/marketplace/*` — `GET /operators` (annuaire opt-in, DTO strict),
> `POST /estimate` (devis borné par slug, 404 uniforme), `POST /rides` (réservation invitée
> idempotente, `tracking_code` present-once, throttle renforcé), `GET /rides/{reference}?code=`
> (suivi invité, 404 uniforme anti-énumération) ; annulation multi-acteurs M-21 —
> `POST /v1/vtc/driver/rides/{id}/cancel` (chauffeur, SA course après acceptation) et
> `POST /v1/vtc/dispatch/rides/{id}/cancel` (dispatcher/admin, acteur tracé) ; listeners
> notifications M-20 sur `VtcRideAccepted/Expired/Completed` (push plateforme, dégradation
> gracieuse). Scénarios automatisés : `VtcMarketplacePublicApiTest` (5 tests — annuaire
> borné, devis, idempotence, suivi, coupure au retrait de l'annuaire), `VtcRideCancellationApiTest`
> (10 tests — acteurs, libération chauffeur, gardes 403/401/409/422), `VtcRideNotificationTest`
> (5 tests — locale destinataire, invité ignoré, double notification clôture).
> Surface **web travel** (`front/travel-web`) : parcours public « VTC & Taxi » — pages
> `/vtc` (opérateurs → géoloc/coordonnées → devis → réservation invitée idempotente) et
> `/vtc/suivi` (référence + code) ; proxy same-origin ouvert de façon bornée à
> `public/vtc/marketplace/*` (fail-closed, jamais de Bearer) ; preuve locale typecheck /
> eslint / vitest 15/15 / `next build`. Surface **mobile** (`leopardo_core`) : clés ARB
> propagées par `sync-mobile.js` uniquement (`vtcDrivernotlinked`,
> `vtcMarketplacetrackingcoderequired` ×4 locales — catalogue partagé), aucun contrat ni
> parcours mobile modifié — **aucun scénario mobile nouveau requis**.
> Surface **web admin** (`front/admin-dashboard/src/i18n/locales/*.json`) : catalogues
> resynchronisés après ajout de la clé navbar `vitrine.nav.comparer` et passage de la
> baseline à « Business OS » seule (×4 locales) — aucun parcours admin modifié, aucun
> nouveau scénario requis (clés de traduction additives, parité ×4 vérifiée par la
> garde i18n). Surface **mobile** (`leopardo_core`) : tokens `emerald50…emerald950`
> ajoutés dans `app_colors.dart` (parité L.07 avec COULEURS.md) — constantes additives,
> détail dans le journal de `SCENARIOS_TEST_MOBILE_FLUTTER.md`. Surface **vitrine
> (front/web)** : hors périmètre de cette garde — vérifications dédiées dans la PR
> (typecheck, 621 tests vitrine, build 163 routes, E2E funnel, captures navigateur).
> **MAJ 2026-10-10 — #8349 (épic, PR #8377), core géospatial `geo` (BC-34) + verticale VTC/taxi `vtc` (BC-35).**
> Surface **API HTTP** : deux modules nouveaux, chacun derrière son middleware de feature
> flag fail-closed (`module.geo` / `module.vtc`, alias `api/bootstrap/app.php`) —
> `api/routes/modules/geo.php` : `GET /v1/geo/ping`, `POST /v1/geo/distance`,
> `GET /v1/geo/nearest` (registry opt-in `geo.searchables`), `GET /v1/geo/capabilities`
> (admin tenant) ; `api/routes/modules/vtc.php` : passager (`POST /v1/vtc/rides/estimate`,
> `POST /v1/vtc/rides` idempotent par `idempotency_key`, `GET /v1/vtc/rides/{id}`,
> `POST /v1/vtc/rides/{id}/cancel`), chauffeur rôle `vtc.driver` (`GET /v1/vtc/driver/offers`,
> `POST /v1/vtc/driver/rides/{id}/accept|decline|arrive|start|complete`,
> `POST /v1/vtc/driver/position` throttle 30/min + idempotent sur (driver, recorded_at),
> `POST /v1/vtc/driver/availability`), dispatcher rôle `vtc.dispatcher`
> (`GET /v1/vtc/dispatch/rides|drivers`, polling v1), admin rôle `vtc.admin` (CRUD
> `vtc/fare-profiles`, `vtc/vehicles`, `vtc/drivers`). Règle d'architecture : `vtc` ne
> calcule jamais une distance — tout passe par le core `geo` (contrats
> `App\Shared\Contracts\Geo`), garde CI `check-geo-single-usage.sh` en warning (GEO-07
> #8356) puis bloquante (GEO-07b #8380). Pilote GEO-06 (#8355) : annuaire public Restaurant
> servi par `geo` derrière le flag `GEO_PILOT_RESTAURANT_DIRECTORY`. RBAC vtc deny-by-default
> (matrice `docs/architecture/VTC_RBAC.md`) ; `openapi.yaml` aligné (4 endpoints geo + 27
> endpoints vtc documentés). Scénarios automatisés : `api/tests/Unit/Geo` (GeoPoint,
> calculateurs PostGIS/Haversine, registry), `api/tests/Unit/Vtc` (state machine, tarif,
> value objects), `api/tests/Feature/Geo` (distance, nearest, capabilities, flags, pilote
> Restaurant `RestaurantPublicDirectoryGeoPilotTest`), `api/tests/Feature/Vtc`
> (activation, schéma tenant, manifest, API passager `VtcPassengerApiTest`, dispatch
> `VtcDispatchTest` + admin `VtcDispatchAdminApiTest`, API chauffeur `VtcDriverApiTest`,
> flags) — isolation tenant croisée et 403 `MODULE_DISABLED` flag off couverts dans
> chaque suite.

> **MAJ 2026-09-29 — #8278, routes manager du cycle de vie kiosk restaurées (revoke / rotate-token, Closes #8241).**
> Surface **API HTTP** (`api/routes/modules/rh.php`) : deux routes nouvelles —
> `POST /api/v1/kiosks/{kiosk}/revoke` et `POST /api/v1/kiosks/{kiosk}/rotate-token`
> (manager uniquement : middleware `api.manager` + `whereNumber('kiosk')`, même pile
> `auth:sanctum`/`tenant` que `POST /kiosks` register) — exposant les méthodes BIO-005
> (#6766) de `KioskController` qui existaient sans routage (404 sur tout appel manager).
> Comportement : la révocation passe le kiosk en `status=revoked` (punch/sync de
> l'appareil ensuite refusés en 403 `DEVICE_REVOKED`, audit biométrique `device.revoked`) ;
> la rotation invalide l'ancien secret (401) et retourne le nouveau en clair une seule
> fois (`data.sync_token`, audit `device.token_rotated`) ; résolution scopée tenant
> (`currentCompany()` + `whereKey`). `openapi.yaml` aligné (2 endpoints documentés).
> Scénarios automatisés : `api/tests/Feature/Attendance/KioskDeviceLifecycleTest.php`
> (`revoked kiosk cannot punch nor sync`, `rotate token invalidates the old secret`) et
> `api/tests/Feature/Attendance/KioskSyncStatusEndpointTest.php` (`revoked device gets
> 403 device revoked`) — 3 tests chroniquement ROUGES sur `main` (404 route absente),
> désormais verts (8/8 sur les deux fichiers, 59 assertions).
> **MAJ 2026-09-26 — #8188, contrat RBAC du référentiel Fuel rendu explicite (option 2 de l'issue).**
> Surface **API HTTP** : aucune route nouvelle ni contrat d'URL modifié — le changement
> touche `api/routes/modules/fuel_station.php` en commentaire uniquement (docblock ; la
> garde gouvernance surveille `api/routes/**`, d'où cette note). Le contrat effectif est
> désormais documenté sans zone grise : lecture du référentiel (stations/sites/équipements/
> produits) ouverte à tout employé authentifié du tenant (#7439 — l'écran pompiste web/mobile
> appelle ces endpoints en employé simple), écriture réservée au groupe `api.manager`,
> signalement d'incident (`POST /fuel-station/incidents`) ouvert à tout employé, liste et
> gestion des incidents réservées au manager via la policy effective. Scénarios automatisés :
> `api/tests/Feature/FuelStation/FuelStationReferentialTest.php` — le test obsolète
> `referential_requires_manager_role` (ROUGE sur `main` : 200 vs 403) est remplacé par
> `test_referential_read_is_open_to_any_tenant_employee` (lecture employé 200 + contenu
> asserté, flag actif) et `test_referential_write_requires_manager_role` (POST/PUT/DELETE →
> 403 `MANAGER_REQUIRED`, échoue si la garde `api.manager` disparaît des écritures).

> **MAJ 2026-09-26 — #8181, matrice RBAC fine `delivery.role` câblée sur les routes Delivery (BC-26-D05).**
> Surface **API HTTP** : aucune route nouvelle ni contrat d'URL modifié — les gardes changent
> (`api/routes/modules/delivery.php` : `api.manager` générique remplacé par la matrice fine
> `delivery.role:dispatcher|manager|rider` selon `docs/architecture/DELIVERY_RBAC.md`) ;
> alias `delivery.role` enregistré dans `api/bootstrap/app.php`. Comportement : deny-by-default
> — un manager hors rôle (ex. marketing) reçoit 403 `DELIVERY_ROLE_REQUIRED` ;
> `DeliveryEventController::store` invoque `DeliveryPolicy::store` (rider borné à SES tournées).
> Scénarios automatisés : `api/tests/Feature/Delivery/DeliveryRbacTest.php` et
> `DeliveryRbacMatrixTest.php` (7 tests précédemment ROUGES dans le sens sécurité, désormais verts),
> suite `tests/Feature/Delivery` complète 110/110 ; deux assertions d'ancien contrat mises à jour
> (`DeliveryApiTest` code d'erreur canonique, `DeliveryRbacMatrixTest` rider sur livraison planifiée).

> **MAJ 2026-09-26 — #8096, session acheteur marketplace en cookie HttpOnly.**
> Surface **API** (module Retail, `routes/modules/market_public.php`) : la session acheteur
> migre du jeton porté en `localStorage` vers un cookie `market_buyer_session`
> (`HttpOnly; Secure; SameSite=None`, chemin borné `/api/v1/public/market`, valeur opaque
> hashée côté serveur — tranche cross-stack de #8022). `config/cors.php` autorise les
> credentials sur la surface publique marché ; `openapi.yaml` aligné. Scénarios automatisés :
> `api/tests/Feature/Retail/RetailMarketBuyerAccountTest.php` (attributs du cookie, refus
> sans session, isolation des commandes par acheteur). Surfaces web admin et mobile : aucune.

> **MAJ 2026-09-26 — #8164, 0 email en clair dans les logs d'`AuthService` + rétention de `ai_tool_executions` (suite #8144).**
> Surface **API HTTP** : aucune route nouvelle ni contrat modifié — le changement touche
> `api/routes/console.php` en commentaire uniquement (la garde gouvernance surveille
> `api/routes/**`, d'où cette note) : la planification existante `ai:purge-audit-logs`
> (quotidienne 04:45) est inchangée, sa portée documentée couvre désormais deux tables.
> Côté comportement : les 5 points de log d'`AuthService` qui journalisaient l'email en clair
> journalisent `email_hash` (sha256 tronqué, convention #8144) ; la commande
> `ai:purge-audit-logs` purge désormais AUSSI `ai_tool_executions` (même rétention 90 j,
> mêmes options `--older-than`/`--company`/`--dry-run`, idempotence — chaque table purgée
> indépendamment). Scénarios automatisés : `api/tests/Unit/AuthServiceLogsPiiTest.php`
> (aucune PII en clair dans les logs de résolution auth, hash exact journalisé) et
> `api/tests/Feature/AI/PurgeAiAuditLogsTest.php` étendu (seuil commun sur
> `ai_tool_executions`, scope `--company`, `--dry-run`, idempotence sur les deux tables).
> Registre RGPD : `docs/RGPD_REGISTRE_TRAITEMENTS.md` mis à jour.

> **MAJ 2026-09-26 — #8144 BOS-002, rétention des logs d'audit IA + logs trial sans PII.**
> Surface **API HTTP** : aucune route nouvelle ni contrat modifié — le changement touche
> `api/routes/console.php` (la garde gouvernance surveille `api/routes/**`, d'où cette note) :
> nouvelle entrée planifiée `ai:purge-audit-logs` (quotidienne 04:45, `withoutOverlapping`,
> idempotente) purgeant les logs d'audit IA au-delà de `ai.audit_log_retention_days`
> (défaut 90 j). Le parcours trial (`SelfServiceTrialController`) ne journalise plus les
> e-mails en clair (hachage). Scénarios automatisés : `api/tests/Feature/AI/PurgeAiAuditLogsTest.php`
> (purge bornée, idempotence) et `api/tests/Feature/Billing/TrialSignupLogsPiiTest.php`
> (aucune PII en clair dans les logs du parcours trial). Registre RGPD :
> `docs/RGPD_REGISTRE_TRAITEMENTS.md` mis à jour.

> **MAJ 2026-09-26 — #8139 BOS-006A, scheduler à source unique.** Surface **API HTTP** :
> aucune (aucune route, middleware ou contrat modifié) — le changement touche `api/routes/console.php`
> et `api/bootstrap/app.php` (la garde gouvernance surveille `api/routes/**`, d'où cette note).
> Le bloc `withSchedule()` de `bootstrap/app.php` est **supprimé** : les 8 commandes planifiées en
> double (horaires/paramètres contradictoires — `leave:accrue` daily+monthly,
> `billing:generate-invoices` 02:00+03:00, deux expireurs Travel publiant des événements distincts)
> vivent désormais **uniquement** dans `routes/console.php`, avec `withoutOverlapping` sur les
> commandes sensibles. `TravelExpireBookingsCommand` (legacy) est retiré : seul
> `travel:expire-pending-bookings` publie les expirations (`travel.booking.cancelled.v1`).
> Scénarios automatisés : `api/tests/Feature/Console/SchedulerUniquenessTest.php` (aucune commande
> en double dans le scheduler, expireur legacy absent, verrous anti-chevauchement présents).
> Audit rétrospectif des données historiques (doubles exécutions passées) : tracé séparément
> dans **#8140 (BOS-006B)**.

> ⚠️ **MAJ 2026-08-17** : l'arborescence mobile historique `front/mobile/` a été supprimée (PR #754).
> Les apps vivent sous `front/mobile_apps/*` ; les jobs mobile de CI sont gérés par `mobile-apps-ci.yml`.
> Les mentions `front/mobile_apps/**` ci-dessous (ex-`front/mobile/**`) sont historiques et ne peuvent plus se déclencher.

> **MAJ 2026-09-23 — #7986 tranche 4 (convention `Controllers/`).** Surface **API** : 5
> controllers déplacés sous `Interfaces/Api/V1/Controllers/` (`SolutionSurveyController`,
> `KioskEnrollmentController`, `CabinetFolderController`, `CabinetDocumentController`,
> `CabinetShareController`) — namespaces et imports de `routes/modules/{solutions,rh,cabinet}.php`
> mis à jour ; **aucune route, aucun middleware ni contrat modifié** (déplacement mécanique,
> vérifié par scan exhaustif des références FQCN). Doublon mort
> `Core/Solutions/.../PlatformSolutionSurveyStatsController` supprimé (0 référence — le vivant
> est `Modules/Platform/.../Controllers/PlatformSolutionSurveyStatsController`). Scénarios :
> couverts par les suites existantes (`CabinetDocumentControllerTest`, tests kiosk/solutions) —
> aucun comportement nouveau à scénariser.

> **MAJ 2026-09-21 — #8020 (suivi #8005/#7973), dernière tranche de la matrice `platform.permission`.**
> Surface **API** : les 13 routes `/admin` et `/platform` restées sans garde sont armées sans
> ajouter de permission — `GET /platform/country-defaults` → `companies.view` ;
> `GET /admin/ai/conversations`, `GET /admin/ai/conversations/{conversation}/messages`,
> `POST /admin/ai/chat`, `GET /admin/hr-reports`, `GET /admin/fleet/alerts`,
> `GET /admin/training/{courses,sessions,enrollments}` → `companies.manage` (contenus tenant
> cross-tenant, admin seul) ; `GET /admin/solutions/survey-stats` → `crm.view` ;
> `GET /admin/platform/ai/{monitoring,health}` et `POST /admin/payroll/simulate` → `settings.manage`.
> Scénarios automatisés : `api/tests/Feature/Platform/PlatformPermissionMatrixDeploymentTest.php`
> étendu (table route → permission vérifiée sur la définition réelle via `gatherMiddleware()`,
> 403 des rôles délégués, passage des rôles habilités ; sur schéma MVP `CreatesMvpSchema`).
> Surfaces web admin (les sondes `navigation.js` de `/fleet`, `/training` et
> `/solutions/survey-stats` restent `permission: null` — alignement à suivre, sans impact
> sécurité) et mobile : aucune nouvelle.

> **MAJ 2026-09-21 — lot BC-01 PLATFORM #7973/#7974/#7975/#7977/#7978 (PR #8005), critiques
> d'audit plateforme.** Surface **API** : (1) #7973 — la matrice `platform.permission` (#7553)
> est déployée sur les blocs qui l'avaient perdue : écriture `/platform/plans` → `plans.manage`
> (nouvelle permission, finance + admin), purge tenant (`deletion-inventory` + DELETE
> `/platform/companies/{company}`) → `companies.manage`, TOUT le bloc `/admin/webhooks*` (lecture
> comprise) → `webhooks.manage` (nouvelle, admin + ops), bloc réglages `/admin/*` (templates
> e-mail, IA, oauth-config marketing, fériés FR/islamiques, tax-slabs, social-contributions,
> rate-validation) → `settings.manage` (nouvelle, admin seul), `/admin/payroll/audit*` →
> `payroll.view` (nouvelle, finance + ops — support exclu), `/admin/users` GET → `users.view` /
> PATCH → `users.manage`, alias `/admin/edge-nodes` réalignés sur `edge.manage` ; (2) #7974 —
> `leopardo:migrate --fresh` refusé sec en production (exit 1) et soumis à confirmation
> interactive hors production sauf `--force` (nouvelle option) ; (3) #7975 — migration
> `create_onboarding_progresses_table` déplacée de la racine (orpheline du runner) vers
> `tenant/` avec garde `schemaTableExists`. Scénarios automatisés :
> `api/tests/Feature/Platform/PlatformPermissionMatrixDeploymentTest.php` (matrice rôle →
> nouvelles permissions + pour chaque bloc touché : 403 pour un rôle délégué sans permission,
> passage du middleware pour un rôle habilité — sur schéma MVP `CreatesMvpSchema`),
> `api/tests/Feature/Database/LeopardoMigrateFreshGuardTest.php` (refus production + abandon
> sans confirmation interactive, base intacte), `api/tests/Feature/Database/LeopardoMigrateRunnerTest.php`
> réaligné (rejouabilité du runner). Surfaces web admin (sondes de menu `navigation.js`
> alignées), mobile : aucune nouvelle — couverture existante inchangée.

> **MAJ 2026-09-20 — #7866 (API #7865), pop-up d'import du jeu de données de démonstration à la
> première entrée dans l'espace.** Surface **web client** : `DemoDataPrompt.tsx` monté dans le
> layout dashboard APRÈS l'écran de bienvenue (#7604) et l'entretien de préparation (#7493) —
> pré-garde `shouldShowDemoDataPrompt` (RBAC `principal`/`rh` + verticale active + metadata
> `demo_data`), serveur source de vérité (`GET /demo-data`), import séquentiel des kits
> proposables, « Plus tard » sans persistance, « Non merci » persisté (`POST dismiss`).
> Surface **API** : aucune dans cette PR (contrat #7865 livré séparément). Surfaces **web
> admin** et **mobile** : aucun écran ni parcours modifié — seules les **valeurs traduites**
> des catalogues (`front/admin-dashboard/src/i18n/locales/*.json`, ARB `leopardo_core`) sont
> propagées depuis le catalogue partagé (`shared/i18n`, clés `demoDataPrompt.*`).
> Non-régression :
> `front/web/src/modules/onboarding/components/__tests__/DemoDataPrompt.test.tsx` (10 cas —
> table de vérité de la pré-garde, rien sans kit serveur, import + succès, import multiple
> séquentiel, dismiss persisté, « Plus tard » sans appel serveur, erreur d'import non
> bloquante).

> **MAJ 2026-09-19 — lot BC-21 paiements #7726/#7727 (PR #7732).**
> Surface **API** : (1) endpoints admin plateforme `GET/PUT /platform/billing/gateways` et
> `POST /platform/billing/gateways/{gateway}/test` (permission `platform.permission:billing.manage`,
> secrets write-only masqués) — configuration des passerelles PSP (stripe|chargily) stockée
> chiffrée en BDD avec précédence BDD → fallback env ; (2) endpoints tenant
> `GET/POST/PUT/DELETE /billing/payment-profiles` + `/{id}/activate` (réservés au `principal`)
> — profils de paiement du tenant (stripe_keys|bank_account|mobile_money) et routage des
> encaissements Accounting vers les clés Stripe DU tenant quand un profil `stripe_keys` est actif.
> Scénarios automatisés : `api/tests/Feature/Platform/PlatformPaymentGatewayAdminApiTest`
> (7 cas — masquage, chiffrement au repos, précédence BDD/env, write-only, 403, webhook secret,
> ping sans fuite) et `api/tests/Feature/Billing/TenantPaymentProfileApiTest` (6 cas — CRUD/activation,
> 403 non-principal, isolation cross-tenant, routage checkout tenant + fallback plateforme).
> Surfaces web : écran admin Vue « Passerelles de paiement » et page client « Encaissements »
> (couverts par ESLint/tsc/Jest du lot). Surface mobile : aucune.

> **MAJ 2026-09-19 — #7739 (épic #7736), comptes clients grand public du site marketplace (PR empilée sur #7738/#7781).**
> Surface **API** : `/api/v1/public/travel/marketplace/account/*` — inscription/connexion
> (`POST /register`, `POST /login`, throttle `auth-sensitive` + verrouillage 5 échecs/15 min),
> surface connectée sur guard Sanctum DÉDIÉ `travel_customer` (`POST /logout`, `GET /me`,
> `GET /bookings` — « mes réservations » cross-agences STRICTEMENT bornées par
> `customer_account_id`). Rattachement des réservations marketplace au compte : à l'inscription
> (par e-mail de contact, insensible à la casse, réservations orphelines uniquement) et à la
> création (client connecté sur `POST /bookings`) ; checkout invité préservé. Contrat documenté
> dans `api/openapi.yaml` (+5 paths). Scénarios automatisés :
> `api/tests/Feature/Travel/TravelCustomerAccountApiTest.php` (6 cas Feature multi-tenant :
> hash du mot de passe + revendication par e-mail sur 2 agences, verrouillage login,
> me/logout sur guard dédié, isolation stricte entre deux clients, rattachement à la création
> vs invité non rattaché, mots de passe faibles rejetés).
> Surface **web** : `front/travel-web` — pages `/account/login`, `/account/register`,
> `/account` (profil + réservations + déconnexion), pré-remplissage checkout, proxy
> same-origin relayant `Authorization` uniquement sur `account/*` + `bookings` (vérifié par
> `tsc`/`eslint` ; pas de suite e2e travel-web à ce stade de l'épic).

> **MAJ 2026-09-19 — lot BC-17 RETAIL #7672–#7675 (PR #7718), le module vendeur devient actif.**
> Surface **API** : nouveau préfixe `/v1/retail` (flag tenant `retail`, middleware `module.retail`,
> fail-closed) — produits/catégories (CRUD + publish/unpublish, SKU/slug uniques par tenant),
> stock (emplacements, niveaux, mouvements tracés, alertes ; toute quantité ne bouge que par
> `RetailStockService::applyMovement`), POS (sessions de caisse à index unique partiel
> `WHERE status='open'`, ventes, paiements idempotents cash|card|mobile — `online` réservé
> e-commerce —, décrément stock à la complétion, contre-mouvements à l'annulation, reçu).
> Scénarios automatisés : `api/tests/Feature/Retail/{RetailApiTest,RetailStockApiTest,
> RetailPosApiTest}.php` — 27 tests / 321 assertions (flag off 403, RBAC écriture, isolation
> tenant 404, SKU dupliqué 422, survente tracée, idempotence paiement, variance de clôture,
> deux sessions fermées coexistent). Surface **web** : espace vendeur `/commerce{,/products,
> /stock,/pos}` gaté par le flag `retail` (Jest + tsc + eslint verts ; helpers monétaires testés
> `commerce-format.test.ts`). Surface **mobile** : aucune — propagation i18n des catalogues
> uniquement (clés `commerce.*` ×4, `sync-mobile.js`).

> **MAJ 2026-09-19 — #7737 (épic #7736), API publique MARKETPLACE inter-agences (PR #7750).**
> Surface **API** : nouvelle surface publique `/api/v1/public/travel/marketplace/*` SANS jeton
> d'agence (throttle `shop-public`) — villes desservies dédupliquées par identité géographique
> (`GET /cities`), recherche agrégée CROSS-TENANT bornée aux agences opt-in (jeton boutique
> actif + feature `travelagency` ; `GET /trips`), détail + plan de sièges résolu PAR TRAJET
> (`GET /trips/{trip}`, 404 fail-closed hors opt-in), réservation déléguée au flux TRAVEL-1001
> dans le tenant du trajet (`POST /bookings`, `booking_source=marketplace`), paiement résolu par
> RÉFÉRENCE (`POST /payments/initiate`, ambiguïté cross-tenant → 404) et alias marketplace de la
> surface passager #7395 (suivi/annulation/e-billet par référence + code de validation). Contrat
> documenté dans `api/openapi.yaml` (+8 paths, miroir/SDK régénérés). Scénarios automatisés :
> `api/tests/Feature/Travel/TravelMarketplaceApiTest.php` (6 cas Feature multi-tenant :
> agrégation ≥ 2 agences sans jeton, exclusion jeton inactif/feature absente, déduplication des
> villes, 404 fail-closed sur trajet non opt-in, réservation créée chez la BONNE agence et
> invisible ailleurs + idempotence, paiement résolu par référence). La boutique mono-agence
> TRAVEL-1001/1002 est inchangée (non-régression : suites shop/portail passager vertes).
> Surfaces web/mobile : aucune (le front `front/travel-web` est un lot ultérieur de l'épic).
> **MAJ 2026-09-19 — #7713, image de marque du tenant dans l'espace client web (PR #7719), surface
> mobile touchée par propagation i18n uniquement.** La PR ajoute les clés `brandingPage.*` ×4
> locales au catalogue partagé (`shared/i18n/locales/*.json`) ; elles sont propagées par
> `sync-mobile.js` aux catalogues `front/mobile_apps/leopardo_core/lib/l10n/app_*.arb` et par
> `sync-web.js` à `front/admin-dashboard/src/i18n/locales/*.json` — **aucun écran, aucune route
> ni aucun parcours mobile ou admin n'est modifié** (détection par chemin `front/mobile_apps/`
> et `front/admin-dashboard/src/`). L'écran mobile `company_branding` existant reste inchangé
> et ses scénarios (`SCENARIOS_TEST_MOBILE_FLUTTER.md`) restent valides. La surface
> fonctionnelle réellement livrée est **web client** (`/settings/branding`, thème tenant du
> shell) et **PDF API** (helper `App\Support\PdfBranding`, vues invoice/receipt/payslip).
> Non-régression : Jest front/web complet (127 suites) vert, nouveau
> `api/tests/Feature/PdfBrandingTest.php` (5 cas : logo + couleur rendus, rendu inchangé sans
> branding, repli silencieux fichier manquant/couleur invalide, génération payslip binaire).

> **MAJ 2026-09-19 — #7685, R0 du module Communication (BC-29, spec `MODULE_COMMUNICATION_EMAIL_IA.md`).**
> Surface **API** : nouvel endpoint `GET /api/v1/communication/status` (état/santé du squelette
> du module, gardé par la chaîne `throttle:api → auth:sanctum → token.refresh → tenant →
> throttle:api-plan → module.communication`) — le feature flag tenant `communication`
> (nouveau dans `Company::KNOWN_MODULES`, reconstruit par
> `PATCH /platform/companies/{id}/features`) est fail-closed : module inactif → **403
> `FEATURE_NOT_ENABLED`**. Contrat documenté dans `api/openapi.yaml` (tag `Communication`),
> miroir + SDK régénérés. Scénario automatisé :
> `api/tests/Feature/Communication/CommunicationModuleGateTest.php` (6 cas — présence dans
> KNOWN_MODULES, 401 sans auth, 403 flag absent, état 200 complet, isolation du flag par
> tenant, désactivation → 403 immédiat). Surfaces web/mobile : aucune (UI au lot R6).

> **MAJ 2026-09-19 — #7680, dédoublonnage des routes platform (PR de fix RouteCollisionGuard).**
> Surface **API** : suppression de 5 déclarations dupliquées SANS `platform.permission`
> (country/subscription/features de `platform/companies/{company}`) qui masquaient les versions
> protégées — aucune route effective ne change de contrôleur, la granularité RBAC est rétablie.
> Scénario automatisé : `tests/Feature/Security/RouteCollisionGuardTest` (garde existante,
> repasse au vert). Surfaces web/mobile : aucune.

> **MAJ 2026-09-19 — #7666/#7670, alias de supervision `GET /api/health` (PR #7668).**
> Surface **API** : nouvel alias **non versionné** `GET /api/health` → même `HealthController`
> (sonde canonique `GET /api/v1/health`, même throttle `60,1`). Motif : les sondes externes
> (UptimeRobot, Better Uptime, intégrateurs) essaient `/api/health` par convention — vérifié
> 404 en prod le 2026-09-19, conclusion erronée « API morte ». Aucun contrat versionné modifié :
> `/api/v1/health` reste la route canonique (Render `healthCheckPath`,
> `docs/ops/HEALTH_ENDPOINTS.md`). Scénario automatisé :
> `api/tests/Feature/HealthEndpointTest.php::test_unversioned_health_alias_serves_the_same_probe`
> (contrat identique à la sonde canonique). Surfaces web/mobile : aucune.

> **MAJ 2026-09-19 — lot audit vendeur du funnel #7662–#7665/#7669 (PR #7667), surface mobile
> touchée par propagation i18n uniquement.** Le lot corrige la mojibake du catalogue partagé
> (`shared/i18n/locales/*.json`, accents FR / caractères TR) et ajoute les clés
> `vitrine.notFound.*` ×4 ; ces valeurs sont propagées par `sync-mobile.js` aux catalogues
> `front/mobile_apps/leopardo_core/lib/l10n/app_*.arb` — **aucun écran, aucune route ni aucun
> parcours mobile n'est modifié** (détection par chemin `front/mobile_apps/`). Les scénarios
> mobile Flutter existants (`SCENARIOS_TEST_MOBILE_FLUTTER.md`) restent inchangés et valides ;
> la surface fonctionnelle réellement livrée est **web vitrine** : redirects 404 du funnel,
> zones app protégées (`protected-prefixes.ts` + tests), 404 localisée (`not-found.tsx`,
> catalogue `vitrine.notFound.*`) et Navbar accentuée (catalogue inline ×4). Non-régression :
> Jest web (`protected-prefixes.test.ts`), e2e funnel (`funnel-e2e-gate.yml`) verts sur la PR.

> **MAJ 2026-09-18 — #7490, première connexion sans mot de passe en clair (epic #7486).**
> L'e-mail de bienvenue self-service ne contient plus aucun secret : lien magique de
> définition de mot de passe (`/auth/set-password?token=…`, `provisioning_token` à usage
> unique, **TTL 72 h** — `POST /trial/set-password` répond `410 TRIAL_PASSWORD_LINK_EXPIRED`
> au-delà) et **connexion par code** pour les comptes sans mot de passe : nouveaux endpoints
> publics `POST /auth/login-code/request|verify` (réponse générique anti-énumération, code
> 6 chiffres haché en cache 10 min, consommé au premier usage, verrou après 5 échecs,
> canal refermé dès qu'un mot de passe existe, 2FA refusée — `403
> LOGIN_CODE_PASSWORD_REQUIRED`). Contrat documenté dans `api/openapi.yaml` (+2 paths,
> +410 sur set-password, miroir/SDK régénérés). Scénarios API couverts par
> `api/tests/Feature/FirstLoginPasswordlessTest.php` (8 cas Feature : lien magique sans
> secret rendu, 410 après 72 h / 200 avant, envoi du code éligible, réponse générique pour
> un e-mail inconnu, session ouverte + usage unique, verrou 5 échecs, canal refermé après
> définition du mot de passe). Surfaces mobile touchées par **propagation i18n uniquement**
> (`sync-mobile.js`, clés `setPassword.*`/`loginCode.*` ×4) : aucun écran ni parcours
> mobile modifié. Surface web : page publique `/auth/set-password` + mode « code » sur
> `/auth/login` (Jest 125 suites / 1030 tests verts).
> **MAJ 2026-09-18 — lot tunnel d'acquisition #7495/#7496 (epic #7486) : pass copy/a11y ×4
> locales et tracking first-party par étape.** Surface **API** : `POST /api/v1/funnel/events`
> (ingestion server-to-server des jalons du funnel, secret partagé `MARKETING_LEAD_WEBHOOK_TOKEN`,
> liste fermée d'événements, contexte en liste blanche, **aucune PII**) et
> `GET /api/v1/admin/funnel/stats` (`platform.permission:metrics.view` — taux de passage par
> étape en parcours distincts, conversion visite → espace prêt par jour/source, alerte livraison
> OTP) — détail dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`, addendum 2026-09-18. Surface **web
> vitrine** (#7495) : reformulation des écrans du tunnel ×4 locales (`shared/i18n`, propagée par
> les 3 synchronisations), renvoi de code OTP en 1 clic (anti-spam 30 s, annonces `aria-live`),
> focus géré à chaque transition, `prefers-reduced-motion` respecté ; e2e bloquants
> `front/web/e2e/funnel-tracking.spec.ts` exécutés par `.github/workflows/funnel-e2e-gate.yml`.
> Surface **web admin** : nouvelle vue `/crm/acquisition-funnel` (admin-dashboard, nav + palette,
> clés `funnelStats.*`). Surface **mobile** : aucune — seules les valeurs traduites des catalogues
> ARB sont propagées depuis le catalogue partagé (détection par chemin). Non-régression :
> `api/tests/Feature/Marketing/AcquisitionFunnelEventControllerTest.php`,
> `api/tests/Feature/Platform/PlatformAcquisitionFunnelStatsTest.php`, Jest web (renvoi OTP,
> jalons funnel), Playwright `funnel-tracking.spec.ts` (ordre des jalons, corrélation stable,
> attribution conservée, zéro PII, zéro beacon sans consentement).

> **MAJ 2026-09-18 — #7594, vitrine : validation zod localisée ×4 et a11y des formulaires
> publics — surface mobile touchée par propagation i18n uniquement.** Le lot branche les
> schémas zod (`contactFormSchema`/`demoFormSchema`/`newsletterFormSchema`) côté client avec
> messages localisés (clés `forms.validation.*` et `payment.errors.*` du catalogue partagé
> `shared/i18n/locales/*.json`). Ces clés sont propagées par `sync-mobile.js` aux catalogues
> `front/mobile_apps/leopardo_core/lib/l10n/app_*.arb` — **aucun écran, aucune route ni aucun
> parcours mobile n'est modifié**. Les scénarios mobile Flutter existants
> (`SCENARIOS_TEST_MOBILE_FLUTTER.md`) restent inchangés et valides ; la surface fonctionnelle
> réellement ajoutée est **web vitrine** (`site/`, formulaires publics + checkout). Non-régression :
> suites Jest des schémas et helpers carte (123 suites / 1042 tests verts).

> **MAJ 2026-09-13 — BC-27 SHOWCASE (#6862), surface mobile `front/mobile_apps/` touchée
> par propagation i18n uniquement.** Le lot « Site vitrine — module horizontal de l'espace
> client » ajoute 51 clés `showcase.*` au catalogue **partagé**
> (`shared/i18n/locales/*.json`). Ces clés sont propagées par `sync-mobile.js` aux catalogues
> `front/mobile_apps/leopardo_core/lib/l10n/app_*.arb` — **aucun écran, aucune route ni aucun
> parcours mobile n'est modifié** : la garde de gouvernance exige néanmoins la mise à jour de ce
> registre (détection par chemin `front/mobile_apps/`). Les scénarios mobile Flutter existants
> (`SCENARIOS_TEST_MOBILE_FLUTTER.md`) restent inchangés et valides ; la surface fonctionnelle
> réellement ajoutée est **web** (`front/web`, page `/showcase` + rendu public `/vitrine/{slug}`).


> **MAJ 2026-09-14 — #7339, pagination du portefeuille clients.** Le lot « paginer /
> cacher / tuer le N+1 » de `GET /platform/companies/health` arrive **après** #7302
> (PR #7340 mergée `c3cc25c`), qui avait déjà supprimé le N+1 (674 requêtes → 12 pour
> 45 sociétés) et posé le cache 60 s. Ce lot ne refait donc **pas** le N+1 : il ajoute
> la **pagination** (`?page=&per_page=`, plafond 100, `limit` conservé comme alias),
> expose `meta` (`current_page`, `per_page`, `total`, `last_page`, `from`, `to`) et
> **explicite le défaut 20** de `GET /platform/companies` (`meta.per_page`). Aucune
> surface web n'est modifiée : la réponse est **additive**, `CompaniesView` /
> `DashboardView` / `SubscriptionsView` continuent de lire `data.items` / `data.summary`
> sans changement. Spécification :
> `docs/specifications/ISSUE_7339_PLATFORM_COMPANIES_HEALTH_PAGINATION.md`. Scénarios
> API : `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`, section 13. Non-régression :
> `api/tests/Feature/PlatformCompanyHealthApiTest.php`
> (`test_portfolio_exposes_page_metadata_and_disjoint_pages`,
> `test_portfolio_defaults_and_legacy_limit_param_stay_compatible`,
> `test_portfolio_query_count_does_not_grow_with_company_count` — dont le comptage de
> requêtes, faussé par un `DB::listen()` jamais retiré, est réparé).

> **MAJ 2026-09-18 — tranche #7490 (PR #7629), connexion de première fois sans mot de passe
> (code à usage unique) + définition du mot de passe.** Surface **API** (module Auth) :
> `POST /auth/login-code/request` (réponse générique anti-énumération, e-mail
> `LoginCodeMail` ×4 locales, code OTP 6 chiffres, TTL 10 min) et
> `POST /auth/login-code/verify` (verrou applicatif à 5 échecs, code consommé au premier
> usage, même bucket auth-sensitive email+IP que `/auth/login`). Surface **web client** :
> écran de connexion « code reçu par e-mail » (`/auth/login`), page `/auth/set-password`
> (`SetPasswordForm.tsx`) et CTA « Définir mon mot de passe maintenant » de l'écran de
> bienvenue (`WelcomeScreen.tsx`, action `set_password`). Surfaces **web admin** et
> **mobile** : aucun parcours modifié — propagation des seules valeurs traduites depuis
> `shared/i18n` (clés `setPassword.*`, `loginCode.*`). Non-régression :
> `api/tests/Feature/FirstLoginPasswordlessTest.php`,
> `front/web/src/app/api/v1/auth/__tests__/login-code-verify.route.test.ts`,
> `front/web/src/app/auth/set-password/__tests__/SetPasswordForm.test.tsx`.

> **MAJ 2026-09-17 — tranche #7490 (lot #7604), écran de bienvenue de première connexion,
> affiché une seule fois (persisté serveur).** Surface **API** (module Onboarding) :
> `POST /onboarding/welcome-ack` — acquittement idempotent, la date d'origine
> (`metadata.welcome_seen_at`, `public.companies`) n'est **jamais** réécrite au second appel
> (`already_acknowledged: true`). Surface **web client** : `WelcomeScreen.tsx` monté dans le
> layout dashboard, affiché uniquement tant que l'acquittement n'est pas persisté côté serveur
> (un rechargement ou un autre poste ne le re-montre pas). Surfaces **web admin** et **mobile** :
> aucun écran ni parcours modifié — seules les **valeurs traduites** des catalogues
> (`front/admin-dashboard/src/i18n/locales/*.json`, ARB `leopardo_core`) sont propagées depuis le
> catalogue partagé (`shared/i18n`, clés `onboarding.welcome.*`). Non-régression :
> `api/tests/Feature/Onboarding/WelcomeScreenAckTest.php` et
> `front/web/src/modules/onboarding/components/__tests__/WelcomeScreen.test.tsx`.

> **MAJ 2026-09-17 — tranche #7595, les leads vitrine deviennent lisibles par l'admin.**
> Nouvelle lecture **API** (module Platform) : `GET /platform/marketing/leads` et son miroir
> super-admin `GET /admin/marketing/leads` — la table globale `marketing_leads` recevait les
> 5 formulaires publics de la vitrine sans qu'aucune route ne la relise. Paginée (25/p., max
> 100), filtres `type`/`status`/`source`/`search`/`from`/`to` (le `to` sans heure inclut la
> journée entière), tri du plus récent au plus ancien, `meta.status_counts` volontairement
> **global** (compteurs d'onglets). Réservée à la permission plateforme `crm.view` ; la réponse
> expose `payload` et `ip` (arbitrage documenté dans le contrôleur — seule relecture de données
> personnelles prospect). Lecture par `DB::table` sans import du module Marketing (garde #5584).
> Spec OpenAPI + SDK miroir régénérés. Aucune surface web/mobile dans cette tranche (écran admin
> à venir). Non-régression : `api/tests/Feature/PlatformMarketingLeadsReadApiTest.php`.

> **MAJ 2026-09-17 — #7598 (R1 de l'épique #7597), socle « accès aux ressources »
> ressource-scopé.** Nouvelle table tenant `employee_resource_assignments`
> (`company_id` uuid indexé sans FK cross-tenant, `resource_type` clé du registre
> `api/config/resource_types.php`, `access_level` `view` < `operate` < `manage`, unicité
> `employee_id`+`resource_type`+`resource_id`). Helpers sur `Employee` :
> `hasResourceAccess()` / `accessibleResourceIds()` — règle de progressivité : tant qu'un type
> n'est pas assigné dans l'entreprise, comportement historique (même `company_id` + rôle) ;
> dès la première assignation, scoping actif et **fail-closed** pour les non-assignés du type
> (`principal` : tout ; `rh` : lecture seule). Surface **API** (module RH) :
> `GET|PUT /employees/{employee}/resource-assignments` (le `PUT` remplace le jeu complet —
> révocation en un geste ; réservé au principal via `EmployeePolicy`) et
> `GET /resources/{type}` (catalogue assignable, fail-closed sur type inconnu). Messages
> d'erreur ×4 langues (`api/lang/{fr,en,ar,tr}/errors.php`). Aucune surface web admin ni
> mobile modifiée dans cette tranche (écrans R2+). Non-régression :
> `api/tests/Feature/Security/ResourceScopedRbacTest.php`.

> **MAJ 2026-09-18 — #7599/#7600/#7601 (R2-R4 de l'épique #7597), RBAC ressource-scopé
> généralisé.** Surface **API** : les 31 policies RestaurantManager passent sur
> `hasResourceAccess('restaurant_branch', …)` (conditions mortes `'manager'`/`'server'`
> supprimées, listings bornés par `accessibleResourceIds`, COGS/cuisine/mobile scopés) —
> scénarios `api/tests/Feature/Restaurant/RestaurantResourceScopedRbacTest.php` (gérant
> refusé sur l'autre branche, serveur borné à sa branche, non-assigné fail-closed,
> comportement inchangé avant la première assignation) et suites Restaurant réalignées
> (personas = assignations via `tests/Support/AssignsResourceAccess`). Généralisation aux
> verticales (trait Core `ChecksResourceScopedAccess` — Vehicle/FuelStation/EduCampus/
> TravelOffice/TravelStation/Camera) : `api/tests/Feature/Security/
> ResourceScopedVerticalPoliciesTest.php`. Cycle de vie (invitation pré-assignée créée à
> l'activation, vue inverse `GET /resources/{type}/{id}/access`, révocation en cascade au
> départ avec audit conservé, rapport `GET /resource-access/audit` + export CSV) :
> `api/tests/Feature/Security/ResourceAccessLifecycleTest.php`. Surface **web client** :
> panneau « Accès & ressources » par collaborateur dans `employees` (matrice ressources ×
> niveaux, i18n ×4) — couvert par les checks front (tsc/eslint/jest) ; sélecteur de branche
> du dashboard restaurant borné côté serveur. Gardes CI :
> `dev-hub/tools/check-vertical-controller-policies.sh` et
> `dev-hub/tools/check-manager-role-enum.sh` (workflow `resource-rbac-guards.yml`).

> **MAJ 2026-09-17 — #7593, vitrine : consentement cookies, Consent Mode et mentions
> d'information.** Surface **web client (vitrine)** uniquement : bandeau de consentement
> (`ConsentBanner`/`ConsentProvider`/`ConsentScripts`), bouton de réglage persistant, notice
> `FormDataNotice` sous les formulaires publics, pages légales et sitemap — scénarios
> `front/web/e2e/consent.spec.ts` et `front/web/e2e/legal-pages.spec.ts`. Surfaces **web
> admin** et **mobile** : aucun écran ni parcours modifié — seules les **valeurs traduites**
> des catalogues (`front/admin-dashboard/src/i18n/locales/*.json`, ARB `leopardo_core`) sont
> propagées depuis le catalogue partagé (`shared/i18n`, clés `consent.*`/`legal.*`), la garde
> de gouvernance exigeant néanmoins cette entrée (détection par chemin).

> **MAJ 2026-09-17 — #7609, seau de throttle dédié pour `/trial/verify`.**
> `api/routes/api.php` sort `/trial/verify` **et** `/trial/set-password` du seau partagé
> `throttle:5,15` et les place derrière un limiteur nommé **`throttle:trial-verify`**
> (10 requêtes / 15 min, clé `email|IP`, déclaré dans
> `api/app/Providers/AppServiceProvider.php`). Motif mesuré : avec le seau partagé, la
> 5e vérification recevait le `429 TOO_MANY_REQUESTS` du **throttle** *avant* d'atteindre le
> **verrou applicatif** (5 échecs → `otp_locked_until`, réponse `OTP_TOO_MANY_ATTEMPTS`) —
> le verrou était donc inatteignable côté utilisateur, et un compte verrouillé ne pouvait
> plus définir son mot de passe. `POST /trial/signup` **conserve** sa garde anti-spam
> `throttle:5,15` (verrouillée par un test). La clé par e-mail évite qu'un poste derrière un
> NAT étrangle tous les inscrits. Surface **API** uniquement : aucun parcours web admin ni
> mobile modifié. Non-régression : `api/tests/Feature/SelfServiceTrialTest.php`.

> **MAJ 2026-09-13 — #7302, cause racine de la lenteur du portefeuille clients.** Le lot
> « le portefeuille ne recalcule plus la santé société par société » supprime le N+1 de
> `GET /platform/companies/health` (674 requêtes → 12 pour 45 sociétés) et met le résultat en
> cache 60 s. Le découplage de **l'affichage** (annuaire d'abord, scoring en tâche de fond) a
> déjà été livré par ailleurs — ce lot n'y revient pas, il ne fait que :
> `front/admin-dashboard/src/views/companies/CompaniesView.vue` transmet `?refresh=1` au clic sur
> « Actualiser » (un rafraîchissement explicite ne doit pas resservir une valeur mise en cache) et
> rafraîchit un commentaire devenu faux (« ~25 s à chaud »). Scénario détaillé :
> `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`, section 12. Non-régression API :
> `api/tests/Feature/PlatformCompanyHealthApiTest.php`
> (`test_portfolio_query_count_does_not_grow_with_company_count`,
> `test_portfolio_and_company_detail_agree_on_shared_metrics`).

> **MAJ 2026-09-13 — déblocage de l'onboarding (#7320), surface web admin touchée
> par propagation i18n uniquement.** Le lot « création de département et de
> collaborateur depuis la page Équipe + lien d'action depuis l'assistant »
> ajoute 4 clés `employees.*` au catalogue **partagé**
> (`shared/i18n/locales/*.json`). Ces clés sont propagées par `sync-web.js` aux
> dictionnaires `front/admin-dashboard/src/i18n/locales/` — **aucun écran,
> aucune route ni aucun parcours admin n'est modifié** : la garde de gouvernance
> exige néanmoins la mise à jour de ce registre (détection par chemin
> `front/admin-dashboard/src/`). Les scénarios web admin existants
> (`SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`, section « Extension i18n
> enterprise ») restent inchangés et valides. La surface fonctionnelle
> réellement modifiée est **web client** (`front/web/src/app/(dashboard)/employees`
> et `front/web/src/modules/onboarding`).


> **MAJ 2026-09-13 — #7300, alignement des progressions d'onboarding.** Le
> lot « une seule source de vérité pour la progression d'onboarding » modifie la
> **fiche Entreprise** du back-office (**vraie** évolution d'UI, pas une simple
> propagation i18n) : la carte Onboarding affiche désormais la progression
> canonique (`onboarding_steps`) — la même que le client —, « — » quand la
> checklist n'est pas amorcée, et l'« Adoption terrain » observée en second
> libellé. Scénario détaillé : `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`,
> section 11. Non-régression API :
> `api/tests/Feature/Onboarding/OnboardingProgressAlignmentTest.php`.

# REGISTRE DES SCENARIOS DE TESTS

> ⚠️ **MAJ 2026-08-17** : les références à `front/mobile/` ci-dessous sont obsolètes
> (chemin supprimé par la PR #754 du 2026-06-13). Le chemin actuel est `front/mobile_apps/`
> (`leopardo_employee`, `leopardo_manager`, `leopardo_hr`, `leopardo_platform_admin`, `leopardo_marketing`).

## Objectif 
  
Fournir une source de verite unique  pour savoir:

- quelles surfaces fonctionnelles doivent etre testees
- dans quel document de scenarios elles sont decrites
- quel workflow CI les execute
- quels artefacts doivent etre produits avant un deploiement

## Regle de gouvernance

Toute nouvelle fonctionnalite, extension de parcours critique ou changement de comportement dans:

- `api/`
- `front/mobile_apps/`
- `front/admin-dashboard/`

doit mettre a jour:

1. le document de scenarios du domaine
2. ou ce registre si le domaine, le workflow, les artefacts ou la criticite changent

Le workflow `Governance Gates` bloque la PR si la surface fonctionnelle change sans mise a jour du registre ou du document de scenarios associe.

## Matrice canonique

| Domaine | Base de scenarios | Workflow source de verite | Artefacts minimums | Gate de deploiement |
|---|---|---|---|---|
| API backend | `docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md` | `Tests - Leopardo RH` | JUnit unit/feature, logs, quality summary, coverage clover + HTML | Obligatoire |
| Mobile Flutter | `docs/GESTION_PROJET/SCENARIOS_TEST_MOBILE_FLUTTER.md` | `Tests - Leopardo RH` | `test-results.json`, `lcov.info`, quality summary, smoke APK | Obligatoire si `front/mobile_apps/**` change |
| Web admin | `docs/GESTION_PROJET/SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md` | `Web CI - Leopardo Admin` | rapport Playwright HTML, JUnit Playwright, traces, screenshots, videos en echec | Obligatoire si `front/admin-dashboard/**` change |
| Web vitrine / manager | `front/web/src/modules/vitrine/` + `CHANGELOG.md` | `Web Marketing CI - Leopardo Public` | lint Next.js, build Next.js, locale rail valide, metadata stables | Obligatoire si `front/web/**` change |
| Gouvernance repo | `tools/check-governance.ps1` + ce registre | `Tests - Leopardo RH` | journal CI, verifications changelog/scenarios | Obligatoire |
| Deploiement main | `docs/GESTION_PROJET/RUNBOOK_DEPLOY.md` | `Deploy - Leopardo RH` | healthcheck post-deploy, rollback hook si echec | Strictement bloque tant que les workflows requis ne sont pas verts |
| EduManager BC-16 | `docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md` (Note 2026-08-31) | `Tests - Leopardo RH` | `api/tests/Feature/EduManager/*` (JUnit) | Obligatoire |
| Release readiness | `docs/validation/RELEASE_READINESS_GATE.md` | GitHub Actions + `dev-hub/tools/release-readiness.ps1` | rapport readiness, inventaire tests, statut go/no-go | Obligatoire avant declaration production-ready |

## Definition "tests concluants"

Un SHA est deployable seulement si:

1. `Tests - Leopardo RH` est `success`
2. `Web CI - Leopardo Admin` est `success` si le SHA touche `front/admin-dashboard/**`
3. `Web Marketing CI - Leopardo Public` est `success` si le SHA touche `front/web/**`
4. les artefacts minimums du domaine existent
5. aucun job critique n'est `failure`, `cancelled` ou `timed_out`

## Politique artefacts

### Backend

- `backend-test-reports`
- `backend-quality-summary`
- `backend-quality-reports`
- `backend-coverage-summary`
- `backend-coverage-reports`

### Mobile

- `mobile-quality-summary`
- `mobile-test-reports`
- APK smoke si build mobile actif

### Web admin

- `playwright-report`
- `test-results/junit.xml`
- traces Playwright sur premier retry
- videos Playwright retenues en echec

### Web vitrine / manager

- logs de lint Next.js
- logs de build Next.js
- validation du locale rail public et des metadata au travers du build

## Evolution attendue

Quand un domaine gagne une feature significative, ajouter:

- le scenario nominal
- les refus RBAC / tenant
- les erreurs de validation
- les cas de resilience
- l'artefact CI attendu

## Extension 2026-05-07 - I18N enterprise partage

| Domaine transverse | Base de scenarios | Workflow source de verite | Artefacts minimums | Gate de deploiement |
|---|---|---|---|---|
| I18N partage backend/web/mobile | `SCENARIOS_TEST_API_GITHUB_ACTIONS.md` + `SCENARIOS_TEST_MOBILE_FLUTTER.md` + `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md` | `I18N Enterprise` + workflows de surface | catalogues generes, checksums `versions.json`, validation locale, endpoint distant syntaxiquement valide | Obligatoire si `shared/i18n/**` ou une surface synchronisee change |

## Notes 2026-05-12

- v4.16.50 : Le seuil coverage mobile par defaut est un ratchet a `21%`, base sur la mesure GitHub Actions `21.85%`. La prochaine cible mobile est `25%`; ne pas augmenter sans nouvelle mesure verte.
- v4.16.78 : Les pages GTM vitrine de la PR #495 doivent rester compatibles avec les composants `CTASection` et le Web Marketing CI doit valider lint + build avant merge.
- v4.16.77 : Les surfaces API integrations/kiosk/ZKTeco de la PR #488 doivent conserver les scenarios device tokens, sync calendrier, heartbeat/sync ZKTeco et extension kiosk (employee info, annonces, leave balance, QR punch), y compris le formatage Pint avant merge.
- v4.16.126 : Plan 21 ajoute les scenarios backend `DemoUserControllerTest` et `ProfileFunctionalReadinessTest` pour verrouiller les personas demo et la matrice d'acces principal/RH/dept/comptable/superviseur/employe. Toute evolution de `/api/v1/demo-users`, des seeders demo ou des sous-roles manager doit garder ces tests comme contrat commercial et QA.
- v4.16.127 : Plan 22 ajoute les scenarios `OpenApiDocsTest` pour `/tester-guide` et `/api-explorer`, plus `DemoUserControllerTest::test_demo_login_recovers_missing_lookup_from_shared_tenant_schema` pour le login demo sans lookup public. Toute evolution de la racine Render, des comptes demo ou de l'explorer API doit garder ces parcours testeur/developpeur accessibles et pre-remplis.
- v4.16.128 : `DemoUserControllerTest::test_demo_users_remain_available_for_public_tester_guides_in_production` verrouille `/api/v1/demo-users` comme contrat public QA, meme si une ancienne config production desactive le mode demo. Les seeders demo doivent verifier les slugs attendus et ne jamais assimiler toute entreprise `shared_tenants` a une demo deja presente.
- v4.16.128 : `DemoUserControllerTest` couvre aussi le contrat complet demo `POST /auth/login` puis `GET /auth/me`. Les tokens Sanctum tenant doivent transporter le contexte schema/email/company/employee pour eviter qu'un `tokenable_id` entier soit resolu dans le mauvais schema shared.
- v4.16.234 : `DemoUserControllerTest::test_demo_once_seeder_keeps_public_super_admin_credentials_usable` verrouille le contrat super-admin demo expose par `/api/v1/demo-users`. Le seeder demo doit resynchroniser le mot de passe public `password123` et retirer le 2FA demo afin que `leopardo_platform_admin` puisse etre teste sur Render.
- v4.16.238 : `GET /api/v1/payroll/mobile-summary` reste dans le perimetre API paie critique. Les scenarios doivent couvrir la tolerance aux colonnes employees optionnelles absentes sur tenants historiques afin d'eviter un 500 mobile manager pendant le lancement.
- v4.16.239 : les soldes paie mobiles doivent rester compatibles avec le contexte `current_company` pose par `TenantMiddleware`. Toute evolution de `PayrollCycleService` doit eviter un rechargement `Company` vulnerable au `search_path` shared PostgreSQL.
- v4.16.240 : `GET /api/v1/employees/{employee}/balance` et `GET /api/v1/payroll/mobile-summary` doivent rester des contrats mobiles resilients : parametre route aligne, isolation tenant et fallback partiel par employe si un calcul individuel echoue.
- v4.16.243 : `GET /api/v1/launch-readiness` fait partie des gates lancement. Il doit utiliser `currentCompany()` en contexte tenant et rester schema-aware sur les champs paie employees pour eviter des faux no-go Render.
- v4.16.245 : le check lancement `communication_governance` depend d'une preference notification par employe actif. `notifications:backfill-preferences` doit creer les lignes manquantes et reparer le `company_id` sans ecraser les choix utilisateur existants ; scenarios couverts par `BackfillNotificationPreferencesCommandTest`, `NotificationPreferenceControllerTest` et `LaunchReadinessControllerTest`.
- v4.16.246 : `DemoCompanyOnceSeeder` doit backfiller les signaux demo necessaires au score lancement (`payroll_base`, `attendance_entry`, `client_experience_tracking`) sans reseed destructif. Scenario couvert par `DemoUserControllerTest::test_demo_once_seeder_backfills_launch_readiness_signals_for_existing_demos`.
- v4.16.128 : `AuthServiceTest::test_login_resolves_public_company_when_tenant_schema_shadows_companies_table` et `DemoUserControllerTest::test_demo_login_recovers_missing_lookup_from_shared_tenant_schema` couvrent le login shared PostgreSQL et `/auth/me` quand le schema tenant masque `public.companies`. Tout smoke demo doit verifier `POST /auth/login` puis `GET /auth/me`, pas seulement `/demo-users`.
- v4.16.49 : Les tests mobiles Plan 14 couvrent desormais navigation GoRouter, surfaces principales, contrats repositories via `ApiClient` mocke et baselines structurelles paie/conges. Le poste Windows local ne fournit pas `flutter`/`dart`; GitHub Actions reste la source de verite pour compiler et executer ces tests.
- v4.16.47 : Les benchmarks performance Plan 14 ajoutent des scripts k6 pour 100 employes simultanes, paie 500 employes et dashboard 10k employes. Les scenarios API doivent garder l'organigramme scope par tenant et le rapport mensuel attendance groupe par employe pour eviter les regressions de scans repetes.
- v4.16.61 : Le sitemap Next `/api/sitemap` liste aussi `/changelog`, `/privacy` et `/terms` pour suivre les routes publiques FR/EN/TR/AR.
- v4.16.60 : La vitrine expose `/changelog` (extrait public du changelog produit) ; le footer pointe vers `/pricing`, `/changelog`, `/blog`, `/privacy`, `/terms`. Le Web Marketing CI doit continuer a valider lint + build ; ajouter un smoke manuel ou E2E du lien « Changelog » si une suite Playwright vitrine est introduite.
- v4.16.29 : La vitrine `front/web` expose maintenant les pages legales `/privacy` et `/terms` en FR/EN/TR/AR avec RTL arabe. Les scenarios Web Marketing doivent verifier les liens footer, le rendu des routes et le changement de langue sur ces pages.
- v4.16.8 : Le cockpit `front/admin-dashboard` consomme maintenant `/platform/metrics/overview` pour les chiffres financiers globaux. Les scenarios web admin doivent verifier MRR, ARR, encaissements 30 jours, impayes et subscriptions sans recalculer ces agregats depuis des listes partielles.
- v4.16.7 : Le contrat `GET /api/v1/platform/metrics/overview` devient une surface plateforme critique pour le cockpit super-admin. Il doit rester protege par `super_admin_api`, exposer uniquement des agregats non nominatifs et rester tolerant aux tables billing absentes pendant les migrations progressives.
- v4.16.0 : Les annotations PHPDoc `@property`, `@return` et `@var Employee` ajoutees dans les modeles, services et controllers ne modifient aucun comportement runtime. Le helper `currentCompany()` est un remplacement fonctionnellement identique de `app('current_company')`. Le binding `LLMClient` dans AppServiceProvider preserve le meme comportement de selection provider. Aucun nouveau endpoint ni modification de contrat API.
- v4.16.1 : Extraction des appels inline `$request->user()->` dans 8 controllers supplementaires. Aucun changement de comportement ni de contrat API.
- v4.16.2 : Extraction des chaines `->fresh()->` nullables et ajout de null checks sur les relations. Aucun changement de comportement ni de contrat API.
- v4.16.27 : Annotations PHPStan Partie 5 — `@mixin` sur 16 Resources, `@property` sur 4 modeles Camera, `@property-read` sur 14 modeles, `@param/@return Builder<static>` sur 48 scopes. Aucun changement de comportement runtime.
- v4.16.3 : Guards `Schema::hasTable()` sur 8 migrations tenant + `$withinTransaction = false` sur migration public. Aucune modification de schema — uniquement idempotence des migrations existantes.

## Notes 2026-05-08

- Le workflow `Tests - Leopardo RH` ne doit pas lancer le job mobile uniquement parce que `.github/workflows/tests.yml` change. La dette mobile historique doit rester visible, mais elle ne doit bloquer une PR backend/admin/web que si `front/mobile_apps/**` bouge vraiment.
- La gate `Backend Quality` doit rester veridique sur le code PHP touche par la PR. Tant que tout l'historique PHPStan n'est pas resorbe, privilegier un scope diff-aware plutot qu'un faux vert global ou un blocage hors perimetre.
- Le contrat d'auth plateforme (`/api/v1/platform/auth/*`, `role=super_admin`, `two_fa_enabled`, `202 TWO_FA_REQUIRED`) fait maintenant partie du perimetre admin critique et doit rester documente et teste.
- Les extensions attendance qui rendent la valeur terrain visible (impact business des anomalies, actions manager recommandees, rapport mensuel avec estimation paie, checklist go-live) font partie des scenarios API critiques et doivent rester couvertes par `Tests - Leopardo RH`.
- Le contrat health plateforme (`/api/v1/platform/companies/{company}/health`) est une surface v5.0 critique : il soutient adoption, retention et upsell, et doit rester teste avec isolation tenant et auth super-admin.
- La vue portefeuille health (`/api/v1/platform/companies/health`) est critique pour le pilotage commercial : elle doit garder MRR, repartition des risques et next action par client dans la CI backend.
- Le contrat abonnement plateforme (`/api/v1/platform/companies/{company}/subscription`) est critique pour la commercialisation : il doit rester fournisseur-agnostique et valider plan, statut et dates avant toute integration paiement.
- Le catalogue plans plateforme (`/api/v1/platform/plans`) doit rester teste afin que l'admin-dashboard ne hardcode jamais les `plan_id` ou les limites de packaging.
- Le cockpit admin v5.0 doit afficher les donnees reelles du portefeuille, du detail health, des abonnements et des plans. Toute regression `front/admin-dashboard/**` sur ces vues doit rester couverte par build/Playwright.
- L'intake demandes clients de l'admin-dashboard doit rester branche sur `/api/v1/platform/company-requests` : filtres statut, compteurs et actions approuver/rejeter font partie du parcours commercial critique.
- L'accueil admin v5.0 ne doit plus dependre d'endpoints mockes `/admin/dashboard/*`; il synthetise les contrats plateforme existants pour garder un premier ecran exploitable.
- L'approbation d'une demande client doit verifier le provisioning complet : company publique, manager principal tenant, invitation et `approved_company_id`.
- v4.16.28 : CI/CD Hardening Partie 6 — seuil coverage 40%, PHPStan diff-gate elargi a tout `app/`, baseline auto-regen sur main avec delta, 3 suites E2E Playwright (navigation, accessibilite, error-handling). Aucun changement de comportement runtime.
- v4.16.67 : Plan 15 Batch 1 — declarations sociales CNAS DZ / CNSS MA, import employes CSV, compression gzip API. Nouveaux endpoints : `POST /social-declarations/cnas-dz`, `POST /social-declarations/cnss-ma`, `POST /employees/import`, `GET /employees/import-template`. Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- v4.16.69 : Iteration 7 — IA Workflows metier + simulation cotisations. Nouveaux endpoints : `POST /ai/workflows/prepare-payroll`, `GET /ai/workflows/weekly-report`, `POST /cotisation-simulation`. Tests : `AIWorkflowTest.php`, `CotisationSimulationTest.php`. Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- v4.16.70 : Iteration 8 — Admin enrichments (E3 contrats detail+alertes, E5 formation detail, E8 rapports RH SPA, D6 indexes etendus, F7 newsletter footer). Ecran `/reports` dans admin-dashboard consomme les 10 endpoints rapports backend. Panneau detail contrat et formation enrichis avec alertes automatiques. Indexes PostgreSQL etendus pour contrats, formation, recrutement, audit, webhooks. Newsletter integree dans le footer vitrine.
- v4.16.73 : Iteration 10 — IA Predictions (turnover, absenteisme, notifications proactives). Nouveaux endpoints : `GET /predictions/turnover`, `GET /predictions/absenteeism`, `GET /predictions/notifications`. Tests Feature RBAC PredictionControllerTest (6 tests). Dashboard predictif admin `PredictionsView.vue`. Mobile absences enrichi (leaveBalancesProvider). Plan 15 : C11, C12, C13, C15, E6, E7, G2-G7, G9 -> DONE.
- v4.16.71 : Iteration 9 — Audit logs UI (E9) avec filtres action/type/recherche, export CSV, panneau detail avec diff old/new values. E4 (recrutement Kanban) confirme DONE. Good first issues (I2) et release notes v0.1.0 (I5) documentes.
- v4.16.74 : Iteration 11 — SSO SAML/OIDC stub (K2) + audit WCAG 2.1 AA (K4). Nouveaux endpoints : `GET /sso/providers`, `GET /sso/status`, `POST /sso/configure`, `DELETE /sso/disable`, `POST /sso/saml/{id}/callback`, `GET /sso/oidc/{id}/callback`. Tests Feature SSOControllerTest (8 tests RBAC). Migration company_sso_configs. Skip-to-content WCAG 2.4.1 admin + vitrine.
- v4.16.72 : Iteration 12 — PayrollView enrichi (onglet structures salariales), MetricCard composant, ReportsView rapports RH, PlanningOptimizer IA (C14), sidebar admin avec liens rapports/audit, corrections WCAG (role alert, aria-sort, search input). E1, E2, E10, E11, C14, F1-F6 DONE.
- v4.16.80 : Iteration 13 — Architecture & Performance. Nouveau endpoint : `POST /auth/refresh-token` (rotation Sanctum token). Nouveaux services : TenantCacheService (D1 cache Redis tenant-scoped), ProcessPayrollBatchJob (D2 queue payroll async), SendBulkNotificationsJob (D2 queue notifications bulk), SensitiveDataEncryptor (D5 AES-256). Nouveaux tests : QueueJobsTest (4 tests dispatch/tags). Runbooks : RUNBOOK_UPTIME_MONITORING.md (B4), RUNBOOK_ALERTING.md (B6). Plan 15 : 98.5% DONE (320/325).
- v4.16.90 : Plan 14 Phases 2-6 — Solidification technique. Nouveaux endpoints : `POST /social-declarations/dsn-fr` (DSN simplifie France S10/S20/S21/S44), `GET /notifications/stream` (SSE temps reel). Nouveau middleware : `TokenAutoRefreshMiddleware` (rotation JWT automatique via X-New-Token). Nouveaux exports bancaires : CPA/BNA format DZ. Nouveaux composants admin : CommandPalette (Ctrl+K), SkeletonLoader (6 variantes). Composable : useNotificationStream.js (client SSE). Documentation commerciale : dossier technique, comparatif concurrents, benchmarks performance. Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- v4.16.81 : Iteration 14 — Test Coverage Hardening. 7 nouveaux fichiers tests Feature : AuthRefreshTokenTest (rotation token, invalidation ancien token, preservation abilities), TenantCacheServiceTest (cache tenant-scoped, isolation, round-trip), SensitiveDataEncryptorTest (encrypt/decrypt, idempotence, batch array), CalendarSyncControllerTest (auth, validation), DeviceTokenControllerTest (auth, RBAC manager), PlanningControllerTest (RBAC optimize/coverage), ZktecoControllerTest (auth devices, heartbeat), CotisationSimulationControllerTest (auth, RBAC, validation).
- v4.16.131 : Plan 23 Iteration 5-6 — 11 Model Policies (Absence, Contract, Department, Position, Schedule, Site, ApprovalRequest, Loan, ExpenseClaim, Invoice, WebhookEndpoint) enregistrees dans AuthServiceProvider. Select() sur index queries Approval/Site/Schedule. RBAC Route Matrix mise a jour. Scenarios ajoutes dans SCENARIOS_TEST_API_GITHUB_ACTIONS.md.
- v4.16.130 : Plan 23 Iterations 1-4 — API Production-Grade. 11 nouvelles API Resources (Absence, Department, Position, Schedule, Site, Notification, ApprovalRequest, Invoice, AuditLog, WebhookEndpoint, Payroll). 10 FormRequests extraites (Department, Position, Schedule, Site, Webhook store/update). ApiError backed enum ~40 codes i18n FR/EN/AR/TR. DB::transaction sur ContractController::renew, ApprovalController::approve/reject, NotificationController::markRead/markAllRead. 9 controllers refactorises vers Resources+FormRequests. Scenarios ajoutes dans SCENARIOS_TEST_API_GITHUB_ACTIONS.md.
- v4.16.129 : API Consolidation RBAC. Nouveau middleware `EnsureApiManagerMiddleware` (`api.manager`) avec roles parametrables. Routes restructurees : dashboard/exports/billing/payroll/hr_extended avec guards RBAC. `DemoCompanySeeder` enrichi : contrats, formations, recrutement, prets, notes de frais. API Explorer regroupe par categorie. Test `ApiManagerMiddlewareTest` (5 scenarios). Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- v4.16.183 : Migration HTTP v1 pour Firebase Push Notifications. Job SendPushNotificationJob cree. Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- v4.16.183 : Sync mobile FCM post-auth. Les apps employee/manager initialisent `PushNotificationService` apres login/hydratation et enregistrent le token via `POST /api/v1/device-tokens`; les checks attendus restent `DeviceTokenControllerTest`, `FrontendApiContractTest` et les analyses `mobile-apps-ci`.
- v4.16.184 : Platform admin mobile auth hardening. Le mobile super-admin garde le login obligatoire, gere explicitement `202 TWO_FA_REQUIRED`, evite `/platform/auth/me` sans token local et valide le formulaire de creation client. Scenarios couverts par `PlatformAuthTest`, `PlatformCompanyProvisioningTest`, `FrontendApiContractTest` et `mobile-apps-ci`.
- v4.16.184 : Cycle de vie FCM mobile. Les apps employee/manager enregistrent le token apres auth et tentent `DELETE /api/v1/device-tokens` avant logout; la deconnexion reste non bloquante si le reseau echoue. Scenarios couverts par `DeviceTokenControllerTest`, `FrontendApiContractTest` et analyses mobile.
- v4.16.185 : Contrats notifications mobiles. Les apps employee/manager consomment `GET /notifications?unread=true`, l'alias `unread_only=true`, `PUT /notifications/{id}/read`, `PUT /notifications/read-all` et `DELETE /notifications/{id}` avec retry court. `NotificationControllerTest` couvre le scope utilisateur, l'audit communication, les alias mobiles et les routes dashboard historiques.
- v4.16.186 : Preferences notifications mobiles. Les ecrans Compte employee/manager doivent charger et sauvegarder `/api/v1/notification-preferences` avec retry court pour app, push, email et heures calmes. Scenarios couverts par `NotificationPreferenceControllerTest`, `FrontendApiContractTest` et analyses `mobile-apps-ci`.
- v4.16.187 : Actions liste notifications mobiles. Les ecrans notifications employee/manager doivent garder marquage lu, suppression par swipe/menu et refresh provider apres mutation. Scenarios couverts par `NotificationControllerTest`, `FrontendApiContractTest` et analyses `mobile-apps-ci`.
- v4.16.231 : Liste equipe mobile manager. `GET /api/v1/employees` doit rester teste avec le payload complet consomme par `EmployeeResource` (`contacts personnels`, `salary_*`, horaire, biometrie, `extra_data`, `work_state`) afin d'eviter les 500 production sur modeles partiellement charges. Scenarios couverts par `EmployeesRbacTest`, `ApiListQueryContractTest`, `MobilePayloadContractTest` et les smokes Plan 69.3.
- v4.16.188 : Bootstrap mobile anti-ecran gris. Les trois apps passent par `StartupGate`, recuperent `offlineCache` si Hive est corrompu et affichent une erreur exploitable au lieu d'un ecran gris. Scenarios couverts par analyses/builds `mobile-apps-ci` et distribution Firebase.
- Plans 60-65 (Redis Upstash backend) : Double validation avances salaire (Plan 60), PayrollCycleService + PayrollCycleController cycles & solde employe (Plan 61), GeneratePaySlipPdfJob PDF async queue `pdf` (Plan 62), QueueHealthCheck + queues nommees Upstash (Plan 63), AutoCloseAttendanceCommand horaire (Plan 64), ProcessBulkPaymentJob + BulkPaymentController paiement masse avec progression Redis (Plan 65). Scenarios ajoutes dans SCENARIOS_TEST_API_GITHUB_ACTIONS.md.
- v4.16.251 : Lots P0-P3 — Webhooks Svix, Onboarding Wizard, Drip Emails, Offline Sync Mobile, Portail Développeur. Scenarios couverts par tests existants et documentation mise a jour. Scenarios ajoutes dans SCENARIOS_TEST_API_GITHUB_ACTIONS.md.
- v4.16.252 : Module Growth - Partenariat et Parrainage. Nouveau middleware PartnerLinkMiddleware (tracking affilie avec cookie 30j et redirection /signup). Service PartnerService (attribution partenaire, prevention auto-referral, calcul commissions). Tests GrowthModuleTest : attribution, prevention auto-referral, calcul commissions, workflow complet partenaire. Schema SQL fixture mis a jour (eferrer_partner_id sur companies). Scenarios API ajoutes dans SCENARIOS_TEST_API_GITHUB_ACTIONS.md.
- v4.16.255 : Growth Module Auth Fix - Le middleware des routes `/partner/*` utilise `auth:sanctum` (compatible Employee token web/mobile) au lieu de `auth:user_api`. `PartnerDashboardController::resolveGlobalUser()` fait le pont entre l'identite `Employee` Sanctum et l'enregistrement `User` dans `public.users` pour les acces `public.partners`. Surface concernee : `POST /partner/apply`, `POST /partner/payout`, `GET /partner/stats`, `GET /partner/companies`. Contrat existant : `GrowthModuleTest` + `FrontendApiContractTest`.
- v4.24.0 : Solutions sectorielles — questionnaire de pre-qualification public (issue #6662, PR #6663). Nouveaux endpoints publics `GET /api/v1/solutions`, `GET/POST /api/v1/solutions/{code}/survey`, `GET /api/v1/solutions/{code}/pack` (PDF). Moteur de regles deterministe (`Core/Solutions/Survey`), aucune donnee tenant, throttle 10/min. Scenarios couverts par `SolutionSurveyEndpointTest` + `SolutionSurveyEngineTest`.
| Solutions sectorielles | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | SolutionSurveyEndpointTest | backend-tests |
| Absence DDD | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | AbsenceServiceTest | backend-tests |
| Expense DDD | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | ExpenseServiceTest | backend-tests |
| Notification DDD | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | NotificationTest | backend-tests |

- v4.16.256 : Migration routes vers modules DDD — Les 8 derniers contrôleurs (`MeController`, `SiteController`, `EstimationController`, `NotificationStreamController`, `AdvancedReportController`, `AuditLogController`, `EmployeeLoanController`, `PredictionController`) ont été déplacés vers les modules métier (`App\Modules\HR\...`, `App\Modules\Payroll\...`, `App\Modules\Notification\...`). Les anciens contrôleurs ont été supprimés. Scenarios couverts par les tests existants (FrontendApiContractTest, backend feature tests).
| Routes DDD Migration | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | FrontendApiContractTest | backend-tests |
- v4.18.0 : Edge Sync offline-first (PR #813) — Module EdgeSync Phase 4 complet. Endpoints: `POST /edge/auth/register`, `POST /edge/push`, `GET /edge/pull`, `GET /edge/health`, `GET /admin/edge-nodes`, `POST /admin/edge-nodes/{id}/sync`, `POST /admin/edge-nodes/{id}/revoke`. Flutter : `edge_database.g.dart` généré Drift v2.14, `sync_service.dart` adapté connectivity_plus v6. Fix `EdgeSyncServiceProvider::mergeConfigFrom` chemin config corrigé. Scenarios couverts par `EdgeSyncTest`, `EdgeOfflineScenarioTest`.
| EdgeSync API | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | EdgeSyncTest, EdgeOfflineScenarioTest | backend-tests |

- v4.21.0 : Refactor DDD — suppression 90 controllers legacy (`app/Http/Controllers/Api/V1/`) et 26 services (`app/Services/`), migration vers modules DDD. Infrastructure manquante créée pour Growth, Platform, Onboarding, Training. app/DTOs/ racine supprimé (3 DTOs migrés). Surface API inchangée — régression couverte par `FrontendApiContractTest` et feature suite complète.
| DDD Legacy Cleanup | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | FrontendApiContractTest | backend-tests |
- v4.24.0 (issue #1811) : jours fériés par pays — table publique `public_holidays` (national + entreprise, is_recurring, holiday_type), seeder fixes DZ/CM/CI/SN 2024-2027, `PublicHolidayService` (getHolidays/workingDaysBetween/forget, cache Redis 24h), `PayrollCalculator::computeWorkedDays` dynamique (fallback 22), API admin + principal. Scenarios ajoutes dans `SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- Vague QA 2026-08-14 (spec kit, PR #2306) : campagne de test complète plateforme — (1) Backend : suite `tests/Feature/User/UserAuthTest.php` (module user 0→10 tests), export bancaire SEPA sans placeholders (config tenant `metadata.bank`), provision mot de passe employé honorée (`CreateEmployeeDTO`), convention routes notifications documentée (PUT canonique, alias compat), module Cabinet `company_id` UUID réel (migration tenant 000019, fin du hack legacy bigint/clé 0 — tests #1921 10/10), tests unitaires payroll réalignés (caps CNSS CI #1913, ITS 2024 #1918, pilot ML/BF #1829, exception typée #1868). (2) Web App : boutons dashboard câblés (recherche, notifications, activité, Leo IA → annonces, actions rapides), détail bulletin (modal), toggle thème carrières. (3) Admin : widgets Analytics câblés, Super-Console, gestion partenaire (taux commission API), avatar upload. (4) Mobile : patterns interdits supprimés, `leopardo_marketing` compile. Scenarios couverts par les tests listés + smoke API live (signup→verify→login→simulate→employees→announces→exports).
| DeliveryAgency API | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Delivery/* | backend-tests |
- Train PM verdissement #6818 (09-05) : sync catalogues i18n mobiles `leopardo_core/l10n` (app_fr/en/ar/tr.arb, 4 fichiers) — parité locale couverte par la garde `i18n paie ×4`/`check-mobile-l10n-sync.sh` (non-régression clés fr/en/ar/tr).

- v4.25.0 (BC-28 CATALOG #6881) : API privée de gestion du catalogue B2B — CRUD catégories (`/catalog/categories`) et produits (`/catalog/products`, publication/dépublication), gate feature flag `b2b_catalog`, RBAC gestion principal/rh, isolation tenant. Scenarios couverts par `tests/Feature/Catalog/CatalogApiTest.php` (RBAC deny-by-default, gate flag, isolation cross-tenant 404, CRUD + publication).
| Catalog B2B API | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogApiTest.php | backend-tests |

- v4.26.0 (BC-28 C-PUBLIC #6882) : catalogue public isolé — `GET /public/catalog/{companySlug}` (catégories + produits publiés, filtre `?category=`) et fiche `GET /public/catalog/{companySlug}/products/{productSlug}`, SANS auth (`throttle:shop-public` + `catalog.public`), tenant par slug, DTO strict (0 champ interne), cache Redis TTL invalidé à la publication, 404 fail-closed (slug inconnu / flag absent / suspendu). Scénarios couverts par `tests/Feature/Catalog/CatalogPublicApiTest.php`.
| Catalog public B2B | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogPublicApiTest.php | backend-tests |

- v4.27.0 (BC-28 C-LEAD #6884) : formulaire public de demande de devis — `POST /public/catalog/{companySlug}/inquiries` SANS auth (honeypot anti-spam, consentement RGPD requis, produit publié exigé) → demande `catalog_inquiries` (tenant, minimisation, rétention bornée) + événement `catalog.inquiry_received` (contrat cross-BC, catalogue d'événements v1.0.0) → lead CRM BC-11 source `b2b_catalog` + notification in-app managers (canal app). Scénarios couverts par `tests/Feature/Catalog/CatalogPublicInquiryApiTest.php`.
| Catalog inquiries B2B | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogPublicInquiryApiTest.php | backend-tests |

- v4.28.0 (BC-28 C-CURRENCY #6886) : devises & unités v1 — whitelists strictes configurables (CatalogPricePolicy), devise par défaut tenant, prix minor units int, formateur intl sans flottant. Scénarios couverts par `tests/Feature/Catalog/CatalogCurrencyRulesTest.php` + `tests/Unit/Catalog/CatalogPriceFormatterTest.php`.
| Catalog devises/unités | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogCurrencyRulesTest.php | backend-tests |

- v4.29.0 (BC-28 C-BACKOFFICE #6885) : back-office tenant des demandes de devis — `GET /catalog/inquiries` (liste + filtres), `PATCH /catalog/inquiries/{inquiry}/status` (matrice new→contacted→quote_sent→closed|lost, notes horodatées), `GET /catalog/inquiries/export` (CSV). RBAC principal/rh/manager, isolation 404. Scénarios couverts par `tests/Feature/Catalog/CatalogInquiryBackofficeTest.php`.
| Catalog back-office devis | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogInquiryBackofficeTest.php | backend-tests |

- v4.30.0 (BC-28 C-RGPD #6889) : protection données acheteur devis — `DELETE /catalog/inquiries/{inquiry}` (effacement + propagation leads CRM via `catalog.inquiry_erased`), purge rétention expirée (`catalog:purge-expired-inquiries`), revue non-fuite routes publiques, registre RGPD §10. Scénarios couverts par `tests/Feature/Catalog/CatalogRgpdTest.php`.
| Catalog RGPD devis | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogRgpdTest.php | backend-tests |

- v4.31.0 (BC-27 SHOWCASE v1 #6870 #6871 #6873 #6874 #6875 #6876 #6891) : vitrine publique — publication/dépublication + aperçu par jeton (`?token=`), SEO (meta SSR, `sitemap.xml`, `robots.txt`), i18n fr/en/ar/tr par locale, thèmes v1, bloc RGPD, section `products` (contrat Shared résolu par le catalogue BC-28), éditeur admin `/showcase` + parcours E2E Playwright. Scénarios couverts par `api/tests/Feature/Showcase/ShowcasePublishWorkflowTest.php`, `ShowcaseI18nThemesProductsTest.php` et `front/admin-dashboard/e2e/showcase-flow.spec.js`.
| Vitrine BC-27 | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Showcase/ShowcasePublishWorkflowTest.php | backend-tests |

- v4.32.0 (BC-28 CATALOG #6883 #6888 #6890) : fiche produit publique (`GET /public/catalog/{companySlug}/products/{productSlug}` — photos, `meta` SEO dérivées du contenu, `related` produits publiés, CTA devis) + SEO catalogue (`meta` du snapshot + `GET /public/catalog/sitemap.xml` des produits publiés, brouillons jamais exposés) + parcours E2E création → publication produit → fiche publique + devis. Scénarios couverts par `api/tests/Feature/Catalog/CatalogPublicPageSeoTest.php` et `CatalogEndToEndJourneyTest.php`.
| Catalog fiche produit + SEO | docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md | Tests - Leopardo RH | tests/Feature/Catalog/CatalogPublicPageSeoTest.php | backend-tests |

## Mise a jour 2026-09-10 (2) — acces admin plateforme & etats de chargement

Demande proprietaire : l'admin plateforme est reserve au super-admin de la
plateforme (pas aux utilisateurs d'un tenant), le selecteur de comptes de demo
doit rester reserve au deploiement DEV, et la zone de contenu de l'admin ne doit
plus s'afficher vide a l'arrivee.

- **Surface web admin** — `stores/auth.js` : garde explicite `role === 'super_admin'`
  a la connexion ET a la reprise de session (`/platform/auth/me`). Le backend
  separait deja `super_admins` (schema public) des `employees` du tenant ; la
  garde front rend la regle opposable cote client. Nouveau scenario a couvrir :
  identifiants tenant -> refus explicite, pas d'acces a l'admin.
- **Selecteur de comptes de demo** : toujours conditionne a `GET /demo-users`
  (404 hors mode demo, donc en production) — aucun identifiant dans le bundle,
  verifie sur le bundle de production (0 occurrence de mot de passe de demo).
  Aucun changement de comportement attendu.
- **Etats de chargement** : `layouts/DashboardLayout.vue` entoure le `<router-view>`
  d'un `<Suspense>` avec indicateur (les vues sont chargees dynamiquement : la zone
  de droite restait vide pendant le telechargement du chunk). 10 vues principales
  demarrent desormais avec leur drapeau de chargement a `true` (1er rendu = indicateur,
  plus de contenu a zero puis spinner puis donnees).
- **i18n** : nouvelle cle `auth.platform_admin_only` dans les 4 langues du catalogue
  partage, puis chaine de sync rejouee (admin/web/ARB mobile + `versions.json`).

Scenarios admin a verifier apres deploiement : refus d'un compte tenant, absence du
selecteur de demo hors DEV, affichage d'un indicateur (et non d'une page vide) au
premier rendu de chaque vue principale.
## Mise a jour 2026-09-10 — honnetete de la copie publique & propagation i18n

Contexte : audit de la presentation publique (vitrine Next.js + site GitHub Pages)
et de la veracite des termes employes. La correction a entraine :

- `shared/i18n/locales/{fr,tr}.json` : prix public Operations corrige (99 € -> 79 €,
  prix canonique ADR-0014 / `PlanSeeder`), puis chaine de sync rejouee — les
  catalogues **admin** (`front/admin-dashboard/src/i18n/locales/*`) et **mobile**
  (`front/mobile_apps/leopardo_core/lib/l10n/*.arb`) ont donc ete regeneres
  mecaniquement, sans changement fonctionnel.
- Surface **web admin** : aucun scenario n'est invalide (catalogues uniquement).
  Le prix affiche reste celui de la page pricing ; le controle de non-regression
  porte sur l'egalite des libelles entre catalogue genere et source.
- Surface **mobile** : aucun comportement modifie ; seule la valeur traduite du
  meme bloc est propagee aux ARB.
- Surface **vitrine** (hors perimetre admin/mobile) : suppression des chiffres
  non mesures (« 99.9% », « 50K+ utilisateurs », « SOC2 », « 4.9 App Store »),
  remplacement des revendications de conformite par leurs formulations etayees,
  ajout des mentions « exemple illustratif » manquantes (equipe `/about`,
  detail des etudes de cas), alignement des metriques sur le registre
  `docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md`.
- `dev-hub/tools/check-public-promises.sh` : 7 motifs supplementaires (conformite
  RGPD affirmative, conformite garantie, SOC2/ISO 27001, « always compliant »).

Aucun parcours critique n'est modifie : le lint, le build et les suites vitrine
restent les gates applicables.
- **#7223 — Web E2E admin : rôle `super_admin` + init carte flotte.** Les specs `accounting-dashboard-golden`, `travel-content`, `travel-contacts` et `fleet-no-session-kill` ont été réalignées sur le garde-fou de rôle introduit par #7205 (le backend plateforme renvoie toujours `super_admin`) ; `FleetView.vue` n'initialise plus Leaflet sans conteneur monté (`await nextTick()` + garde). Aucun changement de parcours fonctionnel.
- **#6872 (V-MEDIA, BC-27 SHOWCASE) — médias de vitrine.** Upload/suppression/liste des médias (logo, images de sections) : types et taille validés (`StoreShowcaseMediaRequest`), isolation tenant, rendu public des médias publiés avec en-têtes de cache, UI d'upload dans l'éditeur de vitrine (`ShowcaseMediaUploader.vue`). Scénarios API : `docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md` ; UI : `docs/GESTION_PROJET/SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`.
- **#7235 / #7234 — inscription par profil + vitrine.** Surface **mobile** : aucun comportement modifié ; seules les **valeurs traduites** des ARB (`front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb`) sont propagées depuis le catalogue partagé — nouvelles clés `signup.*` (profil d'activité, outils, métier), `signupPage.*` (récit de la page d'inscription) et `trial.*` (jours d'essai restants), et mise à jour des libellés `signup.badge/title/subtitle/submitLabel` + `pricing.plans.*.cta` (fin du discours « essai 14 jours » à l'inscription). Aucun parcours mobile n'est modifié : les gates applicables restent le lint, le build et les suites web/vitrine (`e2e/client-company-profile.spec.ts`, `e2e/marketing-funnel.spec.ts`).
- **#7238 / #7240 — inscription : le tunnel s'ouvre sur le choix de l'OFFRE (et l'offre pilote la création du compte).** Le parcours `/signup` gagne une **étape 0 « Offre »** (les 4 offres du catalogue tarifaire, pré-sélectionnées par `?plan=` des CTA `/pricing`, `Continuer` bloqué sans sélection) et le tunnel passe à 4 temps (offre → profil → outils/métier → coordonnées). L'offre choisie est désormais **réellement appliquée** : `POST /trial/signup` restreint `plan` aux codes connus (`Rule::in`) et `VerifyTrialSignup::resolveTrialPlan($code)` crée la société sur l'offre **demandée** (au lieu du premier plan actif, soit Free). Surface **web client** : scénarios `e2e/marketing-funnel.spec.ts`, `e2e/client-company-profile.spec.ts`. Surface **web admin** : aucun comportement modifié — seules les **valeurs traduites** des catalogues (`front/admin-dashboard/src/i18n/locales/*.json`) sont propagées depuis le catalogue partagé (4 clés `signup.stepPlanLabel`/`planTitle`/`planSubtitle`/`planContinue`). Surface **mobile** : seules les ARB (`front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb`) sont régénérées, aucun parcours modifié.

## Mise a jour 2026-09-13 — inscription sans friction (PR #7275, issues #7273/#7274)

- **Surface web client / vitrine — parcours d'inscription modifie** : le formulaire ne demande
  plus le role (fondateur implicite), ni la taille d'equipe, ni le telephone (l'e-mail est
  verifie par code), ni le pays (resolu cote serveur par geolocalisation via l'en-tete
  plateforme `x-vercel-ip-country` — `request.geo` n'existe plus en Next 16, correction du
  2026-09-13 ci-dessous), avec
  repli `COUNTRY_REQUIRED` + selecteur affiche uniquement si la detection echoue). Le choix
  **entreprise / independant** est conserve. Apres le code de verification, la session est
  ouverte automatiquement (cookie httpOnly) et l'utilisateur entre directement dans son espace.
  L'offre choisie (`?plan=`) est rappelee sur le formulaire. Scenarios applicables :
  `front/web/e2e/marketing-funnel.spec.ts`, `front/web/e2e/client-company-profile.spec.ts`,
  et la suite unitaire `jest` (desormais executee par le job requis
  « Frontend — ESLint + TypeScript »).
- **Surface API** : `POST /api/v1/trial/signup` accepte un champ optionnel `locale`
  (`fr|en|ar|tr`) qui pilote la langue de l'e-mail de verification **et** la langue du tenant
  provisionne ; `POST /api/v1/trial/verify` renvoie `data.token` (jeton de session, `null` si
  l'auto-connexion n'a pas pu etre ouverte). Les chaines de l'e-mail de verification
  (`api/resources/views/emails/trial-verification.blade.php`) sont desormais externalisees dans
  `api/lang/*/emails.php` (garde I18N).
- **Surface mobile** : aucun comportement modifie ; seules les **valeurs traduites** des ARB
  (`front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb`) sont propagees depuis le
  catalogue partage — 3 nouvelles cles `signup.planSelected`, `signup.planChange`,
  `signup.countryDetectionFailed`. Aucun parcours mobile n'est modifie.
- **Surface web admin** : aucun comportement modifie ; seules les **valeurs traduites** des
  catalogues (`front/admin-dashboard/src/i18n/locales/*.json`) sont propagees depuis le
  catalogue partage (memes 3 cles). Gates applicables : lint, build et suites web/admin.
- **Suite unitaire web remise au vert** : les 5 tests rouges sur `main` (boutique, travel
  portal, absences, lettering) sont corriges — aucun n'etait un « timeout jsdom » : selecteur
  faussement positif, dates figees devenues anterieures au `min` des champs date, periode
  figee, locale non fixee. La suite `jest` est desormais executee par un job **requis**, ce qui
  empeche toute regression unitaire silencieuse.

## Mise a jour 2026-09-13 (2) — tunnel d'inscription : retours fondateur

- **Geolocalisation du pays reellement lue (defaut de la PR #7275, corrige)** : `request.geo`
  a ete retire de `NextRequest` en Next 16, et `next/headers` n'expose ni `geolocation()` ni
  `ipAddress()`. Le repli etait donc TOUJOURS `undefined` : le pays n'etait jamais detecte et
  le selecteur de repli s'affichait pour 100 % des visiteurs, avec un message negatif
  (« nous n'avons pas pu detecter votre pays »). La route lit desormais l'en-tete injecte par
  la plateforme (`x-vercel-ip-country`, plus `cf-ipcountry` pour Cloudflare Pages), ne
  transmet qu'un code ISO a 2 lettres, et le libelle de repli devient neutre
  (« Selectionnez votre pays. », x4 langues). Le test unitaire qui fabriquait un
  `request.geo` inexistant — donc validait une fiction — est remplace par des tests sur les
  en-tetes reels, un cas d'en-tete invalide, et la priorite du choix de l'utilisateur.
- **Page tarifs : acces direct aux offres** : la redirection `/signup` sans `?plan=` pointe
  vers `/pricing#plans` (fragment, pas query : un prefetch de `/signup` suit la
  redirection, et une cible avec query laissait ce prefetch en suspens — e2e vitrine
  `marketing-funnel` en timeout a 90 s), qui affiche immediatement les 4 offres (titre court
  « Choisissez votre offre », libelles du tunnel reutilises) sans le hero marketing de 60 vh,
  sans tableau comparatif, sans FAQ ni bandeau final. Mesure au navigateur (viewport 800 px) :
  le nom du premier plan passe de y=1254 a y=357 ; le selecteur de devise, simple confort
  d'affichage, est masque sur ce chemin. `/pricing` sans parametre est inchange.
- **Colonne gauche de `/signup` allegee et rendue vraie** : la liste « Ce que vous obtenez
  tout de suite » (3 preuves) est retiree, et les 3 etapes decrivent le parcours REEL
  (e-mail + entreprise -> code a 6 chiffres par e-mail -> entree directe, sans mot de passe a
  creer). Deux des trois textes precedents etaient faux : l'etape « outils et metier » avait
  ete retiree par #7249 et l'etape « vous definissez votre mot de passe » est remplacee par
  l'auto-connexion apres verification. Le sous-titre du hero est aligne.
- **Surface web client / vitrine** : aucun changement de contrat API. Scenarios applicables :
  `front/web/e2e/marketing-funnel.spec.ts` et la suite unitaire `jest`
  (`src/app/api/forms/signup/__tests__/route.test.ts`, 8 cas).
- **Surface API** : aucun changement de code dans ce lot. Le correctif d'auto-connexion
  (`data.token`) et de langue de l'e-mail de verification est deja sur `main` (PR #7275).
- **Surface mobile / web admin** : aucun comportement modifie ; seules les valeurs traduites
  sont propagees depuis le catalogue partage (suppression des cles `signupPage.proof*`,
  reecriture de `signupPage.sideTitle`/`step1..3`/`subheadline` et du libelle
  `signup.countryDetectionFailed`).

## Mise a jour 2026-09-13 (3) — SEO & AI-Search de la vitrine (PR #7315, issue #7314)

- **Pourquoi ce lot existe** : audit SEO/AI-SEO de la vitrine. Le SEO classique etait deja
  sain (robots.txt + `Sitemap:`, sitemap 49 URL / 49 en HTTP 200, canonicals, hreflang,
  titres/descriptions localises x4, `SoftwareApplication`/`FAQPage`/`Article`/`JobPosting`),
  mais le SEO generatif etait absent : recherche `llms.txt`, `GPTBot`, `ClaudeBot`,
  `PerplexityBot`, `Google-Extended`, `GEO`, `AEO` dans le depot = **zero occurrence**.
- **Ajouts** : routes `/llms.txt` et `/llms-full.txt` (localisees `?lang=fr|en|tr|ar`,
  `text/plain`, composees depuis les sources existantes — aucune duplication de contenu) ;
  groupe explicite de 17 crawlers IA dans `robots.txt` avec **repetition des prefixes
  proteges** (un groupe dedie ecrase `*` : l'oublier ouvrait `/dashboard`, `/api`,
  `/payroll`) ; noeud `WebSite` + `alternateName`/`sameAs` sur `SoftwareApplication` et
  `Article` ; `BreadcrumbList` serveur (blog, etudes de cas, guides) ; `Article` JSON-LD
  deplace du composant client `BlogArticle` vers `blog/[slug]/layout.tsx` (il n'existait
  qu'apres execution du JavaScript, donc invisible aux crawlers sans JS) ; `x-default`
  hreflang (seo.ts, sitemap.ts, layout racine) ; `VideoObject` serveur sur `/videos`.
- **Contenu / metadonnees** : 12 etudes de cas reecrites (titres 21-35 -> 47-53 car.,
  descriptions 39-54 -> 137-154) **et localisees x4** — c'etait la derniere surface vitrine
  servie en FR sur les pages en/tr/ar ; maillage du hub `/case-studies` retabli (0 -> 12 liens
  sortants vers les etudes de detail) ; 10 titres > 60 car. retailles -> **0 sur 196
  pages-locales mesurees** ; marque dupliquee dans le `<title>` de `/terms` et `/privacy`
  corrigee ; H1 anglais « Integrations » -> « Integrations » accentue ; `<title>` de
  `/download` aligne sur l'acces pilote reel ; hero d'accueil « 8 pays » -> **21** (verite de
  `GET /api/v1/supported-countries`, 21 pays tous `available: true`).
- **Surface web vitrine** : c'est la surface modifiee. Scenario applicable : suite unitaire
  `jest` (`src/lib/__tests__/ai-search.test.ts`, `src/app/__tests__/robots.test.ts`, garde de
  longueur des titres dans `seo-locale.test.ts`, `sitemap.test.ts` realigne sur `x-default`).
  Verification de recette : `196 pages-locales` (49 URL x 4 locales) servies par un build de
  production -> 0 titre > 60, 0 page sans JSON-LD, `/llms.txt` 200 en `text/plain`, hub a 12
  liens x4 locales.
- **Surface API** : aucun changement de code. Aucune route, aucun payload modifie.
- **Surface mobile / web admin** : **aucun comportement modifie**. Les catalogues
  `front/admin-dashboard/src/i18n/locales/*.json` et `front/mobile_apps/leopardo_core/lib/l10n/*.arb`
  evoluent uniquement comme **artefacts generes** par les syncs i18n
  (`shared/i18n/sync/sync-{web,backend,mobile}.js`), du fait de l'ajout des cles partagees
  `seo.llms.*` et `seo.breadcrumb.*` (20 cles x 4 langues). Ces cles n'ont pas d'ecran admin :
  elles alimentent les fichiers AI-search et les fils d'Ariane de la vitrine. Aucun scenario
  de test admin n'est donc impacte.
- **Non fait, volontairement** : aucun signal de confiance fabrique (pas de
  `Review`/`AggregateRating` sur les temoignages et etudes de cas, explicitement fictifs ;
  pas de bios d'auteur — les 4 auteurs du blog sont des personnes fictives). Migration i18n
  `?lang=` -> sous-repertoires `/en/ /tr/ /ar/` laissee en chantier dedie (~40 fichiers :
  middleware, 25 layouts, sitemap, liens internes, 301).

## Mise a jour 2026-09-14 — onboarding client : tunnel honnete, Google, mot de passe (PR #7353, issue #7352)

- **Contexte** : test de bout en bout de l'inscription d'un compte client (navigateur reel + API, dev et prod).
  Le tunnel n'aboutissait pas et le prospect ne pouvait pas le savoir (« Still being created — we will email you the
  access link » alors que le job de provisioning etait en echec).
- **Surface API** : `POST /api/v1/trial/signup` (repli `guided_trial`), `GET /api/v1/trial/status`,
  `POST /api/v1/trial/set-password` (politique de mot de passe : 12 caracteres minimum + 1 chiffre),
  `GET /api/v1/auth/google` (nouveau parametre `intent=signup`), `GET /api/v1/auth/google/callback`
  (renvoie l'identite verifiee sur e-mail inconnu **uniquement** avec l'intention d'inscription ; le parcours
  invitation-first reste inchange). Scenarios a couvrir par les suites existantes
  (`AuthGoogleSignInTest`, `GoogleOAuthStateTest`, tests du module Billing) — aucune suite retiree.
- **Surface web vitrine** : `/signup` (page epuree, bouton « Continuer avec Google », reprise du suivi apres
  rechargement), ecran de suivi du provisioning (message d'echec actionnable), copie FR de la connexion,
  `e2e/marketing-funnel.spec.ts` (assertion alignee sur le formulaire, plus sur le hero retire).
- **Surface mobile / web admin** : **aucun comportement admin modifie.** Seul le libelle du champ de mot de passe de
  la connexion plateforme passe de « Access Key » / « Cle d'Acces » a « Mot de passe » (cles `auth.access_key_label`
  et `auth.access_key_required`, x4 langues), ainsi que l'accent de `shell.pushUnconfigured` en francais. Les scories
  de test admin existantes (`login-smoke.spec.js`, `login-ux.spec.js`, `platform-auth-smoke.spec.js`) ne dependent pas
  de ce libelle : aucun scenario admin n'est impacte, aucune nouvelle spec n'est requise.
## Mise a jour 2026-09-14 — dette front : `middleware` -> `proxy` (Next 16), racine Turbopack, `AnimatePresence`, attributs Vue (PR #7305)

- **Surface web client / vitrine — proxy serveur renomme (aucun changement de comportement)** : la convention
  de fichier Next 16 est passee de `middleware` (depreciee : « The "middleware" file convention is deprecated.
  Please use "proxy" instead. ») a `proxy`. `front/web/src/middleware.ts` -> `front/web/src/proxy.ts`, fonction
  exportee `middleware` -> `proxy`. Les **trois responsabilites critiques portees par ce fichier sont
  inchangees** et couvertes individuellement par le nouveau test unitaire
  `front/web/src/lib/__tests__/proxy-responsibilities.test.ts` : (1) gate d'auth de la zone dashboard (sans
  cookie `leopardo_token` valide -> `/auth/login`) ; (2) `/signup` sans offre souscriptible -> `/pricing#plans` ;
  (3) normalisation de la locale vitrine (`?lang=` puis `Accept-Language`) -> en-tete `x-vitrine-lang`. Les
  suites existantes sont realignees (`proxy-session-token.test.ts`, `session-token-format.test.ts`,
  `protected-prefixes.test.ts`). Scenario de recette manuelle : `curl` sur le dev server — `/signup` 307 ->
  `/pricing#plans`, `/signup?plan=pilot` 200, `/dashboard` 307 -> `/auth/login`, `/employees/42` 307 ->
  `/auth/login`, `/restaurant` 307 -> `/restaurateur`, `/pricing?lang=en` -> `x-vitrine-lang: en`.
- **Surface web vitrine — avertissement framer-motion du funnel** : la `AnimatePresence mode="wait"` de la FAQ
  de `/pricing` recevait une **liste mappee** (`filteredFaq.map(...)`) donc plusieurs enfants par passe ;
  c'est la page servie par la redirection `/signup` sans `?plan=`, d'ou le constat d'audit « reproduit sur
  `/signup` ». Le mode est retire (mode par defaut = liste qui filtre). Garde de non-regression :
  `front/web/src/lib/__tests__/animate-presence-mode-wait.test.ts` (analyse AST : aucune `AnimatePresence`
  `mode="wait"` ne recoit un `xxx.map(...)` comme enfant direct ; reste rouge avant le correctif). Les
  transitions d'etapes du tunnel (`SignupForm`, `checkout`, `RestaurantSolutionWizard`) sont inchangees : leurs
  blocs conditionnels sont mutuellement exclusifs (un seul enfant par passe), verifie par la meme garde.
- **Surface web admin** : la racine du composant `<Sidebar>` (deux noeuds racines : overlay mobile + panneau) ne
  pouvait rien heriter, ce qui produisait a chaque montage du back-office
  `[Vue warn]: Extraneous non-props attributes (class)`. `inheritAttrs: false` + `v-bind="$attrs"` sur le
  panneau rendent l'attribut du consommateur (`DashboardLayout` passe `class="fixed inset-y-0 left-0 z-50"`)
  heritable, rendu inchange. Scenario de non-regression : charger une vue du back-office et verifier l'absence
  de l'avertissement dans la console (cf. `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`, section 3).
- **Surface API / mobile** : aucun changement de code, aucun contrat modifie.
- **Non traite, hors perimetre de ce lot** : avertissement Next `scroll-behavior: smooth` (attribut
  `data-scroll-behavior` a poser sur `<html>`) et migration i18n `?lang=` -> sous-repertoires `/en/ /tr/ /ar/`.
>
## Mise a jour 2026-09-16 — positionnement « suite metier » (PR #7518, issue #7428)

- **Surface web admin** : seul le **libelle produit** change. `app.title` du dashboard passe de
  « Leopardo RH » a « **Leopardo — suite metier** » (en : « Leopardo — Business Suite » ; ar :
  « ليوباردو — حزمة الأعمال » ; tr : « Leopardo — İşletme Yönetimi Paketi »), et le namespace
  partage **`seoRoot`** (5 cles de phrases canoniques : racine, manifeste PWA, image OG) est
  propage aux cibles du catalogue par `shared/i18n/sync/sync-web.js`.
  `front/admin-dashboard/src/i18n/locales/*.json` sont des fichiers **generes** (union
  semantique #3853) : le diff du dashboard est mecanique, aucun composant / route / contrat d'API
  n'est touche. Scenario de non-regression : charger une vue connectee du back-office dans les
  **4 locales** et verifier le titre applicatif (« suite metier » localise, jamais
  « logiciel RH ») ainsi que le fait que « Leopardo RH » reste le nom de l'**application** RH &
  paie, pas la categorie du produit (cf. `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`, section du
  2026-09-16 ; garde `dev-hub/tools/check-naming-drift.sh`).
- **Surface API / mobile** : aucun changement de code. `api/lang/*/shared.php` et les ARB mobiles
  ne bougent que par la **synchronisation** du catalogue partage (cibles generees : `sync-backend`,
  `sync-mobile`) — voir la note du meme jour dans `SCENARIOS_TEST_MOBILE_FLUTTER.md`.

## Mise a jour 2026-09-18 — entretien conversationnel + checklist personnalisee (PR #7630, issues #7493/#7494)

- **Surface API** : nouvel entretien de preparation tenant-scoped (`GET /api/v1/setup-interview`,
  `PATCH /api/v1/setup-interview/answers`, `POST /api/v1/setup-interview/complete`) porte par
  `SetupInterviewController` + `SetupInterviewPlanner` (mapping reponses -> plan `{solutions, tools}`,
  fail-closed sur allowlist, plancher solo #7423). A la completion, `SeedDefaultSteps` genere la
  checklist d'onboarding **personnalisee** a partir des reponses et des modules actifs (jamais de
  kiosque/geofence sans presence terrain ; etapes deja completees/sautees toujours conservees ;
  tenants sans entretien : 10 etapes par defaut inchangees). Les titres d'etapes et le message
  d'erreur de validation passent par le catalogue `api/lang/*/onboarding.php` (garde i18n
  PA2-I18N-007 / #5432). Scenarios automatises :
  `api/tests/Feature/Onboarding/SetupInterviewControllerTest.php` (contrat, idempotence du
  complete, rejet 422 des reponses hors allowlist sans ecriture) et
  `api/tests/Feature/Onboarding/SetupInterviewSeedingTest.php` (profils restaurateur/solo vitrine,
  convergence des etapes `pending` apres entretien).
- **Surface web** : nouveau parcours `setupInterview` (catalogue `shared/i18n/locales/*.json`,
  synchronise vers `front/web` et `front/admin-dashboard` par `sync-web.js`) — questions
  passables une a une, recapitulatif d'activation, reprise ulterieure.
- **Surface mobile** : cles ARB synchronisees par `sync-mobile.js` (cibles generees), aucun
  contrat modifie.

## Mise à jour 2026-09-19 — lot audit vendeur vitrine (PR #7667, issues #7662–#7665)

- **Surface web (vitrine)** : redirects des URLs devinables (`/login`, `/register`,
  `/onboarding`, `/tarifs`, `/inscription`, `/connexion`, `/a-propos` — 404 vérifiés en prod),
  gate session + robots + sw.js sur `/crm`, `/accounting`, `/edu-manager`, `/fuel`
  (2 nouveaux tests de garde dans `protected-prefixes.test.ts`), 404 globale localisée
  (`vitrine.notFound.*` ×4) et Navbar pilotée par le catalogue (`vitrine.nav.*` ×4 —
  fin des libellés FR sans accents / TR sans diacritiques). Scénarios automatisés :
  Jest front/web complet (127 suites), garde funnel e2e (proxy touché).
- **Surface API / mobile** : aucun changement de code. `api/lang/*/shared.php` et les ARB
  mobiles ne bougent que par la **synchronisation** du catalogue partagé (`sync-backend`,
  `sync-mobile`) — clés additives `vitrine.notFound.*` / `vitrine.nav.*`, aucun contrat modifié,
  aucun scénario mobile nouveau requis.

## Mise à jour 2026-09-19 — hygiène du dépôt, tranche 2 de #7654 (PR #7692)

- **Surface mobile** : documentation uniquement — les READMEs de `leopardo_employee`,
  `leopardo_manager` et `leopardo_hr` pointent désormais vers la régénération à la demande
  des exemples API (`python dev-hub/tools/generate_api_examples.py`) au lieu du dossier
  versionné `docs/api-mock-data/` (sorti du dépôt). **Aucun code, contrat ni scénario mobile
  modifié** — aucun scénario nouveau requis.

## Mise à jour 2026-09-19 — verticale HealthManager BC-31 (PR #7818, issues #7785–#7792)

- **Surface API** : nouvelle surface `/api/v1/health-manager/*` (63 opérations — référentiel
  structure, patients, rendez-vous, consultations/prescriptions, hospitalisations,
  facturation des soins, dashboard). Scénarios automatisés :
  `api/tests/Feature/HealthManager/` (**71 tests / 517 assertions** — matrice canonique par
  domaine : 401 non authentifié / 403 solution inactive `HEALTH_SOLUTION_INACTIVE` /
  403 employé lambda / happy path / 404 cross-tenant), dont les invariants métier :
  conflit de créneau praticien 409, machine à états des rendez-vous 422, lit occupé 409
  sous transaction, confidentialité médicale (réception 403 même en lecture), MRN et
  numérotation facture séquentiels par tenant, prix figés à la ligne, sur-paiement 422.
- **Surface web** : parcours `(dashboard)/health/*` (hub, patients, rendez-vous,
  hospitalisations, facturation, référentiel) gatés par le flag `healthmanager`
  (catalogue `client-features.ts`, non self-activatable) ; `/health` ajouté aux préfixes
  protégés (session + proxy + sw.js — couvert par les gardes `protected-prefixes.test.ts`).
  Jest front/web complet vert (135 suites / 1198 tests).
- **Surface mobile** : aucun contrat modifié — clés `health.*` additives propagées par la
  synchronisation du catalogue partagé, aucun scénario mobile nouveau requis (app dédiée
  éventuelle = lot V1).

## Mise à jour 2026-09-20 — fail-fast sur URL backend manquante en production (PR #7881, issue #7842)

- **Surface web admin** : `front/admin-dashboard/src/services/api.js` ne se replie plus en
  silence sur l'API dev Render (`gestionemployerbackend.onrender.com`) quand `VITE_API_URL`
  est absente. Scénarios : (1) build de production (`import.meta.env.PROD`) **sans**
  `VITE_API_URL` → erreur explicite au chargement de l'application (message technique
  `[admin-dashboard] VITE_API_URL is not set in a production build…`, plus aucun appel vers
  l'API dev) ; (2) build de production **avec** `VITE_API_URL` posée → comportement normal,
  toutes les requêtes partent vers l'URL configurée ; (3) dev/test sans variable → repli dev
  conservé mais signalé par un `console.warn`. Aucun composant / route / contrat d'API
  modifié — le changement est un durcissement de la résolution de configuration.
- **Surface web (vitrine / travel-web)** : même durcissement dans
  `front/web/src/lib/backend-url.ts`, `front/travel-web/src/lib/backend-url.ts` (copies
  synchronisées) et `front/web/src/lib/csp.ts` — throw au **runtime** de production
  (résolution d'URL lors d'une requête, et côté client), jamais pendant la phase de build
  Next (`NEXT_PHASE === PHASE_PRODUCTION_BUILD`, cas du job CI lighthouse qui build sans
  secrets backend). Scénarios automatisés : `front/web/src/lib/__tests__/backend-url.test.ts`
  et `front/web/src/lib/__tests__/proxy-csp.test.ts` (repli + warn en dev/test et en phase de
  build ; erreur actionnable au runtime prod ; aucun warn quand la variable est posée).
- **Surface API / mobile** : aucun changement de code, aucun scénario nouveau requis.

## Mise à jour 2026-09-20 — refonte UX espace web client (PRs #7882..#7886, issues #7860..#7864)

- **Surface API** : `PATCH /auth/profile` accepte désormais `phone` (#7861 — cas PHPUnit
  `test_employee_can_update_name_and_phone_without_email` dans `AuthProfileSettingsTest`) ;
  nouveaux endpoints `POST/GET /billing/collections` (#7863 — suite `BillingCollectionApiTest` :
  création/listing/pagination, validation 422, RBAC principal 403, isolation cross-tenant) et
  type de profil `cash` (`TenantPaymentProfileApiTest` étendu) ; flux d'invitation durci (#7864 —
  `EmployeeInvitationOnboardingTest` : préservation des resource-assignments au resend,
  employé archivé → 410 à l'activation).
- **Surface web** : suites Jest nouvelles/adaptées — `account-page.test.tsx` (8 cas : profil
  éditable, PATCH + resync session, mot de passe, panneau 2FA, carte abonnement),
  `encaissements-page.test.tsx` (6 cas : familles, profil cash sans secret, encaissements
  enregistrés), `employees-page.test.tsx` (11 cas : page unique équipe, grants, invitations,
  archivage), `team-page.test.tsx` (redirection), `layout-header-menu.test.tsx` (menu avatar
  simplifié + hover-intent), `tenant-branding.test.ts` (9 cas : cache + événement).
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue partagé
  `settingsPage.*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.

## Mise à jour 2026-09-20 — remise au vert des e2e web sur main (PR #7956, issue #7955)

- **Surface web** : specs Playwright réalignées sur l'UX mergée (#7882..#7886, #7853, #7748) —
  `auth-client-smoke`, `marketing-funnel`, `funnel-tracking`, `payroll-compliance`,
  `shop-order`, fixtures `authenticated.ts` (mocks branding/invitations) ; régression réelle
  réparée dans `/employees` (chargement non bloquant). Admin : `sidebar-unique-entries`
  réaligné (Formations sous « RH & Paie »).
- **Surface mobile** : uniquement la correction d'accents du catalogue partagé propagée aux
  ARB par `sync-mobile.js` (« Barèmes fiscaux »/« Taux légaux », régression #7725) — aucun
  contrat ni écran mobile modifié, aucun scénario mobile nouveau requis.
- **Surface API** : aucun changement de code backend, aucun scénario nouveau requis.
## Mise à jour 2026-09-20 — affectation d'employés aux succursales restaurant (PR #7919, issue #7909)

- **Surface API** : nouveaux endpoints `GET/POST /restaurant/branches/{branch}/staff` et
  `PATCH/DELETE /restaurant/branches/{branch}/staff/{assignment}` (module RestaurantManager,
  table `restaurant_branch_staff`). Scénarios PHPUnit : suite `RestaurantBranchStaffTest`
  (CRUD complet, 409 doublon + restauration d'une affectation soft-deleted, 422 employé
  cross-tenant, 404 branche d'un autre tenant, 403 RBAC ressource-scopée
  `restaurant_branch`).
- **Surface web** : page `/restaurant/team` (BranchSelect partagé, affectation, changement de
  rôle, retrait) — suite Jest `restaurant/team/__tests__` + tuile « Équipe » du hub
  restaurant ; préfixe protégé inchangé (`/restaurant`). Scénario e2e Playwright dédié dans
  `client-business-flows` (parcours affecter → renommer rôle → retirer).
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  `restaurant.team.*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.

## Mise à jour 2026-09-28 — assistant IA du portail web (PR #8253, issue #8224, BOS-035)

- **Surface web** : nouvelle page protégée `/assistant` (module `front/web/src/modules/assistant/`)
  — panneau de chat, badges `tools_used`, cartes de confirmation write (confirm/reject),
  historique des conversations ; préfixe protégé `/assistant` ajouté (`protected-prefixes.ts`,
  `proxy.ts`, `sw.js`). Scénarios : e2e Playwright `front/web/e2e/assistant.spec.ts` (question →
  tool → réponse ; write → confirmation → exécution) + Jest `assistant-panel.test.tsx`.
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue partagé
  `assistant*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.
- **Surface API** : aucun changement backend (consomme les endpoints assistant existants),
  aucun scénario nouveau requis.

## Mise à jour 2026-10-11 — vitrine vague 2 : héro 3D étiquetée et premium, navbar « Carrières », newsletter compacte, connexion harmonisée (PR #8416, issues #8403 → #8410)

- **Surface web** : pages `/`, `/signup`, `/auth/login`, navbar et footer — constellation
  3D agrandie et alignée haut avec étiquettes de modules orbitaux et indice d'interaction
  (#8403, #8404), rendu premium de la scène (#8405), entrée navbar « Carrières » à la
  place de « Contact » (#8406), newsletter footer compacte (#8407), page de connexion
  harmonisée sur la grammaire de /signup (#8408, #8409), scène 3D de fond toujours
  estompée (#8410). UI/i18n uniquement, aucun flux fonctionnel nouveau : les suites Jest
  vitrine existantes couvrent le périmètre (156 suites / 1332 tests vertes — Navbar,
  HeroSection, HeroScene3D, SignupForm, login) ; aucun scénario e2e nouveau requis.
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  partagé `vitrine.nav.careers`, `vitrine.hero3d.*`), aucun contrat mobile modifié —
  aucun scénario mobile nouveau requis.
- **Surface API** : aucun changement backend — aucun scénario nouveau requis.

## Mise à jour 2026-10-12 — espace restaurateur : rotations, app mobile serveur et réseaux i18n (PR #8430, issues #8431, #8432)

- **Surface API** : aucune route nouvelle — la page Rotations consomme l'API Planning/HR
  existante (`GET/POST /schedules`, `PUT/DELETE /schedules/{id}`,
  `POST /schedules/{id}/assign-employees`). Les seuls changements backend sont i18n et
  conformité (contrat `LoggerInterface` dans `CompleteSetupInterview` à la place de la
  façade `Log` ; `SolutionActivator` non `final` pour rester mockable) — les scénarios API
  existants restent valables, aucun scénario nouveau requis.
- **Surface web admin** : catalogues `front/admin-dashboard/src/i18n/locales/*.json`
  resynchronisés (clés `restaurant.rotations.*` et `restaurant.home.rotations/mobileServer`)
  — clés additives uniquement, aucune interaction admin modifiée, aucun scénario admin nouveau
  requis.
- **Surface web (front/web)** : nouvelle page protégée `/restaurant/rotations` (préfixe
  `/restaurant` déjà couvert par `protected-prefixes.ts`) et deux nouvelles tuiles du hub
  `/restaurant` — hors périmètre de la présente garde ; vérifications dédiées dans la PR
  (tsc, eslint, tsc vitrine).
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue partagé
  `restaurant.rotations.*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.

## Mise à jour 2026-10-13 — héro immersif vague 3 : constellation 12 modules, nuit permanente (PR #8443, issues #8437, #8438, #8439)

- **Surface API** : aucun changement backend — aucun scénario nouveau requis.
- **Surface web (front/web)** : héro d'accueil retravaillé (constellation pleine scène
  à 12 modules en orbite, nébuleuses additives, « Pile Leopardo » 3D retirée, trame du
  héro stage déplacée en globals.css) — UI/i18n uniquement, les suites Jest vitrine
  existantes couvrent le périmètre (HeroBusinessOS3D, HeroSection) ; tolérance
  documentée pour l'hexa #6366f1 (nébuleuse indigo, web-design-hex-allowlist.txt) —
  aucun scénario e2e nouveau requis.
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  partagé `vitrine.hero3d.*`), aucun contrat mobile modifié — aucun scénario mobile
  nouveau requis.

## Mise à jour 2026-10-13 — héro « constellation France » + inscription pack-aware (PR #8463, issues #8461, #8462)

- **Surface API** : `VerifyTrialSignup` mémorise `metadata.vertical` après activation des
  solutions sectorielles (miroir du parcours guidé) — assertion ajoutée à
  `TrialSolutionsActivationTest` (suites PHP/PHPStan déléguées à la CI, pas de runtime PHP
  dans le sandbox) ; aucune route, aucun contrôleur, aucun contrat modifié — aucun
  scénario API nouveau requis.
- **Surface web (front/web)** : héro enrichi (France en constellation en toile de fond,
  étoiles filantes, scintillement de la poussière, responsive mobile du premier écran) et
  inscription pack-aware (`/signup?pack=<slug>` → `solutions[]`, bandeau i18n ×4,
  question secteur exclue de l'entretien si verticale connue) — 13 tests Jest ajoutés
  (pack-signup, SignupForm, SetupInterview, FranceConstellation) ; E2E funnel vérifié
  6/6 chromium — aucun scénario e2e nouveau requis.
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  partagé `signup.packSelected`), aucun contrat mobile modifié — aucun scénario mobile
  nouveau requis.

## Mise à jour 2026-10-16 — Marketing OS : centre de commande marketing du Super Admin (PR #8529, issue #8528)

- **Surface API HTTP** : nouveau groupe de routes Super Admin
  `platform/marketing-os/*` (+ alias `admin/marketing-os/*`), garde
  `auth:super_admin_api` + `platform.permission:marketing.manage` — tableau de
  bord, stratégie/calendrier (`content_ideas`), médiathèque (`marketing_assets`),
  campagnes (`marketing_campaigns`), publications par plateforme
  (`marketing_publications`), promotion d'une idée en tâche de production
  (`marketing_production_tasks`) et résolution du mode de publication
  `direct`/`assisted`. Scénarios automatisés : `MarketingOsPlatformTest`
  (12 cas — isolation tenant, promotion idée → tâche, ressource reliée à
  plusieurs publications, suivi par plateforme/statut, distinction
  direct/assisté, conservation de l'URL et de la date réelles, RBAC).
- **Surface web (front/admin-dashboard)** : espace « Marketing OS »
  (`views/marketing/MarketingOsView.vue` + panneaux `MarketingOsDashboardPanel`,
  `MarketingOsStrategyPanel`, `MarketingOsCompanyPicker`, `MarketingOsStatusBadge`),
  service `services/marketingOs.js`, entrée de navigation et route protégée —
  clés i18n ×4 (`front/admin-dashboard/src/i18n/locales/*.json`).
- **Surface mobile** : aucun contrat mobile modifié — aucun scénario mobile
  nouveau requis.

## Mise à jour 2026-10-16 — Marketing OS, lots #8530–#8533 : statistiques réelles, visibilité, capacités de publication, IA assistée (PR #8574)

- **Surface API HTTP** : extension du groupe Super Admin `platform/marketing-os/*`
  (+ alias `admin/marketing-os/*`), mêmes gardes `auth:super_admin_api` +
  `platform.permission:marketing.manage`. Nouvelles routes — rafraîchissement des
  statistiques d'une publication (`POST …/publications/{id}/stats/refresh`), objectifs
  de visibilité SEO/SEA/AEO/GEO (`GET`/`POST …/visibility-objectives`), capacités de
  publication par plateforme (`GET …/publishing-capabilities`) et brief de production
  assisté par IA (`POST /v1/marketing/ai/suggest-production-brief`). Scénarios
  automatisés : `MarketingPublicationStatsTest` (statistiques issues d'un appel API
  **réel**, jamais inventées ; `unavailable` sans donnée ; mesure antérieure jamais
  détruite par un échec), `MarketingVisibilityObjectiveTest` (contenu ↔ objectif,
  provenance `measured`/`estimated`/`unavailable` fail-closed, aucune visibilité
  garantie, aucun système parallèle au centre de visibilité existant),
  `MarketingPublishingCapabilityTest` (source de vérité « direct vs assisté »,
  YouTube/TikTok déclarés sans connecteur, Profile Key **chiffrée**, échec alimentant
  `error_message` + `attempt_history` sans écraser l'historique) et
  `MarketingAiProductionBriefTest` (`media_generated` toujours `false`, aucun statut de
  publication modifié par un appel IA).
- **Surface web (front/admin-dashboard)** : `front/admin-dashboard/src/services/marketingOs.js`
  étendu aux nouveaux endpoints (statistiques, visibilité, capacités) — clés i18n ×4
  inchangées côté service.
- **Surface mobile** : aucun contrat mobile modifié — aucun scénario mobile
  nouveau requis.

## Mise à jour 2026-10-16 — KDS/POS branchés sur la file hors-ligne (PR #8535, issues #8493, #8494)

- **Surface API** : aucun changement backend — aucun scénario API nouveau requis.
- **Surface web (front/web)** : les écrans cuisine (KDS) et caisse (POS) passent par la
  file hors-ligne partagée. Nouveaux : hook `useOfflineSync` (câblage DOM online/offline,
  rejeu à la reconnexion, erreurs conservées) et composant `ConnectionIndicator`
  (état de connexion + opérations en attente + « Réessayer »). Scénarios Jest :
  `use-offline-sync.test.ts` (4 cas : envoi en ligne, mise en file hors ligne + rejeu,
  idempotence, échec conservé) ; `restaurant-kitchen-page.test.tsx` (4 cas, inchangés).
  Le POS utilise une clé d'idempotence STABLE (session + panier) → pas de double commande.
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  partagé `offline.*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.

## Mise à jour 2026-10-16 — BC-24 TRAVEL OS : QR du billet, vérification d'authenticité, position véhicule (PR #8541, issues #8538, #8539, #8540)

- **Surface API** : deux routes ajoutées à `api/routes/modules/travelagency.php` —
  `POST /travel/tickets/verify` (vérification d'authenticité en **lecture seule**,
  distincte de la consommation `check-in` ; statut `valid`/`void`/`expired`/`already_used` ;
  code invalide et référence inexistante → **même** 404 ; cross-tenant → 404 ;
  permission `travel.checkin`) et `POST /travel/vehicles/{travelVehicle}/position`
  (dernière position connue, source obligatoire `gps`/`app`/`estimated`, permission
  `travel.manage`, cross-tenant → 404). Scénarios détaillés :
  `docs/GESTION_PROJET/SCENARIOS_TEST_API_GITHUB_ACTIONS.md`.
- **Surface web (front/travel-web, front/admin-dashboard)** : aucun contrat modifié —
  aucun scénario web nouveau requis. Le QR est rendu dans le PDF du billet existant
  (`api/resources/views/travel/ticket.blade.php`), l'application mobile de scan n'est
  pas modifiée (l'endpoint accepte le contenu scanné **ou** une saisie manuelle).
- **Surface mobile** : aucun contrat mobile modifié — aucun scénario mobile nouveau requis.
- **Scénarios automatisés** : `api/tests/Feature/Travel/TravelOsQrGpsConcurrencyTest.php`
  (20 cas, 55 assertions) — charge utile QR sans PII, aller-retour `parse`, rejet de
  charge utile inconnue, PNG valide, `data:` URI dans le PDF, vérification
  valide/annulé/expiré/déjà utilisé, code invalide, cross-tenant, permission refusée,
  non-consommation par la vérification, idempotence du check-in (opérateur + horodatage
  + unicité de l'événement outbox), billet annulé refusé, véhicule sans position,
  position GPS, position estimée marquée non-GPS, source inconnue rejetée, cross-tenant.

## Mise à jour 2026-10-16 — enrôlement/révocation d'appareils (PR #8537, issue #8499)

- **Surface API** : nouvelle route tenant `DELETE /api/v1/edge/{nodeId}`
  (`EdgeNodeController::revoke`, groupe `auth:sanctum` + `tenant` + `api.manager`)
  — révocation d'un appareil par le tenant lui-même, portée STRICTEMENT limitée à
  la `company_id` de l'utilisateur (nœud d'un autre tenant → 404, jamais de fuite
  inter-tenant). Aucun contrat existant modifié (les routes `GET/POST /api/v1/edge`
  et `POST /{nodeId}/sync` restent inchangées). Scénario : couvert par le test
  d'écran `devices-page.test.tsx` (appel `DELETE /edge/{id}`) ; le test d'intégration
  backend d'isolation inter-tenant est suivi par #8496.
- **Surface web (front/web)** : nouvelle page protégée `/settings/devices` — enrôlement
  (nom, établissement, poste), affichage du jeton UNE SEULE FOIS avec avertissement,
  liste des appareils (état en ligne / dernière synchro), révocation. Scénarios Jest :
  `devices-page.test.tsx` (3 cas : chargement de la liste, jeton affiché une fois +
  avertissement, révocation via `DELETE /edge/{id}`).
- **Surface mobile** : clés ARB propagées par `sync-mobile.js` uniquement (catalogue
  partagé `devices.*`), aucun contrat mobile modifié — aucun scénario mobile nouveau requis.

## Mise à jour 2026-10-16 — verticale agricole Farm OS (BC-37@@FARM@@, PR #8572, issues #8560-#8564)

- **Surface API** : nouvelle surface tenant `/api/v1/farm/*` (27 routes, `api/routes/modules/farm_os.php`)
  — réglages (`PUT /farm/activities`, `PUT /farm/capabilities`, `GET /farm/capabilities/available`),
  `GET /farm/dashboard`, `GET|POST /farm/sites`, `GET|POST /farm/parcels`
  (+ `GET /farm/parcels/{id}/history`), `GET|POST /farm/crop-cycles`
  (+ `POST /farm/crop-cycles/{cycle}/close`), `GET|POST /farm/operations` (+ `/today`, `/late`,
  `/start`, `/complete`, `/skip`, `/cancel`, `/assign`, `/progress`, `/report-problem`).
  Toutes derrière le gate `module.farm_os` (feature flag `companies.features.farm_os`,
  fail-closed ⇒ 403 sans le flag). Aucun contrat existant n'est modifié.

- **Scénarios attendus (À EXÉCUTER en CI — non exécutés dans cet environnement, cf. limites) :**

| Cas | Attendu |
|---|---|
| requête `/api/v1/farm/*` sans `companies.features.farm_os` | 403 (gate module, fail-closed) |
| outil métier non activé (`farm_capabilities.enabled = false`), appel **direct** de l'API | 403 (gating serveur, pas seulement UI) |
| parcelle avec `area_value` sans `area_unit` (ou l'inverse) | 422 |
| parcelle `area_source = measured` **sans** géométrie stockée | 422 (ADR-FARM-0003) |
| parcelle `area_source = measured` **avec** géométrie | 201, `geometry_available = true` |
| superficie saisie sans `area_source` | 201, provenance enregistrée `declared` (jamais `measured` par déduction) |
| planifier `fertilization` / `crop_protection` sans capacité `stocks_inputs` | 403 |
| opération `planned` → `done` directement | 422 (`INVALID_TRANSITION`) |
| modification d'une opération `done` (`/progress`) | 422 (`OPERATION_IMMUTABLE`) |
| `cancel` d'une opération `in_progress` sans motif | 422 (motif requis) |
| rejeu `POST /farm/sites/{site}/operations` avec le même `client_operation_id` | même opération renvoyée, **une seule ligne persistée** |
| `PUT /farm/activities` : ajout d'une activité, retrait d'une autre | ajout idempotent ; retrait = clôture `ended_at`, **aucune donnée supprimée** |
| valeur hors registre fermé (activité, `op_type`, `area_unit`) | 422 (allowlist fail-closed) |
| ressource d'un autre tenant | 404/403 uniforme, aucune fuite inter-tenant |
| `GET /farm/dashboard` | sections filtrées par capacités RÉELLEMENT activées + `pending_capabilities` pour les modules non livrés (jamais de zéro trompeur) |

- **Couverture livrée et RÉELLEMENT EXÉCUTÉE (domaine pur, sans base)** :
  `api/tests/Unit/Modules/FarmOs/` — `FarmAreaGuardTest` (cohérence valeur/unité, `measured` sans
  géométrie refusé, défaut `declared`, conversion m²), `FarmCapabilityRecommenderTest` (profil
  végétal sans cheptel, éleveur sans irrigation, socle toujours proposé, valeurs inconnues
  ignorées), `FarmOperationStatusTest` (machine à états fermée, opération close immuable),
  `FarmOsManifestTest` (identité `farm_os`/`agriculture`, dépendance dure `rh` seule, permissions
  `farm.*`, 13 capacités) → **23 tests, 85 assertions, OK** (PHPUnit 11.5, bootstrap PSR-4 autonome,
  PHP 8.2 local) ; `php -l` → 0 erreur sur les 35 fichiers Farm OS.

- **Limites déclarées** : `composer install` impossible dans l'environnement de la session (vendor
  absent ; `pdo_pgsql`, `redis`, `imagick` et PostgreSQL indisponibles) ⇒ **aucun scénario HTTP/feature
  de ce tableau n'a été exécuté** ; ils restent à couvrir par `api/tests/Feature/FarmOs/**` sur
  runner CI. L'isolation multi-tenant et le gating par permission ont été vérifiés par lecture du
  socle (`BelongsToCompany`, `TenantManager`, `EmployeeModuleGrant`), **pas par exécution**.

- **Surface web / mobile** : aucune page web ni clé ARB Farm OS dans cette tranche ⇒ aucun scénario
  Jest/Flutter nouveau requis. Onboarding (étapes front) et application mobile agricole restent à
  concevoir après audit (Phase 4 de la mission).

## Mise à jour 2026-10-16 (2) — Farm OS étape 4 : PROVISIONNEMENT de l'espace (BC-37, PR #8572)

- **Surface API ajoutée** : `POST /api/v1/farm/provision` (`api/routes/modules/farm_os.php`,
  `FarmSettingsController::provision`) — la surface tenant `/api/v1/farm/*` passe de 27 à **28 routes**.
  Toujours derrière le gate `module.farm_os` (fail-closed ⇒ 403 sans le flag). Aucun contrat existant
  n'est modifié ; réutilise le mécanisme d'activation existant (`SolutionActivator::activateWithDependencies`)
  — **aucun second système de tenants, rôles, permissions ou provisioning**.

- **Scénarios attendus (À EXÉCUTER en CI — non exécutés dans cet environnement, cf. limites) :**

| Cas | Attendu |
|---|---|
| `POST /farm/provision` avec une activité valide et aucun outil décidé | 200 ; flag `farm_os` posé ; outil = proposition du recommandeur ; refus explicites persistés pour le reste |
| rejeu du même `POST /farm/provision` | 200, statut `already_active` ; **aucune** ligne dupliquée (`farm_activities`, `farm_capabilities`) |
| `POST /farm/provision` avec `capabilities: {parcels_crops: false}` | outil refusé persisté et **respecté** (jamais réactivé par le recommandeur) |
| refus explicite rejoué une seconde fois | le refus **reste** un refus (idempotence ≠ réinitialisation) |
| profil `cereal_crops` uniquement | jamais de capacité `livestock` ; jamais d'action « cheptel » dans `next_actions` |
| profil `cattle` uniquement | capacité `livestock` activée ; jamais de capacité `irrigation` |
| `POST /farm/provision` sans `activities` ou avec une valeur hors registre fermé | 422 (allowlist fail-closed) |
| `POST /farm/provision` puis relecture de la `checklist` | `farm_first_site` / `farm_first_parcel` / `farm_first_operation` à `false` — le provisioning ne prétend jamais avoir créé de donnée métier |
| provisioning de l'exploitation A | aucune ligne `farm_*` pour l'exploitation B ; `farm_os` non activé pour B (isolation multi-tenant) |

- **Couverture livrée et RÉELLEMENT EXÉCUTÉE (domaine pur, sans base)** : `api/tests/Unit/Modules/FarmOs/`
  + `api/tests/Unit/Core/Feature/` → **43 tests, 741 assertions** (PHPUnit 11.5, PHP 8.2 local) ;
  `php -l` → 0 erreur sur les fichiers modifiés. Les 2 échecs restants de cette sélection
  (`ModuleRegistryGuardTest` clé « fuel » ; `SetupInterviewPlannerTest` mapping `commerce`→`retail`)
  sont **pré-existants sur `main`** (run CI `38855132171`, commit `bb0d4153`) et hors périmètre Farm OS.

- **Contrat de provisioning couvert par tests feature à exécuter en CI** (aucune base ici) :
  `api/tests/Feature/Modules/FarmOs/FarmProvisioningTest.php` — 9 cas (activation, idempotence,
  non-destruction d'un refus, modularité végétal/élevage, checklist honnête, actions suivantes bornées
  aux outils activés, isolation multi-tenant).

- **Limites déclarées** (mise à jour 2026-10-19) : PostgreSQL 15 + PostGIS sont désormais
  disponibles dans l'environnement de session (`php8.2-pgsql`, base `leopardo_test`) ⇒ **les
  scénarios Feature Farm OS sont exécutés localement** : `tests/Unit/Modules/FarmOs` **87 tests /
  472 assertions** et `tests/Feature/Modules/FarmOs` **104 tests / 249 assertions**, 0 échec.
  Invocation locale : `CI=true DB_HOST=127.0.0.1 php vendor/bin/phpunit tests/Feature/Modules/FarmOs`
  (`CI=true` neutralise la réécriture d'hôte `isRunningInsideDocker()` de `tests/TestCase.php`).
  Reste **non exécutable localement** : `vendor/bin/pint` exige PHP ≥ 8.3 (session en 8.2) ⇒ la
  conformité de style est vérifiée en CI par le job `Backend Quality` ; le formatage a toutefois été
  contrôlé hors CI avec `php-cs-fixer` 3.64 en appliquant les règles du preset Laravel.

- **Suite de régression d'isolation ajoutée (2026-10-19)** : `FarmTenantIsolationTest` (7 cas) couvre
  récoltes, cheptel, finance et file de synchronisation ; `FarmInputConcurrencyTest` (8 cas) couvre le
  rejeu du même `client_movement_id`, le refus de surconsommation, l'ajustement absolu convergent et la
  cohérence `quantity_after` ↔ quantité du lot. **Toute ligne étrangère est insérée en SQL brut puis
  relue via `crossTenantForPlatformAdmin()`** : `BelongsToCompany` écrase `company_id` à l'écriture
  (#7646), donc un objet construit en PHP ne prouverait rien.
  Ces tests ont révélé un **trou d'isolation réel** : `FarmProfitabilityService::linkSale()` acceptait
  n'importe quel identifiant de lot de récolte ou d'animaux sans vérifier son propriétaire. La garde
  `FARM_FINANCE_SALE_TARGET_NOT_IN_COMPANY` refuse désormais l'imputation sur une ligne appartenant à
  un autre tenant.
- **Surface API (SUPERAPP-P0, #8611)** : nouvelle route publique `GET /api/v1/public/discover`
  (découverte cross-verticale, sans auth, `throttle:shop-public`). Scénarios couverts par
  `api/tests/Feature/Platform/PublicDiscoveryTest.php` : (1) agrégation multi-verticale
  (restaurant + hébergement + vitrine publiés) ; (2) fail-closed — entité `is_public=false`,
  société `suspended`/`expired` ou feature verticale absente → **jamais** retournée ;
  (3) `?type=` inconnu → `422` ; (4) `?near=lat,lng` → seules les entités géolocalisées
  dans `radius_km`, triées par distance croissante ; (5) DTO public strict (aucun `id`,
  `company_id`, `status`) ; (6) `per_page` borné à 50. Aucune migration, aucun nouveau rôle.

## Mise à jour 2026-10-18 — pilotage des stacks de déploiement (PR #8699, issues #8671-#8674)

- **Surface API (superadmin)** : deux routes plateforme sous
  `platform.permission:infra.manage` —
  `GET /api/v1/platform/infra/stacks` (état des stacks dev/prod lues dans
  `deploy/*-stacks.json` + `dispatch_configured`) et
  `POST /api/v1/platform/infra/stack-switch` (bascule d'un tier).
  Contrats documentés dans `api/openapi.yaml` (schémas `PlatformInfraStack`,
  `PlatformInfraTier`).
- **Scénarios attendus côté API** :
  | Cas | Attendu |
  |---|---|
  | appel sans `infra.manage` (support, finance, marketing) | **403** |
  | `GET /stacks` avec jeton configuré | 200, `dispatch_configured: true`, une entrée par tier |
  | `GET /stacks` sans `GITHUB_STACK_SWITCH_TOKEN` | 200, `dispatch_configured: false` (écran informatif) |
  | `POST` sur la stack déjà active | **409**, `reason: deja_active` |
  | `POST` sur une stack `planned` (sans `health_url`) | **409**, `reason: non_basculable` |
  | `POST` sur une stack absente du registre | **422**, `reason: stack_inconnue` |
  | `POST` avec `confirm` absent/faux | **422** (garde d'interface) |
  | `POST` valide, jeton absent | **503** (fail-closed, rien n'est déclenché) |
  | `POST` valide, jeton présent | **202**, `data.previous` = stack active avant bascule |
  | rejeu du même `POST` après succès du workflow | la stack cible est devenue active → **409** (aucun ping-pong) |
- **Surface infrastructure (non testable en PHPUnit)** : `scripts/stack-switch.sh`
  refuse en prod `--seed`, `--force` seul, une cible sans `health_url`, une cible
  malade, et une cible dont `db.host` diffère de la stack active. Scénarios
  couverts par exécution réelle du script sur le registre du dépôt
  (`--dry-run`) et par `scripts/stack-health.sh --tier prod`.
- **Surface admin (Vue)** : carte `InfraStacksCard.vue` sur Supervision Système —
  bouton désactivé si `dispatch_configured=false`, refus de l'API remonté en
  toast. Scénario manuel : couper `GITHUB_STACK_SWITCH_TOKEN` sur le service API
  et vérifier que l'écran reste lisible et n'offre pas de bascule.

## Chat horizontal — groupes de discussion (#8746)

- **Contexte** : le fil de discussion existant (`PA2-COMM-002`, `/conversations`)
  est binaire (employé ↔ manager). Cette livraison ajoute `kind = group` avec
  `conversation_participants` (rôles `creator`/`admin`/`member`, curseur de
  lecture par participant). L'appartenance d'un groupe est régie **uniquement**
  par la table de participants ; celle d'un fil `direct` reste déduite de
  `employee_id`/`manager_id`.
- **Surfaces API** : `POST /api/v1/conversations/groups`,
  `GET|POST /api/v1/conversations/{thread}/participants`,
  `DELETE /api/v1/conversations/{thread}/participants/{employee}`,
  `POST /api/v1/conversations/{thread}/leave`.
  Contrats documentés dans `api/openapi.yaml` (paramètre `ConversationThreadId`,
  schémas `ConversationThread`, `ConversationParticipant`).
- **Scénarios attendus côté API** :
  | Cas | Attendu |
  |---|---|
  | création avec participants du même tenant | **201**, `kind: group`, `created_by`, une ligne `creator` + N lignes `member` |
  | création avec un `employee_id` d'un autre tenant | **422**, aucune ligne créée |
  | création sans aucun autre participant | **422** |
  | ajout par un `member` | **404** (jamais 403 : ne révèle pas l'existence du fil) |
  | ajout par `creator`/`admin` | **201**, `role: member` |
  | ré-ajout d'un membre déjà présent | **201**, ligne existante (idempotent, pas de doublon) |
  | retrait d'un `member` par un `admin` | **204**, ligne supprimée |
  | retrait d'un `admin` par un autre `admin` | **404** |
  | retrait du `creator` (même par lui) | **422** |
  | `leave` par un `member` | **204**, puis `GET /conversations/{thread}` → **404** |
  | `leave` par le `creator` | **422** (doit transmettre son rôle) |
  | tout endpoint de groupe par un non-participant | **404** sur les 5 |
  | `GET /conversations` depuis un autre tenant | **200** avec `data: []` (aucune fuite) |
  | lecture par un participant | met à jour **son** `last_read_message_id`, pas celui des autres |
  | fil `direct` existant après migration | `kind: direct`, **aucune** ligne de participation, contrat inchangé |
- **Isolation multi-tenant** : les identifiants de participants sont résolus avec
  `company_id` explicite ; un id étranger produit 422 et jamais une ligne
  silencieusement ignorée. `BelongsToCompany` + `findForActor()` restent le
  garde-fou de lecture.
- **Non couvert par tests** : charge (`k6`), reconnexion UI (dépend de la phase
  P6), `migrate` complet hors environnement de test. Spécifications fournies au
  §13 de `docs/mission-business-os/16_chat_horizontal_audit.md`.

## Mise a jour 2026-10-19 — Chat horizontal, phases P2 a P6 (PR feat/bos-chat-phases-2-6, issues #8747, #8748, #8749, #8750, #8751)

Perimetre : extension du module existant `App\Modules\Notification` (BC-13 COMMS).
Aucun nouveau BC, aucun second systeme de messagerie, d'auth, de notification ou
de fichiers.

- **Surfaces API ajoutees ou etendues** :
  `GET /api/v1/conversations/{thread}/messages` (curseur `before_seq` /
  `after_seq` / `per_page`), `PATCH|DELETE /api/v1/conversations/{thread}/messages/{message}`,
  `POST /api/v1/conversations/{thread}/reports`,
  `GET|POST /api/v1/conversations/blocks`,
  `DELETE /api/v1/conversations/blocks/{employee}`,
  `GET|POST /api/v1/conversations/reports`,
  `GET /api/v1/conversations/moderation/reports`,
  `POST /api/v1/conversations/moderation/reports/{report}/resolve`.
  Contrats dans `api/openapi.yaml` (schemas `ConversationMessage`,
  `ConversationBlock`, `ConversationReport`, parametre `ConversationMessageId`).
- **Migrations** : `2026_10_19_000928_8747_...` (colonnes `seq`,
  `client_message_id`, `reply_to_message_id`, `edited_at`, `deleted_at`,
  `deleted_by_id`, `attachment_disk`, `last_message_seq` + index partiels) ;
  `2026_10_19_000929_8750_...` (`conversation_blocks`, `conversation_reports`).
  Les deux sont **additives** et reentrantes (`schemaTableExists` /
  `schemaHasColumn`), avec backfill de `seq` pour l'existant.
- **Scenarios attendus cote API** :
  | Cas | Attendu |
  |---|---|
  | envoi nominal | **201**, `seq` alloue, `last_message_seq` incrementé |
  | rejeu du meme `client_message_id` | **200**, meme `id`, **aucun** second message |
  | meme `client_message_id` dans un autre fil | **201** (unicite **par fil**) |
  | deux envois concurrents, meme cle | **une seule** ligne creee (course rattrapee, 23505) |
  | `reply_to_message_id` d'un autre fil | **422** |
  | `GET` sans parametre | derniere page, ordre `seq` croissant |
  | `before_seq` | messages anterieurs, ordre croissant, `has_more` fiable |
  | `after_seq` | uniquement les messages posterieurs (rattrapage) |
  | `per_page=100000` | **200** mais `per_page: 100` (plafonne) |
  | `PATCH` par l'auteur | **200**, `edited_at` renseigne, aucun nouveau message |
  | `PATCH` par un autre participant (meme manager) | **404**, corps inchange |
  | `PATCH` sur un message supprime | **422** |
  | `DELETE` par l'auteur | **204**, `deleted_at` pose, `seq` conserve, corps vide |
  | `DELETE` repete | **204** (idempotent) |
  | message supprime dans l'historique | ligne presente, `deleted: true`, `body: ""` |
  | message sans corps ni piece jointe | **422** |
  | piece jointe seule | **201**, `body: ""` |
  | piece jointe > 5 Mo | **422** |
  | piece jointe dont le MIME declare ment (ELF en `.pdf`) | **422** (type reel via `finfo`) |
  | telechargement par un non-participant | **404** |
  | fichier absent du disque | **410** |
  | non-participant sur `GET`/`POST`/`PATCH`/`DELETE` | **404** sur chacun, jamais 403 |
  | fil ou message d'un autre tenant | **404** |
  | blocage d'un employe | **201**, unique par paire, idempotent |
  | auto-blocage | **422** |
  | blocage d'un employe d'un autre tenant | **422**, aucune ligne |
  | creation de fil direct apres blocage (les deux sens) | **422** |
  | ajout du bloque dans un groupe | **422** |
  | tiers non concerne par le blocage | **201** (fil cree) |
  | signalement d'un message du fil | **201**, `reported_employee_id` = auteur |
  | signalement d'un message d'un autre fil | **422** |
  | signalement par un non-participant | **404** |
  | motif hors liste fermee | **422** |
  | `GET /conversations/reports` | **200**, uniquement les signalements de l'appelant |
  | file de moderation par un non-manager | **422** |
  | file de moderation par un manager d'un autre tenant | **200** avec `data: []` |
  | cloture d'un signalement deja clos | **200**, premiere decision preservee |
  | envoi au-dela du quota | **429** |
- **Isolation multi-tenant** : toute lecture passe par `findForActor()`
  (scope `company_id` + appartenance) ; les identifiants cibles (blocage,
  signalement) sont resolus **dans le tenant de l'appelant** et un identifiant
  etranger produit **422**, jamais une ligne silencieuse. La file de moderation
  est explicitement tenant-scopee.
- **Lea** : aucun scenario croise. Le chat humain et l'assistant IA restent deux
  systemes separes ; aucun test de chat ne traverse `PlatformAdminAiChatTest`.
- **Resultats reels** (`CI=true`, PHP 8.4 + PostgreSQL 15) :
  `ConversationMessagesTest` **15 tests** verts, `ConversationModerationTest`
  **18 tests** verts, suite conversation **53 tests / 259 assertions** vertes ;
  `pint --test` **PASS** ; **PHPStan niveau 8 `[OK] No errors`** ; frontend
  `tsc --noEmit` 0 erreur, `eslint` 0 warning, `jest` 6/6 sur `lib/chat.ts`.
- **Non couvert par tests** : charge (`k6`) — aucun environnement deploye
  joignable ; la reprise de connexion est couverte cote client (`mergeMessages`)
  et cote API (`after_seq`), mais pas en E2E navigateur ; `CHAT_ATTACHMENT_DISK`
  n'est pas positionne en production, donc la perte des pieces jointes au
  redeploiement (risque R1) reste **ouverte** tant que l'exploitant ne l'a pas
  configure.

## Mise a jour 2026-10-20 — Chat horizontal, lot UI Vue/Flutter + R1 + charge (#8754)

Surfaces **sans nouvelle route** : ce lot ne modifie aucune API. Il ajoute des
clients (Vue, Flutter) et des tests de charge sur `/conversations/*` deja livre.
Le contrat d'autorisation est donc **inchange** et reste verifie par les tests
existants (`ConversationMessagesTest`, `ConversationModerationTest`).

| Cas | Attendu |
|---|---|
| piece jointe ecrite sur le disque A, configuration basculee vers B, telechargement | **200** (le disque est relu depuis le message, pas depuis la config) |
| piece jointe ecrite apres bascule de configuration | **200** depuis le nouveau disque |
| fichier reellement absent du disque | **410**, jamais 500 ni 404 |
| telechargement par un non-participant | **404**, jamais 403 |
| liste des fils sans contexte tenant (super-admin hors impersonation) | **401** -> etat UI explicite « contexte entreprise requis » |
| messagerie desactivee pour l'entreprise | **403** -> etat UI « messagerie desactivee » |
| envoi avec un `client_message_id` deja utilise | **200** (rejeu reconnu), jamais un doublon |
| envoi au-dela du quota d'ecriture | **429** |
| reprise apres coupure reseau (`after_seq`) | messages manques recuperes, **aucune perte, aucun doublon**, ordre `seq` croissant |

- **Isolation** : le client Vue n'affiche que ce que l'API renvoie ; aucun filtre
  d'acces cote navigateur n'est presente comme une securite. Aucun scenario ne
  traverse `PlatformAdminAiChatTest` — le chat humain et **Lea** restent deux
  systemes separes.
- **Resultats reels executes** (`CI=true`, PHP 8.4 + PostgreSQL 15) :
  `ConversationAttachmentPersistenceTest` **4 tests / 19 assertions** verts ;
  `--filter=Conversation` **88 tests / 392 assertions** vertes ;
  `jest src/lib/__tests__/chat.test.ts` **6/6** ;
  **PHPStan niveau 8 `[OK] No errors`** sur `app/Modules/Notification` + le test R1 ;
  `pint --test` PASS sur les fichiers du lot ; `eslint` **0 erreur** ;
  `vite build` **reussi** (30,80 s).
- **Tests de charge reellement executes** (k6 v0.49.0, API locale `artisan serve`
  mono-processus, `CACHE_STORE=array`) : `smoke` **674/674** checks, p95 **111 ms** ;
  `launch` (15 VU) **4365/4396** checks, p95 **827 ms** — seuil de 800 ms
  **franchi**, consigne tel quel ; reconnexion **12/12**, **0 message perdu,
  0 doublon**. Ces valeurs sont un **plancher** de developpement, jamais une
  mesure de capacite de production.
- **Decouverte operationnelle** : avec `CACHE_STORE=redis` et aucun Redis
  joignable, **toutes** les routes repondent `429 TOO_MANY_REQUESTS_DEGRADED`
  (fail-closed du throttle) — le chat depend donc entierement de Redis/Upstash.
- **Non couvert** : Flutter **non compile** (aucun SDK Dart dans l'environnement
  d'execution) ; E2E navigateur de reconnexion ; scenario `growth` (120 VU) ecrit
  mais non execute ; `CHAT_ATTACHMENT_DISK` toujours **non positionne** en
  production, donc **R1 reste ouvert** (`docs/mission-business-os/17_chat_attachments_runbook.md`).

---

### S-Léa-01 — Parcours Léa : description libre → plan → confirmation (#8229, #8230)

- **Surface API** : `POST /api/v1/onboarding/lea/interpret` et
  `POST /api/v1/onboarding/lea/confirm` (throttle `ai-sensitive`,
  RBAC `principal`/`rh`, 404 si `onboarding.lea.enabled` est OFF).
- **Objectif** : prouver que le parcours Léa **n'active jamais rien sans
  confirmation**, et qu'il dégrade proprement quand le LLM est coupé.
- **Tests automatisés** : `tests/Feature/Onboarding/InterviewAnswerExtractorTest.php`
  (**14 tests / 35 assertions**) et
  `tests/Feature/Onboarding/LeaOnboardingControllerTest.php`
  (**10 tests / 33 assertions**).
- **Cas couverts** :
  1. `interpret` propose un plan et **n'active aucune solution** (vérifié en
     base) ;
  2. `confirm` avec un jeton invalide → **409**, zéro activation ;
  3. `confirm` avec le jeton retourné → activation par `CompleteSetupInterview`
     (chemin existant, aucun nouveau chemin) ;
  4. **parité de plan** entre Léa et l'entretien déterministe pour les mêmes
     réponses ;
  5. LLM indisponible → `fallback_required` / `llm_unavailable` ;
  6. description hostile → `fallback_required` / `injection_detected` avec
     **0 appel LLM** ;
  7. valeur hors allowlist → `clarification`, jamais de correction silencieuse ;
  8. flag OFF → **404** ; employé → **403** ; anonyme → **401**.
- **Résultats réels exécutés** (`CI=true`, PHP 8.4 + PostgreSQL 15) :
  `--filter=InterviewAnswerExtractorTest` **14 passed / 35 assertions** ;
  `--filter=LeaOnboardingControllerTest` **10 passed / 33 assertions** ;
  PHPStan niveau 8 (`phpstan-strict.neon`, la config CI) **0 erreur** ;
  `pint --test` **OK** sur tous les fichiers du lot.
- **Non couvert** : pilotage du taux de réussite par secteur sur du **trafic
  réel** (relève de BOS-044, pilote mesuré) ; appels à un fournisseur LLM
  réel (les tests substituent `ModelInferencePort` par un double scripté).
- **Note de décision** : le flag `ONBOARDING_LEA_ENABLED` est **OFF par
  défaut** — le parcours introduit un appel LLM payant dans le funnel
  d'inscription, son activation relève d'une décision d'exploitation.


## Lot 2026-10-31 — Vitrine Blog Enrichi, Infographies SVG, Calculateur ROI et Gestion Blog Super Admin (refs #8708)

- **Composants concernes** :
  - `front/web/src/modules/vitrine/components/sections/BlogArticle.tsx` (barre de progression scroll, callouts `[!TIP]`/`[!WARNING]`/`[!NOTE]`, support images markdown)
  - `front/web/src/modules/vitrine/components/sections/RoiCalculator.tsx` (simulateur ROI interactif sur `/pricing`)
  - `front/web/src/modules/vitrine/data/blog.ts` (enrichissement 5 articles avec infographies SVG)
  - `front/admin-dashboard/src/views/marketing/BlogManagerView.vue` (interface double volet redaction + previsualisation)
  - `api/app/Modules/Marketing/Interfaces/Api/V1/Controllers/PlatformBlogController.php` (CRUD API `/platform/blog/posts`)
- **Cas couverts** :
  1. Affichage article vitrine : progression de lecture calculée dynamiquement au scroll ;
  2. Rendu des infographies SVG locales dans le markdown du corps d'article ;
  3. Interactivité du simulateur ROI : calculs d'économies annuelles et ROI % selon secteur, effectif et coût horaire ;
  4. Rédaction super admin : double volet avec mise à jour réactive de la prévisualisation ;
  5. CRUD API plateforme : listing, consultation, création, mise à jour et suppression d'articles sous permissions `marketing_os.view`/`marketing_os.manage`.
- **Preuves et gardes verifiees** :
  - `check:mojibake` : OK (aucun caractère double-encodé UTF-8)
  - `check:french-copy` : OK (aucune forme interdite dans la copy FR)
  - `check:orphans` : OK (27 pages landing, toutes liées)
  - `check:assets` : OK (5 assets de marque conformes)
  - `check-vitrine-agent-lock.sh` : OK (autorisation accordée à la branche vitrine)
  - `php -l` : 0 erreur de syntaxe


## Lot 2026-11-04 — Convergence de l'activation d'invitation (refs #9114, #9117)

- **Composants concernes** :
  - `api/app/Core/Auth/Domain/Contracts/InvitationActivationContract.php` (nouveau contrat Core/Auth)
  - `api/app/Modules/HR/Infrastructure/Services/InvitationActivationService.php` (implementation HR, garde #8717)
  - `api/app/Modules/HR/Infrastructure/Services/UserInvitationService.php` (reprise de compte par resend d'invitation)
  - `api/app/Http/Controllers/Web/InvitationManagementController.php` (surface Web d'administration)
  - `api/app/Http/Controllers/Web/PlatformCompanyController.php` (surface Web plateforme)
  - `api/app/Modules/Onboarding/Interfaces/Api/V1/Controllers/OnboardingController.php` (surface API onboarding)
- **Cas couverts** :
  1. Un employe deja invite qui reclique le lien d'invitation **converge** vers son compte existant au lieu d'en creer un second ;
  2. Le contrat `InvitationActivationContract` est resolu par le conteneur et lie l'implementation HR (aucun couplage Core -> Module) ;
  3. La garde #8717 (pas de dependance Core vers un Module) reste respectee ;
  4. Les deux surfaces (Web admin et API onboarding) partagent le meme chemin d'activation ;
  5. Le resend d'invitation ne cree pas de doublon d'employe ni de doublon d'utilisateur.
- **Preuves et gardes verifiees** (`CI=true`, PHP 8.4 + PostgreSQL 15) :
  - `php artisan test tests/Feature/Onboarding` : **121 passed / 538 assertions** ;
  - `phpstan-strict.neon` niveau 8 : **0 erreur** ;
  - `pint --test` : **OK** sur tous les fichiers du lot.
- **Non couvert** : parcours navigateur de bout en bout sur le lien d'invitation recu par email (couvert par les tests de feature, pas par un E2E Playwright).

## Lot 2026-11-07 — M2 Couloir 16 : compte public, OTP téléphone, cycle de vie, jetons push (refs #9104)

- **Composants concernes** :
  - `api/app/Core/Auth/Interfaces/Api/V1/Controllers/PublicPhoneOtpController.php` (nouveau — OTP par telephone, canal public)
  - `api/app/Core/Auth/Interfaces/Api/V1/Controllers/PublicAccountController.php` (nouveau — refresh, logout-all, suppression differee)
  - `api/app/Core/Auth/Interfaces/Api/V1/Controllers/PublicDeviceTokenController.php` (nouveau — jetons d'appareil publics)
  - `api/app/Core/Auth/Infrastructure/Services/UserAuthService.php` (`loginViaPhone()`)
  - `api/app/Core/Auth/Domain/Models/User.php` (casts + `HasApiTokensContract` explicite)
  - `api/routes/modules/user.php` (6 routes sous `throttle:auth-sensitive` / `auth:user_api`)
  - `api/database/migrations/public/2026_11_07_000300_9104_add_public_account_m2_fields.php` (migration additive)
  - `api/openapi.yaml` (6 chemins), `api/lang/{fr,en,ar,tr}/auth.php` (4 cles x 4 locales)
- **Cas couverts** :
  1. `POST /user/login-code/phone/request` rend **204 dans tous les cas** — numero inconnu, mal forme ou compte suspendu produisent la meme reponse (anti-enumeration) ;
  2. Si le transport SMS n'est pas configure ou si l'envoi echoue, **aucun code n'est stocke** et aucun faux succes n'est rendu ;
  3. Le code est **hache au repos**, a usage unique, TTL 10 min, verrou a 5 echecs ;
  4. Anti-fraude : 3 codes / 15 min par numero, 10 codes / heure par IP, backoff exponentiel (1 / 5 / 15 min) apres 3 echecs ;
  5. `POST /user/login-code/phone/verify` ouvre la session sous `user_api` et horodate `phone_verified_at` — **aucun compte n'est cree** (numero inconnu → 410) ;
  6. `POST /user/refresh` fait tourner le jeton via `RefreshTokenAction` (verrou pessimiste #5581, fenetre de grace 0) ;
  7. `POST /user/logout-all` revoque **tous** les appareils, y compris celui qui porte la requete ;
  8. `DELETE /user/account` exige une **re-authentification** (mot de passe + mot de confirmation) et planifie une suppression **differee de 30 jours**, reversible ;
  9. `POST`/`DELETE /user/device-tokens` enregistrent et suppriment un jeton d'appareil ; le `user_id` vient du jeton authentifie, jamais du corps de la requete ;
  10. **Isolation de guard** : un jeton `user_api` ouvre `/user/me` (200) et **rien** de la surface employe (`/employees` → 401), verifie avec `Auth::forgetGuards()`.
- **Preuves et gardes verifiees** (`CI=true`, PHP 8.2.35 + PostgreSQL 15.19 + PostGIS 3.3) :
  - `PublicPhoneOtpTest` : **14 passed / 46 assertions** ;
  - `phpstan-strict.neon` niveau 8 : **0 erreur** (5 fichiers) ;
  - `phpstan-modules.neon` : **0 erreur** (3 fichiers) ;
  - i18n fr/en/ar(RTL)/tr : 4 cles x 4 locales, parite ;
  - OpenAPI : 6 chemins ajoutes, YAML valide (1438 chemins) ;
  - migration additive : `users.phone_verified_at` / `deletion_requested_at` / `purge_scheduled_at` + `public_device_tokens`, aucune colonne existante modifiee.
- **Non couvert** : l'envoi effectif des notifications push (FCM/APNs) — ce lot enregistre et supprime des jetons, il n'envoie rien ; `Pint` n'a pas pu tourner dans le sandbox (phar exige PHP `^8.3.0`), le style est verifie par la CI.

## 2026-11-09 — BC-10 RECRUITMENT (suite) : annuaire public des portails carrières (#9220)

**Contrat concerné** — `GET /api/v1/public/careers` (**nouveau**) : annuaire des entreprises ayant AU MOINS une offre publiée, consommé par le sitemap pour déclarer les pages carrières.

**Pourquoi cet endpoint** — sans lui, le sitemap devait soit deviner les slugs (impossible), soit ne rien déclarer : les pages carrières restaient invisibles pour Google Jobs.

**Ce que l'endpoint ne fait pas, délibérément** — il ne liste pas TOUS les tenants, seulement ceux qui ont une offre publiée : déclarer au sitemap une page carrières vide enverrait les robots vers une page sans contenu, ce que Google pénalise. Il n'expose que `slug`, `name`, `country` et `last_published_at` — c'est un index de crawl, pas un annuaire commercial.

**`lastmod`** — la date de la dernière offre publiée, jamais `now()` : un `lastmod` qui change à chaque requête fait churner le crawl sans qu'aucun contenu n'ait bougé.

**Isolation** — les offres vivent dans le schéma partagé `shared_tenants` (ADR-0028) et sont filtrées par `company_id` via `TenantManager::withinTenant`, jamais par une requête non qualifiée dépendant du `search_path` courant. Un tenant dont le contexte ne peut pas être résolu (migration en cours, schéma incohérent) est **ignoré** sans casser l'annuaire entier.

- Scénarios à vérifier : **offre publiée** — l'entreprise apparaît dans l'annuaire ; **aucune offre publiée** — l'entreprise est absente ; **offre clôturée** — l'entreprise disparaît si c'était sa seule offre ; **tenant suspendu ou expiré** — absent ; **contexte irrésoluble** — ignoré, les autres restent déclarés ; **`lastmod` stable** — deux requêtes consécutives sans nouvelle publication rendent la même date.
- Couverture : `api/tests/Feature/PublicCareerControllerTest.php` (19 tests sur le lot BC-10), `front/web/src/app/__tests__/sitemap.test.ts`.

## 2026-11-09 — BC-10 RECRUITMENT (suite #9222) : purge RGPD, antivirus des CV, connecteurs reels, E2E admin

**Contrats concernes** — `GET /api/v1/public/careers` (deja decrit ci-dessus) plus trois surfaces internes : la commande `recruitment:purge-expired-applicants`, le contrat `ResumeScanner` (ClamAV / `NullResumeScanner`), et les connecteurs d'agregateurs (`JobBoardClients`) executes par `SyncExternalJobOffersJob`.

- **Purge RGPD** — efface les candidatures dont la date d'expiration est depassee et **rien d'autre** : candidatures en cours, offres publiees et comptes candidats restent intacts. La commande est idempotente (deux passes consecutives ne suppriment pas davantage).
- **Antivirus** — un CV infecte est refuse (422) sous la politique `reject` (defaut) et le fichier est supprime ; sous `quarantine` il est conserve et la candidature acceptee. Un scanner **indisponible** n'est jamais un motif de rejet : le verdict `unavailable` est persiste et le recruteur voit que le fichier n'a pas ete analyse. Un driver inconnu retombe sur `none` (jamais sur `clean`).
- **Connecteurs** — la synchronisation est idempotente (rejouer ne duplique aucune offre, ne supprime aucune offre existante) et met a jour `last_synced_at` / `last_error` de facon honnete ; les identifiants chiffres ne sont jamais serialises (`has_credentials` booleen).
- **E2E admin** — `front/admin-dashboard/e2e/recruitment-job-sources.spec.js` : creation, test de connexion, edition, suppression. Les mocks n'interceptent plus que `**/api/**` — un mock global capturait la navigation SPA elle-meme et la page affichait du JSON brut.
- Couverture : `PurgeExpiredApplicantsTest`, `ResumeScanTest`, `PlatformRecruitmentPortalTest`, `JobBoardClientsTest` (unit), `recruitment-job-sources.spec.js` (7/7 en local).
- Non couvert : l'analyse contre un vrai ClamAV (faux scanner dans les tests) et l'envoi reel vers les agregateurs (reponses HTTP simulees).

## 2026-11-09 — Kit de marque (#9194) : tokens officiels synchronisés web + mobile

**Surface concernée** — `front/mobile_apps/leopardo_core/lib/core/theme/app_colors.dart` (thème partagé de toutes les apps Flutter) et `front/web/src/modules/vitrine/lib/brand-tokens.ts`.

**Pourquoi** — la règle APV **L.07** impose que `docs/REFERENTIEL_PRODUIT/COULEURS.md`, `app_colors.dart` et les configurations Tailwind bougent **ensemble** : un token déclaré côté web mais absent du mobile produit deux rendus divergents de la même marque. Le garde `check-design-token-sync.sh` échoue dans ce cas.

**Ce qui est ajouté** — quatre tokens de surface sombre (`brandSurfaceVariant`, `brandOnSurfaceVariant`, `brandAmberLight`, `brandAmberDeep`), alignés sur les valeurs déjà déclarées dans `COULEURS.md` et `brand-tokens.ts`. Aucune couleur existante n'est modifiée : les accents historiques des écrans de pointage restent à l'identique.

- Scénarios à vérifier : **parité des hexadécimaux** — chaque token de `brand-tokens.ts` a son équivalent dans `app_colors.dart` et dans `COULEURS.md` ; **aucune régression visuelle** — les constantes préexistantes (`mobileMint`, `mobileLavender`, accents de statut) sont inchangées ; **thème sombre** — les nouveaux tokens sont consommés via `Theme.of(context).brightness`, jamais en dur dans un widget.
- Couverture : `front/web/src/modules/vitrine/lib/brand-tokens.test.ts` (parité et valeurs), `dev-hub/tools/check-design-token-sync.sh` (garde CI), `dev-hub/tools/check-web-design-tokens.sh` (tout hexadécimal doit être déclaré dans `COULEURS.md`).
- Non couvert : le rendu visuel réel des apps Flutter (pas de golden test sur ces quatre tokens) — la vérification est statique.

## 2026-11-10 — Audit approfondi du stock multi-tenant + accès téléchargement mobile depuis le profil (PR #9302, issues #9293–#9300)

**Surface concernée** — services de stock des 4 verticales (`RetailStockService`, `RestaurantStockService`, `PharmacyStockService`, `FuelStockService`), leurs modèles de journal, une migration de contraintes `CHECK`, le catalogue logiciel web (`software-catalog.ts`), la table de statut de distribution (`mobile-distribution-status.ts`), la page profil (`settings/account`) et les catalogues i18n (web + mobile `app_*.arb`).

**Pourquoi** — l'audit de surface concluait « bien conçu » ; l'audit approfondi montre que **« bien conçu » n'était pas « bien garanti »** : les 7 faiblesses trouvées sont des écarts entre un invariant **revendiqué par un commentaire** et son application réelle. Le volet B ajoute un accès au téléchargement mobile depuis le profil, en respectant la règle « le mobile est une option, jamais une obligation » (#9275).

**Ce qui est ajouté / corrigé**

- **#9293 — journal Retail append-only** : gardes fail-closed `updating`/`deleting` sur `RetailInventoryMovement` (mêmes que `PharmacyStockMovement`). Un mouvement se contre-passe, il ne se corrige pas.
- **#9294 — verrou du niveau de stock** : `lockedLevel()` ré-acquiert explicitement le verrou après `firstOrCreate` (le rattrapage de violation d'unicité relisait sans `lockForUpdate`).
- **#9295 — coût de transfert** : `transfer()` lit le `avg_cost_minor` du niveau source sous le verrou quand aucun coût n'est fourni (la valeur ne disparaît plus en transit).
- **#9296 — journal Restaurant en politique `warn`** : le delta journalisé est la quantité **réellement consommée** ; l'écart est consigné dans le mouvement (clé i18n `restaurantmanager.stock_shortfall_note`, 4 langues).
- **#9297 — coût de lot Pharmacie** : `receive()` n'écrase plus `unit_cost` avec le défaut `'0'`.
- **#9298 — idempotence Carburant** : `recordEntry()` enveloppe lecture + création dans une transaction et rattrape `UniqueConstraintViolationException`.
- **#9299 — contraintes `CHECK` Retail** : migration additive (`quantity >= 0`, `reason_code IN (…)`, `from_location_id <> to_location_id`, `quantity > 0`), garde `pg_constraint` idempotente, `down()` symétrique.
- **#9300 — accès téléchargement mobile depuis le profil** : carte « Applications mobiles » dans `settings/account`, rendue **uniquement** si la verticale de stock du tenant est activée **et** que le canal de distribution est sain (`isDistributionHealthy`, source de vérité #8628). Un tenant non concerné ne voit **rien** ; un canal en échec ne produit jamais de bouton vers un build inexistant.

**Scénarios à vérifier**

- **Isolation multi-tenant** — aucune fuite : chaque requête porte `company_id`, le scope `BelongsToCompany` s'applique par défaut, et les rares `withoutGlobalScopes()` (Pharmacie, Carburant) sont immédiatement bornés par un `where('company_id', …)`.
- **Concurrence** — deux premières réceptions simultanées sur un niveau inexistant produisent un niveau unique et une quantité correcte ; deux rejeux concurrents de la même clé d'idempotence carburant produisent une seule entrée et deux réponses 2xx.
- **Réconciliation du journal** — en politique `warn`, la somme des mouvements égale le niveau de stock (stock 1.0, demande 3.0 → niveau 0, mouvement −1.0, écart tracé).
- **Valorisation** — un transfert sans coût explicite ne change pas la valorisation totale de l'entreprise.
- **Restriction de l'accès mobile** — un tenant sans verticale de stock (voyage, santé, éducation, carburant, indépendant) ne voit aucune carte ; un tenant Commerce n'en voit pas non plus (`commerce-pos` n'a aucune cible mobile, `leopardo_pos_retail` n'a aucun canal public) ; un canal en échec ne produit aucun bouton.
- **Parité i18n** — les 5 clés `settingsPage.mobile.*` existent dans les 4 langues (fr/en/tr/ar) côté web **et** dans les catalogues mobiles `app_*.arb` régénérés par `sync-mobile.js`.

**Couverture** — `front/web/src/lib/__tests__/tenant-mobile-download.test.ts` (filtrage par tenant, canal sain/échoué), `front/web/src/app/(dashboard)/settings/account/__tests__/account-mobile-download.test.tsx` (rendu conditionnel de la carte), `front/web/src/lib/__tests__/software-catalog.test.ts` (requalification pilotée par la table), `dev-hub/tools/check-mobile-distribution-status.py`, `dev-hub/tools/check-mobile-stock-parity.sh`, `dev-hub/tools/check-hardcoded-accented-messages.sh`.

**Non couvert** — les suites PHPUnit et Flutter ne tournent pas dans le sandbox (ni `vendor/` PHP ni SDK Flutter) : elles sont exécutées par la CI. Le rendu visuel réel de la carte de profil n'a pas de test de snapshot.

---

## COULOIR 16 — M3-bis : profil public, export RGPD, pages PWA, surface Léa

**Pourquoi** — l'audit de couverture fondé sur la page GitHub du dépôt a identifié cinq manques de fond dans le canal public. Chacun est traité dans sa PR, ouverte et jamais mergée. Ce registre consigne les scénarios à vérifier et ce qui est réellement exécuté.

**Ce qui est ajouté**

- **#9443 — `public_profiles`** : table additive du schéma `public`, PK = FK vers `users` (1–1 strict, cascade à la suppression du compte). `preferred_locale` en `varchar(8)` prime sur `users.preferred_language` (`varchar(2)`, incapable de porter `ar-SA`). Contrainte SQL `CHECK` : `notifications_opt_in = true` exige `notifications_consent_at`. Routes `GET|PATCH /user/public-profile`.
- **#9444 — piste d'audit du rattachement** : `PublicIdentityBridge` écrit un `AuditLog` (`action = public_identity.attached`, `company_id` NULL — événement plateforme) à chaque création de rattachement (ADR §8.3-3).
- **#9445 — export RGPD** : `GET /user/data-export` rend compte, profil, favoris, historique de recherche, références d'activité et jetons d'appareil **tronqués** ; la réponse déclare `not_included` (aucune donnée d'un commerçant).
- **#9446 — pages PWA `/activites` et `/profil`** : les deux onglets que `PublicBottomNav` promettait sans que les routes existent.
- **#9447 — surface Léa séparée** : section distincte dans l'onglet Messages ; l'écran dit l'indisponibilité au lieu d'afficher un champ qui échouerait.

**Scénarios à vérifier**

- **Isolation** — `public_profiles` vit dans le schéma `public`, jamais dans un tenant ; aucune route de ce lot ne porte de middleware tenant ; un commerçant ne peut pas lire le profil d'un client.
- **Langue liée au compte** — `PATCH /user/public-profile` écrit `preferred_locale` ; un second appareil relit la même valeur (c'est le cas qu'un stockage local ne couvre pas).
- **Consentement cohérent** — `notifications_opt_in = true` sans date est refusé (422 applicatif, 23514 en SQL direct) ; un retrait (`false`) efface la date.
- **Export sans fuite** — l'export ne contient aucune commande, réservation ni message d'un commerçant ; les jetons d'appareil sont tronqués à 8 caractères.
- **Audit du rattachement** — une création de rattachement produit exactement une ligne `public_identity.attached` ; un rattachement déjà existant n'en produit pas de seconde.
- **États d'écran** — `unauthenticated` n'est pas une erreur (message « connectez-vous ») ; coupure réseau → `error` ; `204` sans corps → succès explicite.
- **Parité i18n** — les libellés des deux pages et de la section Léa existent dans les 4 langues (fr/en/ar/tr), arabe réellement servi.

**Couverture exécutée** — `PublicProfileTest` (21 tests / 81 assertions), `PublicIdentityBridgeAuditTest` (7 / 19), `PublicDataExportTest` (9 / 40) sur PostgreSQL 15 avec `CI=true` ; `account-pages.test.ts` (32 tests) et `lea-surface.test.ts` (15 tests) sous jest ; `tsc --noEmit` et eslint sans erreur.

**Non couvert** — aucun seuil de qualité mesuré (pas d'appareil Android, pas de bridage réseau, pas de Flutter dans le sandbox) : ils restent **en attente**, jamais déclarés tenus. Le manifeste PWA (`scope: '/decouvrir'`) ne couvre pas les onglets 3 et 4 d'une app installée. Aucune route publique d'assistant n'existe : Léa est séparée visuellement mais non fonctionnelle.

## COULOIR 17 — ATS recrutement : parcours complets et extraction du CV (#9461)

**Pourquoi** — le premier lot du module Recruitment livrait le journal de statuts, le moteur de filtrage, les routes API et l'écran pipeline, mais laissait trois trous qu'un recruteur comme un candidat rencontraient immédiatement, et le score de correspondance ne lisait pas le CV. Ce couloir consigne les scénarios à vérifier et ce qui est réellement exécuté.

**Ce qui est ajouté**

- **Extraction du texte des CV** — `ResumeTextExtraction` + `ShellResumeTextExtractor` : PDF par `pdftotext -layout`, DOCX par lecture de `word/document.xml` dans l'archive ZIP, DOC par `antiword` avec repli `catdoc`. Migration additive `applicants.resume_text` / `resume_text_extracted_at`. Branchement au dépôt de candidature, après stockage du fichier.
- **Score ATS sur le CV** — `AtsApplicantFilter::score()` compare les compétences de l'offre au texte du CV, à la lettre et aux notes, avec frontières de mot. Expose `sources` (`resume` / `cover_letter` / `notes`). La recherche du pipeline couvre aussi `resume_text`.
- **Suivi candidat** — `POST /public/careers/{slug}/applications/track`, throttling `public-careers-track` à double clé (IP + email), réponse minimale.
- **Gestion des offres** — `JobManagementPanel` : création avec compétences, cycle de vie explicite (brouillon → publiée → clôturée → archivée), transitions valides selon l'état.
- **Décision finale** — embaucher / refuser avec motif obligatoire, journalisé dans `applicant_status_events`.
- **Éditeur de CV vitrine** — `/[companySlug]/careers/cv`, aperçu live, export PDF par `@media print`, stockage `localStorage`.

**Scénarios à vérifier**

- **Extraction réelle** — un PDF texte rend son contenu ; un DOCX rend le texte de `word/document.xml` ; un fichier corrompu, absent ou d'extension inconnue rend `null` **sans lever d'exception** (une candidature ne doit pas échouer parce qu'un CV est illisible).
- **Score sur le CV seul** — un candidat sans lettre mais avec un CV aligné obtient 100 %, pas 0 %.
- **Frontières de mot** — « Go » ne correspond pas à « Google », « R » ne correspond pas à « Recrutement » : une compétence d'un caractère ne doit pas donner 100 % à tout le monde.
- **Offre sans compétences** — le score est `null`, jamais `0` (0 laisserait croire à un mauvais profil).
- **CV non extrait** — `resume_text = null` est distinct de vide ; le score retombe sur la lettre et `sources` le dit.
- **Suivi candidat** — email insensible à la casse ; email inconnu rend une liste **vide** (200), jamais 404 ; aucune note interne, aucun score ATS, aucun texte de CV dans la réponse ; un dossier d'une autre entreprise n'apparaît pas.
- **Throttling** — au-delà de 5 requêtes/min par IP et par email, la route répond 429.
- **Décision finale** — un motif vide est refusé côté écran ; la décision produit une ligne de journal avec auteur, motif et horodatage.
- **Cycle de vie de l'offre** — une offre en brouillon n'est pas visible sur la vitrine ; publier la rend visible ; clôturer refuse les nouvelles candidatures ; archiver la retire.
- **Parité i18n** — les libellés du pipeline, du panneau offres, du suivi et de l'éditeur de CV existent dans les 4 langues (fr/en/ar/tr).

**Couverture exécutée** — `phpunit --filter=Recruitment` (101 tests / 296 assertions) sur PostgreSQL 15 avec `CI=true`, dont `ResumeTextExtractorTest` (7 tests sur les **vrais binaires** et `ZipArchive`), `AtsResumeScoreTest` (10), `CandidateApplicationTrackingTest` (9) ; `jest careers` (66 tests / 6 suites) ; `tsc --noEmit` 0 erreur ; `eslint --max-warnings 0` 0 erreur ; `pint --test` 77 fichiers PASS ; `phpstan-modules` 0 erreur ; `phpstan-strict` 0 erreur sur le module.

**Non couvert** — rendu visuel des trois nouveaux écrans non observé avec de vraies données (pas de base peuplée ni de session authentifiée dans le sandbox) ; migration non jouée sur une base tenant réelle (les tests utilisent la fixture `CreatesMvpSchema`) ; présence de `pdftotext` / `antiword` sur l'image de production non vérifiée — le code rend `null` proprement s'ils manquent, donc absence = dégradation du score, pas panne ; aucune OCR sur les CV scannés en image (choix assumé) ; suite Jest **complète** tuée par l'OOM du sandbox (2 Go) — seul le périmètre touché a été exécuté.

## 2026-11-17 — BC-04 ABSENCE : statistiques d'absences pour le dashboard manager (#9538, PR #9556)

**Surface** : `GET /v1/absences/stats` (`AbsenceController::stats`), route déclarée **avant** `/{absence}` dans `routes/modules/absence.php`, documentée dans `api/openapi.yaml`. Aucune migration, aucun changement de modèle.

**Pourquoi ce sont des scénarios de test** : l'endpoint agrège côté PHP (`groupBy` sur une collection chargée en mémoire) et calcule un taux d'absentéisme par approximation. Trois familles de défauts ne se voient pas à l'œil sur un jeu de données vide : le **conflit de route** avec `/{absence}`, la **division par zéro** quand la période ou l'effectif est vide, et le **périmètre multi-tenant** d'un agrégat qui compte des employés.

| Scénario | Ce qui serait cassé sans lui |
|---|---|
| `GET /v1/absences/stats` atteint bien `stats()` et non `show()` avec `absence = "stats"` | la route est déclarée avant `/{absence}` : inverser les deux lignes ferait répondre **404** (ou 422 sur `whereNumber`) au lieu des statistiques, sans aucune erreur de compilation |
| un employé non-manager reçoit **403** | `abort_unless($actor->isManager(), 403)` est la seule garde : sans test, un collaborateur lirait les absences de toute l'entreprise |
| les absences d'une **autre entreprise** ne sont jamais comptées | le filtre `where('company_id', $actor->company_id)` est la seule barrière ; un agrégat qui fuit est un incident RGPD, pas un bug d'affichage |
| période sans aucune absence → `total_absences = 0`, `absenteeism_rate = 0`, `by_type = []` | `$totalDays / ($workingDays * $activeEmployees)` divise par zéro si l'effectif actif est nul ; le garde `$activeEmployees > 0 && $workingDays > 0` doit être prouvé, pas supposé |
| `from`/`to` par défaut = mois courant, bornes incluses | `whereBetween('start_date', [$from, $to])` : une absence commençant le dernier jour du mois doit compter |
| `from`/`to` mal formés (`2026-13-01`, `17/11/2026`) → **422** | `date_format:Y-m-d` est la seule validation ; un format libre ferait passer une date invalide à `Carbon::parse` |
| `employee_id` inexistant → **422**, et non une liste vide | `exists:employees,id` distingue « filtre invalide » de « aucune absence » ; sans lui, une faute de frappe rend un dashboard vide et crédible |
| `top_employees` est trié par jours décroissants et plafonné à **10** | `sortByDesc('days')->take(10)` : sans test, un `take` déplacé ou un tri sur `count` passerait inaperçu |
| une absence dont le type ou l'employé a été supprimé ne fait pas échouer la requête | `$group->first()->absenceType->name ?? 'Unknown'` lit une propriété sur `null` quand la relation manque : PHP 8 émet un *warning* et rend `null`, donc la réponse reste 200 — comportement à figer par un test, sinon une future refonte en `?->` ou en jointure changera silencieusement le libellé |
| `by_status` ne compte que `pending` / `approved` / `rejected` | les trois clés sont écrites en dur : un nouveau statut ajouté à l'enum disparaîtrait de la réponse sans erreur |

**Couverture exécutée** — `pint --test` PASS sur les 2 fichiers du lot (contrôleur + routes) après correction de 2 défauts de style (`no_trailing_whitespace`, `unary_operator_spaces`, `braces_position`, `not_operator_with_successor_space`, `single_line_empty_body` sur le contrôleur ; `no_whitespace_in_blank_line` sur les routes).

**Non couvert** — aucun test PHPUnit exécuté pour ce lot : la suite Feature dépasse la RAM du sandbox (2 Go, OOM signal 9). Les scénarios ci-dessus sont donc **à écrire**, pas encore écrits ; la CI `Tests - Leopardo` reste le seul verdict d'exécution.

**Mise à jour 2026-11-20** — les scénarios sont désormais écrits dans `api/tests/Feature/Absences/AbsenceStatsTest` : agrégat de la période (total, jours, `by_status`, `by_type`, `top_employees`, `period`), absences hors période ignorées, filtre employé restreint, non-manager 403, appel non authentifié 401. Le scénario « `employee_id` inexistant → 422 » a révélé un écart réel : la validation utilisait `exists:employees,id` **sans borne**, donc l'identifiant d'un employé d'un autre tenant répondait 200 avec des statistiques vides — un oracle d'énumération. La règle borne maintenant sur `company_id` de l'acteur, comme `AbsenceIndexRequest`, et le test mesure les deux refus (autre tenant et identifiant inconnu) en 422.
## 2026-11-17 — BC-05 FLEET : statistiques consolidees de flotte (#9542, PR #9561)

**Surface** : `GET /v1/fleet/stats` (`FleetController::stats`), declaree dans `routes/modules/tracking.php` sous le groupe `fleet`, documentee dans `api/openapi.yaml`. Aucune migration.

**Pourquoi ce sont des scenarios de test** : l'endpoint agrege **quatre** sources (vehicules, trajets, maintenances, alertes) en memoire et calcule **quatre** ratios. Les defauts typiques sont silencieux : un ratio sur un denominateur nul, un filtre de periode qui exclut le dernier jour, ou un agregat qui franchit la frontiere du tenant.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| un non-manager recoit **403** | `abort_unless($user->isManager(), 403)` est la seule garde : sans test, tout collaborateur lirait les couts de maintenance de l'entreprise |
| les vehicules d'une **autre entreprise** ne sont jamais comptes | les **quatre** requetes portent `where('company_id', $user->company_id)` separement : oublier ce filtre sur une seule (ex. `VehicleAlert`) fuite des donnees sans erreur |
| flotte vide -> tous les compteurs a 0, aucun `DivisionByZeroError` | `$totalKm / $totalVehicles` et `$totalMaintenanceCost / $totalKm` sont gardes par des ternaires : les deux gardes doivent etre prouvees, pas supposees |
| `cost_per_km` vaut 0 quand `total_km = 0` (et non `null` ni une exception) | c'est le cas d'une flotte a l'arret : le dashboard doit afficher 0, pas planter |
| `from`/`to` par defaut = mois courant, **bornes incluses** | `whereBetween('start_time', [$from.' 00:00:00', $to.' 23:59:59'])` : un trajet commencant le dernier jour a 23:30 doit compter ; `performed_at` est compare a des **dates nues**, donc un entretien du dernier jour a 10:00 doit aussi compter |
| `from`/`to` mal formes -> **422** | `date_format:Y-m-d` est la seule validation ; un format libre ferait passer une date invalide a la concatenation `$from.' 00:00:00'` |
| `vehicle_id` inexistant -> **422**, pas une flotte vide | `exists:vehicles,id` distingue « filtre invalide » de « aucun vehicule » |
| `vehicle_id` restreint **les quatre** agregats, pas seulement les vehicules | le filtre est repete sur `VehicleTrip`, `VehicleMaintenance` et `VehicleAlert` : un oubli sur une requete rendrait des couts globaux sous un filtre par vehicule |
| `avg_km_per_vehicle` et `avg_cost_per_vehicle` divisent par le **total** de vehicules, pas par les actifs | le choix est deliberé (une flotte immobilisee compte dans la moyenne) : un test le fige, sinon une refonte le changerait sans bruit |
| les alertes actives sont comptees sur la periode demandee | la requete d'alertes ne porte pas de `whereBetween` : le comportement attendu (alertes **courantes**, independantes de la periode) doit etre fige explicitement |

**Couverture executee** — `pint --test` PASS sur les 2 fichiers du lot apres correction d'un defaut `blank_line_before_statement` dans `FleetController.php`.

**Mise a jour 2026-11-20 — l'endpoint repondait 500.** Les scenarios ci-dessus ont ete ecrits dans `api/tests/Feature/Fleet/FleetStatsTest`, et l'ecriture a revele cinq defauts, dont deux fatals : la requete des alertes filtrait `is_resolved` (colonne inexistante, l'acquittement se lit sur `acknowledged`) et celle de la maintenance `performed_at` (la date d'intervention est `service_date`) — deux `SQLSTATE 42703`, donc un 500 sur l'endpoint entier, pas une statistique vide. Le top des vehicules lisait `registration_number` au lieu de `plate_number` et rendait `Unknown` sans echouer ; `fleet_overview.out_of_service` comptait un statut que le CHECK interdit (toujours 0) et devient `decommissioned` ; `vehicle_id` n'etait pas borne au tenant (200 sur un identifiant d'une autre societe contre 422 sur un identifiant inconnu). Le test mesure desormais l'agrege, l'exclusion des alertes acquittees, la maintenance hors periode, le filtre vehicule, les deux refus 422, le 403 et le 401.

## 2026-11-17 — BC-07 RECRUITMENT : KPIs de recrutement pour le dashboard RH (#9546, PR #9562)

**Surface** : `GET /v1/recruitment/stats` (`RecruitmentController::stats`), declaree dans `routes/modules/hr_extended.php`, documentee dans `api/openapi.yaml`. Aucune migration.

**Pourquoi ce sont des scenarios de test** : l'endpoint calcule un **entonnoir de conversion a quatre etages** et une **duree moyenne d'embauche** en SQL brut (`EXTRACT(EPOCH FROM (hired_at - applied_at)) / 86400`). Une erreur d'agregation produit un chiffre plausible mais faux — le pire cas pour un dashboard de direction.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| un acteur sans `recruitment.view` recoit **403** | `$actor->cannot('recruitment.view')` est la garde par **capacite**, pas par role : sans test, une politique modifiee ouvrirait les KPIs sans changer le code |
| un acteur d'une **autre entreprise** ne voit aucun chiffre | `where('company_id', $companyId)` est repete sur **quatre** requetes (`JobPosting`, `Applicant` x3) : un oubli sur une seule melange les pipelines de deux clients |
| entonnoir vide -> les 4 taux valent **0**, pas de division par zero | `$screeningRate = $screening / $total` est garde par `$total > 0` ; `$interviewRate` divise par `$screening`, **pas** par `$total` : si le garde portait sur le mauvais denominateur, le resultat serait faux sans planter |
| les taux divissent bien par **l'etage precedent** de l'entonnoir | `interview_rate = interview / screening`, `offer_rate = offer / interview` : c'est une definition produit, pas une evidence — un test la fige |
| un entonnoir a `total = 0` mais `screening = 0` et `offer = 0` rend des taux a 0 et non des `null` | les ternaires rendent `0` (int), l'API documente un `number` : un `null` casserait le contrat OpenAPI |
| `avg_time_to_hire_days` est `null` quand aucune embauche ne porte `hired_at` | `$avgTimeToHire ? round(...) : null` : `AVG()` sur un ensemble vide rend `null`, et `null ? x : y` doit rendre `null`, pas `0` |
| `avg_time_to_hire_days` est bien en **jours** et non en secondes | la division par `86400` est la seule conversion : sans test, l'unite derive silencieusement d'un facteur 86400 |
| `avg_time_to_hire_days` est arrondi a **1 decimale** | `round((float) $avgTimeToHire, 1)` : un changement d'arrondi rendrait le dashboard instable sans erreur |
| `job_postings.active` compte les `published`, `closed` les `archived`, `filled` les `closed` | l'ordre des parametres lies `['published','closed','archived']` correspond positionnellement aux trois `CASE WHEN status = ?` : inverser deux parametres echange deux compteurs sans erreur |
| `from`/`to` sont **facultatifs** et absents -> aucune borne | `if ($from)` / `if ($to)` : une periode vide doit rendre **tout** l'historique, pas rien |
| `from` couvre le debut de journee, `to` la fin | `Carbon::parse($from)->startOfDay()` et `->endOfDay()` : sans cela, une candidature du dernier jour a 14:00 serait exclue |
| `from`/`to` mal formes -> **422** | `'nullable\|date'` sur les deux champs ; un format libre ferait exploser `Carbon::parse` en 500 |
| `top_sources` est plafonne a **5**, trie decroissant, avec `source` non nul | `orderByDesc('count')->limit(5)` et `whereNotNull('source')` : sans test, une valeur nulle remonterait en tete |
| `top_sources` respecte la periode demandee | `.when($from, ...)` / `.when($to, ...)` : ce sont les seules bornes de cette requete |

**Couverture executee** — `pint --test` PASS sur les 2 fichiers du lot apres correction d'un defaut (`unary_operator_spaces`, `not_operator_with_successor_space`, `no_whitespace_in_blank_line` dans `RecruitmentController.php`).

## 2026-11-17 — BC-08 LIBRARY : KPIs de la bibliotheque pour le dashboard (#9548, PR #9563)

**Surface** : `GET /v1/library/stats` (`LibraryStatsController::index`), nouveau controleur dans `routes/modules/library.php`, documentee dans `api/openapi.yaml`. Aucune migration.

**Pourquoi ce sont des scenarios de test** : c'est un controleur **neuf** dont le perimetre tenant passe par une **relation** (`whereHas('resource', ...)`) et non par une colonne `company_id` sur la table interrogee. C'est precisement le motif qui produit des fuites silencieuses.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| un acteur sans `library.view` recoit **403** | `$actor->cannot('library.view')` : garde par capacite ; une politique elargie ouvrirait les chiffres sans toucher au code |
| les ressources d'une **autre entreprise** ne sont jamais comptees | `where('company_id', $companyId)` sur `LibraryResource` — **quatre** fois (total, by_type, by_status, et indirectement) : un oubli sur une seule fausse un seul indicateur, donc passe inapercu |
| les emprunts d'une autre entreprise ne sont jamais comptes | `LibraryCheckout` n'a **pas** de `company_id` : le perimetre vient de `whereHas('resource', fn ($q) => $q->where('company_id', $companyId))`. Sans test, un emprunt d'un autre tenant serait compte dans `active_checkouts` |
| `active_checkouts` ne compte que les non-rendus | `whereNull('returned_at')` sur un `clone` de la requete : sans le `clone`, la borne de periode seriait consommee par la premiere requete et les suivantes seraient faussees |
| `overdue_checkouts` exige en plus `due_date < now()` | un emprunt non rendu **et non en retard** n'est pas en retard : sans test, les deux compteurs seraient identiques |
| `returned_on_time` compare `returned_at` a `due_date` colonne a colonne | `whereColumn('returned_at', '<=', 'due_date')` (et non `where`) : une comparaison a une valeur figee rendrait le compteur absurde |
| `avg_duration_days` est `null` quand rien n'a ete rendu | `AVG()` sur ensemble vide rend `null` : un `?->` ou un `?? 0` changerait le contrat |
| `avg_duration_days` est en **jours** (facteur 86400) et arrondi | `EXTRACT(EPOCH ...) / 86400` : sans test, l'unite derive d'un facteur 86400 sans erreur |
| `by_type` et `by_status` sont des **objets** indexés par valeur, pas des listes | `->pluck('count','type')->toArray()` : la forme de la reponse change si quelqu'un remplace `pluck` par `get` |
| une valeur `type` ou `status` nulle apparait comme cle vide | `groupBy` sur une colonne nullable produit une cle `""` : le contrat OpenAPI doit le tolerer ou la requete doit l'exclure — comportement a figer |
| `from`/`to` facultatifs : absents -> tout l'historique | `if ($from)` / `when($from, ...)` : une periode vide ne doit pas rendre zero |
| `from` = debut de journee, `to` = fin de journee | `startOfDay()` / `endOfDay()` : un emprunt du dernier jour a 16:00 doit compter |
| `from`/`to` mal formes -> **422** | `'nullable\|date'` : un format libre ferait un 500 dans `Carbon::parse` |
| la route `/stats` n'est pas avalee par `/resources/{resource}` | `/stats` est declaree **avant** le groupe `resources` dans le fichier de routes : l'ordre est la seule protection, un `/{resource}` sans `whereNumber` capturerait `stats` |

**Couverture executee** — `pint --test` PASS sur les 2 fichiers du lot apres correction d'un `no_whitespace_in_blank_line` dans `routes/modules/library.php`.

## 2026-11-17 — BC-09 EXPENSE : KPIs des notes de frais pour le dashboard Finance (#9550, PR #9564)

**Surface** : `GET /v1/expense/stats` (`ExpenseStatsController::index`), nouveau controleur dans `routes/modules/expense.php`, documentee dans `api/openapi.yaml`. Aucune migration.

**Pourquoi ce sont des scenarios de test** : c'est un controleur **neuf** qui melange **deux unites de temps** (heures pour l'approbation, jours pour le paiement), une **devise** devinee depuis la premiere ligne, et un **top 10** par montant. Chaque choix est une decision produit silencieuse.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| un acteur sans `expense.reports` **ni** `expense.manage` recoit **403** | la garde est un **OU** de deux capacites : `cannot('expense.reports') && cannot('expense.manage')`. Sans test, une politique qui retire `expense.reports` fermerait l'endpoint aux gestionnaires qui n'ont que `expense.manage` |
| les notes d'une **autre entreprise** ne sont jamais comptees | `where('company_id', $companyId)` est repete sur **sept** requetes : un oubli sur une seule fausse un seul indicateur |
| `total_amount` est la **somme** des montants, pas un compte | `(clone $claimsQuery)->sum('total_amount')` : sans test, un `count()` a la place rendrait un chiffre plausible mais faux |
| `currency` est la devise de la **premiere** note, `EUR` par defaut | `->value('currency') ?? 'EUR'` : c'est une approximation (pas de conversion multi-devises) — un test fige le comportement et documente la limite |
| `amounts_by_status` et `amounts_by_category` sont des **floats** | `->map(fn ($v) => (float) $v)` : sans test, un `int` casserait le contrat OpenAPI (`number` vs `integer`) |
| `amounts_by_category` exclut les notes sans categorie | `whereNotNull('category')` : sans test, une cle `""` apparaitrait dans la reponse |
| `avg_approval_time_hours` est en **heures** (facteur 3600) | `EXTRACT(EPOCH ...) / 3600` : l'unite est un choix produit — un facteur 86400 rendrait des « heures » 24 fois trop grandes |
| `avg_payment_time_days` est en **jours** (facteur 86400) | `EXTRACT(EPOCH ...) / 86400` : les deux unites different **volontairement** (approbation en heures, paiement en jours) — un test fige le couple |
| `avg_approval_time_hours` exige `approved_at` **et** `submitted_at` non nuls | `whereNotNull` x2 : une note approuvee sans date de soumission ne doit pas fausser la moyenne |
| `avg_payment_time_days` exige `paid_at` **et** `approved_at` non nuls | idem : le paiement est mesure depuis l'approbation, pas depuis la soumission |
| `pending_approval` = statut `submitted`, `pending_payment` = statut `approved` | les deux compteurs reposent sur des **statuts en dur** : un nouveau statut dans l'enum disparaitrait des deux sans erreur |
| `top_claimants` est trie par **montant total** decroissant, plafonne a **10** | `orderByDesc('total_amount')->limit(10)` : sans test, un tri par nombre de notes rendrait un classement different |
| `top_claimants` joint le nom de l'employe, `'Unknown'` si supprime | `$item->employee ? trim(...) : 'Unknown'` : un employe supprime ne doit pas faire 500 |
| `top_claimants` respecte la periode demandee | `.when($from, ...)` / `.when($to, ...)` : les bornes sont repetees sur chaque requete |
| `from`/`to` facultatifs : absents -> tout l'historique | `if ($from)` / `when($from, ...)` : une periode vide ne doit pas rendre zero |
| `from` = debut de journee, `to` = fin de journee | `startOfDay()` / `endOfDay()` : une note du dernier jour a 16:00 doit compter |
| `from`/`to` mal formes -> **422** | `'nullable\|date'` : un format libre ferait un 500 dans `Carbon::parse` |
| la route `/expense/stats` n'est pas avalee par `/expense-claims/{expenseClaim}` | `/stats` est declaree **avant** le groupe parametre : l'ordre est la seule protection |

**Couverture executee** — `pint --test` PASS sur les 2 fichiers du lot apres correction de 2 defauts (`concat_space` dans le controleur, `no_whitespace_in_blank_line` dans les routes).

## 2026-11-16 — Piste d'audit tenant consultable (#9333)

**Ce qui est ajouté**

- **API de consultation** — `GET /api/v1/audit-logs` (liste paginée, filtres combinables : acteur, action, entité, période) et `GET /api/v1/audit-logs/{id}` (détail). Contrôleur `AuditLogController`, policy `AuditLogPolicy` enregistrée dans `AuthServiceProvider`.
- **Rétention** — la fenêtre de conservation est lue depuis `CompanySetting.retention_months` ; au-delà, les entrées ne sont plus servies.
- **Écran web** — `/(dashboard)/audit-logs` avec filtres, pagination et détail ; préfixe protégé ajouté à `protected-prefixes.ts` et au proxy.
- **i18n** — libellés d'autorisation ajoutés dans les 4 langues (fr/en/ar/tr).

**Scénarios à vérifier**

- **Cloisonnement tenant** — un utilisateur d'une entreprise ne voit jamais une entrée d'une autre entreprise, même en devinant l'identifiant (le détail répond 404, pas 403, pour rester indistinguable d'une absence).
- **Autorisation** — un rôle sans droit de lecture d'audit reçoit 403 sur la liste comme sur le détail.
- **Filtres combinables** — acteur + action + période se cumulent ; un filtre vide n'en restreint aucun.
- **Pagination** — la réponse porte le total et les liens de page ; une page hors bornes rend une liste vide, jamais une erreur.
- **Rétention** — une entrée plus ancienne que `retention_months` n'apparaît pas dans la liste et son détail répond 404.
- **Écran** — les filtres se reflètent dans l'URL, le rechargement conserve la sélection, et le détail s'ouvre sans perdre la liste.
- **Parité i18n** — les libellés existent dans les 4 langues.

**Non couvert** — rendu visuel de l'écran non observé avec une base peuplée et une session authentifiée ; la rétention n'a pas été vérifiée sur une base tenant réelle (les tests utilisent la fixture de schéma).


## 2026-11-17 — BC-06 NOTIFICATION : purge des notifications anciennes (#9540, PR #9560)

**Surface** : `DELETE /v1/notifications/purge-old` (`NotificationController::purgeOld`), declaree dans `routes/modules/rh.php`, documentee dans `api/openapi.yaml`. Aucune migration.

**Pourquoi ce sont des scenarios de test** : c'est une **suppression definitive** de donnees, declenchee par un simple appel HTTP. Les trois risques sont l'effacement trop large, l'effacement de donnees critiques, et l'effacement chez autrui.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| sans `confirm=true` -> **422** `PURGE_NOT_CONFIRMED` | `'confirm' => ['required','boolean','accepted']` **et** `abort_unless($validated['confirm'], 422)` : deux gardes redondantes, mais un `DELETE` sans confirmation est une perte de donnees en un clic |
| `confirm=false` -> **422**, pas 200 avec 0 supprime | `accepted` refuse `false` a la validation ; le `abort_unless` couvre le cas ou la validation serait assouplie |
| seules les notifications **lues** sont supprimees | `where('is_read', true)` : sans test, une refonte du filtre effacerait des notifications non lues, donc des taches en attente |
| seules les notifications **plus anciennes que `days`** sont supprimees | `where('created_at', '<', $cutoffDate)` : une borne inclusive ou un `subDays` deplace changerait la fenetre sans erreur |
| `days` par defaut = **90** | `$validated['days'] ?? 90` : le defaut est une decision produit, il doit etre fige |
| `days` hors `[7, 365]` -> **422** | `min:7` protege d'une purge quasi totale (`days=0` effacerait tout) ; `max:365` borne la fenetre |
| les types `security_alert` et `system_maintenance` ne sont **jamais** supprimes | `whereNotIn('type', [...])` : ce sont les deux seules categories exclues ; les perdre, c'est perdre la trace d'un incident de securite |
| un employe ne peut purger que **ses** notifications | `where('employee_id', $user->id)` **et** `where('company_id', $user->company_id)` : sans le premier, un collaborateur effacerait les notifications de ses collegues |
| `deleted_count` reflete exactement le nombre supprime | la valeur vient du `delete()` dans la transaction : un test la compare au compte reel avant/apres |
| `oldest_kept` est `null` quand plus aucune notification ne reste | `$oldestKept ? ... : null` : sans test, une refonte rendrait `""` ou une date sentinelle |
| la route n'est pas capturee par `DELETE /notifications/{notification}` | `whereNumber('notification')` sur la route parametree est la seule protection : sans lui, `purge-old` serait interprete comme un identifiant et rendrait **404** |
| la suppression est **atomique** | `DB::transaction(...)` : un echec a mi-parcours ne doit pas laisser une purge partielle |

**Couverture executee** — `pint --test` PASS sur les 2 fichiers du lot (aucun defaut de style).

**Non couvert** — aucun test PHPUnit execute : la suite Feature depasse la RAM du sandbox (2 Go, OOM signal 9). Les scenarios ci-dessus sont **a ecrire**.

## 2026-11-18 — BC-41 PHARMACY / BC-36 TRADE : publication dans les vitrines grand public (#9616, #9617)

**Surfaces** : `GET|PUT /v1/pharmacy/public-profile` (`PharmacyPublicProfileController`), `GET|PUT /v1/trade/profile` et `PUT /v1/trade/profile/publication` (`TradeCompanyProfileController`), declarees dans `routes/modules/pharmacy.php` et `routes/modules/trade.php`, documentees dans `api/openapi.yaml`. Aucune migration : les tables `pharmacy_public_profiles` (#9592) et `trade_company_profiles` (#8802) existaient deja.

**Pourquoi ce sont des scenarios de test** : avant ce lot, les deux tables d'opt-in existaient, les providers les lisaient, les vitrines les affichaient — mais **aucune route ne les ecrivait**. `enabled` et `is_public` restaient donc a `false` pour tout le monde, et `/pharmacies` comme `/entreprises` ne pouvaient jamais rien afficher. Le defaut etait invisible : tout compilait, tous les tests passaient.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| activer sans `public_slug` ni `public_name` -> **422** et **aucune ligne ecrite** | fail-closed : enregistrer un profil active mais incomplet donnerait au professionnel l'illusion d'avoir publie, alors que `isPubliclyVisible()` le filtrerait |
| un employe non manager peut **lire** mais pas **ecrire** -> **403** | `PharmacyPublicProfilePolicy` deny-by-default : publier est un acte de configuration de tenant, pas de comptoir |
| le tenant B ne voit pas le profil du tenant A (`data: null`) | la lecture est bornee au `company_id` de l'acteur ; sans test, une refonte du scope exposerait les profils d'autrui |
| slug pharmacie unique **par tenant** (deux tenants peuvent le meme) | l'index est `company_id` + slug ; une unicite globale casserait des officines homonymes dans deux pays |
| slug Trade unique **global** (deux tenants ne peuvent pas le meme) -> **422** | `TradeProfileResolver` resout un slug vers un tenant sans connaitre l'appelant : deux entreprises sur la meme adresse publique seraient indistinguables |
| enregistrer un champ commercial **ne publie pas** l'entreprise | `is_public` a sa propre route ; sans test, un formulaire de profil publierait par inadvertance |
| publier sans profil existant -> **422** | on ne publie pas une entreprise qui n'a pas declare d'activite |
| au moins une direction (`import`/`export`/`domestic`) requise -> **422** | un profil sans direction n'apparait dans aucun filtre de la vitrine |
| Incoterm hors Incoterms 2020 -> **422** | une valeur libre produirait des documents douaniers invalides |
| depublier remet `public_url` a **null** | l'espace professionnel affiche « visible a cette adresse » ; une URL perimee enverrait le public vers un 404 |
| `public_published_at` n'est pas ecrase a la republication | c'est la date de **premiere** publication ; l'ecraser ferait perdre l'anciennete du profil dans la vitrine |
| slug malforme (`Pharmacie Centrale!`) -> **422** | le format est impose par la validation **et** par l'index : un slug invalide produirait une URL publique cassee |

**Couverture executee** — `php -l` PASS sur les 9 fichiers PHP du lot ; `check-i18n-catalog-parity.sh` PASS (4 langues) ; `check-bounded-context-dependencies.sh` PASS (153 aretes, 0 import hors contrat) ; `check-openapi-route-coverage.py` : 0 nouvelle route non couverte ; Redocly valide.

**Non couvert** — aucun test PHPUnit execute : le depot exige PHP >= 8.4, indisponible dans le sandbox (8.2). Les scenarios ci-dessus sont ecrits dans `tests/Feature/Pharmacy/PharmacyPublicProfileTest.php` et `tests/Feature/Trade/TradeCompanyProfileTest.php` ; leur execution releve de la CI.

## 2026-11-18 — Vitrines grand public : écran de publication pharmacie + vitrine Mobilité (#9621, #9622)

**Surfaces** : page `front/web/src/app/(dashboard)/pharmacy/publication/page.tsx` (espace professionnel, consomme `GET|PUT /v1/pharmacy/public-profile`), bounded context `front/web/src/modules/public-surfaces/vtc/**` (vitrine Mobilité, consomme `GET /v1/public/discover?type=vtc_operator` et `POST /v1/public/vtc/marketplace/rides`), registre `public-surfaces/registry.ts`, détecteur `dev-hub/tools/detect-changed-surfaces.sh`, workflow `.github/workflows/public-surfaces-deploy.yml`.

**Pourquoi ce sont des scenarios de test** : la route pharmacie existait depuis #9617 mais **aucun ecran ne l'appelait** — `enabled` restait `false` pour tout le monde et `/pharmacies` affichait « bientot disponible » en permanence, sans erreur ni log. Et la verticale Mobilité etait la seule verticale decouvrable du backend sans vitrine : `/operateurs` rendait encore `buildDirectoryPage`.

| Scenario | Ce qui serait casse sans lui |
|---|---|
| cocher « visible » sans slug ni nom -> case **desactivee** et message d'aide | sans ce garde-fou client, le pharmacien recoit un 422 apres avoir coche, sans comprendre pourquoi |
| 403 (solution PharmaManager inactive) -> etat d'information, **pas** une erreur rouge | une solution non activee n'est pas une panne : l'afficher en erreur ferait ouvrir un ticket |
| l'URL publique affichee vient de `public_url` serveur, jamais reconstruite | un slug renomme produirait un lien mort cote espace professionnel |
| `MANAGER_MODULE_ROLES.pharmacy = 'any'` | `PharmacyPublicProfilePolicy` exige `isManager()` sans filtrer `manager_role` : le refus par defaut (#7762) cacherait la seule porte d'entree de la verticale au manager `dept` |
| `/pharmacy` present dans le matcher proxy **et** `DASHBOARD_PREFIXES` **et** `public/sw.js` | garde #3377/#7663 : une seule des trois declarations laisse la page accessible sans session ou absente du cache |
| `/operateurs` -> detecteur = `vtc` **seul** | un changement de la vitrine Mobilité ne doit pas redeployer les six autres |
| noyau `kernel/**` -> detecteur = **les 7** verticales | le noyau porte le contraste et le rendu communs : le restreindre laisserait des vitrines sur un noyau perime |
| `mobility` present dans les **deux** allowlists de secteur (front + `SetupInterviewPlanner`) | le `?sector=` envoye par la vitrine serait rejete en silence, l'entretien reposerait la question du metier et la verticale ne serait jamais activee |
| la vitrine Mobilité n'affiche **ni prix ni note** | le provider ne publie ni l'un ni l'autre : afficher « 0,0 » serait un mensonge |
| palette Mobilité declaree dans `COULEURS.md` **et** `app_colors.dart` **et** l'identite web | regle L.07 : une palette produit doit exister dans les trois, sinon le guard de tokens echoue |

**Couverture executee** — Jest `front/web` 287 suites / 2639 tests PASS (2 shards) ; `tsc --noEmit` PASS ; eslint PASS ; `check-public-surfaces-deploy-parity.sh` PASS (7 verticales) ; `check-canonical-domains.sh` PASS ; `check-web-design-tokens.sh` PASS ; `check-design-token-sync.sh` PASS ; parite i18n 4 locales PASS ; `php -l` PASS.

**Non couvert** — aucun test PHPUnit execute (PHP >= 8.4 indisponible dans le sandbox) ; aucun rendu visuel capture (pas de serveur Next lance) ; parcours tenant -> publication -> vitrine non clique de bout en bout.
## COULOIR 19 — Amortissements : immobilisations et dotations (#9377)

**Pourquoi** — le module Comptabilité tenait des écritures mais aucune immobilisation : l'amortissement se saisissait à la main, sans état de l'actif ni plafonnement, donc sans moyen de prouver qu'une dotation ne dépasse jamais la valeur résiduelle. Ce couloir consigne les scénarios que la surface API des immobilisations doit tenir.

**Ce qui est ajouté**

- **`GET /v1/accounting/fixed-assets`** — liste les immobilisations du tenant.
- **`POST /v1/accounting/fixed-assets`** — crée une immobilisation (`label`, comptes comptables, `acquisition_date`, `acquisition_cost`, `residual_value`, `useful_life_months`, `method`).
- **`GET` / `PUT` / `DELETE /v1/accounting/fixed-assets/{id}`** — lecture, mise à jour, cession/suppression ; `whereNumber('id')` sur la route pour ne pas capturer les autres routes `accounting/*`.
- **`GET /v1/accounting/fixed-assets/{id}/schedule`** — échéancier de dotations.
- **Constantes de domaine** — `AccountingFixedAsset::STATUS_ACTIVE`, `STATUS_DISPOSED`, `STATUS_FULLY_DEPRECIATED`, `METHOD_LINEAR`, `METHOD_DECLINING`, alignées sur les valeurs admises par la migration (`active | disposed | fully_depreciated`, `linear | declining`). Elles manquaient : le service et le test y référaient des constantes inexistantes, ce que PHPStan level 8 refusait (`classConstant.notFound`).
- **Garde RBAC** — `api.manager:principal,comptable,module:accounting`.

**Scénarios à vérifier**

- **Dotation linéaire** — une immobilisation de 12 000 sur 12 mois produit une dotation mensuelle de 1 000.
- **Plafonnement par la valeur résiduelle** — la somme des dotations ne dépasse jamais `acquisition_cost - residual_value`.
- **Statut `fully_depreciated`** — une immobilisation intégralement amortie ne génère plus de dotation et est marquée `fully_depreciated`.
- **Statut `disposed`** — une immobilisation cédée ne génère plus aucune dotation après `disposal_date`, quel que soit l'échéancier demandé.
- **Méthode `declining`** — l'échéancier dégressif reste monotone décroissant et s'arrête à la valeur résiduelle.
- **`method` inconnue** — une méthode hors `linear`/`declining` est refusée (422), jamais écrite.
- **`status` inconnu** — un statut hors `active`/`disposed`/`fully_depreciated` est refusé (422).
- **Isolation tenant** — un acteur d'un autre tenant ne lit ni ne modifie l'immobilisation (404 indistinguable d'une absence).
- **Garde RBAC** — un manager non habilité et un employé reçoivent 403 ; `principal`, `comptable` et le module `accounting` passent.
- **Collision de route** — `GET /accounting/fixed-assets/12` atteint l'immobilisation 12 et non une autre route `accounting/*`.
- **Parité i18n** — les libellés d'immobilisation existent dans les 4 langues (fr/en/ar/tr).

**Couverture exécutée** — `php -l` PASS sur le modèle ; `pint --test` PASS ; `check-unrouted-controllers.sh` → 558 contrôleurs, 0 orphelin ; PHPStan level 8 sans erreur sur le modèle après ajout des constantes.

**Non couvert** — aucun test Feature des immobilisations n'a été exécuté dans le sandbox (pas de `vendor/` ni de base peuplée) : les scénarios ci-dessus sont **à vérifier**, pas déclarés tenus. `DepreciationService` et `DepreciationTest` restent à valider par la CI.


## 2026-11-20 — Cockpit admin : réponse API partielle + captures des 4 fronts (#9650, #9651)

**Pourquoi** — le cockpit admin lisait la réponse d'agrégats comme si elle était toujours complète : une charge partielle (module désactivé, agrégat indisponible) faisait lever le rendu et vidait l'écran entier, alors que seules les tuiles concernées étaient concernées. Et `scripts/capture_screenshots.py` visait des routes et des ports morts, donc les captures publiées ne correspondaient plus à aucun écran réel.

**Ce qui est ajouté**

- `front/admin-dashboard/src/views/DashboardView.vue` — normalisation de la charge : chaque agrégat absent retombe sur une valeur vide sûre, le cockpit rend les tuiles disponibles.
- `front/admin-dashboard/src/components/dashboard/StatsCard.vue` — la carte accepte une valeur absente sans lever (`—` plutôt qu'un `undefined` rendu).
- `scripts/capture_screenshots.py` — ports et routes réels, patterns d'authentification e2e, mocks API, contexte anonyme pour les écrans de connexion, sortie `front/web/public/screenshots/`.
- 32 captures PNG (web, admin, web-offline, kiosk).

**Scénarios à vérifier**

- **Agrégats complets** — le cockpit affiche toutes les tuiles quand l'API répond la charge nominale.
- **Agrégat partiel** — une clé absente n'empêche pas le rendu des autres tuiles et n'affiche pas `undefined`.
- **Réponse vide** — un `{}` rend un cockpit vide mais stable (aucune exception de rendu).
- **Captures** — chaque PNG produit correspond à une route servie par le front visé.


## 2026-11-20 — Immobilisations : couche HTTP du CRUD et de l'échéancier (#9668, surface #9377)

**Surface** : `GET|POST /v1/accounting/fixed-assets`, `GET|PUT|DELETE /v1/accounting/fixed-assets/{id}` (`whereNumber`), `GET /v1/accounting/fixed-assets/{id}/schedule`. RBAC `api.manager:principal,comptable,module:accounting`. Aucune migration.

**Pourquoi** — `DepreciationTest` mesurait le service d'amortissement ; aucune assertion ne touchait les routes. Un `whereNumber`, un RBAC ou une borne tenant non vérifiés ne sont pas des garanties, seulement des intentions.

**Scénarios couverts** (`api/tests/Feature/Accounting/FixedAssetApiTest.php`, 14 tests)

- Création comptable : 201, payload relu, ligne en base avec `company_id` du tenant.
- Liste paginée (`data` + `total`) et filtre `status` ; l'actif d'un autre tenant n'y figure pas.
- Référence déjà utilisée dans la société : 422 (`errors.code`), pas 500.
- Même référence dans une **autre** société : 201 (la contrainte est le couple société/code).
- Isolation tenant : `show`, `schedule`, `PUT` et `DELETE` d'un actif d'un autre tenant rendent tous 404, et le libellé en base reste intact.
- Détail : les dotations sont exposées sous `data.depreciations`.
- Mise à jour : `label`/`notes` changent ; `acquisition_cost` et `useful_life_months` envoyés dans le corps sont ignorés (l'historique des dotations ne se réécrit pas).
- Échéancier : 12 lignes pour 12 000 sur 12 mois, première dotation 1 000, cumul final 12 000, valeur nette 0.
- Suppression : 204 sans dotation ; 409 avec dotation, message traduit et sans placeholder `%s`.
- Validation : `method=declining` (non implémenté) en 422, `useful_life_months=0` et `acquisition_cost<0` en 422, champs requis manquants en 422.
- Routage : `fixed-assets/abc` et `fixed-assets/1.5` n'atteignent jamais le contrôleur (404).
- RBAC : employé ordinaire 403 ; sans jeton 401.

**Défauts révélés par l'écriture du test**

- `store()` ne validait pas l'unicité `(company_id, code)` : la violation de contrainte remontait en `SQLSTATE 23505`, donc en 500. La règle est désormais posée, bornée au tenant de l'acteur.
- Le modèle ne déclarait aucun `$attributes` : Eloquent ne lit jamais les `default()` SQL, donc la réponse 201 renvoyait `status` et `residual_value` à `null` alors que la base portait `active` et `0`.

**Non couvert** — PHPUnit/PHPStan non exécutés localement (pas de PostgreSQL) : la mesure est le run CI, et le fichier doit apparaître dans les deux zones générées de `api/phpunit.xml` (testsuite `Accounting` + shard MVP) pour être réellement exécuté.

## Retail — résolution exacte d'un produit par code-barres (#10160)

**Surface** : `GET /v1/retail/products/by-barcode/{code}`. RBAC `api.manager:principal,module:retail`. Migration `2026_12_04_000300_10160` : index unique partiel `(company_id, barcode)` sur `retail_products`.

**Pourquoi** — la recherche partielle existante pouvait rendre un produit voisin pour un code scanné ; un scan doit être exact ou échouer, jamais approximer.

**Scénarios couverts** (`api/tests/Feature/Retail/RetailProductBarcodeTest.php`)

- Code exact : 200, le produit attendu, jamais un voisin qui contient le code.
- Code inconnu du tenant : 404 fail-closed.
- Code vide ou trop court : 422.
- Isolation tenant : le code d'un autre tenant rend 404.
- Routage : `by-barcode` n'est jamais capturé par `/products/{product}` (`whereNumber`).
- Unicité : deux produits du même tenant ne peuvent porter le même code-barres ; les lignes sans code restent multiples.

**Non couvert** — suite Pest complète non exécutée localement (PHP 8.4 + PostgreSQL absents du sandbox) : la mesure est le run CI sur la PR.

## Consolidation 2026-12-06 — surfaces API ramenées dans `main` (#10403)

**Pourquoi** — la consolidation `mission/final-merge-2026-12-06` ramène dans `main`
des surfaces API qui n'y étaient pas : verticale **Events** (#10283–#10292),
**Salon** (espace client, onboarding, page publique), **Retail** (inventaire,
réceptions, bons de commande, fournisseurs, unités), **Restaurant** (allergènes,
commande publique par slug) et **Inventory** (stock consolidé). Le gate
`Governance Gates` exige que toute évolution de surface API soit consignée ici.

**Surfaces ajoutées** (documentées dans `api/openapi.yaml`, 2743/2743 routes
couvertes par la garde `Route → OpenAPI coverage`) :

- **Events** — `/v1/events/*` : événements, types de billets, commandes,
  émission et validation de billets, page publique par événement, budget,
  prestataires, checklist, invités/RSVP. Schémas ajoutés dans
  `scripts/events_schemas.yaml` (15 refs auparavant non résolues).
- **Salon** — `/v1/salon/*` (agenda, rendez-vous, statuts, clients, notes,
  horaires, invitations, dashboard) et `/v1/salon/me/*` (espace client :
  contexte, profil, rendez-vous, créneaux, annulation, déplacement) ;
  `/v1/public/salon/{slug}` (vitrine, disponibilités, réservation, inscription).
- **Retail** — `/v1/retail/*` : inventaires (`inventory-counts` + items,
  submit, approve), bons de commande (`purchase-orders` + send/cancel),
  réceptions (`receivings`), fournisseurs, unités, surventes (`stock/oversells`).
- **Restaurant** — `/v1/restaurant/products/{product}/allergens`,
  `/v1/public/restaurant/{slug}/orders`.
- **Inventory** — `/v1/inventory/consolidated`.

**Scénarios couverts** — les tests de ces verticales sont ramenés par la même
consolidation (`api/tests/Feature/Events`, `Salon`, `Retail`, `Restaurant`).
La garde `Route → OpenAPI coverage` (2743/2743) et `Lint OpenAPI contract`
(0 ref non résolue) sont les mesures machine de cette section.

**Non couvert** — PHPUnit/PHPStan ne sont pas exécutés dans le sandbox de
l'agent (PHP absent) : la mesure est le run CI de la PR #10403.

---

## 2026-12-09 — `main` verte : doctrine typographique, format Dart, pré-rendu `/agenda` (#10489)

Lot **sans changement de comportement** : il ne fait que rendre `main` verte. Il est
consigné ici parce que la garde `Governance Gates` exige qu'une modification de surface
mobile (fichiers `front/mobile_apps/**`) soit accompagnée d'une mise à jour du registre de
scénarios — et deux écrans Flutter sont bien modifiés.

**Surfaces modifiées**

- `leopardo_core` — `lib/features/farm/screens/farm_dashboard_screen.dart` (14 littéraux
  `fontSize:`) et `lib/features/production/screens/production_screen.dart` (6) : les
  tailles passent par l'échelle fermée `AppTypography.size*` (ADR-0038), **mêmes valeurs**
  (22/15/13/12/11 et 16/13/12/11) donc **rendu identique**. Baseline
  `dev-hub/governance/typography-baseline.json` à 0 : la garde `check-typography.py` est
  le scénario machine de cette contrainte.
- `leopardo_core` / `leopardo_surface` — formatage `dart format` (9 fichiers) exigé par
  l'étape « Check formatting of changed Dart files » des jobs `Analyze leopardo_*`.
- `front/web` — `/agenda` et `/agenda/{slug}` : borne de 8 s sur les `fetch` SSR via
  `eventsFetchSignal()` (`front/web/src/lib/events-public-api.ts`), étendue aux deux
  fetch du module (`searchPublicEvents`, `getPublicEvent`). Un `AbortSignal` neuf par
  requête : un signal partagé aurait fait échouer tous les appels après le premier.

**Scénarios de vérification**

| Garde / étape | Mesure attendue |
|---|---|
| `Guards Fast` → Doctrine typographique (ADR-0038) | `check-typography.py` : 0 littéral, baseline 0 |
| `Mobile Apps CI` → `Analyze leopardo_core` | `dart format --set-exit-if-changed` : exit 0 |
| `Mobile Apps CI` → `Analyze leopardo_surface` | `dart format --set-exit-if-changed` : exit 0 |
| `Web Marketing Build` → pré-rendu `/agenda` | build sous 60 s, page `ƒ` (dynamique) avant comme après |
| `Governance Gates` | `_local_governance_check.py` → RESULT: PASS |

**Non couvert** — aucun test widget nouveau : la modification mobile est un remplacement
de constantes à valeurs identiques, sans nouveau chemin de code. Les tests existants de
`leopardo_core` (333) et `leopardo_surface` (298) restent la mesure du rendu.

---

## 2026-12-10 — `main` verte : audit Composer, test `StartupGate` (#10498)

Lot **sans changement de comportement** : il ne fait que rendre `main` verte après la
fusion de #10485/#10487. Consigné ici parce que la garde `Governance Gates` exige qu'une
modification de surface mobile (`front/mobile_apps/**`) soit accompagnée d'une mise à jour
du registre — et un test Flutter de `leopardo_core` est bien modifié.

**Surfaces modifiées**

- `api/composer.lock` — `nesbot/carbon` **3.15.1 → 3.15.2**. La 3.15.1 était affectée par
  `CVE-2026-141398` (PKSA-f7y1-63y2-26n7) et `CVE-2026-140253` (PKSA-4m8w-st5d-6d84),
  toutes deux `<=3.15.1`. Aucun changement de contrainte : `laravel/framework ^12.60`
  autorisait déjà 3.15.2. Aucun code applicatif touché.
- `leopardo_core` — `test/core/widgets/startup_gate_test.dart` : le test pompait
  `StartupGate` sans `Localizations` ancêtre. #10458 a remplacé les chaînes FR codées en
  dur par `context.l10n`, donc `AppLocalizations.of` levait
  `_TypeError: Null check operator used on a null value` sur les 2 tests. Le test enveloppe
  désormais le widget dans un `MaterialApp` porteur des 4 délégués (même montage que
  `welcome_screen_test.dart`) et attend les libellés de `app_fr.arb`.

**Scénarios de vérification**

| Garde / étape | Mesure attendue |
|---|---|
| `Tests - Leopardo` → `Backend Security (Composer Audit)` | `composer audit` : 0 avis sur `nesbot/carbon` |
| `Mobile Apps CI` → `Analyze leopardo_core` | 333 tests, 0 échec (dont les 2 de `startup_gate_test.dart`) |
| `Governance Gates` | `_local_governance_check.py` → RESULT: PASS |

**Non couvert** — aucun test nouveau : la modification mobile répare un montage de test
existant, elle n'ajoute pas de chemin de code. La suite Flutter complète n'est pas
exécutable dans le sandbox (SDK `flutter` absent) : la mesure est le run CI de la PR.

---

## 2026-12-10 — essai `pending` : le `provisioning_token` ouvre l'espace (#10502)

Correctif backend **sans changement de contrat HTTP** : `POST /trial/set-password`
accepte désormais un token dont la ligne est encore `pending`, et
`GET /trial/status` expose `activation_url` dans cet état.

**Surfaces modifiées**

- `api/app/Modules/Billing/Application/Actions/SetTrialPassword.php` — nouvelle
  dépendance `ActivateTrialDirectly` ; branche `pending` qui provisionne
  **synchrone** (même `ProvisionGuidedTrial` que le job) avant de poser le mot
  de passe. Échec de provisioning ⇒ `409`, ligne laissée `pending` pour le
  balayage (#3600) — jamais de faux succès (#9308).
- `api/app/Modules/Billing/Application/Actions/GetTrialStatus.php` —
  `activation_url` exposé aussi en `pending` ; `login_url` reste réservé à
  `ready`.
- `api/tests/Feature/Billing/TrialPendingPasswordProvisioningTest.php` (nouveau,
  4 tests) — parcours complet `pending` → `set-password` → `login`, idempotence
  du token (un seul tenant créé), token inconnu toujours refusé, `activation_url`
  exposé en `pending` et `login_url` absent.
- `api/phpunit.xml` — le nouveau fichier est rattaché à la suite `FeatureRest`
  (seules `Arch`, `Unit`, `FeatureMvpFixture` et `FeatureRest` sont exécutées en
  CI).

---

## 2026-12-10 — écrans terrain Production et Farm OS routés (#10469 suivi)

Les écrans `ProductionScreen` (BC-42) et `FarmDashboardScreen` (Farm OS) ont été
migrés d'Expo vers `leopardo_core`, mais aucun routeur ne les servait : la
suppression d'Expo avait retiré le seul accès mobile à ces deux verticales.

**Surfaces modifiées**

- `front/mobile_apps/leopardo_{employee,hr,manager}/lib/app.dart` — routes
  `/production` et `/farm` ajoutées dans les trois apps, avec l'entrée de
  navigation correspondante.
- `front/mobile_apps/leopardo_core/lib/core/theme/mobile_experience_icons.dart`
  — icône des deux verticales.
- `front/mobile_apps/leopardo_manager/test/features/verticals/terrain_verticals_navigation_test.dart`
  (nouveau) — navigation réelle : un manager authentifié monte l'app et atteint
  les deux écrans par leur route.

**Scénarios de vérification**

| Garde / étape | Mesure attendue |
|---|---|
| `Chaque <file> de phpunit.xml designe un fichier reel` | `check-phpunit-file-paths.py` → OK A 2823 / OK B 1590 |
| `Tests - Leopardo` → `FeatureRest` | 4 tests / 26 assertions verts sur `TrialPendingPasswordProvisioningTest` |
| `PHPStan — Strict (level 8)` | 0 erreur sur les deux Actions modifiées |
| `Governance Gates` | `_local_governance_check.py` → RESULT: PASS |

**Non couvert** — la suite PHPUnit et PHPStan ne sont pas exécutables dans le
sandbox (ni `php` ni `vendor/`) : la mesure est le run CI de la PR.

---

| `Analyze leopardo_{employee,hr,manager}` | `flutter analyze` : 0 issue ; formatage des fichiers modifiés conforme |
| `Analyze leopardo_manager` | `terrain_verticals_navigation_test.dart` vert |
| `Governance Gates` | `_local_governance_check.py` → RESULT: PASS |

**Non couvert** — `check-mobile-manifest-routes.sh` vérifie l'alignement
manifeste ↔ routeur, pas la navigation ; c'est ce test qui la couvre.

## 2026-12-15 — Surfaces Verinox opérateur, authentification et paiement (#10659)

| Parcours | Préconditions | Résultat attendu |
|---|---|---|
| Connexion opérateur Google / Microsoft | Client IDs, tenant et URI de redirection configurés ; compte autorisé chez le fournisseur | Retour vers l'origine prévue, session créée, profil chargé ; aucune donnée de secret dans l'URL ou le journal |
| Configuration OAuth par rôle | Super-admin avec `connectors.manage`, puis utilisateur en lecture seule | Le super-admin peut enregistrer les identifiants publics ; le rôle lecture seule voit les valeurs sans contrôle de mutation actif |
| Paramètres OAuth absents ou refusés | Environnement de test sans fournisseur ou avec URI incorrecte | Message d'erreur exploitable ; aucune redirection externe non autorisée et aucun écran bloqué |
| Récupération du compte opérateur | E-mail de test, code valide, code expiré et code incorrect | Réponse anti-énumération, code à usage unique et expirant, session créée seulement après vérification correcte |
| Paramètres de paiement Stripe | Permission `platform.billing.manage`, secrets dédiés de test | Le mode et l'activation sont persistés ; secrets masqués à la relecture ; champ secret vide conserve la valeur actuelle |
| Accès de tenant au checkout | Deux sociétés de test avec deux sessions indépendantes | Chaque session ne peut créer ou consulter que le checkout de sa société ; une absence de session répond comme non authentifiée |
| Retour de paiement | Checkout de test réussi, annulé et webhook rejoué | Le statut de souscription suit l'événement validé ; la répétition du webhook ne crée pas de double effet |

Les scénarios impliquant OAuth ou paiement doivent tourner en sandbox avec des comptes et secrets dédiés. Ils ne constituent pas une autorisation de déploiement ni un test en production.

## 2026-12-24 — contrat de lecture du workspace client Verinox (#10702, PR #10733)

Première tranche du workspace mobile : `GET /api/v1/verinox/customer-accounts/{account}/workspace` est une lecture authentifiée de résumés de services, boîtes e-mail et factures. L’UUID du compte ne confère aucun droit. Seul un propriétaire actif d’un compte actif atteint le lecteur; un compte inconnu, d’un autre utilisateur, accessible uniquement comme membre, à adhésion inactive ou suspendu renvoie le même 404.

**Scénarios couverts par les tests de contrat**

| Scénario | Résultat attendu |
|---|---|
| Propriétaire actif d’un compte actif | Les trois sections renvoyées respectent leurs listes de champs autorisés. |
| Autre compte, rôle `member`, adhésion inactive, compte suspendu ou UUID inconnu | Même réponse 404; le lecteur fournisseur n’est jamais appelé. |
| Adaptateur par défaut sans fournisseur configuré | Sections vides `unavailable`, avec `provider_not_configured` ou `billing_not_configured`; aucune donnée simulée. |
| Échec du lecteur | 503 générique; le détail de l’exception et les secrets ne sont pas renvoyés au client. |
| Champ fournisseur hors contrat (ex. mot de passe de boîte) | Construction du DTO refusée par `InvalidArgumentException`. |
| État mobile `unavailable` | Liste vide acceptée; données jointes à une section indisponible refusées par `FormatException`. |

**Surfaces** — `api/tests/Feature/VerinoxCommerce/VerinoxCustomerAccountIsolationTest.php` (fichier déjà présent dans la suite Feature Verinox), `front/mobile_apps/verinox_customer/test/widget_test.dart`, `api/openapi.yaml` et `api/app/Modules/VerinoxCommerce/README.md`. Le mobile ouvre le workspace depuis une carte de compte uniquement pour le propriétaire.

**Limites** — la production garde un adaptateur indisponible tant que #10665 (règles financières), #10666 (commande/paiement) et #10672 (fournisseurs/provisionnement) ne fournissent pas leurs contrats actifs. Cette tranche ne crée ni service, ni boîte, ni facture; elle ne permet ni paiement, ni téléchargement de facture, ni modification de mot de passe. La CI de PR #10733 doit mesurer les tests API, le lint OpenAPI et le build Android sur le SHA de tête avant que cette preuve soit déclarée verte.
