<?php

declare(strict_types=1);

/**
 * Vue consolidee du stock multi-activites (#10166).
 *
 * Route transversale : elle n'appartient a aucune verticale, parce que sa
 * raison d'etre est precisement de les additionner. Elle vit donc dans
 * `Shared`, et chaque verticale fournit son instantane via
 * `StockMovementContract` — aucun import croise entre modules.
 *
 * Pas de gate de module : un tenant qui n'a qu'une activite obtient une vue
 * avec une seule ligne, ce qui reste correct. Le RBAC (managers seulement)
 * est applique dans le controleur.
 */

use App\Shared\Interfaces\Api\V1\Controllers\ConsolidatedStockController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

ModuleRoutes::tenantModule('', function (): void {
    Route::get('/inventory/consolidated', [ConsolidatedStockController::class, 'snapshot']);
});
