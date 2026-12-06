<?php

/**
 * Routes de la verticale RestaurantManager (BC-25 RESTAURANT).
 *
 * Chargé depuis routes/api.php à l'intérieur du groupe /v1 — ne JAMAIS
 * re-préfixer `v1` (règle AGENTS.md).
 *
 * Middleware du groupe (convention modules, cf. travelagency.php) :
 *   - throttle:api     → limite globale de l'API
 *   - auth:sanctum     → authentification (Sanctum)
 *   - token.refresh    → auto-refresh du token
 *   - tenant           → résolution de la company + garde-fous statut/archive
 *   - throttle:api-plan→ limite selon le plan tarifaire
 *   - module.restaurantmanager → feature flag companies.features.restaurantmanager
 *
 * Référence : docs/specifications/SOLUTION_RESTAURANT_MANAGER.md (§5 API v1).
 */

use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBillController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBranchController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBranchPublicProfileController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBranchStaffController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBriefingController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantCancellationPolicyController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantCategoryController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantCogsController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantDeliveryController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantDeliveryRiderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantDeliveryZoneController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantHealthController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantHourController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantIngredientController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantInventoryCountController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantInventoryMovementController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantKitchenController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantLoyaltyController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMarketplaceWebhookController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMenuController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMenuItemController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMetricsController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMobileManagerController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMobileRiderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMobileServerController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantMobileSyncController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantOrderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantOrderItemController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantOrderTransitionController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPaymentConfigurationController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPaymentController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPosSessionController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPrintBridgeController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPrintJobController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductAllergenController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductIngredientController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductPublicationController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPromotionController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicDirectoryController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicMenuLinkController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicOrderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicReservationController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicReviewController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicShopController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicSlugOrderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPurchaseOrderController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPurchaseOrderItemController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReceivingController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantRefundController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReportController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReportExportController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReservationAvailabilityController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReservationController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantReviewModerationController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantStockAlertController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantStockLevelController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantSupplierController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantSyncController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantTableController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantTableSessionController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantTaxRateController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantTipReportController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantUnitController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantZoneController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'module.restaurantmanager'])
    ->prefix('restaurant')
    ->group(function (): void {
        // Smoke test de la verticale (RESTO-101/#6158) — lecture pure.
        Route::get('/ping', [RestaurantHealthController::class, 'ping']);

        // ── Métriques d'observabilité (MAT-009/#9724) ───────────────────────
        // Snapshot tenant-scoped sans PII : outbox, dead-letter, jobs en
        // échec, avis en attente, commandes bloquées. Permission
        // `restaurant.reports` (direction / gestion de succursale).
        Route::get('/health/metrics', [RestaurantMetricsController::class, 'metrics'])
            ->middleware('throttle:metrics');

        // Référentiel — établissements, plan de salle (RESTO-301/#6182).
        Route::get('/branches', [RestaurantBranchController::class, 'index']);
        Route::post('/branches', [RestaurantBranchController::class, 'store']);
        Route::get('/branches/{restaurantBranch}', [RestaurantBranchController::class, 'show']);
        Route::put('/branches/{restaurantBranch}', [RestaurantBranchController::class, 'update']);
        Route::delete('/branches/{restaurantBranch}', [RestaurantBranchController::class, 'destroy']);
        Route::get('/branches/{restaurantBranch}/zones', [RestaurantZoneController::class, 'indexForBranch']);

        // ── Équipe d'une succursale (#7909) ──────────────────────────────────
        // Affectations staff ↔ branche : liste paginée (employé embarqué),
        // affectation (409 doublon actif, 422 employé hors tenant), mise à
        // jour du rôle, retrait en soft delete.
        Route::get('/branches/{restaurantBranch}/staff', [RestaurantBranchStaffController::class, 'index']);
        Route::post('/branches/{restaurantBranch}/staff', [RestaurantBranchStaffController::class, 'store']);
        Route::patch('/branches/{restaurantBranch}/staff/{restaurantBranchStaff}', [RestaurantBranchStaffController::class, 'update']);
        Route::delete('/branches/{restaurantBranch}/staff/{restaurantBranchStaff}', [RestaurantBranchStaffController::class, 'destroy']);

        // ── Commande en ligne publique (RESTO-805/#6226) — lien signé ──────
        // Génère le lien public signé (menu + commande) d'une branche ; les
        // routes publiques correspondantes sont déclarées plus bas dans ce
        // fichier (middleware `signed`).
        Route::post('/branches/{restaurantBranch}/public-menu-link', [RestaurantPublicMenuLinkController::class, 'store']);

        // ── Profil public par branche (RESTO-901/#7746) ───────────────────
        // Gestion (opt-in annuaire public) : lecture + mise à jour du profil
        // (slug public global, type, cuisines, géoloc). L'annuaire public
        // correspondant est déclaré plus bas (groupe throttle:shop-public).
        Route::get('/branches/{restaurantBranch}/public-profile', [RestaurantBranchPublicProfileController::class, 'show']);
        Route::put('/branches/{restaurantBranch}/public-profile', [RestaurantBranchPublicProfileController::class, 'update']);

        Route::get('/zones', [RestaurantZoneController::class, 'index']);
        Route::post('/zones', [RestaurantZoneController::class, 'store']);
        Route::get('/zones/{restaurantZone}', [RestaurantZoneController::class, 'show']);
        Route::put('/zones/{restaurantZone}', [RestaurantZoneController::class, 'update']);
        Route::delete('/zones/{restaurantZone}', [RestaurantZoneController::class, 'destroy']);

        Route::get('/tables', [RestaurantTableController::class, 'index']);
        Route::post('/tables', [RestaurantTableController::class, 'store']);
        Route::get('/tables/{restaurantTable}', [RestaurantTableController::class, 'show']);
        Route::put('/tables/{restaurantTable}', [RestaurantTableController::class, 'update']);
        Route::delete('/tables/{restaurantTable}', [RestaurantTableController::class, 'destroy']);

        // Référentiel — catalogue & recettes (RESTO-302/#6183).
        Route::get('/categories', [RestaurantCategoryController::class, 'index']);
        Route::post('/categories', [RestaurantCategoryController::class, 'store']);
        Route::get('/categories/{restaurantCategory}', [RestaurantCategoryController::class, 'show']);
        Route::put('/categories/{restaurantCategory}', [RestaurantCategoryController::class, 'update']);
        Route::delete('/categories/{restaurantCategory}', [RestaurantCategoryController::class, 'destroy']);

        Route::get('/products', [RestaurantProductController::class, 'index']);
        Route::post('/products', [RestaurantProductController::class, 'store']);
        Route::get('/products/{restaurantProduct}', [RestaurantProductController::class, 'show']);
        Route::put('/products/{restaurantProduct}', [RestaurantProductController::class, 'update']);
        Route::delete('/products/{restaurantProduct}', [RestaurantProductController::class, 'destroy']);
        Route::get('/products/{restaurantProduct}/ingredients', [RestaurantProductIngredientController::class, 'index']);
        Route::post('/products/{restaurantProduct}/ingredients', [RestaurantProductIngredientController::class, 'store']);
        Route::delete('/products/{restaurantProduct}/ingredients/{restaurantProductIngredient}', [RestaurantProductIngredientController::class, 'destroy']);

        // ── Publication en ligne d'un produit (RESTO-901/#7746) ────────────
        Route::patch('/products/{restaurantProduct}/publication', [RestaurantProductPublicationController::class, 'update']);

        // ── Allergènes d'un produit (#10217) ────────────────────────────────
        // Remplacement intégral et idempotent ; codes du référentiel figé
        // uniquement (un code inconnu est refusé en 422).
        Route::put('/products/{restaurantProduct}/allergens', [RestaurantProductAllergenController::class, 'update']);

        // Référentiel — matières & fiscalité (RESTO-303/#6184).
        Route::get('/ingredients', [RestaurantIngredientController::class, 'index']);
        Route::post('/ingredients', [RestaurantIngredientController::class, 'store']);
        Route::get('/ingredients/{restaurantIngredient}', [RestaurantIngredientController::class, 'show']);
        Route::put('/ingredients/{restaurantIngredient}', [RestaurantIngredientController::class, 'update']);
        Route::delete('/ingredients/{restaurantIngredient}', [RestaurantIngredientController::class, 'destroy']);

        Route::get('/units', [RestaurantUnitController::class, 'index']);
        Route::post('/units', [RestaurantUnitController::class, 'store']);
        Route::get('/units/{restaurantUnit}', [RestaurantUnitController::class, 'show']);
        Route::put('/units/{restaurantUnit}', [RestaurantUnitController::class, 'update']);
        Route::delete('/units/{restaurantUnit}', [RestaurantUnitController::class, 'destroy']);

        Route::get('/tax-rates', [RestaurantTaxRateController::class, 'index']);
        Route::post('/tax-rates', [RestaurantTaxRateController::class, 'store']);
        Route::get('/tax-rates/{restaurantTaxRate}', [RestaurantTaxRateController::class, 'show']);
        Route::put('/tax-rates/{restaurantTaxRate}', [RestaurantTaxRateController::class, 'update']);
        Route::delete('/tax-rates/{restaurantTaxRate}', [RestaurantTaxRateController::class, 'destroy']);

        // Référentiel — menus & horaires (RESTO-304/#6185).
        Route::get('/menus', [RestaurantMenuController::class, 'index']);
        Route::post('/menus', [RestaurantMenuController::class, 'store']);
        Route::get('/menus/{restaurantMenu}', [RestaurantMenuController::class, 'show']);
        Route::put('/menus/{restaurantMenu}', [RestaurantMenuController::class, 'update']);
        Route::delete('/menus/{restaurantMenu}', [RestaurantMenuController::class, 'destroy']);
        Route::get('/menus/{restaurantMenu}/items', [RestaurantMenuItemController::class, 'index']);
        Route::post('/menus/{restaurantMenu}/items', [RestaurantMenuItemController::class, 'store']);
        Route::put('/menus/{restaurantMenu}/items/{restaurantMenuItem}', [RestaurantMenuItemController::class, 'update']);
        Route::delete('/menus/{restaurantMenu}/items/{restaurantMenuItem}', [RestaurantMenuItemController::class, 'destroy']);

        Route::get('/hours', [RestaurantHourController::class, 'index']);
        Route::post('/hours', [RestaurantHourController::class, 'store']);
        Route::get('/hours/{restaurantHour}', [RestaurantHourController::class, 'show']);
        Route::put('/hours/{restaurantHour}', [RestaurantHourController::class, 'update']);
        Route::delete('/hours/{restaurantHour}', [RestaurantHourController::class, 'destroy']);

        // Référentiel — fournisseurs (RESTO-305/#6186).
        Route::get('/suppliers', [RestaurantSupplierController::class, 'index']);
        Route::post('/suppliers', [RestaurantSupplierController::class, 'store']);
        Route::get('/suppliers/{restaurantSupplier}', [RestaurantSupplierController::class, 'show']);
        Route::put('/suppliers/{restaurantSupplier}', [RestaurantSupplierController::class, 'update']);
        Route::delete('/suppliers/{restaurantSupplier}', [RestaurantSupplierController::class, 'destroy']);

        // ── POS & caisse (RESTO-401/#6188) ──────────────────────────────────
        // Ouverture / consultation / clôture d'une session de caisse.
        // `current` est déclaré AVANT `{restaurantPosSession}` (routage
        // littéral prioritaire).
        Route::post('/pos-sessions', [RestaurantPosSessionController::class, 'store']);
        Route::get('/pos-sessions/current', [RestaurantPosSessionController::class, 'current']);
        Route::get('/pos-sessions/{restaurantPosSession}', [RestaurantPosSessionController::class, 'show']);
        Route::post('/pos-sessions/{restaurantPosSession}/close', [RestaurantPosSessionController::class, 'close']);

        // ── Commandes (RESTO-402/403/404/405, #6189/#6190/#6191/#6192) ──────
        Route::get('/orders', [RestaurantOrderController::class, 'index']);
        Route::post('/orders', [RestaurantOrderController::class, 'store']);
        Route::get('/orders/{restaurantOrder}', [RestaurantOrderController::class, 'show']);
        Route::post('/orders/{restaurantOrder}/items', [RestaurantOrderItemController::class, 'store']);
        Route::post('/orders/{restaurantOrder}/items/{restaurantOrderItem}/cancel', [RestaurantOrderItemController::class, 'cancel']);
        Route::post('/orders/{restaurantOrder}/submit', [RestaurantOrderTransitionController::class, 'submit']);
        Route::post('/orders/{restaurantOrder}/confirm', [RestaurantOrderTransitionController::class, 'confirm']);
        Route::post('/orders/{restaurantOrder}/serve', [RestaurantOrderTransitionController::class, 'serve']);
        Route::post('/orders/{restaurantOrder}/cancel', [RestaurantOrderTransitionController::class, 'cancel']);
        Route::get('/orders/{restaurantOrder}/bill', [RestaurantBillController::class, 'show']);

        // ── Paiements & remboursements (RESTO-407/408, #6194/#6195) ─────────
        Route::post('/orders/{restaurantOrder}/pay', [RestaurantPaymentController::class, 'pay']);
        Route::post('/orders/{restaurantOrder}/refund', [RestaurantRefundController::class, 'store']);
        // #7728 — état de configuration de l'encaissement (profils de paiement
        // tenant #7727) pour l'écran restaurateur — aucun secret exposé.
        Route::get('/payments/configuration', [RestaurantPaymentConfigurationController::class, 'show']);

        // ── Occupation des tables (RESTO-409/#6196) ─────────────────────────
        Route::post('/tables/{restaurantTable}/open', [RestaurantTableSessionController::class, 'open']);
        Route::post('/tables/{restaurantTable}/close', [RestaurantTableSessionController::class, 'close']);

        // ── File cuisine (RESTO-410/#6197) ──────────────────────────────────
        Route::get('/kitchen/orders', [RestaurantKitchenController::class, 'index']);
        Route::post('/kitchen/orders/{restaurantOrder}/start', [RestaurantKitchenController::class, 'start']);
        Route::post('/kitchen/orders/{restaurantOrder}/ready', [RestaurantKitchenController::class, 'ready']);
        // #8448 — geste cuisine IDEMPOTENT venu du KDS Edge hors ligne. Le
        // client rejoue ses gestes au retour du réseau ; `client_action_id`
        // garantit qu'un rejeu n'avance pas la commande deux fois.
        Route::post('/kitchen/actions', [RestaurantKitchenController::class, 'applyAction']);

        // ── Impression thermique — surface authentifiée (REST-OS-3) ──────
        // Mise en file idempotente du ticket cuisine, suivi et réimpression
        // explicite (nouvelle révision). Autorisation ressource-scopée (#7599).
        Route::get('/print-jobs', [RestaurantPrintJobController::class, 'index']);
        Route::get('/print-jobs/{restaurantPrintJob}', [RestaurantPrintJobController::class, 'show']);
        Route::post('/print-jobs/{restaurantPrintJob}/requeue', [RestaurantPrintJobController::class, 'requeue']);
        Route::post('/orders/{restaurantOrder}/print-jobs', [RestaurantPrintJobController::class, 'enqueue']);

        // ── Stock & mouvements (RESTO-501/#6200) ─────────────────────────────
        Route::get('/stock-levels', [RestaurantStockLevelController::class, 'index']);
        Route::put('/stock-levels/{restaurantStockLevel}', [RestaurantStockLevelController::class, 'update']);
        Route::get('/inventory-movements', [RestaurantInventoryMovementController::class, 'index']);
        Route::post('/inventory-movements', [RestaurantInventoryMovementController::class, 'store']);

        // ── Achats : bons de commande & réceptions (RESTO-502/503) ───────────
        Route::get('/purchase-orders', [RestaurantPurchaseOrderController::class, 'index']);
        Route::post('/purchase-orders', [RestaurantPurchaseOrderController::class, 'store']);
        Route::get('/purchase-orders/{restaurantPurchaseOrder}', [RestaurantPurchaseOrderController::class, 'show']);
        Route::put('/purchase-orders/{restaurantPurchaseOrder}', [RestaurantPurchaseOrderController::class, 'update']);
        Route::delete('/purchase-orders/{restaurantPurchaseOrder}', [RestaurantPurchaseOrderController::class, 'destroy']);
        Route::post('/purchase-orders/{restaurantPurchaseOrder}/send', [RestaurantPurchaseOrderController::class, 'send']);
        Route::post('/purchase-orders/{restaurantPurchaseOrder}/receive', [RestaurantPurchaseOrderController::class, 'receive']);
        Route::post('/purchase-orders/{restaurantPurchaseOrder}/cancel', [RestaurantPurchaseOrderController::class, 'cancel']);
        Route::post('/purchase-orders/{restaurantPurchaseOrder}/items', [RestaurantPurchaseOrderItemController::class, 'store']);
        Route::delete('/purchase-orders/{restaurantPurchaseOrder}/items/{restaurantPurchaseOrderItem}', [RestaurantPurchaseOrderItemController::class, 'destroy']);

        Route::get('/receivings', [RestaurantReceivingController::class, 'index']);
        Route::post('/receivings', [RestaurantReceivingController::class, 'store']);

        // ── Inventaires physiques (RESTO-504/#6203) ──────────────────────────
        Route::get('/inventory-counts', [RestaurantInventoryCountController::class, 'index']);
        Route::post('/inventory-counts', [RestaurantInventoryCountController::class, 'store']);
        Route::get('/inventory-counts/{restaurantInventoryCount}', [RestaurantInventoryCountController::class, 'show']);
        Route::post('/inventory-counts/{restaurantInventoryCount}/submit', [RestaurantInventoryCountController::class, 'submit']);
        Route::post('/inventory-counts/{restaurantInventoryCount}/approve', [RestaurantInventoryCountController::class, 'approve']);

        // ── Réservations & disponibilité (RESTO-601/602/#6206/#6207) ─────────
        // `availability` est déclaré AVANT `{restaurantReservation}` (littéral
        // prioritaire) — sinon le paramètre capterait la route.
        Route::get('/reservations/availability', RestaurantReservationAvailabilityController::class);
        Route::get('/reservations', [RestaurantReservationController::class, 'index']);
        Route::post('/reservations', [RestaurantReservationController::class, 'store']);
        Route::get('/reservations/{restaurantReservation}', [RestaurantReservationController::class, 'show']);
        Route::put('/reservations/{restaurantReservation}', [RestaurantReservationController::class, 'update']);
        Route::post('/reservations/{restaurantReservation}/confirm', [RestaurantReservationController::class, 'confirm']);
        Route::post('/reservations/{restaurantReservation}/check-in', [RestaurantReservationController::class, 'checkIn']);
        Route::post('/reservations/{restaurantReservation}/no-show', [RestaurantReservationController::class, 'noShow']);
        Route::post('/reservations/{restaurantReservation}/cancel', [RestaurantReservationController::class, 'cancel']);

        // ── Boutique publique : gestion du jeton (RESTO-805/#6226) ─────────
        Route::get('/shop/token', [RestaurantPublicShopController::class, 'token']);
        Route::post('/shop/token/rotate', [RestaurantPublicShopController::class, 'rotateToken']);

        // ── Modération des avis clients (RESTO-902/#7747) ──────────────────
        // Chemins EXACTS attendus par le front (lot 904). Publication/rejet =
        // geste gérant (RestaurantReviewPolicy::moderate) ; listing scopé par
        // succursales accessibles ; purge du cache public à chaque transition.
        Route::get('/reviews', [RestaurantReviewModerationController::class, 'index']);
        Route::post('/reviews/{review}/publish', [RestaurantReviewModerationController::class, 'publish']);
        Route::post('/reviews/{review}/reject', [RestaurantReviewModerationController::class, 'reject']);
        // #9713 — retrait d'un avis publié + réponse publique du restaurateur.
        Route::post('/reviews/{review}/unpublish', [RestaurantReviewModerationController::class, 'unpublish']);
        Route::put('/reviews/{review}/reply', [RestaurantReviewModerationController::class, 'reply']);
        Route::delete('/reviews/{review}/reply', [RestaurantReviewModerationController::class, 'deleteReply']);

        // ── Mobile (RESTO-801..804/#6222..#6225) — surfaces des apps ───────
        Route::prefix('mobile')->group(function (): void {
            // Serveur (RESTO-801/#6222) : file de service, tables, encaissement cash.
            Route::get('/server/orders', [RestaurantMobileServerController::class, 'orders']);
            Route::get('/server/tables', [RestaurantMobileServerController::class, 'tables']);
            Route::post('/server/orders/{restaurantOrder}/serve', [RestaurantMobileServerController::class, 'serve']);
            Route::post('/server/orders/{restaurantOrder}/pay', [RestaurantMobileServerController::class, 'pay']);

            // Livreur (RESTO-802/#6223) : tournées assignées, transitions.
            Route::get('/rider/deliveries', [RestaurantMobileRiderController::class, 'deliveries']);
            Route::get('/rider/deliveries/{restaurantDelivery}', [RestaurantMobileRiderController::class, 'show']);
            Route::post('/rider/deliveries/{restaurantDelivery}/out-for-delivery', [RestaurantMobileRiderController::class, 'outForDelivery']);
            Route::post('/rider/deliveries/{restaurantDelivery}/deliver', [RestaurantMobileRiderController::class, 'deliver']);

            // Gérant (RESTO-803/#6224) : KPIs, alertes stock, clôture de caisse.
            Route::get('/manager/kpis', [RestaurantMobileManagerController::class, 'kpis']);
            Route::get('/manager/stock-alerts', [RestaurantMobileManagerController::class, 'stockAlerts']);
            Route::get('/manager/pos-sessions/current', [RestaurantMobileManagerController::class, 'currentPosSession']);
            Route::post('/manager/pos-sessions/{restaurantPosSession}/close', [RestaurantMobileManagerController::class, 'closePosSession']);

            // Synchronisation offline (RESTO-804/#6225) : file idempotente.
            Route::post('/sync', [RestaurantMobileSyncController::class, 'sync']);
        });
        Route::get('/delivery-riders', [RestaurantDeliveryRiderController::class, 'index']);
        Route::post('/delivery-riders', [RestaurantDeliveryRiderController::class, 'store']);
        Route::get('/delivery-riders/{restaurantDeliveryRider}', [RestaurantDeliveryRiderController::class, 'show']);
        Route::put('/delivery-riders/{restaurantDeliveryRider}', [RestaurantDeliveryRiderController::class, 'update']);
        Route::delete('/delivery-riders/{restaurantDeliveryRider}', [RestaurantDeliveryRiderController::class, 'destroy']);
        Route::post('/orders/{restaurantOrder}/delivery', [RestaurantDeliveryController::class, 'store']);
        Route::get('/deliveries/{restaurantDelivery}', [RestaurantDeliveryController::class, 'show']);
        Route::post('/loyalty-programs', [RestaurantLoyaltyController::class, 'storeProgram']);
        Route::get('/loyalty-programs/{restaurantLoyaltyProgram}', [RestaurantLoyaltyController::class, 'showProgram']);
        Route::put('/loyalty-programs/{restaurantLoyaltyProgram}', [RestaurantLoyaltyController::class, 'updateProgram']);
        Route::get('/loyalty-customers', [RestaurantLoyaltyController::class, 'indexCustomers']);
        Route::post('/loyalty-customers', [RestaurantLoyaltyController::class, 'storeCustomer']);
        Route::get('/loyalty-customers/{restaurantLoyaltyCustomer}', [RestaurantLoyaltyController::class, 'showCustomer']);
        Route::get('/loyalty-customers/{restaurantLoyaltyCustomer}/movements', [RestaurantLoyaltyController::class, 'customerMovements']);
        Route::get('/promotions', [RestaurantPromotionController::class, 'index']);
        Route::post('/promotions', [RestaurantPromotionController::class, 'store']);
        Route::get('/promotions/{restaurantPromotion}', [RestaurantPromotionController::class, 'show']);
        Route::put('/promotions/{restaurantPromotion}', [RestaurantPromotionController::class, 'update']);
        Route::delete('/promotions/{restaurantPromotion}', [RestaurantPromotionController::class, 'destroy']);
        Route::get('/reports/sales', [RestaurantReportController::class, 'sales']);
        Route::get('/reports/occupancy', [RestaurantReportController::class, 'occupancy']);
        Route::get('/reports/products', [RestaurantReportController::class, 'products']);
        Route::get('/reports/cogs', [RestaurantReportController::class, 'cogs']);
        Route::get('/reports/pos', [RestaurantReportController::class, 'pos']);
        Route::get('/reports/kpis', [RestaurantReportController::class, 'kpis']);

        // #10166 — récapitulatif des pourboires par collaborateur (permission
        // `restaurant.reports`, agrégation serveur, isolation tenant).
        Route::get('/tips/summary', [RestaurantTipReportController::class, 'summary']);

        // #10167 — briefing du jour : réservations, commandes en cours, stock,
        // caisse et CA en un seul appel (permission `restaurant.reports`).
        Route::get('/dashboard/briefing', [RestaurantBriefingController::class, 'show']);
        // REST-OS-8 (#8610) — vue consolidée groupe (lecture seule, périmètre
        // dérivé des assignations de ressources de l'acteur).
        Route::get('/reports/group', [RestaurantReportController::class, 'group']);

        // ── REST-OS-7 (#8609) — Mode hors ligne : idempotence, conflits, reprise ──
        // Registre FERME d'operations : tout le reste est refuse et conserve.
        // Le resultat est renvoye PAR operation, pour que le terminal ne marque
        // `synced` que ce qui a ete reellement accepte.
        Route::post('/sync/operations', [RestaurantSyncController::class, 'submitOperations']);
        Route::get('/sync/status', [RestaurantSyncController::class, 'syncStatus']);
        Route::get('/sync/errors', [RestaurantSyncController::class, 'syncErrors']);
        Route::get('/sync/conflicts', [RestaurantSyncController::class, 'syncConflicts']);
        Route::post('/sync/conflicts/{conflict}/resolve', [RestaurantSyncController::class, 'resolveConflict']);
        Route::put('/inventory-counts/{restaurantInventoryCount}/items/{restaurantInventoryCountItem}', [RestaurantInventoryCountController::class, 'updateItem']);
        // --- Routes ajoutées (union PM) ---
        Route::post('/stock-levels', [RestaurantStockLevelController::class, 'store']);
        Route::get('/stock-levels/{restaurantStockLevel}', [RestaurantStockLevelController::class, 'show']);
        Route::delete('/stock-levels/{restaurantStockLevel}', [RestaurantStockLevelController::class, 'destroy']);
        Route::get('/inventory-movements/{restaurantInventoryMovement}', [RestaurantInventoryMovementController::class, 'show']);
        Route::get('/stock/alerts', [RestaurantStockAlertController::class, 'index']);
        Route::get('/receivings/{restaurantReceiving}', [RestaurantReceivingController::class, 'show']);
        Route::get('/pos-sessions/{restaurantPosSession}/cogs', [RestaurantCogsController::class, 'show']);
        Route::post('/reservations/{restaurantReservation}/deposit', [RestaurantReservationController::class, 'deposit']);
        Route::put('/branches/{restaurantBranch}/cancellation-policy', [RestaurantCancellationPolicyController::class, 'update']);
        Route::get('/delivery-zones', [RestaurantDeliveryZoneController::class, 'index']);
        Route::post('/delivery-zones', [RestaurantDeliveryZoneController::class, 'store']);
        Route::get('/delivery-zones/{restaurantDeliveryZone}', [RestaurantDeliveryZoneController::class, 'show']);
        Route::put('/delivery-zones/{restaurantDeliveryZone}', [RestaurantDeliveryZoneController::class, 'update']);
        Route::delete('/delivery-zones/{restaurantDeliveryZone}', [RestaurantDeliveryZoneController::class, 'destroy']);
        Route::get('/delivery-zones/{restaurantDeliveryZone}/quote', [RestaurantDeliveryZoneController::class, 'quote']);
        Route::get('/deliveries', [RestaurantDeliveryController::class, 'index']);
        Route::post('/deliveries', [RestaurantDeliveryController::class, 'store']);
        Route::post('/deliveries/{restaurantDelivery}/assign', [RestaurantDeliveryController::class, 'assign']);
        Route::post('/deliveries/{restaurantDelivery}/out-for-delivery', [RestaurantDeliveryController::class, 'outForDelivery']);
        Route::post('/deliveries/{restaurantDelivery}/deliver', [RestaurantDeliveryController::class, 'deliver']);
        Route::post('/deliveries/{restaurantDelivery}/cancel', [RestaurantDeliveryController::class, 'cancel']);
        Route::get('/loyalty-programs', [RestaurantLoyaltyController::class, 'indexProgram']);
        Route::post('/loyalty-customers/{restaurantLoyaltyCustomer}/credit', [RestaurantLoyaltyController::class, 'creditCustomer']);
        Route::post('/loyalty-customers/{restaurantLoyaltyCustomer}/redeem', [RestaurantLoyaltyController::class, 'redeemCustomer']);
        Route::post('/promotions/validate', [RestaurantPromotionController::class, 'validateCode']);
        Route::get('/dashboard/kpis', [RestaurantReportController::class, 'kpis']);
        Route::post('/reports/export', [RestaurantReportExportController::class, 'export']);
    });

