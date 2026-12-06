<?php

declare(strict_types=1);

/**
 * Routes PUBLIQUES de la verticale Salon — issue #10240.
 *
 * Chargé depuis routes/api.php à l'intérieur du groupe /v1. Aucune
 * authentification, aucun middleware tenant : le salon est résolu par son
 * slug public dans le contrôleur (404 fail-closed).
 *
 * URLs réelles :
 *   GET  /api/v1/public/salon/{slug}
 *   GET  /api/v1/public/salon/{slug}/availability
 *   POST /api/v1/public/salon/{slug}/appointments
 */

use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonOnboardingController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonPublicController;
use Illuminate\Support\Facades\Route;

// Rattachement d'un compte connecté au salon (attribution des rôles).
Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('public/salon')
    ->group(function (): void {
        Route::post('/{slug}/join', [SalonOnboardingController::class, 'join'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->name('salon.public.join');
    });

Route::middleware(['throttle:shop-public'])
    ->prefix('public/salon')
    ->group(function (): void {
        Route::get('/{slug}', [SalonPublicController::class, 'show'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->name('salon.public.show');

        Route::get('/{slug}/availability', [SalonPublicController::class, 'availability'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->name('salon.public.availability');

        Route::post('/{slug}/appointments', [SalonPublicController::class, 'store'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->middleware('throttle:auth-sensitive')
            ->name('salon.public.appointments.store');
    });
