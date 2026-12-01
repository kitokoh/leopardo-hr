<?php

declare(strict_types=1);

/**
 * Routes SalonManager (solution verticale coiffure / esthétique) — SALON-001.
 *
 * Deux surfaces :
 *
 * 1. **Tenant** (`/salon-manager/...`) — `ModuleRoutes::tenantModule()` :
 *    throttle api, auth Sanctum, contexte tenant. Toutes les routes sont
 *    soumises au feature flag `salonmanager` (fail-closed) : solution
 *    inactive → 403 SALON_SOLUTION_INACTIVE (`assertSolutionActive()` dans
 *    chaque contrôleur).
 *
 * 2. **Publique** (`/public/salons/...`) — groupe ISOLÉ, sans auth ni
 *    middleware tenant (`throttle:shop-public`, pattern BC-27/BC-28) : le
 *    tenant est résolu par slug dans le contrôleur, fail-closed 404.
 *
 * RBAC : direction (manager principal/rh) = gestion complète ; accueil
 * (`salon_staff.role = assistant`) = clients + agenda complet ; collaborateur
 * = son agenda et les clients qu'il reçoit ; employé lambda = 403.
 */

use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonAppointmentController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonClientController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonDashboardController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonOpeningHourController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonPublicController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonPublicProfileController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonServiceController;
use App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonStaffController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

ModuleRoutes::tenantModule('salon-manager', function (): void {
    // ── Suivi de l'activité ────────────────────────────────────────────────
    Route::get('/dashboard', [SalonDashboardController::class, 'index']);

    // ── Prestations & tarifs ───────────────────────────────────────────────
    Route::get('/services', [SalonServiceController::class, 'index']);
    Route::post('/services', [SalonServiceController::class, 'store']);
    Route::get('/services/{service}', [SalonServiceController::class, 'show'])->whereNumber('service');
    Route::put('/services/{service}', [SalonServiceController::class, 'update'])->whereNumber('service');
    Route::delete('/services/{service}', [SalonServiceController::class, 'destroy'])->whereNumber('service');

    // ── Équipe / collaborateurs ────────────────────────────────────────────
    Route::get('/staff', [SalonStaffController::class, 'index']);
    Route::post('/staff', [SalonStaffController::class, 'store']);
    Route::get('/staff/{staff}', [SalonStaffController::class, 'show'])->whereNumber('staff');
    Route::put('/staff/{staff}', [SalonStaffController::class, 'update'])->whereNumber('staff');
    Route::delete('/staff/{staff}', [SalonStaffController::class, 'destroy'])->whereNumber('staff');

    // ── Horaires & disponibilités ──────────────────────────────────────────
    Route::get('/opening-hours', [SalonOpeningHourController::class, 'index']);
    Route::post('/opening-hours', [SalonOpeningHourController::class, 'store']);
    Route::delete('/opening-hours/{hour}', [SalonOpeningHourController::class, 'destroy'])->whereNumber('hour');

    // ── Clients ────────────────────────────────────────────────────────────
    Route::get('/clients', [SalonClientController::class, 'index']);
    Route::post('/clients', [SalonClientController::class, 'store']);
    Route::get('/clients/{client}', [SalonClientController::class, 'show'])->whereNumber('client');
    Route::put('/clients/{client}', [SalonClientController::class, 'update'])->whereNumber('client');
    // Archivage (jamais de suppression physique d'une donnée personnelle).
    Route::delete('/clients/{client}', [SalonClientController::class, 'destroy'])->whereNumber('client');

    // ── Agenda & rendez-vous ───────────────────────────────────────────────
    Route::get('/appointments', [SalonAppointmentController::class, 'index']);
    Route::post('/appointments', [SalonAppointmentController::class, 'store']);
    Route::get('/appointments/availability', [SalonAppointmentController::class, 'availability']);
    Route::get('/appointments/{appointment}', [SalonAppointmentController::class, 'show'])->whereNumber('appointment');
    Route::patch('/appointments/{appointment}/status', [SalonAppointmentController::class, 'transition'])->whereNumber('appointment');

    // ── Vitrine publique (configuration) ───────────────────────────────────
    Route::get('/public-profile', [SalonPublicProfileController::class, 'show']);
    Route::put('/public-profile', [SalonPublicProfileController::class, 'update']);
});

/**
 * Surface PUBLIQUE — groupe isolé, sans auth ni middleware tenant.
 *
 * Le tenant est résolu par slug dans le contrôleur (`PublicTenantResolver`),
 * fail-closed 404 : salon non publié, incomplet, société suspendue ou feature
 * absente → même réponse, aucune énumération possible.
 */
Route::middleware(['throttle:shop-public'])
    ->prefix('public/salons')
    ->group(function (): void {
        Route::get('/{slug}', [SalonPublicController::class, 'show'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,119}')
            ->name('salon.public.show');

        Route::get('/{slug}/availability', [SalonPublicController::class, 'availability'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,119}')
            ->name('salon.public.availability');

        Route::post('/{slug}/bookings', [SalonPublicController::class, 'book'])
            ->where('slug', '[a-z0-9][a-z0-9\-]{0,119}')
            ->name('salon.public.book');
    });
