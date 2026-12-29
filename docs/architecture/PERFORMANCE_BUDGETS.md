# Budgets de performance et guards N+1

> **Issue :** [MAT-014 #5872](https://github.com/kitokoh/leopardo-hr/issues/5872)
> **Registre :** `dev-hub/tools/performance-budgets.json`
> **Garde CI :** `dev-hub/tools/check-performance-budgets.sh` (job Hygiene Guards)
> **Tests :** `dev-hub/tools/tests/check-performance-budgets.test.sh` (7 scénarios)

## Objectif

Définir des budgets p95/p99, des plafonds de requêtes, les index obligatoires,
la pagination et des contrôles N+1. Les **scans lents sont signalés** à chaque
PR (acceptance MAT-014) ; un registre incohérent bloque la CI.

## Règles transverses (`rules`)

| Règle | Valeur |
|---|---|
| Pagination | Tout endpoint de liste tenant pagine (`paginate`/`limit` explicite) |
| N+1 | Aucune requête Eloquent dans une boucle |
| p95 cible | ≤ 300 ms (endpoints critiques listés : 300–700 ms) |
| p99 cible | ≤ 800 ms |

## Ce que signale le garde (warning non bloquant)

1. `->get()` / `->all()` non paginé dans un contrôleur API ;
2. requête Eloquent dans une boucle (`foreach`/`while`) — pattern N+1 ;
3. index obligatoires du registre absents des migrations (création à prévoir).

Le triage se fait dans l'issue du contexte concerné ; un signal répété sur un
endpoint critique devient un budget bloquant une fois mesuré en CI (k6,
`k6-load-smoke.yml`).

## Exécution locale

```bash
bash dev-hub/tools/check-performance-budgets.sh api
bash dev-hub/tools/tests/check-performance-budgets.test.sh
```

## Triage de #10718 : reproduction et qualification initiale


Reproduction le 2026-12-24 sur main au SHA 06a35f6fdf23a45e254ad492f8eccea10982435b : **106 alertes de contrôleur** (106 fichiers) et 5 alertes N+1. Les 5 N+1 sont traitées séparément par #10729; sa CI est verte sur 0170ba063f59d4540972b935ef59eef0efaf291a.

Commande de reproduction : `bash dev-hub/tools/check-performance-budgets.sh api dev-hub/tools/performance-budgets.json`.

### Portée de la classification

La cartographie relève 159 occurrences get()/all() réparties sur les 106 fichiers. L’association d’un site à une méthode utilise la méthode nommée englobante la plus proche; c’est un repère de lecture, pas une preuve AST. Les catégories sont une première classification de source, pas une preuve de contrat HTTP. Les filtres company_id, parent ou temps ne plafonnent pas une cardinalité par eux-mêmes.

Le résultat historique de 106 fichiers correspond au garde de `main` à ce SHA : un seul paginate/limit n’importe où dans un contrôleur masquait ses autres méthodes, et les commentaires étaient scannés. La correction préparée dans #10731 retire commentaires et chaînes, puis évalue chaque appel lexical dans la méthode nommée la plus proche. Sept scénarios couvrent notamment la pagination mélangée, les commentaires et une fonction nommée imbriquée.

Rejoué sur le même arbre source, le garde renforcé produit 323 candidats lexicaux `->get()` / `::all()` et cinq signaux N+1 (328 avertissements au total). **323 ne signifie pas 323 requêtes Eloquent** : `->get()` couvre aussi des accesseurs de requête HTTP, de fichiers et d’autres objets. Le tableau de 159 sites ci-dessous reste la classification manuelle utile; l’écart de comptage impose de qualifier le type d’objet au site d’appel avant de changer un contrat HTTP. Le scanner n’est pas un analyseur PHP AST et n’autorise donc pas une pagination en lot sans vérification des routes, consommateurs web/mobile, de l’isolation société, de l’ordre stable, des métadonnées et de l’exhaustivité des exports. La tranche initiale #10731 ne modifiait pas les payloads; les corrections de contrat ci-dessous sont suivies par #10718.

### Répartition initiale par site détecté

La tranche #10718 sur TravelAgency remplace les lectures complètes de `GET /travel/corporate-accounts` et `GET /travel/corporate-quotes` par une pagination SQL (25 par défaut, 100 maximum), un tri stable et des métadonnées `current_page`, `last_page`, `per_page`, `total`. Le test parcourt 65 comptes et 65 devis sur toutes leurs pages et vérifie qu’une société étrangère ne s’affiche pas.

| Classe source candidate | Occurrences |
|---|---:|
| agrégat / série par dimension | 16 |
| collection métier potentiellement croissante | 116 |
| export complet / flux à vérifier | 9 |
| faux positif confirmé | 8 |
| référentiel/configuration, cardinalité à confirmer | 8 |
| traitement interne complet | 2 |

Les libellés « référentiel », « agrégat » et « export » sont des hypothèses à confirmer au niveau méthode. La classe collection métier croissante nécessite une décision de contrat et une preuve de volumétrie avant toute modification.

### Inventaire fichier, méthode et site détecté

| Fichier | Site(s) détecté(s) |
|---|---|
| [app/AI/Interfaces/Api/V1/Controllers/AIActionProposalController.php](../../api/app/AI/Interfaces/Api/V1/Controllers/AIActionProposalController.php) | propose L61 ::all() — faux positif confirmé |
| [app/Core/Auth/Interfaces/Api/V1/Controllers/RoleDefinitionController.php](../../api/app/Core/Auth/Interfaces/Api/V1/Controllers/RoleDefinitionController.php) | index L67 ->get() — collection métier potentiellement croissante |
| [app/Http/Controllers/Web/MyDashboardController.php](../../api/app/Http/Controllers/Web/MyDashboardController.php) | index L43 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingJournalController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingJournalController.php) | postDocument L115 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingJournalSettingsController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingJournalSettingsController.php) | index L45 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingTaxRateController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/AccountingTaxRateController.php) | index L35 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/BankStatementController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/BankStatementController.php) | import L47 ->get() — faux positif confirmé; index L74 ->get() — collection métier potentiellement croissante; export L156 ->get() — export complet / flux à vérifier; serializeStatement L218 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/ManualJournalEntryController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/ManualJournalEntryController.php) | show L129 ->get() — collection métier potentiellement croissante |
| [app/Modules/Accounting/Interfaces/Api/V1/Controllers/PublicDocumentShareController.php](../../api/app/Modules/Accounting/Interfaces/Api/V1/Controllers/PublicDocumentShareController.php) | resolveShare L171 ->get() — collection métier potentiellement croissante |
| [app/Modules/Attendance/Interfaces/Api/V1/Controllers/CalendarSyncController.php](../../api/app/Modules/Attendance/Interfaces/Api/V1/Controllers/CalendarSyncController.php) | connections L29 ->get() — collection métier potentiellement croissante |
| [app/Modules/Attendance/Interfaces/Api/V1/Controllers/ZktecoController.php](../../api/app/Modules/Attendance/Interfaces/Api/V1/Controllers/ZktecoController.php) | index L39 ->get() — collection métier potentiellement croissante |
| [app/Modules/Billing/Interfaces/Api/V1/Controllers/CompanyRequestController.php](../../api/app/Modules/Billing/Interfaces/Api/V1/Controllers/CompanyRequestController.php) | index L27 ->get() — collection métier potentiellement croissante |
| [app/Modules/Billing/Interfaces/Api/V1/Controllers/FeatureFlagController.php](../../api/app/Modules/Billing/Interfaces/Api/V1/Controllers/FeatureFlagController.php) | matrix L22 ->get() — agrégat / série par dimension |
| [app/Modules/Billing/Interfaces/Api/V1/Controllers/PlatformPlanController.php](../../api/app/Modules/Billing/Interfaces/Api/V1/Controllers/PlatformPlanController.php) | __invoke L18 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/Billing/Interfaces/Api/V1/Controllers/TenantPaymentProfileController.php](../../api/app/Modules/Billing/Interfaces/Api/V1/Controllers/TenantPaymentProfileController.php) | index L37 ->get() — collection métier potentiellement croissante |
| [app/Modules/Branding/Interfaces/Api/V1/Controllers/BrandController.php](../../api/app/Modules/Branding/Interfaces/Api/V1/Controllers/BrandController.php) | index L58 ->get() — collection métier potentiellement croissante |
| [app/Modules/Cabinet/Interfaces/Api/V1/Controllers/CabinetFolderController.php](../../api/app/Modules/Cabinet/Interfaces/Api/V1/Controllers/CabinetFolderController.php) | index L35 ->get() — collection métier potentiellement croissante |
| [app/Modules/Cameras/Interfaces/Api/V1/Controllers/CameraAccessTokenController.php](../../api/app/Modules/Cameras/Interfaces/Api/V1/Controllers/CameraAccessTokenController.php) | index L31 ->get() — collection métier potentiellement croissante |
| [app/Modules/Cameras/Interfaces/Api/V1/Controllers/CameraPermissionController.php](../../api/app/Modules/Cameras/Interfaces/Api/V1/Controllers/CameraPermissionController.php) | index L30 ->get() — collection métier potentiellement croissante |
| [app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationFollowUpOptOutController.php](../../api/app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationFollowUpOptOutController.php) | index L33 ->get() — collection métier potentiellement croissante |
| [app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationFollowUpRuleController.php](../../api/app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationFollowUpRuleController.php) | index L46 ->get() — collection métier potentiellement croissante |
| [app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationIntegrationController.php](../../api/app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationIntegrationController.php) | index L63 ->get() — collection métier potentiellement croissante |
| [app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationReplyPolicyController.php](../../api/app/Modules/Communication/Interfaces/Api/V1/Controllers/CommunicationReplyPolicyController.php) | index L42 ->get() — collection métier potentiellement croissante |
| [app/Modules/Connectors/Interfaces/Api/V1/Controllers/PlatformConnectorController.php](../../api/app/Modules/Connectors/Interfaces/Api/V1/Controllers/PlatformConnectorController.php) | index L75 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/Connectors/Interfaces/Api/V1/Controllers/TenantConnectorController.php](../../api/app/Modules/Connectors/Interfaces/Api/V1/Controllers/TenantConnectorController.php) | index L74 ->get() — collection métier potentiellement croissante |
| [app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryEventController.php](../../api/app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryEventController.php) | timeline L91 ->get() — collection métier potentiellement croissante |
| [app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryReportController.php](../../api/app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryReportController.php) | export L47 ->get() — export complet / flux à vérifier |
| [app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryRiderController.php](../../api/app/Modules/Delivery/Interfaces/Api/V1/Controllers/DeliveryRiderController.php) | today L56 ->get() — collection métier potentiellement croissante |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduAttendanceController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduAttendanceController.php) | index L47 ->get() — collection métier potentiellement croissante |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduCourseSlotController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduCourseSlotController.php) | index L49 ->get() — collection métier potentiellement croissante |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduDashboardController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduDashboardController.php) | index L62 ->get() — faux positif confirmé |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduFeeTypeController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduFeeTypeController.php) | index L43 ->get() — collection métier potentiellement croissante |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduTeacherInterfaceController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduTeacherInterfaceController.php) | classes L56 ->get() — collection métier potentiellement croissante; students L106 ->get() — collection métier potentiellement croissante; assessments L135 ->get() — collection métier potentiellement croissante |
| [app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduTeacherWorkspaceController.php](../../api/app/Modules/EduManager/Interfaces/Api/V1/Controllers/EduTeacherWorkspaceController.php) | index L48 ->get() — collection métier potentiellement croissante |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventBudgetController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventBudgetController.php) | index L37 ->get() — collection métier potentiellement croissante |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventGuestController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventGuestController.php) | index L54 ->get() — collection métier potentiellement croissante; summary L158 ->get() — agrégat / série par dimension |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventPublicController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventPublicController.php) | show L87 ->get() — collection métier potentiellement croissante |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventTaskController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventTaskController.php) | index L52 ->get() — collection métier potentiellement croissante |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventTicketTypeController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventTicketTypeController.php) | index L31 ->get() — collection métier potentiellement croissante |
| [app/Modules/Events/Interfaces/Api/V1/Controllers/EventVendorController.php](../../api/app/Modules/Events/Interfaces/Api/V1/Controllers/EventVendorController.php) | index L37 ->get() — collection métier potentiellement croissante |
| [app/Modules/FarmOs/Interfaces/Api/V1/Controllers/FarmSettingsController.php](../../api/app/Modules/FarmOs/Interfaces/Api/V1/Controllers/FarmSettingsController.php) | activityPayload L173 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/FuelStation/Interfaces/Api/V1/Controllers/FuelShiftController.php](../../api/app/Modules/FuelStation/Interfaces/Api/V1/Controllers/FuelShiftController.php) | index L53 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/AdvancedReportController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/AdvancedReportController.php) | loanSummary L71 ->get() — agrégat / série par dimension; demographicBreakdown L90 ->get() — agrégat / série par dimension; demographicBreakdown L96 ->get() — agrégat / série par dimension |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/ApiTokenController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/ApiTokenController.php) | index L23 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/CompanyIntegrationRequestController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/CompanyIntegrationRequestController.php) | index L134 ->get() — collection métier potentiellement croissante; managerIndex L171 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/EmployeeResourceAssignmentController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/EmployeeResourceAssignmentController.php) | update L82 ->get() — traitement interne complet; present L131 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/HrReportController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/HrReportController.php) | computeHeadcountPayload L61 ->get() — agrégat / série par dimension; computeHeadcountPayload L66 ->get() — agrégat / série par dimension; computeHeadcountPayload L71 ->get() — agrégat / série par dimension; turnover L92 ->get() — agrégat / série par dimension; turnover L99 ->get() — agrégat / série par dimension; absenteeism L123 ->get() — agrégat / série par dimension; payrollSummary L149 ->get() — agrégat / série par dimension |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/OrgChartController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/OrgChartController.php) | index L26 ->get() — collection métier potentiellement croissante; subordinates L45 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/PositionController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/PositionController.php) | index L35 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/SiteController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/SiteController.php) | index L44 ->get() — collection métier potentiellement croissante |
| [app/Modules/HR/Interfaces/Api/V1/Controllers/UserEmployeeLinkController.php](../../api/app/Modules/HR/Interfaces/Api/V1/Controllers/UserEmployeeLinkController.php) | myLinks L96 ->get() — collection métier potentiellement croissante |
| [app/Modules/Library/Interfaces/Api/V1/Controllers/LibraryPublicController.php](../../api/app/Modules/Library/Interfaces/Api/V1/Controllers/LibraryPublicController.php) | buildSnapshot L281 ->get() — collection métier potentiellement croissante; buildSnapshot L287 ->get() — collection métier potentiellement croissante |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/IslamicCalendarController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/IslamicCalendarController.php) | index L42 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/PublicHolidayController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/PublicHolidayController.php) | index L57 ->get() — collection métier potentiellement croissante; validatePayload L190 ::all() — faux positif confirmé |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/SalaryComponentController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/SalaryComponentController.php) | index L38 ->get() — collection métier potentiellement croissante |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/SalaryStructureController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/SalaryStructureController.php) | index L37 ->get() — collection métier potentiellement croissante |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/SocialContributionAdminController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/SocialContributionAdminController.php) | index L62 ->get() — collection métier potentiellement croissante |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/SocialContributionController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/SocialContributionController.php) | index L41 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/TaxSlabAdminController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/TaxSlabAdminController.php) | index L56 ->get() — collection métier potentiellement croissante; resetDefaults L193 ->get() — collection métier potentiellement croissante |
| [app/Modules/Payroll/Interfaces/Api/V1/Controllers/TaxSlabController.php](../../api/app/Modules/Payroll/Interfaces/Api/V1/Controllers/TaxSlabController.php) | index L39 ->get() — collection métier potentiellement croissante |
| [app/Modules/Pharmacy/Interfaces/Api/V1/Controllers/PharmacyAlertController.php](../../api/app/Modules/Pharmacy/Interfaces/Api/V1/Controllers/PharmacyAlertController.php) | index L55 ->get() — collection métier potentiellement croissante; index L64 ->get() — collection métier potentiellement croissante; index L72 ->get() — collection métier potentiellement croissante |
| [app/Modules/Planning/Interfaces/Api/V1/Controllers/ScheduleController.php](../../api/app/Modules/Planning/Interfaces/Api/V1/Controllers/ScheduleController.php) | index L71 ->get() — collection métier potentiellement croissante |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformAcquisitionFunnelController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformAcquisitionFunnelController.php) | index L87 ->get() — agrégat / série par dimension; index L122 ->get() — agrégat / série par dimension; index L147 ->get() — agrégat / série par dimension |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformAiSettingsController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformAiSettingsController.php) | index L41 ::all() — faux positif confirmé |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformCountryDefaultsController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformCountryDefaultsController.php) | __invoke L16 ::all() — faux positif confirmé |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformCrmPipelineController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformCrmPipelineController.php) | __invoke L18 ->get() — collection métier potentiellement croissante |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformEmailTemplateController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformEmailTemplateController.php) | index L43 ::all() — faux positif confirmé |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformTeamController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PlatformTeamController.php) | index L43 ->get() — collection métier potentiellement croissante |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/PublicDataExportController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/PublicDataExportController.php) | favorites L141 ->get() — export complet / flux à vérifier; searchHistory L158 ->get() — export complet / flux à vérifier; activityReferences L181 ->get() — export complet / flux à vérifier; deviceTokens L207 ->get() — export complet / flux à vérifier |
| [app/Modules/Platform/Interfaces/Api/V1/Controllers/SupportedCountryController.php](../../api/app/Modules/Platform/Interfaces/Api/V1/Controllers/SupportedCountryController.php) | index L32 ::all() — faux positif confirmé |
| [app/Modules/Recruitment/Interfaces/Api/V1/Controllers/PlatformJobSourceController.php](../../api/app/Modules/Recruitment/Interfaces/Api/V1/Controllers/PlatformJobSourceController.php) | index L42 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantKitchenController.php](../../api/app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantKitchenController.php) | index L68 ->get() — collection métier potentiellement croissante |
| [app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantProductAllergenController.php](../../api/app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantProductAllergenController.php) | update L67 ->get() — collection métier potentiellement croissante |
| [app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantReservationAvailabilityController.php](../../api/app/Modules/RestaurantManager/Interfaces/Api/V1/Controllers/RestaurantReservationAvailabilityController.php) | __invoke L65 ->get() — collection métier potentiellement croissante |
| [app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketFavoriteController.php](../../api/app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketFavoriteController.php) | index L47 ->get() — collection métier potentiellement croissante; categoriesById L188 ->get() — collection métier potentiellement croissante |
| [app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketOrderPublicController.php](../../api/app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketOrderPublicController.php) | track L188 ->get() — collection métier potentiellement croissante |
| [app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketPublicController.php](../../api/app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailMarketPublicController.php) | seller L227 ->get() — collection métier potentiellement croissante; categoriesById L278 ->get() — collection métier potentiellement croissante |
| [app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailUnitController.php](../../api/app/Modules/Retail/Interfaces/Api/V1/Controllers/RetailUnitController.php) | index L34 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonClientController.php](../../api/app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonClientController.php) | salons L58 ->get() — collection métier potentiellement croissante; salons L65 ->get() — collection métier potentiellement croissante; appointments L141 ->get() — collection métier potentiellement croissante |
| [app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonPublicController.php](../../api/app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonPublicController.php) | show L53 ->get() — collection métier potentiellement croissante; show L59 ->get() — collection métier potentiellement croissante; show L64 ->get() — collection métier potentiellement croissante; availability L147 ->get() — collection métier potentiellement croissante |
| [app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonSettingsController.php](../../api/app/Modules/Salon/Interfaces/Api/V1/Controllers/SalonSettingsController.php) | services L50 ->get() — collection métier potentiellement croissante; staff L116 ->get() — collection métier potentiellement croissante; invites L183 ->get() — collection métier potentiellement croissante; hours L249 ->get() — collection métier potentiellement croissante; timeOff L308 ->get() — collection métier potentiellement croissante |
| [app/Modules/SearchIntelligence/Interfaces/Api/V1/Controllers/SearchIntelIntegrationController.php](../../api/app/Modules/SearchIntelligence/Interfaces/Api/V1/Controllers/SearchIntelIntegrationController.php) | index L40 ->get() — référentiel/configuration, cardinalité à confirmer |
| [app/Modules/SearchIntelligence/Interfaces/Api/V1/Controllers/SearchIntelSeaController.php](../../api/app/Modules/SearchIntelligence/Interfaces/Api/V1/Controllers/SearchIntelSeaController.php) | index L50 ->get() — collection métier potentiellement croissante; show L101 ->get() — collection métier potentiellement croissante; compare L318 ->get() — collection métier potentiellement croissante; totals L358 ->get() — agrégat / série par dimension |
| [app/Modules/Trade/Interfaces/Api/V1/Controllers/TradePublicProfileController.php](../../api/app/Modules/Trade/Interfaces/Api/V1/Controllers/TradePublicProfileController.php) | readActiveProducts L207 ->get() — collection métier potentiellement croissante |
| [app/Modules/Trade/Interfaces/Api/V1/Controllers/TradeShipmentController.php](../../api/app/Modules/Trade/Interfaces/Api/V1/Controllers/TradeShipmentController.php) | index L48 ->get() — collection métier potentiellement croissante |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertController.php) | index et manageIndex — pagination SQL (50 par défaut, 100 maximum), tri stable par ID décroissant; test de parcours complet de 65 lignes (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertPositionController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertPositionController.php) | index — pagination curseur de 50, tri stable `code, id`; dashboard consommateur exhaustif (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertPriceController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertPriceController.php) | index — pagination curseur de 50, tri stable par ID; dashboard consommateur exhaustif (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertTypeController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelAdvertTypeController.php) | index — pagination curseur de 50, tri stable `code, id`; dashboard consommateur exhaustif (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelCorporateController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelCorporateController.php) | indexAccounts L35 ->get() et indexQuotes L97 ->get() — collections potentiellement croissantes; corrigé par la tranche de pagination #10718 documentée ci-dessus |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelCustomerAccountController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelCustomerAccountController.php) | bookings L180 ->get() — faux positif documenté : agences uniques de la page de réservations (20 par défaut, 50 maximum) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelDistributorKeyController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelDistributorKeyController.php) | index paginé 50/100, ordre `id` décroissant; la resource ne renvoie ni token brut ni hash (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelLoyaltyController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelLoyaltyController.php) | rewards L225 ->get() — collection métier potentiellement croissante |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelQuizController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelQuizController.php) | index, results et participations sont paginés en SQL et scoppés à la société (#10718); show et questionsIndex gardent la liste complète, maintenant bornée à 50 questions pour préserver la soumission intégrale des réponses |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelRouteStopController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelRouteStopController.php) | index paginé 50/100, tri `rank,id` (corrigé par #10718); `renumberRanks` lit les IDs complets, car une séquence de rangs ne peut être réparée page par page |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTicketController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTicketController.php) | printHistory — déjà paginé (25 par défaut, 100 maximum), trié par ID décroissant et scoppé à la société; le compteur de réimpressions reste global (#10718, #10807) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTouristSiteController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTouristSiteController.php) | index et search — pagination SQL (50 par défaut, 100 maximum), tri stable `name, id`; dashboard consommateur exhaustif (#10810) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTripPriceController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelTripPriceController.php) | index — pagination SQL (50 par défaut, 100 maximum), tri stable `class_id, id`; le dashboard charge toutes les pages (#10718) |
| [app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelWebhookSubscriptionController.php](../../api/app/Modules/TravelAgency/Interfaces/Api/V1/Controllers/TravelWebhookSubscriptionController.php) | index L40 ->get() — collection métier potentiellement croissante |
| [app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxAccountInvitationController.php](../../api/app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxAccountInvitationController.php) | index L45 ->get() — collection métier potentiellement croissante; outgoing L59 ->get() — collection métier potentiellement croissante; outgoing L60 ->get() — collection métier potentiellement croissante |
| [app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxCustomerAccountController.php](../../api/app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxCustomerAccountController.php) | index L114 ->get() — collection métier potentiellement croissante |
| [app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxCustomerDataExportController.php](../../api/app/Modules/VerinoxCommerce/Interfaces/Api/V1/Controllers/VerinoxCustomerDataExportController.php) | show L36 ->get() — export complet / flux à vérifier; show L41 ->get() — export complet / flux à vérifier; show L44 ->get() — export complet / flux à vérifier |
| [app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcDriverAdminController.php](../../api/app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcDriverAdminController.php) | index L32 ->get() — collection métier potentiellement croissante |
| [app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcDriverOfferController.php](../../api/app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcDriverOfferController.php) | index L35 ->get() — collection métier potentiellement croissante |
| [app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcFareProfileAdminController.php](../../api/app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcFareProfileAdminController.php) | index L28 ->get() — collection métier potentiellement croissante |
| [app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcVehicleAdminController.php](../../api/app/Modules/Vtc/Interfaces/Api/V1/Controllers/VtcVehicleAdminController.php) | index L31 ->get() — collection métier potentiellement croissante |

