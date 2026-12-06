<?php

declare(strict_types=1);

/**
 * Routes du module CRM client (tenant) — issues #5714 (import CSV), #5717
 * (conversion leads), #5718 (déduplication), #5722 (consentements), #5723
 * (segments), #5724 (campagnes), #5725/#5727/#5728/#5729 (canaux, imports).
 *
 * Le CRM client est strictement séparé du CRM commercial Leopardo
 * (ADR-CRM-002) : toutes les routes vivent sous /api/v1/crm/* dans le
 * groupe authentifié tenant, protégées par Policies + contexte tenant.
 * RBAC : lecture = tout manager du tenant (`api.manager`), écritures =
 * `principal`/`marketing`. Isolation tenant BelongsToCompany (fail-closed
 * #3727).
 */

use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmActivityController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmAutomationController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmCampaignController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmChannelController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmConsentController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmDashboardController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmDedupController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmDirectoryController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmDirectoryWriteController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmEmailController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmEmailWebhookController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmExportController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmImportController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmLeadController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmOpportunityController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmSearchController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmSegmentController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmTaskController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmTimelineController;
use App\Modules\CRM\Interfaces\Api\V1\Controllers\CrmWhatsAppWebhookController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

// ── Webhooks fournisseur (publics, signature HMAC, fail-closed) ─────────────
Route::middleware(['throttle:webhooks-inbound'])->group(function (): void {
    Route::get('/crm/webhooks/whatsapp', [CrmWhatsAppWebhookController::class, 'verify']);
    Route::post('/crm/webhooks/whatsapp', [CrmWhatsAppWebhookController::class, 'handle']);
});

// ── Canaux de communication CRM (tenant, managers principal/rh) ─────────────
Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan', 'api.manager:principal,rh,module:crm'])
    ->prefix('crm')
    ->group(function (): void {
        Route::get('/channels', [CrmChannelController::class, 'index']);
        Route::post('/channels', [CrmChannelController::class, 'store']);
        // #10331 — `crm_channels.id` est un UUID : sans contrainte, un segment
        // non-UUID (`/channels/email/messages`, qui ressemble à un slug de canal)
        // partait en SQL et PostgreSQL levait SQLSTATE[22P02] → 500. `whereUuid`
        // fait qu'un identifiant non-UUID ne correspond à aucune route → 404.
        Route::patch('/channels/{channel}', [CrmChannelController::class, 'update'])->whereUuid('channel');
        Route::post('/channels/{channel}/send', [CrmChannelController::class, 'send'])->whereUuid('channel');
        Route::get('/channels/{channel}/messages', [CrmChannelController::class, 'messages'])->whereUuid('channel');
        Route::get('/channels/{channel}/conversations', [CrmChannelController::class, 'conversations'])->whereUuid('channel');
        Route::get('/channels/{channel}/observability', [CrmChannelController::class, 'observability'])->whereUuid('channel');
        // ── Automatisations CRM (#5728) ─────────────────────────────────────────
        Route::get('/automations', [CrmAutomationController::class, 'index']);
        Route::post('/automations', [CrmAutomationController::class, 'store']);
        Route::get('/automations/{automation}', [CrmAutomationController::class, 'show']);
        Route::put('/automations/{automation}', [CrmAutomationController::class, 'update']);
        Route::delete('/automations/{automation}', [CrmAutomationController::class, 'destroy']);
        Route::post('/automations/{automation}/activate', [CrmAutomationController::class, 'activate']);
        Route::post('/automations/{automation}/pause', [CrmAutomationController::class, 'pause']);
        Route::post('/automations/{automation}/simulate', [CrmAutomationController::class, 'simulate']);
        Route::get('/automations/{automation}/runs', [CrmAutomationController::class, 'runs']);
        Route::post('/automations/emergency-stop', [CrmAutomationController::class, 'emergencyStop']);
        Route::post('/automations/events/{event}', [CrmAutomationController::class, 'dispatch']);
    });

