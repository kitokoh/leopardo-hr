<?php

declare(strict_types=1);

/**
 * Routes du module Farm OS (verticale agricole, BC-37 AGRICULTURE — spec
 * docs/specifications/SOLUTION_FARM_OS.md §7).
 *
 * Chargé depuis routes/api.php à l'intérieur du groupe /v1 (jamais de
 * re-préfixe `v1`).
 *
 * Pile de middlewares (#10329) : `ModuleRoutes::tenantModuleWith()` — la pile
 * tenant commune (`throttle:api`, `auth:sanctum`, `token.refresh`, `tenant`,
 * `throttle:api-plan`) PLUS le gate `module.farm_os`. Avant ce correctif le
 * groupe ne portait QUE le gate : `TenantMiddleware` n'était jamais exécuté,
 * `current_company` restait absent et `EnsureFarmOsModuleMiddleware` répondait
 * `403 COMPANY_NOT_FOUND` sur les 83 routes — module inutilisable, et surface
 * non authentifiée dès qu'un contexte tenant aurait été posé en amont.
 *
 * Gate `module.farm_os` : feature flag companies.features.farm_os posé par
 * `SolutionActivator` à l'activation de la solution (fail-closed — tenant sans
 * le flag ⇒ 403). Les capacités (13 outils activables) sont contrôlées PLUS FIN
 * dans les contrôleurs, via `FarmCapabilityGate` : un outil non activé n'est
 * jamais accessible, même par appel direct de l'API.
 *
 * Middleware du groupe (convention modules, cf. `ModuleRoutes::tenantModule`) :
 *   - throttle:api     → limite globale de l'API
 *   - auth:sanctum     → authentification (Sanctum)
 *   - token.refresh    → auto-refresh du token
 *   - tenant           → résolution de la company + garde-fous statut/archive
 *   - throttle:api-plan→ limite selon le plan tarifaire
 *   - module.farm_os   → feature flag companies.features.farm_os
 *
 * RÉGRESSION CORRIGÉE (audit API 2026-12-06, issue #10329) : le fichier ne
 * portait QUE `module.farm_os`. Sans `auth:sanctum` la surface n'avait aucune
 * authentification ; sans `tenant` le conteneur ne liait jamais
 * `current_company`, donc `EnsureFarmOsModuleMiddleware` répondait 403
 * COMPANY_NOT_FOUND sur les 83 routes — module entièrement inutilisable.
 * `ModuleRoutes::tenantModuleWith()` garantit désormais que la pile commune
 * (auth + tenant + throttles) ne peut plus être omise, et le test
 * `FarmOsRouteMiddlewareTest` verrouille le contrat.
 */

use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\CropCycleController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmAppsController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmDashboardController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmEquipmentController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmFinanceController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmHarvestController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmInputStockController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmLivestockController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmOperationController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmSettingsController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\FarmSiteController;
use App\Modules\FarmOs\Interfaces\Api\V1\Controllers\ParcelController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

