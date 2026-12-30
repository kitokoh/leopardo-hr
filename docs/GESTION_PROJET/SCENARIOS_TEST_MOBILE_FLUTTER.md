> ⚠️ **DOCUMENT HISTORIQUE (MAJ 2026-08-17)** — ce scénario décrit la suite de tests de
> l'arborescence `front/mobile/`, **supprimée du dépôt (PR #754)**. Les apps Flutter vivent sous
> `front/mobile_apps/*` et leur CI est `mobile-apps-ci.yml`. Les chemins `front/mobile/...` ci-dessous
> n'existent plus ; conserver ce document à titre d'historique des scénarios couverts à l'époque.

## Journal des mises à jour de surface (`front/mobile_apps/`)

- **2026-12-29 (PR #10845 — historique complet des contrats RH)** — l’app
  `leopardo_hr` demande les pages de `/me/contracts` jusqu’à `meta.last_page`
  au lieu de considérer la première page comme tout l’historique. Le dépôt
  vérifie la stabilité des métadonnées, refuse les doublons et un total
  incomplet, et accepte encore la réponse complète d’une ancienne API sans
  métadonnées. Les tests ciblés sont dans
  `front/mobile_apps/leopardo_hr/test/repositories/repository_contract_test.dart`.
  La mesure à retenir est le job `Analyze leopardo_hr` et la suite de tests
  Flutter sur le SHA exact de la PR; l’essai avec un historique dépassant
  50 contrats reste à confirmer dans une session synthétique authentifiée.

- **2026-12-28 (PR #10819 — espace client Verinox et contrat de facturation)** —
  l’app `verinox_customer` et la console web partagent les règles de dates et de
  montants du workspace client. La suite `front/mobile_apps/verinox_customer/test/customer_workspace_test.dart`
  couvre la sélection du compte avant chargement, les dates de renouvellement et
  d’échéance, les totaux TRY en unités mineures, les quotas, l’absence de fausses
  factures quand la facturation n’est pas configurée, ainsi que la création d’un
  ticket de support avec validation locale et même clé d’idempotence après une
  réponse temporaire en erreur. Elle vérifie aussi qu’une session expirée retire
  les routes privées sans effacer une session plus récente.

  La recette web correspondante est `front/web/verinox-console-app/scripts/smoke-workspace.mjs`.
  Elle vérifie l’accès propriétaire au bon compte, le refus des comptes sans rôle
  propriétaire, le filtrage des champs privés, le comportement fail-closed des
  réponses API et la parité des dates et montants via
  `front/fixtures/verinox-workspace.json`.

  **Scénarios manuels de non-régression** (avec deux comptes de test distincts) :

  1. Ouvrir successivement les deux comptes et vérifier que services, boîtes
     mail, quotas et factures restent propres au compte sélectionné ; un membre
     sans rôle propriétaire ne doit pas lire le workspace du propriétaire.
  2. Comparer dans le web et l’app les dates de renouvellement et d’échéance,
     ainsi que le total TRY ; la date de paiement ne doit pas remplacer la date
     limite de la facture.
  3. Envoyer une demande de support après une réponse temporaire en erreur : le
     rejeu conserve la même clé et le compte de destination. Une réponse 401 doit
     fermer l’espace privé et demander une nouvelle connexion.
  4. Sans fournisseur de facturation configuré, vérifier que l’écran explique
     l’indisponibilité et ne fabrique ni facture ni enregistrement de paiement.

  **Mesure CI attendue** : `Analyze verinox_customer`, `Build Debug
  verinox_customer`, la suite Flutter ciblée et les contrôles Verinox Web sur le
  SHA de la PR. Un test local du seul workspace ne remplace pas le build Android.

- **2026-12-30 (PR #10862 — calendrier Verinox indépendant du téléphone)** —
  une date civile (`YYYY-MM-DD`) garde son jour ; un horodatage avec fuseau est
  affiché en UTC sur le web et dans `verinox_customer`. Les tests Flutter
  `customer_workspace_test.dart` couvrent l’échéance, le renouvellement et la
  date de paiement avec la fixture `front/fixtures/verinox-workspace.json`.
  La recette web est `front/web/verinox-console-app/scripts/smoke-workspace.mjs`.
  L’analyse Dart, le build Debug Android et les tests ciblés doivent être verts
  sur le même SHA. La vérification sur appareil physique en UTC puis Istanbul
  reste à faire ; un test widget ne la remplace pas.

- **2026-12-20 (PR #10631 — parcours publics Événements et Cagnottes)** — `leopardo_public` expose désormais les pages d’événements, la réservation de billets et le parcours natif de cagnotte. La reprise d’une contribution réutilise la même clé d’idempotence côté API et vitrine web. Scénarios à valider sur le SDK Flutter 3.50 : `Analyze leopardo_public` doit compiler les deux écrans et leurs tests ; `Build Debug leopardo_public` doit produire l’APK. Le flux web cagnotte est couvert par `front/web/src/app/cagnottes/__tests__/cagnotte-page.test.tsx`; les tests API Fundraising couvrent l’idempotence et les rejouabilités. La machine locale Flutter 3.29 ne satisfait pas la toolchain requise : le verdict Dart/Android doit donc venir des jobs CI sur le commit de la PR.

- **2026-12-11 (PR #10515 — identités des vitrines)** — les noms officiels
  **Leopardo Voyages**, **Pharmax** et **Leopardo Carrières** sont alignés entre
  le registre du générateur, les libellés Android/iOS, Flutter Web, les
  manifestes et les domaines canoniques (`voyages`, `pharmax`, `carrieres`).
  Scénario de non-régression : `test/app_identity_test.dart` vérifie le nom et
  le domaine de chaque app ; `leopardo_surface` garde les mêmes domaines dans
  son registre de palette. Les icônes existantes restent propres à chaque app.
  CI : `Mobile apps split guard`, analyse et builds Flutter ciblés. Le test
  Flutter local n'a pas pu démarrer : le SDK a tenté de rafraîchir ses tags Git
  et l'environnement ne disposait pas d'identifiants pour cette opération.

- **2026-11-08 (#9106, mission Couloir 16 / M4 hors ligne)** — `leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` :
  clé `discovery.offlineCacheNotice` ajoutée **côté web** (`shared/i18n/locales/*.json`) puis propagée
  mécaniquement par `shared/i18n/sync/sync-mobile.js`. **Aucune surface fonctionnelle mobile modifiée** :
  aucun écran Flutter ne consomme encore cette clé, aucun contrat d'API touché, aucune dépendance changée.
  Le changement de fond est **web** (`front/web/src/lib/offline/public-discovery-cache.ts` : cache de la
  dernière recherche publique, restitué hors ligne et signalé à l'écran), traité dans
  `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`. Aucun nouveau scénario mobile requis ; les scénarios
  existants restent valides. Vérifié : `I18N_SYNC_MOBILE_OK`, `I18N_VALIDATION_OK (4 locales)`,
  `check-i18n-catalog-parity.sh` → **vert**. Distinction importante : le cache hors ligne de la recherche
  publique n'existe **que sur la PWA** — l'app Flutter `leopardo_public` n'a pas encore d'écran de
  découverte, et ce lot ne prétend donc pas le contraire.

- **2026-10-20 (#8760, mission Leopardo Public / BC-13 COMMS)** — `leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` :
  namespace `publicInbox` (33 clés) ajouté **côté web** (`shared/i18n/locales/*.json`) puis propagé
  mécaniquement par `shared/i18n/sync/sync-mobile.js`. **Aucune surface fonctionnelle mobile modifiée** :
  aucun écran Flutter ne consomme encore ces clés, aucun contrat d'API touché, aucune dépendance changée.
  Le changement de fond est **web** (nouvelle page `front/web/src/app/(dashboard)/demandes-publiques/` :
  boîte de réception des demandes publiques, mobile-first), traité dans
  `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`. Aucun nouveau scénario mobile requis ; les scénarios
  existants restent valides. Vérifié : `I18N_SYNC_MOBILE_OK`, `I18N_VALIDATION_OK (4 locales)`,
  `check-i18n-catalog-parity.sh` → **vert**. Distinction importante : l'écran de réception pro n'existe
  **que sur le web** — l'app mobile ne lit pas encore les conversations publiques, et ce lot ne prétend
  donc pas le contraire.

- **2026-10-17 (#8633, mission Business OS / gap F-01)** — `leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` :
  clés `offlineBadgeVerified` et `offlineImplementedHint` ajoutées **côté web**
  (`shared/i18n/locales/*.json`) puis propagées mécaniquement par `shared/i18n/sync/sync-mobile.js`.
  **Aucune surface fonctionnelle mobile modifiée** : aucun écran Flutter ne consomme encore ces clés,
  aucun contrat d'API touché, aucune dépendance changée. Le changement de fond est **web**
  (`front/web/src/lib/software-catalog.ts` : `offline: boolean` → `OfflineMode`), traité dans
  `SCENARIOS_TEST_WEB_ADMIN_GITHUB_ACTIONS.md`. Aucun nouveau scénario mobile requis ; les scénarios
  existants restent valides. Vérifié : `I18N_SYNC_MOBILE_OK`, `I18N_VALIDATION_OK (4 locales)`,
  `check-i18n-catalog-parity.sh` → **vert**. Distinction importante : le statut hors-ligne mobile
  reste `absent` pour `leopardo_manager` et `leopardo_employee` (aucun câblage de file locale constaté
  dans le code Flutter) — la correction ne fait donc que **retirer** une promesse, elle n'en ajoute aucune.
- **2026-10-17 (#8601, mission Travel OS / BC-24)** — `leopardo_core/lib/core/theme/app_colors.dart` :
  échelle de couleurs « plan de sièges Travel OS » (`seatFree`/`seatSelected`/`seatHeld`/`seatReserved`/
  `seatPendingPayment`/`seatSold`/`seatBlocked`/`seatUnavailable` + bordures et encres associées)
  déclarée pour la parité L.07 avec `docs/REFERENTIEL_PRODUIT/COULEURS.md` (garde
  check-design-token-sync). Les fichiers `lib/l10n/app_{fr,en,ar,tr}.arb` sont, eux,
  **régénérés mécaniquement** par `shared/i18n/sync/sync-mobile.js` (clés `travel.seats.*` ajoutées
  côté web/admin puis propagées à tous les targets du catalogue). **Aucune surface fonctionnelle
  mobile modifiée** : constantes purement additives, aucun écran Flutter ne consomme encore ces
  tokens ni ces clés ; le plan de sièges est livré côté web (`front/travel-web`) et admin
  (`front/admin-dashboard`). Aucun nouveau scénario de test mobile requis — les scénarios
  existants restent valides tels quels. Vérifié : `I18N_SYNC_MOBILE_OK`, `I18N_VALIDATION_OK (4 locales)`,
  parité ×4 (`check-i18n-catalog-parity.sh`) et `check-design-token-sync.py` → **verts**.
- **2026-10-11 (#8394)** — `leopardo_core/lib/core/theme/app_colors.dart` : échelle
  emerald complète (`emerald50…emerald950`) déclarée pour la parité L.07 avec
  `docs/REFERENTIEL_PRODUIT/COULEURS.md` (garde check-design-token-sync) — le step
  900 `#064E3B` est l'émissif sombre des scènes 3D de la vitrine. Aucune surface
  fonctionnelle modifiée : constantes purement additives, aucun nouveau scénario
  de test requis (les steps 500/100/700 restent portés par les tokens métier
  `rh`/`rhLight`/`rhDark`, valeurs inchangées).
- **2026-09-20 (#7963)** — `leopardo_core/lib/core/api/api_client.dart` : message du
  fail-fast release aligné (build release sans define `API_BASE_URL` → `StateError`
  explicite au démarrage, comportement #4524 inchangé ; mention de l'ancienne instance
  dev retirée des commentaires). Scénario de non-régression associé : build release
  sans `API_BASE_URL` → erreur explicite et immédiate (jamais de repli silencieux) ;
  build debug → défauts locaux `10.0.2.2`/`127.0.0.1` conservés.

# SCÉNARIOS DE TEST MOBILE FLUTTER (COUVERTURE COMPLÈTE)

## Objectif

Fournir une couverture de test mobile exhaustive par rôle utilisateur et par fonctionnalité clé, avec exécution automatisable dans GitHub Actions.

## Rôles couverts

1. **Super Admin** (global)
2. **Owner / Company Admin**
3. **HR Manager**
4. **Manager d’équipe**
5. **Employee**
6. **Comptable / Finance** (si activé côté tenant)
7. **Utilisateur inactif / bloqué** (cas sécurité)

## Comptes de référence (recette)

- Super Admin: `admin@leopardo-rh.com` / `admin`
- Créer 1 compte de test par rôle tenant dans un tenant dédié QA.
- Prévoir au moins 1 utilisateur multi-rôles (ex: Manager + HR) pour tester la fusion des permissions.

## Pré-requis techniques

- Flutter stable + `flutter test` + `flutter test integration_test`
- API disponible via `API_BASE_URL`
- Jeu de données seedé (plans, langues, modèle RH, utilisateurs QA, congés, présences, paie)
- Notifications push/mock configurées si la feature existe
- Environnement isolé (pas la prod)

## Stratégie de test

1. **Widget tests**: composants UI + validation locale
2. **Integration tests**: parcours métier bout-en-bout
3. **Smoke tests device**: login + dashboard + action critique par rôle
4. **Non-régression API-mobile**: vérification des contrats JSON consommés par l’app

## Matrice des scénarios par domaine

### 1) Authentification et session (tous rôles)

- Login succès, login échec, mot de passe incorrect
- Compte inactif/bloqué refusé proprement
- Expiration token (401) => retour login sans crash
- Refresh token/session restaurée au redémarrage
- Logout volontaire => token supprimé et écrans protégés inaccessibles

### 2) Autorisations et navigation par rôle

- Super Admin voit uniquement les écrans globaux autorisés
- Owner/Admin voit administration tenant, pas la zone super admin
- Manager voit seulement son périmètre d’équipe
- Employee ne voit que ses données personnelles
- Tentative d’accès deep link à un écran interdit => blocage + message clair

### 3) Employés (CRUD + consultation)

- Liste employés (recherche, filtre, tri, pagination/scroll)
- Détail employé (identité, contrat, statut)
- Création employé (champs requis, validations métier)
- Mise à jour employé (cas normal + conflit de validation)
- Désactivation/réactivation employé

### 4) Présence et pointage

- Check-in / check-out nominal
- Double check-in interdit
- Historique journalier/hebdo/mensuel cohérent
- Retards/absences correctement marqués
- Cas fuseau horaire (Europe/Istanbul) cohérent entre UI et API
- Le bouton pointage affiche un état d'envoi strictement lié à l'action (`isPunching`), confirme le succès/échec par message utilisateur et ne dépend pas du chargement historique.
- Les appels pointage mobile consomment le backend Render par défaut, sauf `API_BASE_URL` explicite ou `USE_LOCAL_API=true`, et acceptent les payloads Laravel `data` ou `data.item`.
- Le menu haut de la page pointage employee ne doit pas proposer `Modifier` ; il ouvre les taches du jour, l'historique, les preferences et les parametres. Les demandes de modification restent accessibles par les menus des lignes de jour.

### 5) Congés et absences

- Employee crée une demande de congé
- Manager/HR approuve et refuse
- Solde congés mis à jour correctement
- Conflit de période (chevauchement) correctement refusé
- Statuts visibles et cohérents sur toutes les vues

### 6) Paie / compensation (si module activé)

- Consultation bulletins par Employee via **`GET /api/v1/me/pay-slips`** (Modules RH > bulletins ; mapping vers `PayrollRecord`)
- Managers : liste / actions legacy **`/payrolls`** (creation, validation) conserve le comportement historique
- Vue synthèse paie pour Finance/HR
- Détail composantes (brut, retenues, net) affiché sans erreur
- Blocage d’accès paie pour rôles non autorisés

### 7) Planning / tâches / RH opérationnel (si activé)

- Création/assignation tâche/planning par manager
- Employee voit ses tâches affectées
- Changement d’état (à faire/en cours/terminé)
- Filtre par période/équipe

### 8) Notifications et événements

- Réception d’une notification métier (congé approuvé, retard, etc.)
- Ouverture notification => redirection écran correct
- Notification non lue/lue synchronisée

### 9) Résilience réseau et UX

- Offline au lancement => état offline lisible
- Timeout API => message actionnable + retry
- Erreur 5xx => message générique non bloquant
- Loading states: skeleton/spinner visibles sans blocage UI
- Les actions critiques comme check-in/check-out utilisent des retries courts pour éviter un spinner long sans retour, puis exposent un message clair si Render ou le réseau ne répond pas.

### 10) Sécurité mobile

- Token absent/corrompu géré proprement
- Données sensibles non affichées après logout
- Pas d’escalade de privilèges côté UI (menus basés claims/roles)
- Protection contre double tap (actions critiques idempotentes côté UX)

## Scénarios end-to-end minimaux obligatoires par rôle

### Super Admin

1. Login
2. Consultation tenants
3. Consultation état global (plans/abonnements)
4. Logout
5. Garde CI `validate-mobile-workflow-contracts.ps1` : toute action `leopardo_platform_admin` doit rester limitee aux routes/endpoints `/platform/*`, sans route tenant employee/manager.
6. Depuis la liste tenants, ouvrir une fiche client et verifier sante, abonnement, modules actifs et prochaines actions sans cast d'UUID en entier.
7. Depuis la fiche client, modifier statut/plan et activer/desactiver un module non socle ; `rh` reste toujours actif.

### Owner / Company Admin

1. Login
2. Création/modification employé
3. Validation d’une demande
4. Consultation reporting tenant

### HR Manager

1. Login
2. Gestion dossier employé
3. Approbation congé
4. Vérification impact présence/solde

### Manager

1. Login
2. Consultation équipe
3. Validation absence/pointage
4. Suivi des retards

### Employee

1. Login
2. Check-in + check-out
3. Soumission congé
4. Consultation historique et profil

### Finance (si activé)

1. Login
2. Consultation éléments paie
3. Vérification accès restreint aux zones RH sensibles

## Mapping CI GitHub Actions recommandé

### Widget tests (PR)

- `front/mobile/test/features/auth/*`
- `front/mobile/test/features/attendance/*`
- `front/mobile/test/features/mobile_surface_smoke_test.dart` couvre le rendu sans backend des surfaces principales: welcome, login, register, home, hub modules, absences, paie, notifications, equipe, settings, historique et resume mensuel.
- `front/mobile/test/features/leave/*`
- `front/mobile/test/features/employees/*`
- `front/mobile/test/features/payroll/*` (si module actif)
- `front/mobile/test/navigation/go_router_guard_test.dart` couvre les redirections GoRouter public/protege.
- `front/mobile/test/repositories/repository_contract_test.dart` couvre les contrats endpoints des repositories mobiles avec `ApiClient` intercepte sans reseau.
- `front/mobile/test/golden/critical_component_golden_test.dart` maintient des baselines structurelles pour paie mobile et conges tant que les goldens image ne sont pas generes localement.

### Integration tests (PR sur mobile)

- `front/mobile/integration_test/auth_role_matrix_test.dart`
- `front/mobile/integration_test/employee_crud_flow_test.dart`
- `front/mobile/integration_test/attendance_and_leave_flow_test.dart`
- `front/mobile/integration_test/payroll_access_control_test.dart`
- `front/mobile/integration_test/offline_timeout_error_flow_test.dart`

### Smoke build (toujours)

- `flutter analyze`
- `flutter test --coverage`
- `flutter build apk --debug --dart-define=API_BASE_URL=...`

## Rapport attendu CI (à archiver en artifact)

- Résumé par suite: passed/failed/skipped
- Couverture globale et par module
- Liste des scénarios KO avec stacktrace court
- Recommandation automatique: `GO` / `NO GO`

## Critères de validation finale

- 100% des scénarios critiques rôles passent
- 0 crash sur auth, présence, congé, employés
- Aucun accès non autorisé observé
- Backend tests verts + mobile tests verts + smoke build vert

## Extension i18n enterprise

### 11) Locales, variantes et fallback distant

- L'application accepte les variantes r-FR, r-BE, r-CA, r-SA, r-MA, 	r-TR, en-US, en-GB sans crash.
- Une variante est resolue vers une langue supportee quand aucun catalogue specifique n'existe encore.
- La direction RTL reste correcte pour l'arabe quel que soit le couple langue/pays.
- Un echec reseau sur le catalogue distant laisse l'application utilisable grace au catalogue embarque ou au dernier cache valide.
- Un 304 Not Modified reutilise bien le checksum et le cache local sans retelechargement inutile.

Note 2026-09-05 (audit architecture, PR #6832) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/` uniquement pour de l'hygiène de dépôt : suppression des 25 artefacts `leopardo_travel_agent/build/**` (fichiers de build Flutter qui étaient trackés sur `main` — à ne jamais versionner) + ajout du `.gitignore` dédié + corrections d'inventaire `front/mobile_apps/README.md` (puce dupliquée, liste CI = 8 packages melos). Surface de tests mobile inchangée (suites widget/unit existantes par app — voir `front/mobile_apps/<app>/test/`).

Note 2026-09-13 (PR #7333, Refs #7329) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,tr,ar}.arb` uniquement parce que les fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : l'ajout de la clé partagée `navigation.clientModules` (titre de la section « Modules des entreprises clientes » du menu de l'admin plateforme) est propagé mécaniquement à tous les targets du catalogue, ARB compris. Cette clé n'est consommée par aucun écran mobile — la navigation mobile est inchangée. Surface de tests mobile inchangée (suites widget/unit existantes par app — voir `front/mobile_apps/<app>/test/`).

Note 2026-09-14 (éditabilité des e-mails, #7347) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,ar,tr,en}.arb` uniquement parce que la clôture i18n du dépôt exige de faire tourner **les 3 synchronisations** (`sync-web`, `sync-backend`, `sync-mobile`) dès qu'une clé est ajoutée à `shared/i18n/locales/*` — sinon la CI `i18n-enterprise.yml` échoue en détectant des fichiers générés non committés. Les clés ajoutées (`navigation.emailTemplates`, `emailsAdmin.*`) servent l'écran **web** d'administration des e-mails ; les ARB mobiles les reçoivent par construction (catalogue partagé), sans nouvel écran ni nouveau test côté Flutter. Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**.
Note 2026-09-14 (PR #7350, Refs #7351) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,tr,ar}.arb` uniquement parce que ces fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : trois clés partagées de l'écran « Mon compte » du client web (`settingsPage.company`, `settingsPage.manage2fa`, `settingsPage.tenantSubtitle`) sont propagées mécaniquement à tous les targets du catalogue, ARB compris. Aucune de ces trois clés n'est consommée par un écran mobile — la navigation et les écrans mobiles sont inchangés. Surface de tests mobile inchangée (suites widget/unit existantes par app — voir `front/mobile_apps/<app>/test/`).
>

Note 2026-09-15 (PR #7425, BC-19 Caméras) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,tr,ar}.arb` uniquement parce que ces fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : le nouveau bloc partagé `cameras.*` (mur de caméras, détail, permissions, jetons d'accès tiers, viewer public) sert la **surface web client** ; les ARB mobiles le reçoivent par construction (catalogue partagé), sans nouvel écran ni nouveau test côté Flutter — l'app mobile caméras reste #7426. Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**. Même situation que la note du 2026-09-14 (#7347, PR #7350).


Note 2026-09-16 (PR #7465, formation horizontale + plancher RH solo, #7432/#7423) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` uniquement parce que ces fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : les 8 clés de la fiche entreprise côté **web/admin** (`companyDetail.features.{rh,finance,ai,cameras,tracking,planning,training,cabinet`) sont propagées mécaniquement à tous les targets du catalogue, ARB compris. Vérifié : **aucune** de ces clés n'est consommée par un écran mobile (`grep -rl companyDetail front/mobile_apps/*/lib` → 0 occurrence), la navigation et les écrans mobiles sont inchangés. Surface de tests mobile inchangée (suites widget/unit existantes par app — voir `front/mobile_apps/<app>/test/`). Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**.
>
Note 2026-09-19 (PR #7714, issue #7708 — positionnement « suite métier », étape 2 vitrine & SEO) : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,tr,ar}.arb` uniquement parce que ces fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : le débrandage des clés partagées (`seo.llms.summary` canonique ×4, `systemPage`, `welcome`) est propagé mécaniquement à tous les targets du catalogue. Aucun écran mobile ne change ; les `android:label` / bundle ids restent inchangés (identifiants §4 du référentiel P03). Surface de tests mobile inchangée. Vérifié : `I18N_SYNC_MOBILE_OK` + `I18N_VALIDATION_OK (4 locales)`.

Note 2026-09-16 (PR #7518, issue #7428 — positionnement « suite métier ») : **aucun changement de comportement des apps mobiles.** Le diff touche `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,tr,ar}.arb` uniquement parce que ces fichiers sont **générés** par `shared/i18n/sync/sync-mobile.js` : le changement de `app.title` (nom produit « Leopardo » + catégorie « suite métier » au lieu de « Leopardo RH ») et le nouveau namespace **`seoRoot`** (phrases canoniques partagées avec la vitrine et le manifeste PWA) sont propagés mécaniquement à tous les targets du catalogue. Aucun écran mobile ne consomme `seoRoot` ; le libellé affiché sous l'icône d'une app reste son **nom d'application** (`android:label` / `CFBundleDisplayName` — « Leopardo RH » pour l'app RH & paie, « Leopardo Employee », « Leopardo Manager », « Leopardo Platform Admin »), conformément à la décision : « Leopardo RH » est une **application de la suite**, pas la catégorie du produit. Les bundle ids sont **inchangés**. Surface de tests mobile inchangée (suites widget/unit existantes par app). Vérifié : `I18N_SYNC_MOBILE_OK` + `I18N_VALIDATION_OK (4 locales)`.


## Note de conservation 2026-10-11 — clés i18n « cagnottesModule » propagées aux catalogues mobiles (PR #8413, issue #8412)

**Aucun changement de comportement des apps Flutter.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) des clés partagées `cagnottesModule.*` introduites pour l'espace tenant **web** de gestion des cagnottes (FUND-090 : création, publication, reversements, paramétrage) : les clés sont disponibles pour une future surface mobile cagnottes, aucun écran existant ne les consomme encore. Scénarios existants valides tels quels. Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**.
## Note de conservation 2026-10-11 — clés i18n « cagnottesModule.contributionList » propagées aux catalogues mobiles (PR #8429, issue #8428)

**Aucun changement de comportement des apps Flutter.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) des clés partagées `cagnottesModule.showContributions/hideContributions/contributionList.*` introduites pour la section Contributions de l'espace tenant **web** (#8428) : les clés sont disponibles pour une future surface mobile, aucun écran existant ne les consomme. Scénarios existants valides tels quels. Vérifié : `I18N_SYNC_MOBILE_OK`, `I18N_VALIDATION_OK (4 locales)`.
## Note de conservation 2026-10-11 — clés i18n « cagnotte » propagées aux catalogues mobiles (PR #8411, issue #8402)

**Aucun changement de comportement des apps Flutter.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) des clés partagées `cagnotte.*` introduites pour la page publique web de don (FUND-100) : les clés sont disponibles pour une future surface mobile de don, aucun écran existant ne les consomme encore. Scénarios existants valides tels quels.
## Note de conservation 2026-10-11 — clé i18n « secteur association » propagée aux catalogues mobiles (PR #8401, issue #8400)

**Aucun changement de comportement des apps Flutter.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) de la clé partagée `setupInterview.questions.sector.options.association` (« Association / ONG ») introduite pour l'activation de la verticale fundraising via l'entretien de préparation (FUND-080) : aucun écran ni code Dart n'est modifié, l'option de secteur est servie aux surfaces d'onboarding par le catalogue partagé selon leur logique existante. Scénarios existants valides tels quels.


## Note 2026-10-20 — plancher Android relevé à l'API 26 sur les 8 apps (PR #8776, issue #8774)

**Changement de configuration Android, aucun changement d'écran ni de code Dart.**

Les 8 apps Flutter (`leopardo_employee`, `leopardo_manager`, `leopardo_hr`, `leopardo_platform_admin`, `leopardo_marketing`, `leopardo_accounting`, `leopardo_travel_agent`, `leopardo_cameras`) passent de `minSdk = flutter.minSdkVersion` (24) à **`minSdk = 26`** dans `android/app/build.gradle.kts`.

**Pourquoi** : `sentry_flutter ^10.0.0` déclare `minSdk 26`. Le défaut Flutter (24) faisait échouer le manifest merger à chaque build :

```
uses-sdk:minSdkVersion 24 cannot be smaller than version 26 declared in library [:sentry_flutter]
```

Les 8 jobs `Build Debug leopardo_*` étaient donc rouges sur `main` en permanence, ce qui **masquait toute régression mobile** réelle. La correction débloque ces 8 jobs.

**Conséquence produit à connaître** : Android 7.0 / 7.1 (API 24-25) n'est plus une cible supportée. Conserver ce parc imposerait de retirer `sentry_flutter` — décision produit, hors de ce lot.

**Impact sur les scénarios existants** : inchangés. Aucun écran, aucune navigation, aucune clé i18n, aucun test widget n'est modifié ; seuls les `build.gradle.kts` changent.

**Vérification** : les jobs `Build Debug leopardo_*` se lancent et compilent (ils échouaient auparavant au manifest merger avant même l'assemblage). Aucun test local Flutter n'a été exécuté dans la sandbox (SDK Flutter absent) — la CI fait foi pour cette surface.

## Note de conservation 2026-10-21 — clés i18n « discovery.* » (fiches Retail et VTC) propagées aux catalogues mobiles (PR #8790, issue #8792)

**Aucun changement de comportement des apps Flutter.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) des 18 clés partagées `discovery.*` introduites pour les **fiches publiques web** `/boutiques/{slug}` (Retail) et `/operateurs/{slug}` (VTC) : libellés de type (`typeRetailShop`, `typeVtcOperator`), titres de section, compteurs et états « introuvable ». Les clés sont disponibles pour une future surface mobile de découverte, **aucun écran Dart existant ne les consomme**. Scénarios existants valides tels quels. Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`, parité ×4 (`check-i18n-catalog-parity.sh`) **verte**, et `git diff --exit-code` **propre** après les trois syncs (web, mobile, backend).

## Note de conservation 2026-10-21 — clés i18n `discovery.company*` (fiche publique `/commerce/[slug]`, Trade) propagées aux catalogues mobiles

**Aucun changement de comportement.** Le diff sur `front/mobile_apps/leopardo_core/lib/l10n/app_{fr,en,ar,tr}.arb` est uniquement la régénération mécanique (`shared/i18n/sync/sync-mobile.js`) des **6 clés partagées** `discovery.company*` introduites pour la **fiche publique web** `/commerce/[slug]` de la verticale Trade (P2-01, #8802) : `companyTitle`, `companyAboutTitle`, `companyImport`, `companyExport`, `companyDomestic`, `companyNotFoundTitle`. Les clés sont disponibles pour une future surface mobile de découverte, **aucun écran Dart existant ne les consomme**. Scénarios existants valides tels quels.

Vérifié : `node shared/i18n/sync/sync-mobile.js` → `I18N_SYNC_MOBILE_OK`, `node shared/i18n/validators/validate.js` → `I18N_VALIDATION_OK (4 locales)`, et `git diff --exit-code` **propre** après les trois syncs (web, mobile, backend).

## Note de conservation 2026-11-02 — onglet Activités du couloir 16 (M3, issue #9105, PR #9108)

**L'onglet Activités de `leopardo_public` cesse d'être un état vide M1.** Il consomme trois nouvelles surfaces (`/user/activities`, `/user/favorites`, `/user/search-history`) sous `auth:user_api`.

- **Aucune section sans contrat** : l'écran n'affiche que les verticales que le serveur déclare dans `meta.sections`. Une verticale sans `PublicActivityProvider` tagué n'apparaît pas — l'onglet ne peut donc pas montrer une section vide « par construction ».
- **Le statut n'est jamais calculé côté app** : il est relu par le serveur dans le schéma du tenant. Un statut inconnu est affiché tel quel plutôt que masqué ou traduit au hasard.
- **États obligatoires** via `state_widgets.dart`, sans `if` ad hoc dans l'écran : chargement (squelette), vide, erreur, **hors ligne** (aucune donnée périmée présentée comme fraîche), **404 traité comme une absence et non comme une panne**, et **401/403 traduit en « connectez-vous »** plutôt qu'en erreur technique.
- **Favoris** : un profil dépublié reste listé avec la mention « ce commerce n'est plus disponible » au lieu d'un bouton mort ; retrait optimiste puis `invalidate`.
- **Historique** : section autonome avec effacement ; aucune coordonnée n'est envoyée ni affichée.
- **RTL** : l'écran applique `Directionality` depuis `AppStrings.isRtl` (arabe).

**Scénarios automatisés** (`front/mobile_apps/leopardo_public/test/activity_models_test.dart`, 11 cas) : désérialisation d'une activité complète ; **statut absent jamais inventé** ; date invalide tolérée sans lever ; section sans type reste vide ; favori indisponible conservé et marqué ; nom vide normalisé en `null` ; entrée d'historique sans coordonnée ; **parité des 12 clés M3 sur les 4 locales** (repli sur la clé brute = échec) ; arabe bien RTL.

**Vérification** : `I18N_VALIDATION_OK (4 locales)` et parité ×4 vertes après `sync-mobile.js`. Aucun test Flutter exécuté dans la sandbox (SDK absent) — la CI fait foi pour cette surface, comme pour les notes précédentes.

## Note de conservation 2026-11-09 — mutualisation POS : scanner déplacé dans le core partagé (PR #9262)

**Le scanner de codes-barres de la caisse Retail est mutualisé dans `leopardo_core`** : `front/mobile_apps/leopardo_pos_retail/lib/features/pos/barcode_scanner_screen.dart` → `front/mobile_apps/leopardo_core/lib/core/pos/pos_barcode_scanner.dart` (renommage + extraction de la logique partagée des deux caisses — Retail et Restaurant — dans `pos_input`, `pos_search`, `pos_sync`, `pos_ticket`, `pos_widgets`).

- Aucun changement de comportement métier : la logique de scan est déplacée, pas réécrite ; la caisse Retail consomme désormais le composant partagé.
- Scénarios existants valides tels quels ; la surface est couverte par les jobs CI de compilation (smoke build debug APK).
- Vérification : CI (smoke build + tests Dart dans les jobs de compilation).

**Scénarios automatisés** : `front/mobile_apps/leopardo_core/test/pos/pos_input_test.dart` (saisie, bornage, virgule) — exécutés dans les jobs de compilation CI.

## Note de conservation 2026-11-09 — socle stock mobile partage (issues #9272, #9273, #9274, #9275, PR #9277)

**Le mobile gagne des surfaces stock, sans jamais devenir le seul chemin.** Le socle vit dans `leopardo_core` (`lib/models/stock_models.dart`, `lib/features/stock/data/stock_repository.dart`, `lib/features/stock/presentation/stock_screen.dart`) : une seule implementation pour les deux verticales, aucune copie par app (garde `check-mobile-duplicated-drift.sh`).

- **Modeles tolerants** : `num?` converti en `double`, champ absent rendu `null`, payload partiel ou vide jamais en exception. Aucune agregation cote client : les totaux viennent du serveur.
- **Parite web/mobile documentee** : `docs/mobile/STOCK_MOBILE.md` inventorie chaque operation (web = reference, mobile = option) et la regle est citee dans `AGENTS.md` (section mobile). La garde `dev-hub/tools/check-mobile-stock-parity.sh` echoue si un ecran mobile de stock appelle un endpoint sans equivalent web documente.
- **Retail** : onglet Stock de la caisse tablette (niveaux de l'emplacement courant, recherche, filtre « sous le seuil », bandeau d'alertes, reception rapide). La reception hors ligne n'est mise en file qu'avec une cle d'idempotence stable (meme moteur `PosSyncEngine` que les paiements) ; tant que la cle serveur n'est pas livree, l'ecran fonctionne **en ligne uniquement et le dit** — aucune file silencieuse qui doublerait les quantites.
- **Restaurant** : `RestaurantStockScreen` (`/restaurant/stock`) — niveaux, mouvements ante-chronologiques (motif lisible, delta signe et colore), reception et ajustement (delta signe + motif obligatoire), un refus serveur 422 **affiche tel quel**, etats honnetes (chargement, vide, erreur avec reessayer, hors ligne explicite).
- **i18n** : cles fr/en/ar/tr dans `leopardo_core` (aucun litteral dans les ecrans), parite verifiee par `check-mobile-l10n-sync.sh`.

**Scenarios automatises** : `test/models/stock_models_test.dart` (payload complet, partiel, vide) ; tests widget des ecrans partages et des deux caisses. **Verification** : `flutter analyze` 0 issue sur les apps touchees ; la CI fait foi pour l'execution Flutter (SDK absent de la sandbox), comme pour les notes precedentes.

## Note de surface 2026-11-10 — clé i18n `signup.activateElsewhere` (PR #9310)

Le correctif d'onboarding (#9305/#9306) ajoute une clé au catalogue partagé
`shared/i18n/locales/*.json` (`signup.activateElsewhere`). Les quatre ARB de
`front/mobile_apps/leopardo_core/lib/l10n/` sont réécrits par
`node shared/i18n/sync/sync-mobile.js` — **aucun widget, aucun écran, aucune
route mobile ne change**.

**Scénarios à vérifier** :

1. **Parité ×4** — `app_fr/en/tr/ar.arb` contiennent la même clé ; `validate.js`
   renvoie `I18N_VALIDATION_OK (4 locales)` et `git diff --exit-code` reste
   propre après les trois syncs (web, mobile, backend).
2. **RTL arabe** — la clé est une phrase courte, sans placeholder ni format
   numérique : aucun risque de miroir ou de troncature en `ar`.
3. **Aucune régression d'écran** — le tunnel d'inscription mobile ne consomme
   pas cette clé (elle sert à la vitrine web) ; les tests Flutter existants
   restent valides tels quels.

## Note de dépendances 2026-11-12 — résolution cassée par le bump `05869af2e` (issue #9430)

Depuis le 2026-11-10 23:56 UTC, `mobile-apps-ci.yml` échouait sur les 12 apps à l'étape « Install dependencies » (`flutter pub get`), donc **avant** toute analyse : aucun scénario mobile n'était vérifiable, y compris ceux de #9334.

Cause : le commit `05869af2e` n'a mis à jour que `leopardo_core`. Deux contraintes divergeaient ensuite avec les apps qui les déclarent aussi :

| Dépendance | `leopardo_core` | Apps concernées | Résolution |
|---|---|---|---|
| `flutter_local_notifications` | `^23.0.0` | `employee`, `hr`, `manager`, `platform_admin` (`^22.3.3`) | les 4 apps sont alignées sur `^23.0.0` |
| `mobile_scanner` | `7.5.0` (pin écrasé) | `pos_retail` (`"7.4.4"`, pin exact) | retour à `7.4.4`, le pin documenté de `4882250ff` |

`flutter_riverpod` n'est **pas** concerné : les `^3.3.1` / `^3.4.2` des autres apps sont compatibles avec `^3.5.0` (les intervalles caret se chevauchent).

**À retenir pour les prochains scénarios** : un bump de dépendance dans `leopardo_core` doit être répercuté dans les apps qui déclarent la même dépendance. Comme `leopardo_core` est une dépendance `path`, un seul désaccord casse la résolution de **toutes** les apps, y compris celles qui n'utilisent pas la fonctionnalité — c'est pourquoi un job rouge ici invalide tous les scénarios mobiles.

## Note d'outillage 2026-11-12 — dépendance BLE repassée en 1.x, Flutter épinglé, baseline `analyze` (issue #9432)

Trois changements qui conditionnent **la validité de tout scénario mobile** :

1. **`flutter_blue_plus` repasse en `^1.36.8`** (dernière version BSD-3). La 2.0.0 a changé de **licence** (licence propriétaire FlutterBluePlus, licence commerciale payante pour toute organisation à but lucratif) et exige un argument `license:` sur chaque `connect()` — une **déclaration juridique**, pas un flag technique. Le code (`pos_ble_printer.dart:170`) était écrit contre l'API 1.x et ne compilait plus en 2.3.15. **Conséquence pour les tests** : l'appairage/impression POS est testé sur l'API 1.x ; repasser en 2.x est une décision propriétaire (licence) qui demandera de toute façon une migration de code.
2. **Flutter est épinglé à `3.50.0`** dans `.github/actions/setup-flutter-android` et `desktop-ci.yml` (plus de `flutter-version: any`). Une capture ou un comportement de widget ne peut donc plus changer sans qu'une PR de bump Flutter l'ait décidé : une PR qui échoue sans modification de code mobile est désormais un vrai signal.
3. **`flutter analyze --no-fatal-infos`** (baseline) : les `info` de dépréciation Flutter 3.50 (`package:flutter/material.dart`) ne sont plus bloquantes, mais les **erreurs et warnings** le restent. La migration `material_ui` est suivie par l'issue #9433.

**Pour un nouveau scénario mobile** : vérifier le rendu avec la version épinglée, et ne jamais conclure « c'est vert » sur la seule étape `analyze` — elle ne bloque plus sur les simples `info`.


## Note de scénario 2026-11-13 — responsive de `leopardo_accounting` (issue #9397)

Le lot comptable #9367-#9381 a introduit un **layout responsive** dans
`leopardo_accounting` : `lib/core/layout/responsive.dart` (points de rupture
compact / medium / expanded) consommé par `accounting_home_screen.dart` et
`documents_screen.dart`, avec `test/responsive_test.dart` comme filet.

**Scénarios à rejouer sur les trois largeurs** (téléphone 360 dp, tablette
768 dp, desktop 1280 dp) :

1. **Accueil comptable** — la grille de tuiles passe de 1 à 2 puis 3 colonnes
   sans débordement (`RenderFlex overflowed` interdit) et sans troncature de
   libellé en `ar` (RTL).
2. **Liste des documents** — le tableau bascule en cartes sous le point de
   rupture `medium` ; les colonnes numéro / date / tiers / total restent
   toutes visibles, aucune n'est masquée silencieusement.
3. **Aucune régression de navigation** — les onglets et le tiroir restent
   atteignables aux trois largeurs ; le retour arrière ne perd pas la
   sélection de période.

**Limite honnête** : `flutter test` n'est pas disponible dans l'environnement
de la PR ; `responsive_test.dart` est exécuté par `mobile-apps-ci.yml`, pas
localement. Un `analyze` vert ne prouve pas le rendu — seule la capture sur
la version Flutter épinglée (3.50.0) le fait.

## Note d'outillage 2026-11-14 — toolchain Android aligné sur Flutter 3.50 (issues #9465 puis #9471)

Flutter 3.50 (épinglé) exige **Gradle ≥ 9.3.1** et **AGP ≥ 9.1.1**. Les 11 apps sont désormais sur Gradle 9.3.1 / AGP 9.1.1 / Kotlin 2.4.0, et les 9 apps encore en Java 11 passent en Java 17 (la configuration que les apps POS utilisaient déjà).

**Conséquence pour les scénarios mobiles** : un build Android local exige désormais un JDK 17 et un Gradle 9.3.1 (le wrapper s'en charge). Toute régression de build doit être reproduite avec cette combinaison, pas avec l'ancienne — sinon on « corrige » un symptôme qui n'existe plus.

## Note de parité 2026-11-12 — sous-rôles manager : liste partagée et libellés l10n (issue #9334, PR #9428)

L'écran Équipe (`leopardo_core/lib/features/team/screens/team_screen.dart`) construisait son menu « type de manager » à partir de **4 valeurs et de libellés écrits en dur**, alors que le web en proposait 5 (avec `marketing`) et que l'API en acceptait 6 (`principal` inclus) : un manager ne pouvait pas attribuer `marketing` depuis le mobile.

Le menu est désormais construit depuis `kAssignableManagerRoles` (`lib/features/team/manager_roles.dart`) et les libellés passent par `context.l10n` (`teamRoleRh`, `teamRoleDept`, `teamRoleComptable`, `teamRoleSuperviseur`, `teamRoleMarketing`, ajoutées aux 4 locales).

**Conséquence pour les tests mobile** : toute capture ou test de widget qui vérifie les options de ce menu doit attendre 5 entrées, dans l'ordre `rh, dept, comptable, superviseur, marketing`, et des libellés dépendants de la locale. La parité des trois listes (PHP / TS / Dart) est verrouillée par `dev-hub/tools/check-team-role-parity.py`, exécutée dans le job `hygiene-guards`.

## Note d'outillage 2026-11-14 (suite) — compileSdk 37 et plateforme android-37.0 (issue #9465)

Une fois Gradle 9.3.1 / AGP 9.1.1 / Kotlin 2.4.0 en place, le build Android a réellement compilé (4 min) puis échoué sur `:app:checkDebugAarMetadata` : `flutter_local_notifications` 23 et `androidx.core` 1.19 déclarent **`minCompileSdk 37`**, alors que les apps compilaient en 36 (`flutter.compileSdkVersion`).

Les 11 apps passent donc à **`compileSdk = 37`**, et la CI installe **`platforms;android-37.0`** + `build-tools;37.0.0`.

**Piège vérifié sur `repository2-3.xml` (dépôt Android officiel)** : la plateforme API 37 n'y est publiée que sous des noms versionnés (`android-37.0`, `-37.1`, `-37.2`, toutes sur `channel-0` = stable). `compileSdk = 37` se résout en hash **`android-37.0`** : installer `android-37.1` à la place fait échouer Gradle sur `Failed to find target with hash string 'android-37.0'`. La garde `check-android-sdk-packages.sh` exige donc ce nom exact, et son auto-test couvre ce cas (mutation « mineure 37.1 »).

**Pour un build local** : JDK 17, Gradle 9.3.1 (wrapper), AGP 9.1.1, et `sdkmanager "platforms;android-37.0" "build-tools;37.0.0"`.

## Garde outillage 2026-11-14 — `compileSdk = 37` / `minSdk = 26` imposes (issue #9491)

Les deux pannes qui ont garde `Build Debug` rouge sont venues de valeurs **implicites** de Flutter, pas d'une erreur de code : `flutter.compileSdkVersion` (36) face aux AAR exigeant `minCompileSdk 37`, et `flutter.minSdkVersion` (24) face au `minSdk 26` de `sentry_flutter` (tire par `leopardo_core`). Une valeur implicite change a chaque montee de Flutter : le defaut reviendrait sans qu'aucune PR ne le demande.

`dev-hub/tools/check-mobile-android-sdk-versions.sh` echoue si une app de `front/mobile_apps` (hors `leopardo_core`, qui est un package) :

- n'a pas de projet Android (`android/app/build.gradle(.kts)`) ;
- declare `compileSdk` autre que **37**, ou `minSdk` autre que **26** ;
- utilise `flutter.compileSdkVersion` / `flutter.minSdkVersion`.

Pour monter de SDK : modifier `EXPECTED_COMPILE_SDK` / `EXPECTED_MIN_SDK` en tete du script **dans la meme PR** que les build.gradle, et mettre a jour `.github/actions/setup-flutter-android` (plateforme installee).

## POS Restaurant Tablette 2026-11-15 — Clôture de session et alignement des contrats d'API (#9508 / #9270)

L'application tablette `leopardo_pos_restaurant` intègre la clôture de session de caisse (Z de caisse) :
- `closeSession` avec comptage physique des espèces (`counted_cash_minor`) et motif d'écart (`variance_reason`).
- Alignement des routes API canoniques : `/restaurant/pos-sessions` et `/restaurant/orders/{order}/pay` (`provider_code`).
- Scénario de test : ouverture de caisse -> prise de commande -> encaissement multi-moyens -> clôture avec saisie du montant compté et vérification de la réinitialisation de l'état local.



## Marketing 2026-11-26 — route `/post/:id` et socle de tests (#9963)

L'application `leopardo_marketing` n'avait **aucun** dossier `test/`. C'était la seule des 12 apps mobiles dans ce cas : l'étape CI `Run app test suite` est écrite `if [ -d test ]; then flutter test; else echo "::warning::…"`, et un warning ne fait pas échouer le job — la suite de cette app était donc silencieusement sautée.

**Le défaut trouvé en écrivant les tests** : `social_posts_screen.dart` poussait `/post/${post.id}` depuis la carte de liste, alors qu'**aucune route `/post/:id` n'était enregistrée** dans le `GoRouter` de `main.dart`. C'est le défaut #3293 sous sa forme exacte : une cible de navigation déclarée dans l'UI mais absente du routeur → `GoException` au tap, écran figé. L'app compilait et s'analysait parfaitement.

**Livré** : `social_post_detail_screen.dart` (détail en lecture seule, `GET /social-posts/{id}`), la route `/post/:id` (repli sur la liste si l'id n'est pas numérique), et la correction de `SocialPost.fromJson` qui levait une `TypeError` dès que l'id arrivait en chaîne.

**Scénario à vérifier à la main** (en plus des 11 tests automatisés) :

1. se connecter, ouvrir `/posts` ;
2. taper une carte de publication → l'écran de détail s'ouvre avec le statut, les plateformes et le contenu (aucune `GoException`, aucun écran figé) ;
3. revenir (`back`) → on retrouve la liste à sa position ;
4. naviguer directement vers `/post/abc` → repli sur la liste, jamais un « Publication #null ».

**Invariant verrouillé** : `test/navigation/marketing_router_test.dart` vérifie que **toute** chaîne littérale passée à `context.push(...)` / `context.go(...)` correspond à une route déclarée, par analyse du source — il couvre donc aussi les écrans ajoutés plus tard, sans qu'il faille y penser.

## 2026-12-07 — `main` verte : correctifs de compilation et de formatage mobile (#10416)

Deux fichiers Flutter ont été touchés pour faire passer `Mobile Apps CI` au vert sur `main`. **Aucune surface fonctionnelle nouvelle** : ce sont des correctifs de compilation et de style, sans changement de comportement observable.

- `leopardo_core/lib/features/auth/providers/auth_provider.dart` — le timer de démarrage de `AuthNotifier` est annulé dans `dispose()` (correctif #10312, branche `fix/auth-notifier-timer`). Sans cela, un `AuthNotifier` détruit continuait d'émettre après la fin de vie de son écouteur : `setState() called after dispose()` en debug, et un timer orphelin en release.
- `leopardo_pos_retail/lib/features/pos/stock_only_home_screen.dart` — import inutilisé retiré (`dart analyze` le signalait comme erreur, pas comme warning : le job `Analyze` échouait).

**Scénarios à re-vérifier à la main** (aucun test automatisé ne couvre le cycle de vie du provider) :

1. se connecter sur `leopardo_employee`, puis se déconnecter immédiatement → aucune exception `setState() after dispose()` dans la console ;
2. laisser l'app sur l'écran de connexion plus longtemps que le délai de démarrage, puis naviguer → l'écran ne se fige pas et ne se rafraîchit pas tout seul ;
3. sur `leopardo_pos_retail`, ouvrir l'écran « stock seul » → il s'affiche normalement (l'import retiré n'était référencé nulle part).

**Vérifié** : `dart analyze` et `dart format --set-exit-if-changed` sur les deux paquets → verts. **Non vérifié ici** : le build APK complet (le sandbox n'a ni Flutter ni Android SDK) — la mesure est le job `Mobile Apps CI` de la PR.

## 2026-12-15 — Accès opérateur et passerelles Verinox (#10659)

Scénarios de parcours à exécuter sur les apps admin mobiles après configuration des fournisseurs et des secrets dans un environnement de test :

1. Sur `leopardo_platform_admin`, ouvrir **Connecteurs → Connexion des opérateurs** avec un compte disposant de `connectors.manage` : vérifier les champs Google web/Android/iOS et Microsoft (client, tenant et URI de redirection), enregistrer, quitter puis rouvrir l'écran. Les identifiants publics doivent être relus sans exposer de secret OAuth.
2. Avec un compte en lecture seule, ouvrir le même écran : les champs restent visibles, désactivés, et le message de permission explique que la configuration ne peut pas être modifiée.
3. Sur un build Android configuré, démarrer une connexion Google ou Microsoft : le fournisseur doit revenir vers l'app et le profil doit être chargé. Sur un build sans configuration, le parcours doit afficher l'erreur d'identité lisible au lieu d'une page vide ou d'une exception.
4. Dans **Réglages → Paiements**, configurer Stripe en mode test avec des identifiants de test, enregistrer, rouvrir : le mode et l'état sont conservés, les secrets restent masqués, et laisser un champ secret vide conserve la valeur enregistrée.
5. Tenter une sauvegarde sans permission `platform.billing.manage` : l'API doit refuser la mutation et l'app doit afficher une erreur, sans annoncer un succès ni journaliser la valeur du secret.

**Sécurité de test** : utiliser uniquement des identifiants de test dédiés. Ne pas mettre de secret dans une capture, un rapport, une issue ou un journal. Les URI de redirection doivent correspondre exactement à celles enregistrées chez le fournisseur.