ModuleRoutes::tenantModule('crm', function (): void {
    // ── Exports asynchrones + read models (#5729) ─────────────────────────────
    Route::get('/exports', [CrmExportController::class, 'index']);
    Route::post('/exports', [CrmExportController::class, 'store']);
    Route::get('/exports/{export}', [CrmExportController::class, 'show']);
    Route::get('/exports/{export}/download', [CrmExportController::class, 'download']);
    Route::get('/read-models', [CrmExportController::class, 'readModels']);

    // ── Import CSV (issue #5714) ─────────────────────────────────────────────
    Route::post('/imports', [CrmImportController::class, 'store']);
    Route::post('/imports/preview', [CrmImportController::class, 'store']);
    Route::get('/imports/{crmImport}', [CrmImportController::class, 'show']);
    Route::post('/imports/{crmImport}/commit', [CrmImportController::class, 'commit']);
    Route::post('/imports/{crmImport}/cancel', [CrmImportController::class, 'cancel']);

    // ── Leads (issue #5717) ──────────────────────────────────────────────────
    Route::post('/leads/{crmLead}/convert', [CrmLeadController::class, 'convert']);

    // ── Déduplication & fusion supervisée (issue #5718) ──────────────────────
    Route::get('/dedup/suggestions', [CrmDedupController::class, 'suggestions']);
    Route::get('/duplicates/suggestions', [CrmDedupController::class, 'suggestions']);
    Route::get('/merge/preview', [CrmDedupController::class, 'preview']);
    Route::post('/merge', [CrmDedupController::class, 'merge']);

    // ── Canal email (#5726) ──────────────────────────────────────────────────
    Route::middleware('api.manager:principal,marketing,module:crm')->group(function (): void {
        Route::post('/email/transactional', [CrmEmailController::class, 'sendTransactional']);
        Route::post('/email/marketing', [CrmEmailController::class, 'sendMarketing']);
    });
    // ── Campagnes marketing (#5724) ──────────────────────────────────────────
    Route::middleware('api.manager:module:crm')->group(function (): void {
        Route::get('/campaigns', [CrmCampaignController::class, 'index']);
        Route::get('/campaigns/{campaign}', [CrmCampaignController::class, 'show'])->whereNumber('campaign');
        Route::get('/campaigns/{campaign}/report', [CrmCampaignController::class, 'report'])->whereNumber('campaign');
    });

    Route::middleware('api.manager:principal,marketing,module:crm')->group(function (): void {
        Route::post('/campaigns', [CrmCampaignController::class, 'store']);
        Route::put('/campaigns/{campaign}', [CrmCampaignController::class, 'update'])->whereNumber('campaign');
        Route::delete('/campaigns/{campaign}', [CrmCampaignController::class, 'destroy'])->whereNumber('campaign');
        Route::post('/campaigns/{campaign}/start', [CrmCampaignController::class, 'start'])->whereNumber('campaign');
        Route::post('/campaigns/{campaign}/pause', [CrmCampaignController::class, 'pause'])->whereNumber('campaign');
        Route::post('/campaigns/{campaign}/resume', [CrmCampaignController::class, 'resume'])->whereNumber('campaign');
        Route::post('/campaigns/{campaign}/cancel', [CrmCampaignController::class, 'cancel'])->whereNumber('campaign');
        Route::post('/campaigns/{campaign}/finish', [CrmCampaignController::class, 'finish'])->whereNumber('campaign');
    });

    // ── Répertoire CRM — listes paginées tenant (#5712/#6977) ────────────────
    // Consommées par le dashboard client web (`/crm/leads|accounts|contacts|
    // pipeline`) ; lecture = managers du tenant (RBAC ADR-CRM-002).
    Route::middleware('api.manager:module:crm')->group(function (): void {
        Route::get('/leads', [CrmDirectoryController::class, 'leads']);
        Route::post('/leads', [CrmDirectoryWriteController::class, 'storeLead']);
        Route::get('/leads/{lead}', [CrmDirectoryWriteController::class, 'showLead'])->whereNumber('lead');
        Route::put('/leads/{lead}', [CrmDirectoryWriteController::class, 'updateLead'])->whereNumber('lead');

        Route::get('/accounts', [CrmDirectoryController::class, 'accounts']);
        Route::post('/accounts', [CrmDirectoryWriteController::class, 'storeAccount']);
        Route::get('/accounts/{account}', [CrmDirectoryWriteController::class, 'showAccount'])->whereNumber('account');

        Route::get('/contacts', [CrmDirectoryController::class, 'contacts']);
        Route::post('/contacts', [CrmDirectoryWriteController::class, 'storeContact']);
        Route::get('/contacts/{contact}', [CrmDirectoryWriteController::class, 'showContact'])->whereNumber('contact');

        Route::get('/opportunities', [CrmDirectoryController::class, 'opportunities']);

        // #9780/#9790 — LE chemin d'ecriture qui manquait. `GET /opportunities`
        // existait (kanban par stage) mais AUCUNE route ne changeait `stage` :
        // le pipeline etait en lecture seule, une affaire convertie restait
        // figee et rien ne pouvait etre marque gagne ou perdu.
        //
        // RBAC : `principal` et `marketing` — les deux seules valeurs de
        // `employees.manager_role` qui portent le commercial dans le depot.
        // `commercial` n'existe pas dans l'enum : le declarer ici refuserait
        // l'acces a tout le monde en 403. Un lecteur ne deplace pas une
        // affaire, et `won`/`lost` constatent du CA.
        Route::patch('/opportunities/{opportunity}/stage', [CrmOpportunityController::class, 'transitionStage'])
            ->whereNumber('opportunity')
            ->middleware('api.manager:principal,marketing,module:crm');
    });

    // ── Consentements et préférences de communication (#5722) ───────────────
    Route::middleware('api.manager:module:crm')->group(function (): void {
        Route::get('/consents', [CrmConsentController::class, 'index']);
        Route::get('/consents/{consent}', [CrmConsentController::class, 'show'])->whereNumber('consent');
    });

    Route::middleware('api.manager:principal,marketing,module:crm')->group(function (): void {
        Route::post('/consents', [CrmConsentController::class, 'store']);
        Route::post('/consents/{consent}/revoke', [CrmConsentController::class, 'revoke'])->whereNumber('consent');
    });

    // ── Segments CRM (#5723) ─────────────────────────────────────────────────
    Route::middleware('api.manager:module:crm')->group(function (): void {
        Route::get('/segments', [CrmSegmentController::class, 'index']);
        Route::get('/segments/{segment}', [CrmSegmentController::class, 'show'])->whereNumber('segment');
        Route::get('/segments/{segment}/members', [CrmSegmentController::class, 'members'])->whereNumber('segment');
    });

    Route::middleware('api.manager:principal,marketing,module:crm')->group(function (): void {
        Route::post('/segments', [CrmSegmentController::class, 'store']);
        Route::put('/segments/{segment}', [CrmSegmentController::class, 'update'])->whereNumber('segment');
        Route::delete('/segments/{segment}', [CrmSegmentController::class, 'destroy'])->whereNumber('segment');
        Route::post('/segments/{segment}/rebuild', [CrmSegmentController::class, 'rebuild'])->whereNumber('segment');
    });
    // ── Recherche tenant-scoped accounts/contacts (#5719) ─────────────────────
    Route::get('/search', [CrmSearchController::class, 'index']);
    // ── Dashboard pipeline & qualité (#5721) ────────────────────────────────
    Route::get('/dashboard/pipeline', [CrmDashboardController::class, 'pipeline']);
    Route::get('/dashboard/quality', [CrmDashboardController::class, 'quality']);

    // ── Journal d'activités tenant (#5720) ────────────────────────────────
    // Contrat documenté (CRM_API_MATRICE_TENANT_PLATFORM §2.5) mais jamais
    // routé : `/crm/activities` renvoyait 404 alors que la timeline par
    // account existait. Append-only : aucune route de mutation.
    Route::middleware('api.manager:principal,rh,marketing,module:crm')->group(function (): void {
        Route::get('/activities', [CrmActivityController::class, 'index']);
        Route::post('/activities', [CrmActivityController::class, 'store']);
    });

    // ── Tâches, timeline (#5720) ──────────────────────────────────────────────
    Route::middleware('api.manager:principal,rh,marketing,module:crm')->group(function (): void {
        // RBAC de ROUTE (#8930) : ces huit routes étaient déclarées dans le
        // groupe sans `api.manager`, donc sans contrôle de rôle — un employé
        // ordinaire atteignait le CRUD des tâches et recevait 200 au lieu de
        // 403. La Policy reste la seconde barrière (elle autorise l'assigné
        // sur SA tâche, et réserve la suppression aux rôles CRM) ; le
        // middleware applique la première, comme sur consents/segments.
        Route::get('/tasks', [CrmTaskController::class, 'index']);
        Route::post('/tasks', [CrmTaskController::class, 'store']);
        Route::get('/tasks/{task}', [CrmTaskController::class, 'show'])->whereNumber('task');
        Route::patch('/tasks/{task}', [CrmTaskController::class, 'update'])->whereNumber('task');
        Route::post('/tasks/{task}/complete', [CrmTaskController::class, 'complete'])->whereNumber('task');
        Route::post('/tasks/{task}/reopen', [CrmTaskController::class, 'reopen'])->whereNumber('task');
        Route::delete('/tasks/{task}', [CrmTaskController::class, 'destroy'])->whereNumber('task');
        Route::get('/accounts/{account}/timeline', [CrmTimelineController::class, 'index'])->whereNumber('account');
    });

});

// Endpoints publics du canal email : webhook provider (secret partagé) et
// désabonnement (jeton signé) — volontairement hors auth:sanctum/tenant.
Route::middleware(['throttle:api'])
    ->prefix('crm')
    ->group(function (): void {
        Route::post('/email/webhook', [CrmEmailWebhookController::class, 'handle']);
        Route::post('/email/unsubscribe', [CrmEmailController::class, 'unsubscribe']);
    });