ModuleRoutes::tenantModuleWith('farm', ['module.farm_os'], function (): void {
        // ── Réglages : activités déclarées, outils activés, référentiels ──
        // RBAC (issue #10329) : la configuration de l'exploitation et de ses
        // outils est réservée au principal (ou à un collaborateur porteur d'un
        // grant explicite du module) — un employé simple ne doit pas pouvoir
        // activer/désactiver les outils ni re-provisionner l'espace.
        Route::get('/settings', [FarmSettingsController::class, 'show']);
        Route::get('/capabilities/available', [FarmSettingsController::class, 'availableCapabilities']);

        Route::middleware('api.manager:principal,module:farm_os')->group(function (): void {
            Route::put('/activities', [FarmSettingsController::class, 'updateActivities']);
            Route::put('/capabilities', [FarmSettingsController::class, 'updateCapabilities']);
            // Étape 4 — provisioning idempotent de l'espace d'exploitation
            // (réutilise SolutionActivator, cf. ProvisionFarmOsAction).
            Route::post('/provision', [FarmSettingsController::class, 'provision']);
        });

    // ── Tableau de bord de l'exploitation ──
    Route::get('/dashboard', [FarmDashboardController::class, 'index']);

        // ── Exploitations / sites ──
        Route::get('/sites', [FarmSiteController::class, 'index']);
        Route::post('/sites', [FarmSiteController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/sites/{site}', [FarmSiteController::class, 'show']);

        // ── Parcelles ──
        Route::get('/parcels', [ParcelController::class, 'index']);
        Route::post('/sites/{site}/parcels', [ParcelController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/parcels/{parcel}', [ParcelController::class, 'show']);
        Route::get('/parcels/{parcel}/history', [ParcelController::class, 'history']);

        // ── Cycles culturaux ──
        Route::get('/crop-cycles', [CropCycleController::class, 'index']);
        Route::post('/parcels/{parcel}/crop-cycles', [CropCycleController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/crop-cycles/{cycle}/close', [CropCycleController::class, 'close'])->middleware('api.manager:principal,rh,module:farm_os');

        // ── Opérations agricoles (interventions) ──
        Route::get('/operations', [FarmOperationController::class, 'index']);
        Route::get('/operations/today', [FarmOperationController::class, 'today']);
        Route::get('/operations/late', [FarmOperationController::class, 'late']);
        Route::post('/sites/{site}/operations', [FarmOperationController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/operations/{operation}', [FarmOperationController::class, 'show']);
        Route::post('/operations/{operation}/start', [FarmOperationController::class, 'start'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/complete', [FarmOperationController::class, 'complete'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/skip', [FarmOperationController::class, 'skip'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/cancel', [FarmOperationController::class, 'cancel'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/assign', [FarmOperationController::class, 'assign'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/progress', [FarmOperationController::class, 'progress'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/operations/{operation}/report-problem', [FarmOperationController::class, 'reportProblem'])->middleware('api.manager:principal,rh,module:farm_os');

        // ── T2.1 Intrants et stocks agricoles ──
        // Le journal des mouvements est en LECTURE SEULE : on n'y écrit que par
        // les actions de stock (receive / issue / adjust), jamais par un PUT.
        Route::get('/inputs', [FarmInputStockController::class, 'index']);
        Route::post('/inputs', [FarmInputStockController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/inputs/alerts', [FarmInputStockController::class, 'alerts']);
        Route::get('/inputs/{input}', [FarmInputStockController::class, 'show']);
        Route::get('/inputs/{input}/movements', [FarmInputStockController::class, 'movements']);
        Route::post('/inputs/{input}/receive', [FarmInputStockController::class, 'receive'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/inputs/{input}/issue', [FarmInputStockController::class, 'issue'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/inputs/{input}/adjust', [FarmInputStockController::class, 'adjust'])->middleware('api.manager:principal,rh,module:farm_os');

        // ── T2.2 Materiel agricole ──
        // Les releves de compteur et l'historique de maintenance sont en LECTURE
        // SEULE : on n'y ecrit que par les actions dediees (usage / maintenance /
        // breakdown), jamais par un PUT. Aucune telemetrie : `meter_source` ne
        // peut valoir que `manual` ou `imported`.
        Route::get('/equipment', [FarmEquipmentController::class, 'index']);
        Route::post('/equipment', [FarmEquipmentController::class, 'store'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/equipment/maintenance-due', [FarmEquipmentController::class, 'maintenanceDue']);
        Route::get('/equipment/{equipment}', [FarmEquipmentController::class, 'show']);
        Route::post('/equipment/{equipment}/usage', [FarmEquipmentController::class, 'recordUsage'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/{equipment}/meter-reset', [FarmEquipmentController::class, 'resetMeter'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/{equipment}/maintenances', [FarmEquipmentController::class, 'storeMaintenance'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/{equipment}/breakdowns', [FarmEquipmentController::class, 'storeBreakdown'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/{equipment}/documents', [FarmEquipmentController::class, 'storeDocument'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/maintenances/{maintenance}/complete', [FarmEquipmentController::class, 'completeMaintenance'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/equipment/breakdowns/{breakdown}/resolve', [FarmEquipmentController::class, 'resolveBreakdown'])->middleware('api.manager:principal,rh,module:farm_os');

        // ── T3.1 Elevage ──
        // L'effectif present n'est JAMAIS modifie directement : il decoule du
        // journal d'evenements (POST /livestock/batches/{batch}/events). Aucune
        // duree de gestation, aucun dosage et aucun delai d'attente ne sont
        // calcules par Farm OS.
        Route::get('/livestock/batches', [FarmLivestockController::class, 'indexBatches']);
        Route::post('/livestock/batches', [FarmLivestockController::class, 'storeBatch'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/livestock/batches/{batch}', [FarmLivestockController::class, 'showBatch']);
        Route::post('/livestock/batches/{batch}/events', [FarmLivestockController::class, 'recordEvent'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/livestock/batches/{batch}/health-events', [FarmLivestockController::class, 'storeHealthEvent'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/livestock/batches/{batch}/reproduction-events', [FarmLivestockController::class, 'storeReproductionEvent'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/livestock/batches/{batch}/production', [FarmLivestockController::class, 'storeProduction'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::post('/livestock/batches/{batch}/feed', [FarmLivestockController::class, 'storeFeed'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/livestock/animals', [FarmLivestockController::class, 'indexAnimals']);
        Route::post('/livestock/animals', [FarmLivestockController::class, 'storeAnimal'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/livestock/summary', [FarmLivestockController::class, 'summary']);

        // ── T3.2 Recoltes, entreposage et tracabilite ──
        // La quantite recoltee est FIGEE a la creation du lot : aucun PUT ne
        // permet de la modifier. La quantite restante decoule du journal des
        // mouvements. Une vente doit referencer un document du service de ventes
        // EXISTANT (sale_document_id) : Farm OS ne cree aucun document commercial.
        Route::get('/harvests/locations', [FarmHarvestController::class, 'indexLocations']);
        Route::post('/harvests/locations', [FarmHarvestController::class, 'storeLocation'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/harvests/lots', [FarmHarvestController::class, 'indexLots']);
        Route::post('/harvests/lots', [FarmHarvestController::class, 'storeLot'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/harvests/lots/{lot}', [FarmHarvestController::class, 'showLot']);
        Route::post('/harvests/lots/{lot}/movements', [FarmHarvestController::class, 'recordMovement'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/harvests/summary', [FarmHarvestController::class, 'summary']);

        // ── T4.1 Achats, ventes, depenses et rentabilite ──
        // AUCUN document commercial n'est cree ici : les ventes et les achats
        // sont REFERENCÉS par identifiant vers les services existants
        // (sale_document_id, purchase_document_id, supplier_id). La rentabilite
        // expose separement reel / estime / manquant.
        Route::get('/finance/campaigns', [FarmFinanceController::class, 'indexCampaigns']);
        Route::get('/finance/expenses', [FarmFinanceController::class, 'indexExpenses']);
        Route::get('/finance/sale-links', [FarmFinanceController::class, 'indexSaleLinks']);
        Route::get('/finance/profitability', [FarmFinanceController::class, 'profitability']);
        Route::get('/finance/profitability-by-campaign', [FarmFinanceController::class, 'profitabilityByCampaign']);

        // RBAC (issue #10329) : les ÉCRITURES financières engagent l'exploitation
        // — réservées au principal (ou grant explicite du module).
        Route::middleware('api.manager:principal,module:farm_os')->group(function (): void {
            Route::post('/finance/campaigns', [FarmFinanceController::class, 'storeCampaign']);
            Route::post('/finance/expenses', [FarmFinanceController::class, 'storeExpense']);
            Route::post('/finance/sale-links', [FarmFinanceController::class, 'storeSaleLink']);
        });

        // ── T5.1 Applications et centre « Mes logiciels » ──
        // Aucun lien de telechargement n'est fabrique : le catalogue decrit les
        // outils actives et le moyen d'acces REEL.
        Route::get('/apps/catalogue', [FarmAppsController::class, 'catalogue']);
        Route::get('/apps/roles/{role}/tools', [FarmAppsController::class, 'toolsForRole']);

        // ── T5.2 Mode hors ligne ──
        // Registre FERME d'operations : tout le reste est refuse et conserve.
        Route::post('/sync/operations', [FarmAppsController::class, 'submitOperations'])->middleware('api.manager:principal,rh,module:farm_os');
        Route::get('/sync/status', [FarmAppsController::class, 'syncStatus']);
        Route::get('/sync/errors', [FarmAppsController::class, 'syncErrors']);
        Route::get('/sync/conflicts', [FarmAppsController::class, 'syncConflicts']);
        Route::post('/sync/conflicts/{conflict}/resolve', [FarmAppsController::class, 'resolveConflict'])->middleware('api.manager:principal,rh,module:farm_os');

    // ── T6.1 Assistant agricole (orchestrateur IA EXISTANT) ──
    Route::get('/assistant/context', [FarmAppsController::class, 'assistantContext']);
    Route::get('/assistant/advisor-questions', [FarmAppsController::class, 'advisorQuestions']);

    // ── T6.2 Integrations externes (aucune API payante activee) ──
    Route::get('/integrations', [FarmAppsController::class, 'integrations']);
});