### Faux positifs confirmés dans le code

- AIActionProposalController::propose : AIToolDefinitionRegistry::all() est un registre en mémoire.
- BankStatementController::import : $file->get() lit le contenu CSV téléversé, pas une collection Eloquent. Les méthodes index, export et serializeStatement du même contrôleur restent classées séparément.
- EduDashboardController::index : le signal est un ->get() dans un commentaire //; l’agrégat de frais est exécuté en SQL.
- PlatformAiSettingsController::index : PlatformAiSettingsCatalog::all() est en mémoire. La source repository->all() doit garder son propre contrat.
- PlatformCountryDefaultsController::__invoke, SupportedCountryController::index et PublicHolidayController::validatePayload lisent CountryDefaults::all(), un catalogue de référence.
- PlatformEmailTemplateController::index transforme EmailTemplateRegistry::all(), registre statique de modèles.
- TravelCustomerAccountController::bookings : le `Company::get()` ne charge que les agences uniques des réservations déjà paginées (20 par défaut, 50 maximum); sa cardinalité est bornée par la page, pas par l’historique complet.
- TravelMarketplaceController::search : le `Company::get()` ne charge que les agences distinctes des trajets déjà paginés (20 par défaut, 50 maximum); la requête porte aussi une limite égale à la taille de la page. Les ex aequo sont départagés par société puis ID, car les IDs de trajet ne sont uniques qu’au sein d’un tenant. Le test vérifie l’ordre de page stable et retrouve le nom public de l’agence sans exposer son identifiant.
- TravelMarketplaceController::show : le plan expose l’inventaire persistant complet d’un trajet déjà résolu; les créations, modifications et synchronisations de trajets valident une capacité maximale de 200 sièges. Ajouter une limite de résultat risquerait de masquer des lignes historiques au lieu de les signaler.
- TravelMarketplaceController::initiatePayment : le `get()` ne peut renvoyer que zéro, un ou deux paiements, car `limit(2)` distingue une référence absente ou ambiguë d’une référence unique; le scanner ne reconnaît pas encore cette chaîne dans son expression conditionnelle.
- TravelHotelController::inventoryGrid : les lectures GET et PUT sont bornées à 90 jours inclus; la grille doit rendre chaque date de la fenêtre pour rester continue, donc une limite SQL couperait des dates et violerait le contrat. Le test accepte exactement 90 jours et refuse une fenêtre plus longue ou inversée.