// ─────────────────────────────────────────────────────────────────────────────
// Bridge d'impression LOCAL (REST-OS-3) — hors auth Sanctum.
// La confiance est portée par un jeton partagé (hash en env) + `X-Company-Id`,
// vérifiés par le middleware `restaurant.print.bridge` (fail-closed) qui pose
// le contexte tenant. Le bridge récupère les travaux et accuse l'impression
// RÉELLE : l'API ne suppose jamais qu'une requête émise = papier imprimé.
// ─────────────────────────────────────────────────────────────────────────────
Route::middleware(['restaurant.print.bridge', 'throttle:60,1'])
    ->prefix('restaurant/printing/bridge')
    ->group(function (): void {
        Route::get('/health', [RestaurantPrintBridgeController::class, 'health']);
        Route::get('/jobs', [RestaurantPrintBridgeController::class, 'jobs']);
        Route::post('/jobs/{restaurantPrintJob}/claim', [RestaurantPrintBridgeController::class, 'claim']);
        Route::post('/jobs/{restaurantPrintJob}/ack', [RestaurantPrintBridgeController::class, 'ack']);
        Route::post('/jobs/{restaurantPrintJob}/fail', [RestaurantPrintBridgeController::class, 'fail']);
        Route::get('/jobs/{restaurantPrintJob}/payload', [RestaurantPrintBridgeController::class, 'payload']);
        Route::get('/jobs/{restaurantPrintJob}/preview', [RestaurantPrintBridgeController::class, 'preview']);
    });

