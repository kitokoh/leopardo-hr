<?php

declare(strict_types=1);

/**
 * Routes du module EVENTS (#10284 a #10290).
 *
 * Spec : docs/specifications/SOLUTION_EVENTS.md.
 *
 * Charge depuis routes/api.php a l'interieur du groupe /v1 (jamais de
 * re-prefixe `v1`).
 *
 * ## PUBLIQUE (sans compte)
 *
 * Groupe isole `throttle:shop-public`, aucun middleware tenant/utilisateur.
 * Resolution du tenant par slug via `event_public_links` + gardes
 * fail-closed (BOS-050) : societe suspendue/expiree, flag `events` coupe,
 * evenement brouillon/archive/annule ou slug inconnu -> **404 uniforme**.
 * C'est le canal « vitrine grand public » et « page publique par
 * evenement » du besoin client.
 *
 * ## PRIVEE (gestion tenant)
 *
 * Middlewares herites : throttle:api, auth:sanctum, token.refresh, tenant,
 * throttle:api-plan, puis `module.events` (fail-closed : tenant sans le
 * flag -> 403).
 *
 * On n'applique PAS `api.manager` sur tout le groupe : le jour J, un agent
 * a la porte doit pouvoir scanner un billet sans etre manager. Le controle
 * fin est fait par `EventPolicy` (gestion = principal/rh ; billetterie =
 * + manager ; check-in = tout collaborateur du tenant).
 */

use App\Modules\Events\Interfaces\Api\V1\Controllers\EventBudgetController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventCheckInController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventGuestController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventOrderController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventPublicController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventTaskController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventTicketTypeController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventVendorController;
use Illuminate\Support\Facades\Route;

// ── Publique (isolee, sans auth ni tenant) ────────────────────────────────
Route::middleware(['throttle:shop-public'])
    ->prefix('public/events')
    ->group(function (): void {
        // Vitrine grand public : annuaire des evenements publies.
        Route::get('/', [EventPublicController::class, 'index']);

        // Page publique d'un evenement.
        Route::get('/{slug}', [EventPublicController::class, 'show'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}');

        // Billetterie publique.
        Route::post('/{slug}/orders', [EventPublicController::class, 'storeOrder'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}');
        Route::get('/{slug}/orders/{reference}', [EventPublicController::class, 'showOrder'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}')
            ->where('reference', 'EV-[0-9]{4}-[A-Z0-9]{6}');

        // Reponse d'un invite (jeton opaque, jamais l'id).
        Route::post('/{slug}/rsvp/{token}', [EventPublicController::class, 'rsvp'])
            ->where('slug', '[A-Za-z0-9\-_]{1,160}')
            ->where('token', '[A-Za-z0-9]{16,64}');
    });

// ── Privee (gestion tenant) ───────────────────────────────────────────────
Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'module.events'])
    ->prefix('events')
    ->group(function (): void {
        // Evenements
        Route::get('/', [EventController::class, 'index']);
        Route::post('/', [EventController::class, 'store']);
        Route::get('/{event}', [EventController::class, 'show'])->whereNumber('event');
        Route::patch('/{event}', [EventController::class, 'update'])->whereNumber('event');
        Route::delete('/{event}', [EventController::class, 'destroy'])->whereNumber('event');

        // Cycle de vie : publication, depublication, archivage (fin d'evenement)
        Route::post('/{event}/publish', [EventController::class, 'publish'])->whereNumber('event');
        Route::post('/{event}/unpublish', [EventController::class, 'unpublish'])->whereNumber('event');
        Route::post('/{event}/archive', [EventController::class, 'archive'])->whereNumber('event');

        // Tableau de bord de l'organisateur
        Route::get('/{event}/stats', [EventController::class, 'stats'])->whereNumber('event');

        // Billetterie : types de billets
        Route::get('/{event}/ticket-types', [EventTicketTypeController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/ticket-types', [EventTicketTypeController::class, 'store'])->whereNumber('event');
        Route::patch('/{event}/ticket-types/{ticketType}', [EventTicketTypeController::class, 'update'])
            ->whereNumber('event')->whereNumber('ticketType');
        Route::delete('/{event}/ticket-types/{ticketType}', [EventTicketTypeController::class, 'destroy'])
            ->whereNumber('event')->whereNumber('ticketType');

        // Billetterie : commandes et emission
        Route::get('/{event}/orders', [EventOrderController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/orders', [EventOrderController::class, 'store'])->whereNumber('event');
        Route::post('/{event}/orders/{order}/mark-paid', [EventOrderController::class, 'markPaid'])
            ->whereNumber('event')->whereNumber('order');
        Route::post('/{event}/orders/{order}/cancel', [EventOrderController::class, 'cancel'])
            ->whereNumber('event')->whereNumber('order');
        Route::get('/{event}/tickets', [EventOrderController::class, 'tickets'])->whereNumber('event');

        // Controle d'acces a l'entree
        Route::post('/{event}/check-ins', [EventCheckInController::class, 'store'])->whereNumber('event');
        Route::get('/{event}/check-ins', [EventCheckInController::class, 'index'])->whereNumber('event');

        // Invites & RSVP
        Route::get('/{event}/guests', [EventGuestController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/guests', [EventGuestController::class, 'store'])->whereNumber('event');
        Route::post('/{event}/guests/import', [EventGuestController::class, 'import'])->whereNumber('event');
        Route::patch('/{event}/guests/{guest}', [EventGuestController::class, 'update'])
            ->whereNumber('event')->whereNumber('guest');
        Route::delete('/{event}/guests/{guest}', [EventGuestController::class, 'destroy'])
            ->whereNumber('event')->whereNumber('guest');

        // Checklist de production
        Route::get('/{event}/tasks', [EventTaskController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/tasks', [EventTaskController::class, 'store'])->whereNumber('event');
        Route::patch('/{event}/tasks/{task}', [EventTaskController::class, 'update'])
            ->whereNumber('event')->whereNumber('task');
        Route::delete('/{event}/tasks/{task}', [EventTaskController::class, 'destroy'])
            ->whereNumber('event')->whereNumber('task');

        // Budget
        Route::get('/{event}/budget-lines', [EventBudgetController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/budget-lines', [EventBudgetController::class, 'store'])->whereNumber('event');
        Route::patch('/{event}/budget-lines/{budgetLine}', [EventBudgetController::class, 'update'])
            ->whereNumber('event')->whereNumber('budgetLine');
        Route::delete('/{event}/budget-lines/{budgetLine}', [EventBudgetController::class, 'destroy'])
            ->whereNumber('event')->whereNumber('budgetLine');

        // Prestataires
        Route::get('/{event}/vendors', [EventVendorController::class, 'index'])->whereNumber('event');
        Route::post('/{event}/vendors', [EventVendorController::class, 'store'])->whereNumber('event');
        Route::patch('/{event}/vendors/{vendor}', [EventVendorController::class, 'update'])
            ->whereNumber('event')->whereNumber('vendor');
        Route::delete('/{event}/vendors/{vendor}', [EventVendorController::class, 'destroy'])
            ->whereNumber('event')->whereNumber('vendor');
    });
