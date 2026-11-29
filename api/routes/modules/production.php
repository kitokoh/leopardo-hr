<?php

declare(strict_types=1);

/**
 * Routes du module PRODUCTION (BC-42).
 *
 * Spec : docs/specifications/SOLUTION_PRODUCTION.md §5.
 * Issues : #10051 a #10059.
 *
 * Charge depuis routes/api.php a l'interieur du groupe /v1 (jamais de
 * re-prefixe `v1`).
 *
 * ## PUBLIQUE (sans compte)
 *
 * Groupe isole `throttle:shop-public`, aucun middleware tenant/utilisateur.
 * Resolution du tenant par slug + gardes fail-closed (BOS-050) : societe
 * suspendue/expiree ou flag `production` coupe -> 404 uniforme. C'est le
 * canal « espace grand public » du besoin.
 *
 * ## PRIVEE (gestion tenant)
 *
 * Middlewares herites des modules : throttle:api, auth:sanctum,
 * token.refresh, tenant, throttle:api-plan, puis `module.production`
 * (fail-closed : tenant sans le flag -> 403).
 *
 * On n'applique PAS `api.manager` sur tout le groupe : un producteur n'est
 * pas un manager. Le controle fin est fait par les Policies
 * (`ProductionWorkOrderPolicy`, `ProductionOrderRequestPolicy`), qui
 * verifient la fonction ET le perimetre d'atelier.
 */

use App\Modules\Production\Interfaces\Api\V1\Controllers\MaterialOrderController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\OrderRequestController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\ProducerController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\PublicProductionController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

// ── Publique (isolee, sans auth ni tenant) ────────────────────────────────
Route::middleware(['throttle:shop-public'])
    ->prefix('public')
    ->group(function (): void {
        Route::post('/production/{slug}/order-requests', [PublicProductionController::class, 'store'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}');

        Route::get('/production/{slug}/order-requests/{reference}', [PublicProductionController::class, 'show'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}')
            ->where('reference', 'DR-[0-9]{4}-[A-Z0-9]{6}');
    });

// ── Privee (gestion tenant) ───────────────────────────────────────────────
Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'module.production'])
    ->prefix('production')
    ->group(function (): void {
        // Disponibilite : faut-il fabriquer ? (avant toute creation)
        Route::get('/availability', [OrderRequestController::class, 'availability']);

        // Commandes sur mesure
        Route::post('/order-requests', [OrderRequestController::class, 'store']);
        Route::post('/order-requests/{orderRequest}/work-order', [OrderRequestController::class, 'createWorkOrder'])
            ->whereNumber('orderRequest');

        // Ordres de production
        Route::get('/work-orders', [WorkOrderController::class, 'index']);
        Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->whereNumber('workOrder');
        Route::post('/work-orders/{workOrder}/start', [WorkOrderController::class, 'start'])->whereNumber('workOrder');
        Route::post('/work-orders/{workOrder}/release', [WorkOrderController::class, 'release'])->whereNumber('workOrder');

        // Taches
        Route::post('/work-orders/{workOrder}/tasks', [WorkOrderController::class, 'storeTask'])->whereNumber('workOrder');
        Route::post('/work-orders/{workOrder}/tasks/{task}/assign', [WorkOrderController::class, 'assignTask'])
            ->whereNumber('workOrder')->whereNumber('task');
        Route::post('/work-orders/{workOrder}/tasks/{task}/complete', [WorkOrderController::class, 'completeTask'])
            ->whereNumber('workOrder')->whereNumber('task');

        // Qualite
        Route::post('/work-orders/{workOrder}/quality-checks', [WorkOrderController::class, 'storeQualityCheck'])
            ->whereNumber('workOrder');

        // Approvisionnement matiere
        Route::post('/work-orders/{workOrder}/material-orders', [MaterialOrderController::class, 'store'])
            ->whereNumber('workOrder');
        Route::post('/material-orders/{materialOrder}/receive', [MaterialOrderController::class, 'receive'])
            ->whereNumber('materialOrder');

        // Producteurs
        Route::get('/producers/me', [ProducerController::class, 'me']);
        Route::post('/producers/me', [ProducerController::class, 'declare']);
    });
