<?php

/**
 * Routes Billing, Onboarding & Feature Flags — Sprint 13-14.
 *
 * RBAC:
 *   - Billing: principal only (subscription, invoices, upgrade/cancel)
 *   - Onboarding setup: all managers (checklist)
 *   - Feature flags read: all authenticated
 *   - Feature flags write: principal only
 */

use App\Modules\Billing\Interfaces\Api\V1\Controllers\AiCreditController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\BillingCollectionController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\BillingController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\FeatureFlagController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\GrowthAdminController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PartnerDashboardController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\TenantPaymentProfileController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\OnboardingStateController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\OnboardingStepController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

// ── Authenticated routes ──────────────────────────────────────────────────────
ModuleRoutes::tenantModule('', function (): void {

    // Onboarding Steps — tous les utilisateurs authentifiés du tenant
    // (l'app Employee complète son onboarding : T118 — plus de 403
    // api.manager pour un employé non-manager).
    Route::get('/onboarding-setup/checklist', [OnboardingStepController::class, 'checklist']);
    Route::get('/onboarding-setup/progress', [OnboardingStepController::class, 'progress']);

    // BOS-O-06 / #8627 — état de REPRISE du parcours (`current_step` mobile +
    // `furthest_step` monotone), distinct de la checklist qui ne décrit que la
    // complétion. Lecture ouverte au tenant ; l'écriture (déclarer son étape
    // courante, y compris un retour en arrière) reste réservée aux managers
    // comme les autres mutations d'état d'onboarding (#3430).
    Route::get('/onboarding-setup/state', [OnboardingStateController::class, 'show']);
    Route::patch('/onboarding-setup/state', [OnboardingStateController::class, 'update'])
        ->middleware('api.manager');
    // #3430 : écritures d'état company-level réservées aux managers (api.manager) —
    // un employé simple ne peut plus falsifier le progrès d'onboarding de l'entreprise.
    Route::post('/onboarding-setup/{stepKey}/complete', [OnboardingStepController::class, 'complete'])
        ->middleware('api.manager');
    // #4930 : action métier → POST ; PATCH déprécié conservé (rétrocompatibilité).
    Route::patch('/onboarding-setup/{stepKey}/complete', [OnboardingStepController::class, 'complete'])
        ->middleware('api.manager');
    Route::post('/onboarding-setup/{stepKey}/skip', [OnboardingStepController::class, 'skip'])
        ->middleware('api.manager');
    Route::patch('/onboarding-setup/{stepKey}/skip', [OnboardingStepController::class, 'skip'])
        ->middleware('api.manager');

    // Feature Flags — read for all (la mise à jour de la matrice est réservée à
    // l'administration plateforme ; l'endpoint PUT #3892 n'a jamais été implémenté
    // et renvoyait 403 en dur — retiré du contrat).
    Route::get('/feature-flags/matrix', [FeatureFlagController::class, 'matrix']);
    Route::get('/feature-flags/check/{featureKey}', [FeatureFlagController::class, 'check']);

    // Billing — principal only ; LECTURE délégable par grant `billing_view`
    // (#7761, spec §3.1) : un collaborateur délégué consulte l'abonnement et
    // les factures. Les changements de plan passent par un checkout avec
    // paiement confirmé; l'annulation Stripe passe par son portail.
    Route::middleware('api.manager:principal,module:billing_view')->group(function (): void {
        Route::get('/billing/subscription', [BillingController::class, 'subscription']);
        Route::get('/billing/invoices', [BillingController::class, 'invoices']);
        Route::get('/billing/invoices/{id}', [BillingController::class, 'showInvoice'])->whereNumber('id');
        // #4931 : GET idempotent accepté — génération PDF pure (aucune écriture).
        Route::get('/billing/invoices/{id}/pdf', [BillingController::class, 'invoicePdf'])->whereNumber('id');
    });

    Route::middleware('api.manager:principal')->group(function (): void {
        // Compatibilité des anciens clients : upgrade/renew répondent 409 et
        // n'activent jamais de plan sans preuve de paiement. Les nouveaux
        // clients utilisent checkout; Stripe est résilié via son portail.
        Route::post('/billing/subscription/upgrade', [BillingController::class, 'upgrade']);
        Route::post('/billing/subscription/cancel', [BillingController::class, 'cancel']);
        Route::post('/billing/subscription/renew', [BillingController::class, 'renew']);

        // Stripe Checkout & Portal
        Route::post('/billing/checkout', [BillingController::class, 'createCheckoutSession']);
        // #4931 : customerPortal CRÉE une session Stripe (effet de bord) →
        // POST, jamais GET. La réponse reste la même (URL du portal).
        Route::post('/billing/portal', [BillingController::class, 'customerPortal']);

        // #7727 (BC-21) — profils de paiement du tenant (« Encaissements ») :
        // clés PSP propres / IBAN / mobile money. Secrets write-only chiffrés,
        // masques en lecture ; le profil stripe_keys ACTIF route les
        // encaissements Accounting vers le compte DU TENANT.
        Route::get('/billing/payment-profiles', [TenantPaymentProfileController::class, 'index']);
        Route::post('/billing/payment-profiles', [TenantPaymentProfileController::class, 'store']);
        Route::put('/billing/payment-profiles/{id}', [TenantPaymentProfileController::class, 'update'])->whereNumber('id');
        Route::post('/billing/payment-profiles/{id}/activate', [TenantPaymentProfileController::class, 'activate'])->whereNumber('id');
        Route::delete('/billing/payment-profiles/{id}', [TenantPaymentProfileController::class, 'destroy'])->whereNumber('id');

        // #7863 — encaissements enregistrés au local (espèces / TPE au
        // comptoir) : confirmation manuelle d'un encaissement hors PSP
        // (montant, devise, mode, note, date) + listing paginé. Même périmètre
        // RBAC que les profils de paiement (principal only), isolation tenant
        // par BelongsToCompany.
        Route::get('/billing/collections', [BillingCollectionController::class, 'index']);
        Route::post('/billing/collections', [BillingCollectionController::class, 'store']);

        // Crédits IA achetables (#7764, spec MISSION_ESPACE_CLIENT §3.4) —
        // achat FACULTATIF de packs de tokens, visible uniquement dans
        // l'espace Facturation (principal only, comme le reste de /billing).
        Route::get('/billing/ai-credits', [AiCreditController::class, 'index']);
        Route::post('/billing/ai-credits/checkout', [AiCreditController::class, 'checkout']);
    });
});