### Tranche TravelAgency (#10718)

- `GET /travel/tourist-sites` et `/search` renvoient des pages SQL de 50 lignes par défaut, au plus 100, avec le même tri `name, id`; le dashboard suit les pages et le test API traverse 65 résultats sans perte.
- `GET /travel/adverts` et `/travel/adverts/manage` renvoient des pages SQL (50 par défaut, 100 maximum), ordonnées par ID décroissant; les tests parcourent 65 annonces dans les deux modes et vérifient la conservation de toutes les lignes.
- `GET /travel/advert-positions` renvoie des pages curseur de 50, triées par code puis ID; le dashboard suit chaque curseur pour conserver toute la liste. Le test ajouté couvre 64 positions, l’ordre, la non-perte et l’isolation société.
- `GET /travel/advert-types` et `/travel/advert-prices` renvoient aussi des pages curseur de 50; le catalogue d’administration suit chaque curseur. Les tests parcourent 64 lignes et vérifient l’ordre, l’absence de doublon et l’isolation société.
- `GET /travel/quizzes/{quiz}/results` et `/participations` renvoient 25 lignes par défaut, au plus 100, triées par score puis ID décroissants et scoppées à la société. Les deux formes de réponse ont des métadonnées de page; le test traverse 65 lignes sans perte ni doublon.
- `GET /travel/quizzes/{quiz}` renvoie les questions ordonnées sans `correct_option_index`; `GET /travel/quizzes/{quiz}/questions` renvoie les mêmes questions avec la bonne réponse et exige le rôle de gestion. La participation envoie l'ensemble des réponses en une mutation, plafonné à 50. L'ajout d'une question verrouille le quiz et refuse la 51e entrée; les deux lectures gardent donc un contrat complet et borné, sans pagination ni troncature. Le test vérifie les deux vues à 50, puis le refus de l'ajout suivant.
- `GET /public/travel/marketplace/account/bookings` renvoie 20 réservations par défaut, au plus 50, triées par date puis ID. Le compte client expose les pages suivantes; le test couvre 21 réservations cross-agences sur deux pages, un ordre stable et l’absence de doublon ou perte.
- `GET /travel/tourist-sites` et `/travel/tourist-sites/search` renvoient 50 lignes par défaut, au plus 100, triées par nom puis ID et filtrées dans le tenant courant. La vue d’administration suit les pages pour conserver la recherche locale et le tri existants; le test parcourt 65 sites sur trois pages pour les deux contrats.
- `GET /travel/tickets/{ticket}/print-events` renvoie 25 événements par défaut, au plus 100, triés par ID décroissant et scoppés à la société. `reprints_count` reste le total global, indépendant de la page; le test parcourt 65 événements sur trois pages, vérifie l’ordre, la non-perte et le plafonnement.
- `GET /travel/hotels/{hotel}/rooms` renvoie 50 chambres par défaut, au plus 100, triées par numéro puis ID dans le seul hôtel du tenant courant. Le catalogue suit les pages; le test traverse 65 chambres sur trois pages sans doublon ni perte.
- `GET /travel/trips/{trip}/prices` renvoie 50 tarifs par défaut, au plus 100, triés par classe puis ID. Le dashboard suit toutes les pages; le test traverse 65 classes sur quatre pages et vérifie l’ordre et le total.
- `GET /travel/articles/{id}/engagement` conserve le filtre société/article et calcule le nombre et la somme des notes en SQL; il ne matérialise plus l’historique complet des notes dans PHP. Le test couvre 65 notes et une ligne de société étrangère.

