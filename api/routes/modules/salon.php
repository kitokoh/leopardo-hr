<?php

declare(strict_types=1);

/**
 * Routes de la verticale Salon — issues #10241 (espace client) et #10242
 * (espace salon).
 *
 * Deux surfaces, deux guards :
 *   - `/salon/me/*`  : guard `user_api` (clientèle) — le client ne voit que
 *     ses propres rendez-vous ;
 *   - `/salon/*`     : guard `sanctum` + middleware tenant (équipe du salon).
 *
 * Le salon est identifié par son slug dans les routes client (un compte
 * public n'appartient à aucun tenant) ; les routes d'équipe utilisent le
 * tenant du profil employé.
 */

use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonClientController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonDashboardController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonSettingsController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

// ── Espace CLIENT (guard user_api) ─────────────────────────────────────────
Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('salon/me')
    ->group(function (): void {
        // Salons du client (résolution du salon courant sans slug dans l'URL).
        Route::get('/salons', [SalonClientController::class, 'salons']);
        Route::get('/{slug}/context', [SalonClientController::class, 'context'])
            ->where('slug', '[a-z0-9-]{1,80}');
        Route::get('/{slug}/appointments', [SalonClientController::class, 'appointments'])
            ->where('slug', '[a-z0-9-]{1,80}');
        Route::post('/{slug}/appointments/{appointment}/cancel', [SalonClientController::class, 'cancel'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->whereNumber('appointment');
        Route::post('/{slug}/appointments/{appointment}/reschedule', [SalonClientController::class, 'reschedule'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->whereNumber('appointment');
        Route::get('/{slug}/appointments/{appointment}/slots', [SalonClientController::class, 'rescheduleSlots'])
            ->where('slug', '[a-z0-9-]{1,80}')
            ->whereNumber('appointment');
        Route::get('/{slug}/profile', [SalonClientController::class, 'profile'])
            ->where('slug', '[a-z0-9-]{1,80}');
        Route::put('/{slug}/profile', [SalonClientController::class, 'updateProfile'])
            ->where('slug', '[a-z0-9-]{1,80}');
    });

// ── Espace SALON (guard sanctum + tenant) ──────────────────────────────────
ModuleRoutes::tenantModuleWith('salon', ['module.salon'], function (): void {
    // Tableau de bord & agenda
    Route::get('/dashboard', [SalonDashboardController::class, 'index']);
    Route::get('/agenda', [SalonDashboardController::class, 'agenda']);
    Route::post('/appointments', [SalonDashboardController::class, 'storeAppointment']);
    Route::post('/appointments/{appointment}/status', [SalonDashboardController::class, 'transitionAppointment'])
        ->whereNumber('appointment');
    Route::post('/appointments/{appointment}/reschedule', [SalonDashboardController::class, 'rescheduleAppointment'])
        ->whereNumber('appointment');

    // Clients
    Route::get('/clients', [SalonDashboardController::class, 'clients']);
    Route::get('/clients/{client}', [SalonDashboardController::class, 'clientDetail'])->whereNumber('client');
    Route::post('/clients/{client}/notes', [SalonDashboardController::class, 'storeClientNote'])->whereNumber('client');

    // Prestations
    Route::get('/services', [SalonSettingsController::class, 'services']);
    Route::post('/services', [SalonSettingsController::class, 'storeService']);
    Route::put('/services/{service}', [SalonSettingsController::class, 'updateService'])->whereNumber('service');
    Route::delete('/services/{service}', [SalonSettingsController::class, 'destroyService'])->whereNumber('service');

    // Équipe & invitations
    Route::get('/staff', [SalonSettingsController::class, 'staff']);
    Route::post('/staff', [SalonSettingsController::class, 'storeStaff']);
    Route::put('/staff/{staff}', [SalonSettingsController::class, 'updateStaff'])->whereNumber('staff');
    Route::delete('/staff/{staff}', [SalonSettingsController::class, 'destroyStaff'])->whereNumber('staff');

    Route::get('/invites', [SalonSettingsController::class, 'invites']);
    Route::post('/invites', [SalonSettingsController::class, 'storeInvite']);
    Route::delete('/invites/{invite}', [SalonSettingsController::class, 'destroyInvite'])->whereNumber('invite');

    // Horaires & congés
    Route::get('/hours', [SalonSettingsController::class, 'hours']);
    Route::put('/hours', [SalonSettingsController::class, 'updateHours']);

    Route::get('/time-off', [SalonSettingsController::class, 'timeOff']);
    Route::post('/time-off', [SalonSettingsController::class, 'storeTimeOff']);
    Route::delete('/time-off/{timeOff}', [SalonSettingsController::class, 'destroyTimeOff'])->whereNumber('timeOff');

    // Réglages du salon
    Route::get('/settings', [SalonDashboardController::class, 'settings']);
    Route::put('/settings', [SalonDashboardController::class, 'updateSettings']);
});