// ── Programme partenaires (BOS-026 / #8220) ────────────────────────────────
// Le module `Growth` est absorbé par `Billing` : il ne portait aucun modèle
// propre, tous les `Partner*` vivent déjà dans `App\Modules\Billing\Domain\Models`.
// Les routes sont reprises À L'IDENTIQUE (chemins, middlewares, contrôleurs)
// pour ne casser aucun client : seule la propriété du module change.

// Espace Partenaire (Web Client)
// Access via the main dashboard requires the sanctum guard (Employee token).
Route::prefix('growth')->group(function () {
    // Issue #2622 + #2635 : isolation tenant obligatoire (cross-tenant = 404) +
    // alignement sur le groupe standard (token.refresh + throttle:api-plan).
    ModuleRoutes::tenantModule('partner', function (): void {
        Route::post('/apply', [PartnerDashboardController::class, 'apply']);
        Route::post('/payout', [PartnerDashboardController::class, 'requestPayout']);
        Route::get('/dashboard', [PartnerDashboardController::class, 'dashboard']);
        Route::get('/stats', [PartnerDashboardController::class, 'stats']);
        Route::get('/companies', [PartnerDashboardController::class, 'referredCompanies']);
    });
});

// Espace Administration (Super Admin)
// QA #3000 : throttle aligné sur les autres groupes plateforme (api.php:264).
//
// #8523 (gotcha 7) — CE GROUPE N'AVAIT AUCUNE PERMISSION FINE : être
// authentifié comme SuperAdmin suffisait pour changer un taux de commission,
// approuver un partenariat ou marquer un versement comme payé. Tous les autres
// groupes `platform/*` (plans, companies, webhooks…) passent par
// `platform.permission:<perm>` (cf. api.php) ; growth était le trou.
//
// Matrice retenue (alignée sur PlatformRole::permissions()) :
//   - lecture (`partners`, `payouts`, `history`) → `billing.view`
//   - mutation (taux, dossier, statut de versement) → `billing.manage`
// `billing.*` est portée par finance / admin / super_admin et par AUCUN des
// rôles support / ops / marketing : c'est le bon périmètre, car un taux de
// commission et un versement sont des actes financiers.
// Issue #9810 — `platform.mfa` était ABSENT de ce groupe alors que les deux
// groupes `platform` et `admin` de `routes/api.php` le portent. Un super-admin
// sans second facteur passait donc ici — sur des actes FINANCIERS (taux de
// commission, statut de versement). La garde `check-platform-mfa-coverage.py`
// empêche désormais la récidive sur tout nouveau groupe `auth:super_admin_api`.
Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive'])->prefix('platform/growth')->group(function () {
    Route::get('/partners', [GrowthAdminController::class, 'partners'])->middleware('platform.permission:billing.view');
    Route::patch('/partners/{partner}/rate', [GrowthAdminController::class, 'updateRate'])->middleware('platform.permission:billing.manage');
    Route::patch('/partners/{partner}/application', [GrowthAdminController::class, 'updateApplicationStatus'])->middleware('platform.permission:billing.manage');
    Route::get('/payouts', [GrowthAdminController::class, 'payouts'])->middleware('platform.permission:billing.view');
    Route::patch('/payouts/{payout}', [GrowthAdminController::class, 'updatePayoutStatus'])->middleware('platform.permission:billing.manage');
    Route::get('/history', [GrowthAdminController::class, 'history'])->middleware('platform.permission:billing.view');
});