### Suites restantes

- Vérifier route, middleware, autorisations et consommateurs des collections/configurations chargées depuis la base avant de choisir pagination, limite bornée ou export en flux.
- `TravelLoyaltyController::rewards` et `TravelWebhookSubscriptionController::index` restent des listes complètes sans borne. Aucun consommateur de ces routes n’a été trouvé dans le monorepo; cela ne prouve pas qu’aucun client externe ne dépend du tableau `data` actuel.
  Ne pas plafonner silencieusement ces réponses publiques v1 : il faut d’abord établir la compatibilité des consommateurs, puis choisir une pagination additive ou une évolution versionnée et tester l’ordre, l’isolation par société et la conservation intégrale.
- Ajouter par module des tests de volumétrie, ordre stable et conservation intégrale des exports; ne jamais ajouter de troncature silencieuse.
- Garder l’issue ouverte jusqu’à validation des contrats et des suites concernées. Cette note documente la reproduction et les faux positifs confirmés; elle ne certifie pas encore l’absence de régression de pagination.

## Rollback

- Revert du commit ; registre + script autonomes sans état.

### EduManager — historique de présences (#10718)

`EduAttendanceController::index` filtrait par classe et tenant, mais chargeait toutes les dates historiques en mémoire. Le volume croît avec les années scolaires. La route renvoie maintenant des pages ordonnées par date puis identifiant, avec 50 lignes par défaut et un maximum de 100. Les deux vues qui déduisent leur roster de cet historique lisent toutes les pages; aucune page n’est traitée comme un roster complet. Le test API PostgreSQL couvre 65 lignes sur quatre pages, l’ordre des égalités de date et le refus de la classe d’un autre tenant.