// Téléchargement d'export signé — route publique (la signature EST l'auth).
// La signature est émise par `RestaurantReportExportService` (TTL 10 min).
Route::get('/restaurant/reports/export/{export}', [RestaurantReportExportController::class, 'download'])
    ->name('restaurant.reports.export.download')
    ->middleware('signed');

// ─────────────────────────────────────────────────────────────────────────────
// Routes PUBLIQUES RestaurantManager (hors auth Sanctum, cf. RESTO-805/806).
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Commande en ligne publique (RESTO-805 #6226) — routes PUBLIQUES protégées
 * par le middleware `signed` (token signé expirable, le company_id est un
 * paramètre signé) : forger un lien pour un autre tenant est impossible.
 * Le lien est émis par `RestaurantPublicMenuLinkController` (route
 * `/branches/{restaurantBranch}/public-menu-link` ci-dessus).
 */
Route::get('/restaurant/public/menu', [RestaurantPublicOrderController::class, 'menu'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('restaurant.public.menu');
Route::post('/restaurant/public/orders', [RestaurantPublicOrderController::class, 'store'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('restaurant.public.orders.store');
Route::post('/restaurant/public/orders/{order}/pay', [RestaurantPublicOrderController::class, 'pay'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('restaurant.public.orders.pay');

// RESTO-806 (#6227) — webhook entrant des marketplaces / apps de livraison
// (Uber Eats, Glovo). Public : tenant résolu par le jeton de boutique
// (`?token=`, middleware restaurant.public.shop), confiance portée par la
// signature HMAC provider + idempotence par event_id.
Route::post('/restaurant/marketplace/{provider}/webhooks', [RestaurantMarketplaceWebhookController::class, 'handle'])
    ->middleware(['throttle:webhooks-inbound', 'restaurant.public.shop']);

/**
 * RESTO-901 (#7746) — annuaire PUBLIC des restaurants + profil public par
 * slug. Groupe isolé `throttle:shop-public` (pattern BC-27/BC-28) : PAS
 * d'auth Sanctum ni de middleware tenant — seules les branches opt-in
 * (`is_public = true`) de sociétés actives sont exposées, via un DTO public
 * strict (aucun ID interne, 404 fail-closed).
 */
Route::middleware(['throttle:shop-public'])
    ->prefix('public/restaurants')
    ->group(function (): void {
        Route::get('/', [RestaurantPublicDirectoryController::class, 'index'])
            ->name('restaurant.public.directory.index');
        Route::get('/{slug}', [RestaurantPublicDirectoryController::class, 'show'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->name('restaurant.public.directory.show');

        // ── RESTO-902 (#7747) — commande en ligne + avis par slug ──────────
        // Même pipeline que RESTO-805 (CreateOnlineOrderAction /
        // RestaurantPublicOrderService::pay) : le slug remplace le lien signé
        // comme point d'entrée public — branche opt-in + produits publiés
        // uniquement, 404 fail-closed sinon. Références `RST-…` non
        // énumérables ; réponses sans PII.
        Route::post('/{slug}/orders', [RestaurantPublicSlugOrderController::class, 'store'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->name('restaurant.public.slug.orders.store');
        Route::get('/{slug}/orders/{ref}', [RestaurantPublicSlugOrderController::class, 'track'])
            ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,159}', 'ref' => '[A-Za-z0-9\-]{1,40}'])
            ->name('restaurant.public.slug.orders.track');
        Route::post('/{slug}/orders/{ref}/pay', [RestaurantPublicSlugOrderController::class, 'pay'])
            ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,159}', 'ref' => '[A-Za-z0-9\-]{1,40}'])
            ->name('restaurant.public.slug.orders.pay');

        // Avis clients : lecture publique (publiés uniquement) ; soumission
        // sous throttle STRICT dédié (anti-spam, en plus du throttle du
        // groupe) — un avis exige la référence d'une commande servie/livrée.
        Route::get('/{slug}/reviews', [RestaurantPublicReviewController::class, 'index'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->name('restaurant.public.slug.reviews.index');
        Route::post('/{slug}/reviews', [RestaurantPublicReviewController::class, 'store'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->middleware('throttle:restaurant-reviews-public')
            ->name('restaurant.public.slug.reviews.store');

        // ── #10165 — Réservation de table en ligne (public, sans compte) ──────
        // Le client voit les créneaux libres et réserve une table depuis la
        // page publique. Branche résolue par slug (404 fail-closed) ; réponse
        // sans PII (référence RSV-… uniquement). Throttle strict dédié sur
        // l'écriture (anti-spam), en plus du shop-public du groupe.
        Route::get('/{slug}/reservations/availability', [RestaurantPublicReservationController::class, 'availability'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->name('restaurant.public.slug.reservations.availability');
        Route::post('/{slug}/reservations', [RestaurantPublicReservationController::class, 'store'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,159}')
            ->middleware('throttle:restaurant-reservations-public')
            ->name('restaurant.public.slug.reservations.store');
    });
