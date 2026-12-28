<?php

use App\AI\Interfaces\Api\V1\Controllers\VoiceController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\AuthController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\LoginCodeController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\PasswordResetController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\PlatformAuthController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\PlatformIdentityProviderSettingsController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\PlatformPasswordResetController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\PlatformSsoController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\TenantContextController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\TwoFactorAuthController;
use App\Core\Feature\Interfaces\Api\V1\Controllers\FeatureManifestController;
use App\Http\Controllers\Web\PlatformCompanyController;
use App\Modules\Accounting\Interfaces\Api\V1\Controllers\AccountingPaymentWebhookController;
use App\Modules\Attendance\Interfaces\Api\V1\Controllers\BiometricEnrollmentController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\CompanyRequestController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PaymentWebhookController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PlatformCompanySubscriptionController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PlatformPaymentGatewayController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PlatformPlanAdminController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\PlatformPlanController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\SelfServiceTrialController;
use App\Modules\Billing\Interfaces\Api\V1\Controllers\StripeWebhookController;
use App\Modules\EdgeSync\Interfaces\Api\V1\Controllers\EdgeNodeController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\CompanyBankingController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\CompanyBrandingController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\CompanyModuleController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\CompanyProfileController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\PrivacyController;
use App\Modules\Marketing\Interfaces\Api\V1\Controllers\AcquisitionFunnelEventController;
use App\Modules\Marketing\Interfaces\Api\V1\Controllers\MarketingLeadController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\EmailBounceWebhookController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\NotificationPreferenceController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\DemoDataController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\LeaOnboardingController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\OnboardingChecklistController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\OnboardingController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\SetupInterviewController;
use App\Modules\Onboarding\Interfaces\Api\V1\Controllers\WelcomeScreenController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\IslamicCalendarController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\PayrollAuditController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\PayrollSimulationController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\PublicHolidayController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\RateValidationAdminController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\SocialContributionAdminController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\TaxSlabAdminController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\ClientEventController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\CommunicationAnalyticsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\DemoUserController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\EstablishmentsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\HealthController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\LaunchReadinessController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\MetricsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAccountBanController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAcquisitionFunnelController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAdminAiConversationController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAdminDashboardController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAdminFleetAlertController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAdminTrainingController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAdminWebhookController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAiMonitoringController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAiSettingsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformAnnouncementController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCompanyDeletionController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCompanyFeatureController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCompanyHealthController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCompanyRequestController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCountryDefaultsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformCrmPipelineController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformDiscoverySettingsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformEmailTemplateController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformFeatureKillSwitchController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformHrReportController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformImpersonationController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformMarketingLeadController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformMarketingOAuthConfigController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformMetricsOverviewController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformNotificationObservabilityController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformProvisioningController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformSolutionSurveyStatsController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformSupportTicketController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformTeamController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformUserController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformUsersController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PublicContactRequestController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\PublicDiscoveryController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\QueueObservabilityController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\SupportedCountryController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\SupportTicketController;
use App\Modules\Platform\Interfaces\Api\V1\Controllers\TranslationCatalogController;
use App\Modules\Recruitment\Interfaces\Api\V1\Controllers\CandidateApplicationController;
use App\Modules\Recruitment\Interfaces\Api\V1\Controllers\CandidateApplicationTrackingController;
use App\Modules\Recruitment\Interfaces\Api\V1\Controllers\PublicCareerController;
use App\Modules\Recruitment\Interfaces\Api\V1\Controllers\PublicCareersDirectoryController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantDeliveryAppWebhookController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantKioskController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPaymentCallbackController;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicShopController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCarrierSyncController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelCustomerAccountController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelMarketplaceController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPaymentController;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelPublicShopController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxCommercialSettingsController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

// Edge routes are now registered by EdgeSyncServiceProvider

// #7666 — alias de supervision NON versionné : les sondes externes
// (UptimeRobot, Better Uptime, intégrateurs qui testent l'API à la main)
// essaient d'abord `/api/health` par convention — vérifié 404 en prod le
// 2026-09-19, elles concluaient « API morte » alors qu'elle était up.
// `/api/v1/health` reste la route canonique (Render `healthCheckPath`,
// docs/ops/HEALTH_ENDPOINTS.md) ; cet alias sert la MÊME sonde, même
// throttle. `ApiVersionMiddleware` l'accepte (segment 2 non `v\d+` →
// version courante v1).
Route::get('/health', HealthController::class)->middleware('throttle:60,1');

Route::prefix('v1')->group(function (): void {
    // Sonde live+ready : DB + Redis + storage. Consommee par Render (deploy hook)
    // et la supervision externe. 503 si la DB tombe, 200 sinon (Redis et storage
    // peuvent etre degrades sans bloquer l'API).
    Route::get('/health', HealthController::class)->middleware('throttle:60,1');
    Route::get('/health/live', [HealthController::class, 'live'])->middleware('throttle:60,1');
    Route::get('/health/ready', [HealthController::class, 'ready'])->middleware('throttle:60,1');
    // #10398 — sonde FRAÎCHE (mail incluse), réservée aux super admins : le
    // chemin chaud de `/ready` lit un verdict mis en cache 30 s.
    Route::get('/health/diagnostics', [HealthController::class, 'diagnostics'])->middleware('throttle:60,1');
    // Platform-wide metrics (versions PHP/Laravel, drivers, tenant/employee
    // counts) are business intelligence + version fingerprinting material:
    // they must not be served anonymously. See issue #1466.
    Route::get('/metrics', MetricsController::class)
        ->middleware(['auth:super_admin_api', 'throttle:metrics']);

    // Issue #5616 — Serve TTS audio via URL signée temporaire (sans auth Sanctum).
    // La route est protégée par la signature Laravel (hasValidRelativeSignature),
    // TTL = VoiceController::TTS_URL_TTL_SECONDS (60 s).
    Route::get('/voice/tts/{filename}', [VoiceController::class, 'serveTts'])
        ->name('tts.serve')
        ->middleware('throttle:60,1');

    // Auth (core, hors module)
    Route::middleware(['throttle:auth-sensitive'])->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/register', [AuthController::class, 'register']);
        // #5436 : vérification du challenge 2FA (public, bucket auth-sensitive).
        Route::post('/auth/2fa/verify', [TwoFactorAuthController::class, 'verify']);
        // Issue #2626 : réinitialisation de mot de passe (usage unique, 60 min).
        Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot']);
        Route::post('/auth/reset-password', [PasswordResetController::class, 'reset']);
        // #7490 : connexion par code à usage unique pour les comptes SANS mot
        // de passe défini (self-service). Réponse générique côté demande
        // (anti-énumération), verrou applicatif à 5 échecs côté verify — le
        // bucket auth-sensitive (email+IP) suit la même politique que /auth/login.
        Route::post('/auth/login-code/request', [LoginCodeController::class, 'request']);
        Route::post('/auth/login-code/verify', [LoginCodeController::class, 'verify']);
        Route::post('/auth/google/token', [AuthController::class, 'handleGoogleToken']);

        // QA onboarding 2026-09-14 — le flux Google a besoin d'une SESSION.
        // Le state anti-CSRF (#2619) et l'intention de parcours
        // (`google_oauth_intent` / `google_oauth_plan`) vivent dans la session,
        // et le callback de la vitrine relaie le cookie
        // (front/web/src/app/api/v1/auth/google/callback/route.ts). Or le groupe
        // `api` ne comporte AUCUN middleware de session : mesuré en dev ET en
        // prod, `GET /auth/google` échouait en
        // `auth.google.redirect_failed { "Session store not set on request." }`
        // → 503 GOOGLE_OAUTH_UNAVAILABLE. Le flux était donc structurellement
        // inutilisable, même clés configurées.
        //
        // On n'ajoute la session QU'À ces deux routes : l'imposer à tout le
        // groupe `api` activerait la protection CSRF Sanctum sur les routes
        // utilisées par la SPA admin et les clients mobiles.
        Route::middleware([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            'throttle:auth-sensitive',
        ])->group(function (): void {
            Route::get('/auth/google', [AuthController::class, 'redirectToGoogle']);
            Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
        });
        Route::post('/platform/auth/login', [PlatformAuthController::class, 'login']);
        Route::get('/platform/auth/providers', [PlatformIdentityProviderSettingsController::class, 'publicConfig']);
        Route::post('/platform/auth/password/forgot', [PlatformPasswordResetController::class, 'forgot']);
        Route::post('/platform/auth/password/reset', [PlatformPasswordResetController::class, 'reset']);
        Route::post('/platform/auth/sso/{provider}', [PlatformSsoController::class, 'login'])
            ->whereIn('provider', ['google', 'microsoft']);
        Route::post('/platform/auth/sso/verify-mfa', [PlatformSsoController::class, 'verifyMfa']);
    });

    // Issue #4501 : le catalogue i18n pré-login ne doit PAS partager le bucket
    // auth-sensitive (10/min/IP) avec le login — des échecs de login depuis
    // la même IP (NAT) affameraient les traductions de la UI et vice-versa.
    // Bucket public-registry dédié (60/min/IP), largement suffisant avec les
    // ETag/304 du contrôleur.
    Route::middleware(['throttle:public-registry'])->group(function (): void {
        Route::get('/i18n/catalog', [TranslationCatalogController::class, 'index']);
        Route::get('/i18n/catalog/{locale}', [TranslationCatalogController::class, 'show']);
    });

    // Demo users (public, disabled by default; opt-in only via DEMO_MODE_ENABLED=true
    // on staging/demo environments — DemoUserController::index() enforces the same
    // gate and 404s when the flag is off, see docs/security/AUDIT_API_2026-07-19.md)
    Route::middleware(['throttle:10,1'])->get('/demo-users', [DemoUserController::class, 'index']);

    // Module 6 — Public Onboarding (sans auth, throttle strict)
    Route::middleware(['throttle:10,1'])->prefix('onboarding')->group(function (): void {
        Route::get('/invitation/{token}', [OnboardingController::class, 'show']);
        Route::post('/invitation/{token}/activate', [OnboardingController::class, 'activate']);
    });

    // Self-service trial provisioning (public, throttle strict)
    // #7609 — l'inscription garde sa garde anti-spam 5/15 min.
    Route::middleware(['throttle:5,15'])->group(function (): void {
        Route::post('/trial/signup', [SelfServiceTrialController::class, 'signup']);
    });

    // #7609 — /trial/verify a son PROPRE seau : avec le seau partagé, la 5e
    // vérification recevait le 429 du throttle (`TOO_MANY_REQUESTS`) AVANT le
    // verrou applicatif (5 échecs → `otp_locked_until`), qui devenait donc
    // inatteignable côté utilisateur — mesuré avant correctif. Depuis le
    // contrôleur, un compte verrouillé doit AUSSI pouvoir définir son mot de
    // passe : `set-password` suit le même seau dédié.
    Route::middleware(['throttle:trial-verify'])->group(function (): void {
        Route::post('/trial/verify', [SelfServiceTrialController::class, 'verify']);
        // Onboarding sans mailer : le prospect définit lui-même son mot de passe
        // avec le provisioning_token qu'il détient déjà (voir setPassword()).
        Route::post('/trial/set-password', [SelfServiceTrialController::class, 'setPassword']);
    });

    // Issue #2621 : GET /trial/status est POLLÉ par la vitrine (~1 req/5 s)
    // — limit dédié 60/min (hors throttle:5,15 qui 429erait le polling).
    Route::middleware(['throttle:trial-status'])->get('/trial/status', [SelfServiceTrialController::class, 'status']);

    // PA2-MKT-007 - Public vitrine lead capture (signup/demo/contact/
    // newsletter), called server-to-server from front/web's Next.js API
    // routes right after captureMarketingLead() logs + forwards the lead.
    // Protected by a shared secret (see services.marketing_lead_webhook),
    // not Sanctum, since the caller has no tenant yet.
    Route::middleware(['throttle:webhooks-inbound'])->post('/marketing/leads', [MarketingLeadController::class, 'store']);

    // #7496 — événements d'étape du funnel d'acquisition (vitrine, server-to-
    // server via la route Next /api/forms/funnel-event, même secret partagé
    // que /marketing/leads). Aucune PII : liste fermée d'étapes + corrélation.
    Route::middleware(['throttle:webhooks-inbound'])->post('/funnel/events', [AcquisitionFunnelEventController::class, 'store']);

    // Stripe/Chargily webhooks (public, verified by provider signature inside
    // the controller). PA2-API-005: dedicated 'webhooks-inbound' throttle since
    // these routes sit outside the authenticated 'api' middleware group below.
    // TRAVEL-1001 (#6114) — boutique publique (jeton tenant signé, sans
    // auth utilisateur) — throttling renforcé `shop-public`.
    Route::middleware(['throttle:shop-public', 'travel.public.shop'])->group(function (): void {
        Route::get('/public/travel/shop/trips', [TravelPublicShopController::class, 'search']);
        Route::get('/public/travel/shop/trips/{travelTrip}', [TravelPublicShopController::class, 'show']);
        Route::post('/public/travel/shop/bookings', [TravelPublicShopController::class, 'storeBooking']);
        Route::get('/public/travel/shop/bookings/{reference}', [TravelPublicShopController::class, 'track']);
        // #7395 — annulation en ligne de l'espace voyageur (référence + code
        // de validation du billet, sans jeton boutique ni compte employé).
        Route::post('/public/travel/shop/bookings/{reference}/cancel', [TravelPublicShopController::class, 'cancel']);
        // TRAVEL-1002 (#6115) — tunnel complet : paiement en ligne + e-billet.
        Route::post('/public/travel/payments/initiate', [TravelPublicShopController::class, 'initiatePayment']);
        Route::get('/public/travel/tickets/{ticket}/pdf', [TravelPublicShopController::class, 'ticketPdf']);
        // #7737 — alias marketplace du suivi/annulation/e-billet : même
        // surface passager #7395 (référence + code de validation, tenant
        // résolu par la ressource — aucun jeton boutique requis sur ces
        // routes bornées), exposée sous le préfixe marketplace pour le
        // front `travel-web` (épic #7736).
        Route::get('/public/travel/marketplace/bookings/{reference}', [TravelPublicShopController::class, 'track']);
        Route::post('/public/travel/marketplace/bookings/{reference}/cancel', [TravelPublicShopController::class, 'cancel']);
        Route::get('/public/travel/marketplace/tickets/{ticket}/pdf', [TravelPublicShopController::class, 'ticketPdf']);
    });

    // #7737 — MARKETPLACE inter-agences (épic #7736) : recherche agrégée
    // cross-tenant des trajets publiés des agences OPT-IN (jeton boutique
    // actif + feature `travelagency`) et tunnel d'achat SANS jeton d'agence.
    // Le tenant est résolu par trajet (détail/réservation) ou par référence
    // (paiement) dans le contrôleur — throttling `shop-public` uniquement.
    Route::middleware(['throttle:shop-public'])->group(function (): void {
        Route::get('/public/travel/marketplace/cities', [TravelMarketplaceController::class, 'cities']);
        Route::get('/public/travel/marketplace/trips', [TravelMarketplaceController::class, 'search']);
        Route::get('/public/travel/marketplace/trips/{trip}', [TravelMarketplaceController::class, 'show'])->whereNumber('trip');
        Route::post('/public/travel/marketplace/bookings', [TravelMarketplaceController::class, 'storeBooking']);
        Route::post('/public/travel/marketplace/payments/initiate', [TravelMarketplaceController::class, 'initiatePayment']);
    });

    // #7739 — comptes clients GRAND PUBLIC de la marketplace (épic #7736) :
    // guard Sanctum DÉDIÉ `travel_customer` (jamais le guard employés).
    // Inscription/connexion sous `auth-sensitive` (e-mail + IP, même
    // politique que /auth/login) ; surface connectée (profil, déconnexion,
    // « mes réservations » cross-agences bornées au compte) sous
    // `shop-public` + auth du guard dédié.
    Route::middleware(['throttle:auth-sensitive'])->group(function (): void {
        Route::post('/public/travel/marketplace/account/register', [TravelCustomerAccountController::class, 'register']);
        Route::post('/public/travel/marketplace/account/login', [TravelCustomerAccountController::class, 'login']);
    });

    Route::middleware(['throttle:shop-public', 'auth:travel_customer', 'account.active'])->group(function (): void {
        Route::post('/public/travel/marketplace/account/logout', [TravelCustomerAccountController::class, 'logout']);
        Route::get('/public/travel/marketplace/account/me', [TravelCustomerAccountController::class, 'me']);
        Route::get('/public/travel/marketplace/account/bookings', [TravelCustomerAccountController::class, 'bookings']);
    });

    // #8730 — rendu public SSR des Pages d'établissement. Groupe ISOLÉ :
    // aucun middleware auth/tenant, throttling `shop-public` comme les autres
    // surfaces publiques. Le tenant est résolu par slug ou par `Host` dans le
    // contrôleur, fail-closed 404.
    require __DIR__.'/modules/pages_public.php';

    // #9578 (BC-41 BRANDING) — contrat public d'une Brand (multi-brand).
    // Groupe ISOLÉ : aucun middleware auth/tenant, throttling `shop-public`.
    // Résolution par slug ou par `Host`, fail-closed 404 uniforme.
    require __DIR__.'/modules/branding_public.php';

    Route::middleware(['throttle:webhooks-inbound'])->group(function (): void {
        // TRAVEL-409 (#6061) — callback provider paiements TravelAgency
        // (signé HMAC, idempotent — public, vérifié dans le contrôleur).
        Route::post('/travel/payments/callback', [TravelPaymentController::class, 'callback']);
        // TRAVEL-807 (#6086) — API entrante de synchronisation des trajets
        // transporteurs (jeton X-Carrier-Token, upsert idempotent par clé
        // externe — public, authentifié dans le contrôleur).
        Route::post('/travel/carrier-sync/trips', [TravelCarrierSyncController::class, 'upsertTrip']);
        Route::post('/webhooks/stripe', StripeWebhookController::class);
        Route::post('/webhooks/chargily', [PaymentWebhookController::class, 'chargily']);
        // #5272 — webhook des paiements en ligne des documents comptables.
        // Public (signature HMAC fail-closed), tenant résolu par metadata.
        // Pas de contrainte whereIn : la passerelle inconnue est rejetée par le
        // service (401 WEBHOOK_SIGNATURE_INVALID, fail-closed).
        Route::post('/accounting/payment-webhooks/{gateway}', AccountingPaymentWebhookController::class);
        // FUNDRAISING — webhooks des paiements de contributions (public,
        // signature HMAC fail-closed vérifiée dans le contrôleur, tenant
        // résolu par annuaire fundraising_payment_routes, idempotent).
        Route::post('/webhooks/fundraising/{provider}', \App\Modules\Fundraising\Interfaces\Api\V1\Controllers\FundraisingWebhookController::class);
        // PA2-COMM-007 - Email provider bounce/complaint notifications
        // (Postmark, SES, Mailgun, ...), protected by a shared secret header
        // instead of Sanctum since the caller is a third-party mail provider.
        Route::post('/webhooks/email-bounce', EmailBounceWebhookController::class);
        // RESTO-407 (#6194) — callback signé de confirmation mobile money de la
        // verticale RestaurantManager. Public : la confiance est portée par la
        // signature HMAC (secret par tenant, fail-closed) ; le tenant est résolu
        // depuis le payload signé puis posé via TenantManager (pattern #5272).
        Route::post('/restaurant/payments/{payment}/callback', [RestaurantPaymentCallbackController::class, 'handle']);
        // RESTO-806 (#6227) — webhooks entrants apps de livraison (Uber Eats,
        // Glovo, ...). Public : signature HMAC fail-closed par adaptateur
        // (secret par tenant), tenant résolu depuis le payload signé.
        Route::post('/restaurant/webhooks/delivery-apps/{provider}', [RestaurantDeliveryAppWebhookController::class, 'handle']);
    });

    // Public careers portal (ATS): unauthenticated job listing/detail, the
    // Google Jobs / Indeed XML feed, and candidate application submission.
    // Tenant is resolved from {companySlug}, not from Sanctum, since visitors
    // have no account. See feat(recruitment): ATS Backend - APIs Publiques.
    //
    // BC-10 (#9100) — la candidature a son PROPRE bucket, plus strict que la
    // lecture : un visiteur qui consulte 60 offres par minute est légitime, un
    // visiteur qui envoie 60 candidatures par minute ne l'est pas.
    Route::middleware(['throttle:public-careers'])->prefix('public/careers')->group(function (): void {
        // BC-10 (#9220) — annuaire des portails carrières ayant au moins une
        // offre publiée. Déclaré AVANT `/{companySlug}` : sinon « careers »
        // serait capté comme un slug d'entreprise.
        Route::get('/', [PublicCareersDirectoryController::class, 'index']);
        Route::get('/{companySlug}', [PublicCareerController::class, 'index']);
        Route::get('/{companySlug}/feed.xml', [PublicCareerController::class, 'feed']);
        Route::get('/{companySlug}/jobs/{jobPosting}', [PublicCareerController::class, 'show'])->whereNumber('jobPosting');
        Route::post('/{companySlug}/jobs/{jobPosting}/apply', [CandidateApplicationController::class, 'store'])
            ->whereNumber('jobPosting')
            ->middleware('throttle:public-careers-apply');

        // ATS (#9461) — suivi de candidature par le candidat. Déclaré APRÈS
        // `/{companySlug}` et `/{companySlug}/jobs/...` : le segment
        // `applications` ne peut pas être confondu avec un slug d'entreprise
        // grâce au préfixe `/{companySlug}/applications`, mais l'ordre
        // explicite évite toute ambiguïté future.
        //
        // POST et non GET : l'email est une donnée personnelle, un GET la
        // ferait atterrir dans les journaux d'accès et l'historique du
        // navigateur. Bucket de throttling dédié, plus strict que la lecture.
        Route::post('/{companySlug}/applications/track', [CandidateApplicationTrackingController::class, 'track'])
            ->middleware('throttle:public-careers-track');
    });

    // Issue #4217 (audit 360° 2026-08-16) — registre multi-pays canonique
    // (#1867) accessible SANS auth : la vitrine, l'onboarding public et les
    // apps mobiles pré-login listent les pays supportés avant toute connexion.
    // Aucune donnée sensible (codes ISO, devises, fuseaux, confidenceLevel).
    Route::middleware(['throttle:public-registry'])->get('/supported-countries', [SupportedCountryController::class, 'index']);

    // RESTO-805 (#6226) — boutique publique RestaurantManager (jeton signé par
    // tenant, sans auth utilisateur) — throttling renforcé `shop-public` +
    // hook anti-bot CAPTCHA configurable (pattern TRAVEL-1001/#6114).
    Route::middleware(['throttle:shop-public', 'restaurant.public.shop'])->group(function (): void {
        Route::get('/public/restaurant/shop/menu', [RestaurantPublicShopController::class, 'menu']);
        Route::post('/public/restaurant/shop/orders', [RestaurantPublicShopController::class, 'storeOrder']);
        Route::get('/public/restaurant/shop/orders/{reference}', [RestaurantPublicShopController::class, 'track']);
        Route::post('/public/restaurant/shop/orders/{reference}/pay', [RestaurantPublicShopController::class, 'initiatePayment']);
    });

    // RESTO-807 (#6228) — kiosque libre-service (même jeton boutique, web).
    Route::middleware(['throttle:shop-public', 'restaurant.public.shop'])->group(function (): void {
        Route::get('/public/restaurant/kiosk/menu', [RestaurantKioskController::class, 'menu']);
        Route::post('/public/restaurant/kiosk/orders', [RestaurantKioskController::class, 'storeOrder']);
        Route::get('/public/restaurant/kiosk/orders/{reference}', [RestaurantKioskController::class, 'track']);
    });

    // SUPERAPP-P0 — decouverte publique cross-verticale (Leopardo.com) :
    // surface NEUTRE qui agrege les entites publiques de PLUSIEURS verticales
    // (restaurants, hebergements, vitrines) via les providers tagues
    // `public.discoverable`. Route isolee SANS auth ni middleware tenant
    // (patron BC-27/BC-28) ; chaque entite reste soumise a sa propre garde
    // fail-closed (is_public, statut societe, feature verticale).
    Route::middleware(['throttle:shop-public'])->get('/public/discover', [PublicDiscoveryController::class, 'index']);

    // COULOIR 16 — catégories VISIBLES de la découverte, par ville.
    //
    // Le seuil (« au moins N Pages publiées dans la catégorie ») est un
    // réglage de PLATEFORME réglable depuis le Superadmin
    // (`platform_settings.discovery.category_min_pages`), jamais une constante
    // codée en dur : une constante obligerait un déploiement pour ajuster un
    // seuil commercial et, surtout, resterait invisible à l'écran Superadmin.
    //
    // Même isolation que `/public/discover` : aucune auth, aucun middleware
    // tenant, aucun identifiant interne dans la réponse.
    Route::middleware(['throttle:shop-public'])
        ->get('/public/discovery/categories', [PublicDiscoveryController::class, 'categories']);

    // SUPERAPP-P1 (#8760) — contact public « Contacter ce professionnel ».
    // Route isolee SANS auth ni middleware tenant (patron BC-27/BC-28) : le
    // tenant destinataire est resolu COTE SERVEUR par (type, slug public)
    // via les `PublicProfileResolver` des verticales, fail-closed (404
    // uniforme : impossible d'enumerer les profils ou de viser une entreprise
    // arbitraire en changeant un identifiant). Idempotence par
    // `idempotency_key` : un retry reseau ne notifie pas deux fois le pro.
    Route::middleware(['throttle:shop-public'])
        ->post('/public/contact-requests', [PublicContactRequestController::class, 'store']);

    Route::middleware(['throttle:api', 'auth:sanctum', 'token.refresh', 'tenant', 'throttle:api-plan'])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::patch('/auth/language', [AuthController::class, 'updateLanguage']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        // #5436 : gestion 2FA du compte connecté.
        Route::get('/auth/2fa/status', [TwoFactorAuthController::class, 'status']);
        Route::post('/auth/2fa/enroll', [TwoFactorAuthController::class, 'enroll']);
        Route::post('/auth/2fa/confirm', [TwoFactorAuthController::class, 'confirm']);
        Route::post('/auth/2fa/disable', [TwoFactorAuthController::class, 'disable']);
        Route::post('/auth/2fa/recovery-codes', [TwoFactorAuthController::class, 'recoveryCodes']);
        Route::post('/auth/refresh-token', [AuthController::class, 'refreshToken']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        // IAM-L2 (#9092) — sélection du contexte tenant. Une personne membre de
        // plusieurs entreprises choisit EXPLICITEMENT la sienne ; le jeton est
        // réémis borné à cette entreprise (mêmes abilities qu'au login).
        // L'appartenance est vérifiée avant toute réémission (403 sinon).
        Route::get('/auth/contexts', [TenantContextController::class, 'index']);
        Route::post('/auth/context', [TenantContextController::class, 'store']);
        Route::post('/client-events', [ClientEventController::class, 'store'])->middleware('throttle:client-analytics');
        Route::get('/notification-preferences', [NotificationPreferenceController::class, 'show']);
        Route::patch('/notification-preferences', [NotificationPreferenceController::class, 'update']);
        Route::get('/communication/analytics', CommunicationAnalyticsController::class)->middleware('throttle:platform-sensitive');
        Route::get('/launch-readiness', LaunchReadinessController::class);
        // #7910 \u2014 hub \u00ab Mes \u00e9tablissements \u00bb : liste unifi\u00e9e LECTURE SEULE des
        // \u00e9tablissements de toutes les verticales activ\u00e9es du tenant (registre
        // par module, aucun switch central). Dans le groupe authentifi\u00e9 pour
        // que l'isolation tenant soit port\u00e9e par `tenant` + la requ\u00eate.
        Route::get('/establishments', [EstablishmentsController::class, 'index']);
        Route::get('/auth/biometric-enrollment', [BiometricEnrollmentController::class, 'myStatus']);
        Route::post('/auth/biometric-enrollment', [BiometricEnrollmentController::class, 'store']);
        Route::middleware(['throttle:privacy-sensitive'])->group(function (): void {
            Route::get('/privacy/export', [PrivacyController::class, 'export']);
            Route::post('/privacy/deletion-request', [PrivacyController::class, 'storeDeletionRequest']);
            Route::patch('/privacy/biometric-consent', [PrivacyController::class, 'updateBiometricConsent']);
        });

        // Feature Registry API - Mobile synchronization
        Route::prefix('features')->group(function (): void {
            Route::get('/manifest', [FeatureManifestController::class, 'index']);
            Route::get('/compatible/{version}', [FeatureManifestController::class, 'compatible']);
            Route::get('/{key}', [FeatureManifestController::class, 'show']);

            // Admin only endpoints
            Route::middleware(['admin'])->group(function (): void {
                Route::get('/admin/statistics', [FeatureManifestController::class, 'statistics']);
                Route::post('/admin/synchronize', [FeatureManifestController::class, 'synchronize']);
            });
        });

        // Company requests for ordinary users
        Route::get('/company-requests', [CompanyRequestController::class, 'index']);
        Route::post('/company-requests', [CompanyRequestController::class, 'store']);
        Route::get('/company/branding', [CompanyBrandingController::class, 'show']);
        Route::patch('/company/branding', [CompanyBrandingController::class, 'update']);
        // #9332 — profil structurant du tenant (raison sociale, fuseau, devise,
        // langue, coordonnées). Allowlist stricte côté contrôleur ; les champs
        // plateforme (slug, schema_name, plan_id, features…) restent hors périmètre
        // (ADR-0028). RBAC principal appliqué dans le contrôleur.
        Route::get('/company/profile', [CompanyProfileController::class, 'show']);
        Route::patch('/company/profile', [CompanyProfileController::class, 'update']);
        // Issue #5613 — Coordonnées bancaires SEPA (IBAN/BIC entreprise).
        Route::get('/company/banking', [CompanyBankingController::class, 'show']);
        Route::patch('/company/banking', [CompanyBankingController::class, 'update']);

        // #9333 — Piste d'audit consultable (RGPD) : réservé au principal.
        Route::get('/audit-logs', [\App\Core\Auth\Interfaces\Api\V1\Controllers\AuditLogController::class, 'index']);
        Route::get('/audit-logs/{id}', [\App\Core\Auth\Interfaces\Api\V1\Controllers\AuditLogController::class, 'show'])->whereNumber('id');
        Route::get('/audit-logs/export', [\App\Core\Auth\Interfaces\Api\V1\Controllers\AuditLogController::class, 'export']);

        // #7322 — le client (responsable du tenant) active lui-même un module
        // HORIZONTAL de son entreprise : `metadata.modules` + flag plateforme
        // miroir. Allowlist fail-closed (Company::HORIZONTAL_TOOLS) et RBAC
        // principal/rh appliqués dans le contrôleur ; les verticales restent
        // hors périmètre (seeders/dépendances de pack, admin plateforme).
        Route::post('/company/modules/{module}/activate', [CompanyModuleController::class, 'activate'])
            ->where('module', '[a-z_]{1,40}');

        // PA2-COMM-012 — Pilot client support center. #7761 : la gestion des
        // tickets devient DÉLÉGABLE comme n'importe quel module (grant
        // `support`) : accès = tout employé du tenant porteur du grant OU tout
        // manager (comportement historique préservé pour les managers, le
        // principal ayant implicitement tout) ; un employé non-manager sans
        // grant est désormais refusé (fail-closed, MODULE_ACCESS_REQUIRED).
        Route::middleware('api.module.grant:support')->group(function (): void {
            Route::get('/support-tickets', [SupportTicketController::class, 'index']);
            Route::post('/support-tickets', [SupportTicketController::class, 'store']);
            Route::get('/support-tickets/{supportTicket}', [SupportTicketController::class, 'show'])->whereNumber('supportTicket');
            Route::post('/support-tickets/{supportTicket}/reply', [SupportTicketController::class, 'reply'])->whereNumber('supportTicket');
            // #4933 : clôture par l'auteur ou un manager du tenant.
            Route::post('/support-tickets/{supportTicket}/close', [SupportTicketController::class, 'close'])->whereNumber('supportTicket');
        });

        // DEPRECATED (#4929) : endpoint de « go-live readiness » calculé (8
        // étapes auto-détectées) — distinct de la checklist pilotée par la
        // table onboarding_steps. Le contrat canonique consommé par web et
        // mobile est GET /onboarding-setup/checklist + PATCH …/{stepKey}/
        // complete|skip. Cet endpoint est conservé pour les clients existants.
        Route::get('/onboarding/checklist', OnboardingChecklistController::class);

        // #7604 (tranche du critère 2 de #7490) — écran de bienvenue de
        // première connexion : l'acquittement est persisté côté SERVEUR
        // (`public.companies.metadata.welcome_seen_at`), jamais en
        // `localStorage` — l'écran ne se réaffiche donc pas sur un autre
        // appareil. RBAC responsable (principal/rh) appliqué dans le
        // contrôleur ; la lecture de l'état se fait par `/auth/me`
        // (`company.metadata`), il n'y a pas de route de lecture à ajouter.
        Route::post('/onboarding/welcome-ack', WelcomeScreenController::class);

        // #7493 — entretien de préparation conversationnel (première
        // connexion, après l'écran de bienvenue #7490) : une question à la
        // fois, zappable, reprenable. Brouillon SERVEUR
        // (`public.companies.metadata.setup_interview`, exposé par `/auth/me`) ;
        // la clôture active les modules selon les réponses (allowlist
        // fail-closed, `SolutionActivator` idempotent). RBAC principal/rh
        // appliqué dans le contrôleur.
        Route::get('/setup-interview', [SetupInterviewController::class, 'show']);
        Route::patch('/setup-interview/answers', [SetupInterviewController::class, 'saveAnswers']);
        Route::post('/setup-interview/complete', [SetupInterviewController::class, 'complete']);
        Route::post('/setup-interview/dismiss', [SetupInterviewController::class, 'dismiss']);

        // #8230 (BOS-042) — parcours Lea : description libre → plan →
        // confirmation → execution par l'entretien EXISTANT. Deux routes et
        // non une : un appel ne doit jamais interpreter ET activer, sinon
        // l'utilisateur se retrouverait avec des modules actives qu'il n'a
        // pas vus. `config('onboarding.lea.enabled')` rend la route 404 si le
        // flag est OFF (interrupteur SERVEUR, pas seulement d'interface) ;
        // le seau `ai-sensitive` borne le cout des appels LLM.
        Route::middleware('throttle:ai-sensitive')->group(function (): void {
            Route::post('/onboarding/lea/interpret', [LeaOnboardingController::class, 'interpret']);
            Route::post('/onboarding/lea/confirm', [LeaOnboardingController::class, 'confirm']);
        });

        // #7865 — jeu de données de démonstration à la demande du client :
        // une entrée par verticale ACTIVE du tenant (kits enregistrés par les
        // modules dans `DemoDataRegistry`, allowlist fail-closed). L'import
        // rejoue les seeders idempotents RESTO-107/TRAVEL-107 et persiste
        // l'état dans `public.companies.metadata.demo_data` (exposé par
        // `/auth/me`) ; `dismiss` = « non merci », jamais bloquant. RBAC
        // principal/rh appliqué dans le contrôleur ; l'import (coûteux) est
        // throttlé par un seau dédié.
        Route::get('/demo-data', [DemoDataController::class, 'index']);
        Route::post('/demo-data/{code}/import', [DemoDataController::class, 'import'])
            ->where('code', '[a-z_]{1,40}')
            ->middleware('throttle:demo-data-import');
        Route::post('/demo-data/{code}/dismiss', [DemoDataController::class, 'dismiss'])
            ->where('code', '[a-z_]{1,40}');
    });

    // APV L.08 — Modules Leopardo, chaque module a son propre route group.
    // RH est le module de base : toujours charge. Les autres modules Phase 2
    // (finance, cameras, muhasebe, leo_ai) seront inclus ici derriere un gate
    // companies.features lors de leur implementation.
    require __DIR__.'/modules/rh.php';
    require __DIR__.'/modules/hr_extended.php';
    require __DIR__.'/modules/payroll_engine.php';
    require __DIR__.'/modules/cameras.php';
    require __DIR__.'/modules/cabinet.php';
    require __DIR__.'/modules/accounting.php';
    require __DIR__.'/modules/user.php';
    require __DIR__.'/modules/verinox_commerce.php';
    require __DIR__.'/modules/tracking.php';
    require __DIR__.'/modules/dashboard.php';
    // #10166 — vue consolidee du stock multi-activites (transversale).
    require __DIR__.'/modules/inventory.php';
    require __DIR__.'/modules/planning.php';
    require __DIR__.'/modules/crm.php';

    require __DIR__.'/modules/billing.php';
    require __DIR__.'/modules/sso.php';
    require __DIR__.'/modules/integrations.php';
    // BOS-026 (#8220) — le module `Growth` est absorbé par `Billing` : ses routes
    // (programme partenaires + administration) sont désormais déclarées dans
    // `modules/billing.php`, avec les mêmes chemins et les mêmes middlewares.

    // Phase 2 — New DDD modules
    require __DIR__.'/modules/absence.php';
    require __DIR__.'/modules/expense.php';
    require __DIR__.'/modules/marketing.php';
    require __DIR__.'/modules/restaurantmanager.php';

    require __DIR__.'/modules/travelagency.php';
    require __DIR__.'/modules/showcase.php';
    require __DIR__.'/modules/fuel_station.php';
    require __DIR__.'/modules/edu_manager.php';
    // BC-31 HEALTH — verticale hôpitaux & cliniques privées (HC-001 #7785)
    require __DIR__.'/modules/health_manager.php';

    // SALON-001 (#10238) — verticale salon de coiffure : espace salon
    // (owner/staff) et espace client (guard user_api).
    require __DIR__.'/modules/salon.php';

    // PHARMA-001 (#7798) — verticale PharmaManager (officines de pharmacie) :
    // routes tenant-scoped derrière le feature flag `pharmacy` (fail-closed).
    require __DIR__.'/modules/pharmacy.php';
    require __DIR__.'/modules/catalog.php';
    // LEOPARDO LIBRARY — gestion des ressources par un tenant (surface privée).
    require __DIR__.'/modules/library.php';
    // BC PAGES (#8728) — surface tenant : CRUD établissements/Pages, blocs,
    // publication et aperçu privé. La surface publique est #8730.
    require __DIR__.'/modules/pages.php';
    // #9578 (BC-41 BRANDING) — surface tenant : CRUD des enseignes (Brand),
    // palette à contraste calculé, publication et modération.
    require __DIR__.'/modules/branding.php';

    // BC-17 RETAIL #7672 — module vendeur générique (produits & catégories)
    require __DIR__.'/modules/retail.php';
    // BC-29 COMMUNICATION — boîte mail connectée + IA, squelette R0 (#7685)
    require __DIR__.'/modules/communication.php';

    // BC-32 HOSPITALITY (HOSP-001 #7943) — verticale hôtels, résidences &
    // gestion locative : routes tenant-scoped derrière le feature flag
    // `hospitality` (fail-closed).
    require __DIR__.'/modules/hospitality_manager.php';

    // C-PUBLIC #6882 — catalogue public (routes isolées, sans auth)
    require __DIR__.'/modules/catalog_public.php';
    // SALON-001 (#10240) — vitrine et réservation publiques du salon
    // (routes isolées, sans auth, tenant résolu par slug).
    require __DIR__.'/modules/salon_public.php';
    // LEOPARDO LIBRARY — bibliothèque numérique publique (routes isolées, sans auth)
    require __DIR__.'/modules/library_public.php';
    // BC-17 #7807/#7808 — marketplace publique Leopardo Marché (routes isolées, sans auth)
    require __DIR__.'/modules/market_public.php';
    // BC-36 P2-01 #8802 — fiche publique des entreprises de commerce (routes isolées, sans auth)
    require __DIR__.'/modules/trade_public.php';
    require __DIR__.'/modules/solutions.php';

    // Multi-App dedicated route modules
    require __DIR__.'/modules/hr_app.php';

    // BC-26 DELIVERY — module de livraison générique (DELIVERY-101/#6282)
    require __DIR__.'/modules/delivery.php';

    // FUNDRAISING — verticale cagnottes solidaires : API privée derrière
    // le feature flag `fundraising` (fail-closed) + API publique isolée.
    require __DIR__.'/modules/fundraising.php';

    // BC-42 PRODUCTION (#10051) — fabrication sur commande : API privée
    // derrière le feature flag `production` (fail-closed) + surface publique
    // de prise de commande (404 uniforme si le flag est coupé).
    require __DIR__.'/modules/production.php';

    // EVENTS (#10284) — verticale événements : API privée derrière le feature
    // flag `events` (gate `module.events`, fail-closed) + surface publique
    // isolée (page par événement, billetterie, RSVP — 404 uniforme).
    require __DIR__.'/modules/events.php';

    // BC-34 GEO — core géospatial transverse (GEO-02/#8351), feature flag `geo` (fail-closed).
    require __DIR__.'/modules/geo.php';

    // BC-35 VTC — verticale VTC/taxi (VTC-01/#8357), feature flag `vtc` posé par SolutionActivator.
    require __DIR__.'/modules/vtc.php';

    // BC-37 FARM OS (mission Farm OS) — verticale agricole : routes tenant-scoped
    // derriere le feature flag `farm_os` (gate `module.farm_os`, fail-closed).
    require __DIR__.'/modules/farm_os.php';
    // BC-36 TRADE — verticale International Trade OS (TRADE-001/#8476), feature flag `trade` posé par SolutionActivator.
    require __DIR__.'/modules/trade.php';

    // BC-38 PAIEMENTS (#8680) — socle de paiement interne : API service-a-service,
    // webhooks entrants (routage par token) et surface Tenant. La surface
    // Superadmin est enregistrée dans le groupe `platform` ci-dessous.
    require __DIR__.'/modules/paiements.php';

    // BC-14 INTEGRATION (#9848) — onglet « Connecteurs » côté tenant :
    // surfaces externes du client (site, page produit Facebook, boutiques) et
    // index des intégrations déjà existantes. La surface Superadmin est
    // enregistrée dans le groupe `platform` ci-dessous.
    require __DIR__.'/modules/connectors.php';

    // IA Module — fichier requis DANS le groupe v1 (prefix /api/v1) :
    // chemins réels /api/v1/ai/* (drift doc #4936)
    require __DIR__.'/ai.php';

    // Platform (super-admin, hors module)
    Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive'])->prefix('platform')->group(function (): void {
        // BC-10 (#9100) — portail public d'offres : publication plateforme et
        // connecteurs d'agrégateurs. Chargé ICI pour hériter du préfixe
        // `platform` et du guard `super_admin_api`.
        require __DIR__.'/modules/recruitment_platform.php';

        Route::get('/auth/me', [PlatformAuthController::class, 'me']);
        Route::get('/auth/provider-settings', [PlatformIdentityProviderSettingsController::class, 'show'])
            ->middleware('platform.permission:connectors.view');
        Route::put('/auth/provider-settings', [PlatformIdentityProviderSettingsController::class, 'update'])
            ->middleware('platform.permission:connectors.manage');
        Route::patch('/auth/profile', [PlatformAuthController::class, 'updateProfile']);
        Route::post('/auth/change-password', [PlatformAuthController::class, 'changePassword']);
        Route::post('/auth/logout', [PlatformAuthController::class, 'logout']);

        // 2FA Super-Admin
        Route::post('/auth/2fa/setup', [PlatformAuthController::class, 'setup2fa']);
        Route::post('/auth/2fa/enable', [PlatformAuthController::class, 'enable2fa']);
        Route::post('/auth/2fa/disable', [PlatformAuthController::class, 'disable2fa']);
        // #7430 (BC-21 BILLING) — les offres sont PARAMÉTRABLES : le seeder
        // n'est plus le seul chemin. Création, édition (prix, limite
        // d'employés, matrice de features), duplication, archivage, et
        // suppression REFUSÉE (409) dès qu'une offre est utilisée — elle
        // s'archive. Chaque écriture est auditée (AuditLog, société nulle).
        // #7973 — écriture des offres réservée à `plans.manage` (finance +
        // admin) : le GET exigeait déjà `plans.view`, l'écriture n'exigeait rien.
        Route::post('/plans', [PlatformPlanAdminController::class, 'store'])->middleware('platform.permission:plans.manage');
        Route::patch('/plans/{plan}', [PlatformPlanAdminController::class, 'update'])->whereNumber('plan')->middleware('platform.permission:plans.manage');
        Route::post('/plans/{plan}/duplicate', [PlatformPlanAdminController::class, 'duplicate'])->whereNumber('plan')->middleware('platform.permission:plans.manage');
        Route::post('/plans/{plan}/archive', [PlatformPlanAdminController::class, 'archive'])->whereNumber('plan')->middleware('platform.permission:plans.manage');
        Route::delete('/plans/{plan}', [PlatformPlanAdminController::class, 'destroy'])->whereNumber('plan')->middleware('platform.permission:plans.manage');
        Route::get('/plans', PlatformPlanController::class)->middleware('platform.permission:plans.view');
        // #8020 — référentiel pays (libellé, langue, devise, fuseau)
        // lu par l'écran Entreprises : même famille que GET /platform/companies
        // (`companies.view`), aucun secret exposé.
        Route::get('/country-defaults', PlatformCountryDefaultsController::class)->middleware('platform.permission:companies.view');
        Route::get('/companies', [PlatformCompanyController::class, 'index'])->middleware('platform.permission:companies.view');
        Route::post('/companies', [PlatformCompanyController::class, 'store'])->middleware('platform.permission:companies.provision');
        Route::get('/companies/health', [PlatformCompanyHealthController::class, 'index'])->middleware('platform.permission:companies.view');
        // #9815 — bannissement de compte exposé côté API. #9808 avait livré le
        // service et la commande `auth:ban-account`, mais aucun chemin HTTP :
        // la console ne pouvait pas couper l'accès d'un compte compromis.
        // Permission DÉDIÉE `accounts.ban` (et non `users.manage`) : bannir est
        // un geste de sécurité, distinct de la suspension métier.
        Route::prefix('accounts/{type}/{id}/ban')->whereNumber('id')->group(function (): void {
            Route::post('/', [PlatformAccountBanController::class, 'ban'])->middleware('platform.permission:accounts.ban');
            Route::delete('/', [PlatformAccountBanController::class, 'unban'])->middleware('platform.permission:accounts.ban');
            Route::get('/', [PlatformAccountBanController::class, 'show'])->middleware('platform.permission:accounts.ban');
        });
        // #8626/#8627 (Lot 6) — console de PROVISIONNEMENT : étapes franchies,
        // échecs et blocages, tenants sans établissement, catalogue des
        // verticales avec leur maturité réelle. Faits de provisionnement
        // uniquement, aucune donnée métier client.
        Route::get('/provisioning', PlatformProvisioningController::class)->middleware('platform.permission:companies.view');
        Route::get('/companies/{company}/health', PlatformCompanyHealthController::class)->middleware('platform.permission:companies.view');
        // #7475 — suppression sûre d'un tenant : parcours en deux temps
        // (désactivation d'abord), inventaire chiffré, confirmation par
        // ressaisie du nom exact, journalisation dans
        // `public.tenant_deletion_audits` (qui survit à la purge).
        // #7973 — purge d'un tenant (données RH/paie complètes) :
        // inventaire + destruction exigent `companies.manage` (admin seul,
        // la route sœur auditTrail avait déjà `companies.view` — oubli caractérisé).
        Route::get('/companies/{company}/deletion-inventory', [PlatformCompanyDeletionController::class, 'inventory'])->middleware('platform.permission:companies.manage');
        Route::get('/companies/{company}/deletion-audits', [PlatformCompanyDeletionController::class, 'history'])->middleware('platform.permission:companies.view');
        // #7576 — la piste d'audit survit à la purge : lecture plateforme, non
        // scopée à une entreprise vivante (sinon la preuve est inexploitable).
        Route::get('/tenant-deletion-audits', [PlatformCompanyDeletionController::class, 'auditTrail'])->middleware('platform.permission:companies.view');

        // BC-36 TRADE (TRADE-010/#8485) — suivi de la verticale depuis la
        // console plateforme EXISTANTE (aucune seconde console). Compteurs
        // agreges et etat des adaptateurs UNIQUEMENT : jamais le contenu
        // commercial prive d'un tenant (prix, offres, messages, documents).
        Route::get('/trade/overview', [\App\Modules\Trade\Interfaces\Api\V1\Controllers\PlatformTradeController::class, 'overview'])->middleware('platform.permission:companies.view');
        Route::get('/trade/integrations', [\App\Modules\Trade\Interfaces\Api\V1\Controllers\PlatformTradeController::class, 'integrations'])->middleware('platform.permission:companies.view');

        // GSI-1 (#8512) — Growth & Search Intelligence : le module pose ses
        // routes SOUS le groupe `platform` déjà protégé (auth:super_admin_api),
        // avec ses propres gardes `search_intel.view` / `search_intel.manage`.
        // Aucune seconde console : ce sont de nouveaux écrans de celle-ci.
        require __DIR__.'/modules/search_intelligence.php';

        // BC PAGES (#8729) — modération plateforme : recherche cross-tenant,
        // fiche, décisions de vérification, suspension/levée, accès tracé aux
        // pièces. Sous le groupe `platform` déjà authentifié.
        require __DIR__.'/modules/pages_platform.php';
        Route::delete('/companies/{company}', [PlatformCompanyDeletionController::class, 'destroy'])->middleware('platform.permission:companies.manage');

        // #8441 — paramétrage de la verticale cagnottes DANS le contexte de
        // l'entreprise consultée : la fiche entreprise (VERTICAL_SURFACES)
        // ouvre l'écran de paramétrage qui appelait les routes TENANT
        // (session de l'admin) — l'admin éditait son propre tenant. Ces
        // routes lisent/écrivent la ligne du tenant ciblé (withinTenant,
        // fail-closed si la verticale n'est pas activée).
        Route::get('/companies/{company}/fundraising/settings', [\App\Modules\Fundraising\Interfaces\Api\V1\Controllers\PlatformFundraisingSettingsController::class, 'show'])->middleware('platform.permission:companies.manage');
        Route::put('/companies/{company}/fundraising/settings', [\App\Modules\Fundraising\Interfaces\Api\V1\Controllers\PlatformFundraisingSettingsController::class, 'update'])->middleware('platform.permission:companies.manage');
        // MULTI-PAYS (#1952) : réparation/choix du pays d'un tenant legacy
        // (refusé si données de paie — invariant 9). #7680 : les doublons SANS
        // platform.permission masquaient ces versions protégées (Laravel matche
        // la première route enregistrée) — supprimés, granularité rétablie.
        Route::patch('/companies/{company}/country', [PlatformCompanyController::class, 'updateCountry'])->middleware('platform.permission:companies.manage');
        Route::get('/companies/{company}/subscription', [PlatformCompanySubscriptionController::class, 'show'])->middleware('platform.permission:billing.view');
        Route::patch('/companies/{company}/subscription', [PlatformCompanySubscriptionController::class, 'update'])->middleware('platform.permission:billing.manage');

        // #7726 (BC-21 BILLING) — configuration des passerelles de paiement
        // (Stripe/Chargily) depuis l'admin : stockage chiffré en BDD,
        // précédence BDD → fallback env, secrets write-only jamais renvoyés
        // en clair (masque), test de connexion. Permission `billing.manage`.
        Route::get('/billing/gateways', [PlatformPaymentGatewayController::class, 'index'])->middleware('platform.permission:billing.manage');
        Route::put('/billing/gateways', [PlatformPaymentGatewayController::class, 'update'])->middleware('platform.permission:billing.manage');
        Route::post('/billing/gateways/{gateway}/test', [PlatformPaymentGatewayController::class, 'test'])
            ->where('gateway', '[a-z]+')->middleware('platform.permission:billing.manage');

        // BC-14 INTEGRATION (#9847) — onglet « Connecteurs » côté plateforme :
        // connexion DYNAMIQUE des comptes externes de l'éditeur (banques qui
        // reçoivent les paiements des tenants, PSP, services), plus un index
        // en lecture des intégrations existantes. Les secrets sont chiffrés au
        // repos et write-only ; le formulaire est piloté par le schéma du
        // catalogue, donc ajouter un type de connecteur ne demande aucun code.
        Route::prefix('connectors')->group(function (): void {
            Route::get('/catalog', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'catalog'])
                ->middleware('platform.permission:connectors.view');
            Route::get('/overview', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'overview'])
                ->middleware('platform.permission:connectors.view');
            Route::get('/connections', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'index'])
                ->middleware('platform.permission:connectors.view');
            Route::post('/connections', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'store'])
                ->middleware('platform.permission:connectors.manage');
            Route::patch('/connections/{id}', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'update'])
                ->whereNumber('id')->middleware('platform.permission:connectors.manage');
            Route::patch('/connections/{id}/status', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'setStatus'])
                ->whereNumber('id')->middleware('platform.permission:connectors.manage');
            Route::delete('/connections/{id}', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'destroy'])
                ->whereNumber('id')->middleware('platform.permission:connectors.manage');
            Route::post('/connections/{id}/test', [\App\Modules\Connectors\Interfaces\Api\V1\Controllers\PlatformConnectorController::class, 'test'])
                ->whereNumber('id')->middleware('platform.permission:connectors.manage');
        });
        // BC-38 PAIEMENTS (#8690) — registre des moyens de paiement de la
        // plateforme. Ne pas confondre avec `/billing/gateways` ci-dessus
        // (BC-21 BILLING : passerelles d'abonnement Stripe/Chargily). Ici il
        // s'agit du socle de paiement interne : les TYPES viennent du code
        // (lecture seule, aucun endpoint d'écriture) et les INSTANCES sont de
        // la configuration — c'est ce qui permet de basculer un marché d'une
        // instance à une autre sans déploiement.
        Route::prefix('payments')->group(function (): void {
            Route::get('/provider-types', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'types'])
                ->middleware('platform.permission:payments.view');
            Route::get('/provider-instances', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'indexInstances'])
                ->middleware('platform.permission:payments.view');
            Route::post('/provider-instances', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'storeInstance'])
                ->middleware('platform.permission:payments.manage');
            Route::patch('/provider-instances/{instance}', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'updateInstance'])
                ->whereNumber('instance')->middleware('platform.permission:payments.manage');
            Route::patch('/provider-instances/{instance}/status', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'setInstanceStatus'])
                ->whereNumber('instance')->middleware('platform.permission:payments.manage');
            Route::post('/webhook-endpoints', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'storeWebhookEndpoint'])
                ->middleware('platform.permission:payments.manage');
            Route::get('/transactions', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'transactions'])
                ->middleware('platform.permission:payments.view');
            Route::get('/reconciliations', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'reconciliations'])
                ->middleware('platform.permission:payments.view');
            Route::post('/reconciliations', [\App\Modules\Paiements\Interfaces\Api\V1\Controllers\PlatformPaymentProviderController::class, 'runReconciliation'])
                ->middleware('platform.permission:payments.manage');
        });

        Route::get('/companies/{company}/features', [PlatformCompanyFeatureController::class, 'show'])->middleware('platform.permission:companies.view');
        Route::patch('/companies/{company}/features', [PlatformCompanyFeatureController::class, 'update'])->middleware('platform.permission:companies.manage');

        // MAT-010 (#5868) — Feature kill switches : stopper un module pour
        // toute la plateforme (fail-closed, sans suppression de données).
        // Bascules idempotentes + audit (feature_kill_switches + canal audit).
        Route::get('/feature-kill-switches', [PlatformFeatureKillSwitchController::class, 'index'])->middleware('platform.permission:killswitch.manage');
        Route::post('/feature-kill-switches', [PlatformFeatureKillSwitchController::class, 'activate'])->middleware('platform.permission:killswitch.manage');
        Route::delete('/feature-kill-switches/{key}', [PlatformFeatureKillSwitchController::class, 'deactivate'])
            ->where('key', '[A-Za-z0-9_.-]+')->middleware('platform.permission:killswitch.manage');
        Route::get('/metrics/overview', PlatformMetricsOverviewController::class)->middleware('platform.permission:metrics.view');

        // PA2-QA-006 — Redis/jobs observability (queue depth, failed jobs,
        // scheduled task last-run) for the super-admin "System" screen.
        Route::get('/observability/queues', QueueObservabilityController::class)->middleware('platform.permission:observability.view');

        // PA2-ADM-005 — Cross-tenant notification failure rate (24h) +
        // curated runbook links for the super-admin "System" screen.
        Route::get('/observability/notifications', PlatformNotificationObservabilityController::class)->middleware('platform.permission:observability.view');

        Route::get('/company-requests', [PlatformCompanyRequestController::class, 'index'])->middleware('platform.permission:companies.view');
        Route::get('/company-requests/{id}', [PlatformCompanyRequestController::class, 'show'])->whereNumber('id')->middleware('platform.permission:companies.view');
        Route::patch('/company-requests/{id}', [PlatformCompanyRequestController::class, 'updateStatus'])->whereNumber('id')->middleware('platform.permission:companies.provision');

        Route::get('/crm/pipeline', PlatformCrmPipelineController::class)->middleware('platform.permission:crm.view');

        // Tranche #7595 — les leads d'acquisition de la vitrine etaient ecrits
        // (POST /marketing/leads) et JAMAIS relus : aucune route GET n'existait.
        // Lecture seule, meme garde que le pipeline CRM.
        Route::get('/marketing/leads', [PlatformMarketingLeadController::class, 'index'])->middleware('platform.permission:crm.view');
        // #8440 — qualification des leads (statut + note interne) : portée par
        // l'écran « Prendre des parts » (suivi des intentions de prise de
        // parts), même garde que la lecture.
        Route::patch('/marketing/leads/{lead}', [PlatformMarketingLeadController::class, 'update'])->whereNumber('lead')->middleware('platform.permission:crm.view');

        // PA2-COMM-012 — Pilot client support center: super-admin triage of
        // tenant-opened support tickets (status, priority, assignment, reply).
        Route::get('/support-tickets', [PlatformSupportTicketController::class, 'index'])->middleware('platform.permission:support.manage');
        Route::get('/support-tickets/{supportTicket}', [PlatformSupportTicketController::class, 'show'])->whereNumber('supportTicket')->middleware('platform.permission:support.manage');
        Route::post('/support-tickets/{supportTicket}/reply', [PlatformSupportTicketController::class, 'reply'])->whereNumber('supportTicket')->middleware('platform.permission:support.manage');
        Route::patch('/support-tickets/{supportTicket}/triage', [PlatformSupportTicketController::class, 'triage'])->whereNumber('supportTicket')->middleware('platform.permission:support.manage');

        // PA2-COMM-005 — Platform-wide announcements (maintenance, feature,
        // incident, action required) broadcast by super-admin to all or a
        // selected subset of companies.
        Route::get('/announcements', [PlatformAnnouncementController::class, 'index'])->middleware('platform.permission:announcements.manage');
        Route::post('/announcements', [PlatformAnnouncementController::class, 'store'])->middleware('platform.permission:announcements.manage');
        Route::get('/announcements/{announcement}', [PlatformAnnouncementController::class, 'show'])->middleware('platform.permission:announcements.manage');
        Route::delete('/announcements/{announcement}', [PlatformAnnouncementController::class, 'destroy'])->middleware('platform.permission:announcements.manage');

        // QA wave 2026-08-14 — T004 (#2229) : CRUD utilisateurs plateforme.
        Route::get('/users', [PlatformUserController::class, 'index'])->middleware('platform.permission:users.view');
        Route::post('/users', [PlatformUserController::class, 'store'])->middleware('platform.permission:users.manage');
        Route::get('/users/{user}', [PlatformUserController::class, 'show'])->whereNumber('user')->middleware('platform.permission:users.view');
        Route::patch('/users/{user}', [PlatformUserController::class, 'update'])->whereNumber('user')->middleware('platform.permission:users.manage');
        Route::delete('/users/{user}', [PlatformUserController::class, 'destroy'])->whereNumber('user')->middleware('platform.permission:users.manage');
        Route::post('/users/{user}/activate', [PlatformUserController::class, 'activate'])->whereNumber('user')->middleware('platform.permission:users.manage');
        Route::post('/users/{user}/deactivate', [PlatformUserController::class, 'deactivate'])->whereNumber('user')->middleware('platform.permission:users.manage');
        Route::post('/users/{user}/suspend', [PlatformUserController::class, 'suspend'])->whereNumber('user')->middleware('platform.permission:users.manage');

        // #7553 — Équipe interne de la plateforme : le super admin délègue
        // (support, finance, ops, marketing) au lieu de partager le compte
        // omniscient. `team.manage` n'est porté que par le rôle `super_admin`.
        Route::prefix('team')->middleware('platform.permission:team.manage')->group(function (): void {
            Route::get('/', [PlatformTeamController::class, 'index']);
            Route::post('/', [PlatformTeamController::class, 'store']);
            Route::patch('/{superAdmin}/role', [PlatformTeamController::class, 'updateRole'])->whereNumber('superAdmin');
            Route::post('/{superAdmin}/activate', [PlatformTeamController::class, 'activate'])->whereNumber('superAdmin');
            Route::post('/{superAdmin}/deactivate', [PlatformTeamController::class, 'deactivate'])->whereNumber('superAdmin');
        });

        // PA2-ADM-006 — Secure super-admin impersonation ("log in as this
        // employee"): mandatory reason, hard time limit, fully audited.
        Route::get('/impersonations', [PlatformImpersonationController::class, 'index'])->middleware('platform.permission:impersonate');
        Route::post('/impersonations', [PlatformImpersonationController::class, 'store'])->middleware('platform.permission:impersonate');
        Route::delete('/impersonations/{session}', [PlatformImpersonationController::class, 'destroy'])->whereNumber('session')->middleware('platform.permission:impersonate');

        // Edge node management (super-admin).
        // Uses EdgeNodeController against the canonical UUID edge_nodes
        // schema (see issue #1291) — the legacy bigint-schema EdgeController
        // equivalents were removed because that schema is never created.
        Route::prefix('edge/nodes')->group(function (): void {
            Route::get('/', [EdgeNodeController::class, 'listAllNodes'])->middleware('platform.permission:edge.manage');
            Route::post('/{nodeId}/sync', [EdgeNodeController::class, 'forceSync'])->middleware('platform.permission:edge.manage');
            Route::delete('/{nodeId}', [EdgeNodeController::class, 'revokeNode'])->middleware('platform.permission:edge.manage');
        });

        // #8673 (épic #8670) — pilotage de l'infrastructure de déploiement.
        // Lecture de l'état des stacks (registres deploy/*-stacks.json) et
        // bascule d'un tier vers une autre stack. La bascule n'exécute rien
        // ici : elle émet un `repository_dispatch` que
        // .github/workflows/stack-switch-dispatch.yml route vers
        // stack-switch.yml (qui détient les secrets et applique les garde-fous
        // de données prod). Permission dédiée `infra.manage` : ce bouton peut
        // couper la plateforme, il n'est pas délégué au support.
        Route::prefix('infra')->middleware('platform.permission:infra.manage')->group(function (): void {
            Route::get('/stacks', [\App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformInfraController::class, 'stacks']);
            Route::post('/stack-switch', [\App\Modules\Platform\Interfaces\Api\V1\Controllers\PlatformInfraController::class, 'switch']);
        });
    });
    // Admin cockpit (super-admin) — contrat SPA front/admin-dashboard.
    // Endpoints appelés par le SPA sans exister côté API (issue #1764) :
    // création côté API des routes manquantes (décision produit).
    Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive'])->prefix('admin')->group(function (): void {
        // Issue #2624 : impersonation super-admin aussi sous /admin (le SPA
        // admin-dashboard consomme /admin/*) — réutilise le contrôleur
        // platform existant (PA2-ADM-006).
        Route::get('/impersonations', [PlatformImpersonationController::class, 'index'])->middleware('platform.permission:impersonate');
        Route::post('/impersonations', [PlatformImpersonationController::class, 'store'])->middleware('platform.permission:impersonate');
        Route::delete('/impersonations/{session}', [PlatformImpersonationController::class, 'destroy'])->whereNumber('session')->middleware('platform.permission:impersonate');

        Route::get('/dashboard/stats', [PlatformAdminDashboardController::class, 'stats'])->middleware('platform.permission:metrics.view');
        Route::get('/dashboard/activities', [PlatformAdminDashboardController::class, 'activities'])->middleware('platform.permission:metrics.view');
        Route::get('/dashboard/alerts', [PlatformAdminDashboardController::class, 'alerts'])->middleware('platform.permission:metrics.view');
        Route::post('/dashboard/alerts/{alertKey}/dismiss', [PlatformAdminDashboardController::class, 'dismissAlert'])
            ->where('alertKey', '[A-Za-z0-9\-_]+')->middleware('platform.permission:metrics.view');

        // Edge nodes : réutilisation du contrôleur EdgeSync existant
        // (listAllNodes / forceSync / revokeNode) — alias des routes
        // /platform/edge/nodes pour le contrat SPA /admin/edge-nodes.
        // #7973 — ces alias /admin des routes /platform/edge/nodes perdaient
        // la garde `edge.manage` au passage (bypass de la matrice #7553).
        Route::get('/edge-nodes', [EdgeNodeController::class, 'listAllNodes'])->middleware('platform.permission:edge.manage');
        Route::post('/edge-nodes/{nodeId}/sync', [EdgeNodeController::class, 'forceSync'])->middleware('platform.permission:edge.manage');
        Route::post('/edge-nodes/{nodeId}/revoke', [EdgeNodeController::class, 'revokeNode'])->middleware('platform.permission:edge.manage');

        // #8020 — contenus CROSS-TENANT (titres et messages des conversations
        // IA de tous les tenants) : `companies.manage` (admin seul), la
        // permission la plus forte du catalogue sur des données tenant —
        // alignée sur la garde déjà déclarée par le SPA (`/chat`).
        Route::get('/ai/conversations', [PlatformAdminAiConversationController::class, 'index'])->middleware('platform.permission:companies.manage');
        Route::get('/ai/conversations/{conversation}/messages', [PlatformAdminAiConversationController::class, 'messages'])
            ->whereNumber('conversation')->middleware('platform.permission:companies.manage');
        Route::post('/ai/chat', [PlatformAdminAiConversationController::class, 'chat'])->middleware('platform.permission:companies.manage');

        // BC-25 #6694 — pilotage des surveys de solutions (stats de conversion
        // du wizard vitrine, agrégées depuis marketing_leads type solution_survey).
        // #8020 — agrégats des leads `solution_survey` (table marketing_leads) :
        // même famille que /admin/marketing/leads (`crm.view`, marketing + admin).
        Route::get('/solutions/survey-stats', [PlatformSolutionSurveyStatsController::class, 'index'])->middleware('platform.permission:crm.view');
        Route::get('/marketing/leads', [PlatformMarketingLeadController::class, 'index'])->middleware('platform.permission:crm.view');
        // #8440 — alias /admin du PATCH /platform/marketing/leads (contrat
        // SPA admin-dashboard) : qualification des intentions de prise de
        // parts et de tout lead du pipeline, même garde que la lecture.
        Route::patch('/marketing/leads/{lead}', [PlatformMarketingLeadController::class, 'update'])->whereNumber('lead')->middleware('platform.permission:crm.view');

        // ─────────────────────────────────────────────────────────────────
        // Marketing OS — espace Super Admin de pilotage marketing.
        // Audit : docs/specifications/MARKETING_OS_AUDIT.md.
        //
        // Ces routes administrent les données marketing du tenant CIBLÉ,
        // dans son propre contexte (`TenantManager::withinTenant`), exactement
        // comme `/companies/{company}/fundraising/settings` (#8441) : le
        // `search_path` du tenant est actif pendant la requête, donc le scope
        // `BelongsToCompany` garantit l'isolation sans `where('company_id')`
        // recopié à la main.
        //
        // Elles ne doublonnent PAS les routes tenant `/marketing/*` (celles-ci
        // sont réservées au rôle manager d'UNE entreprise via
        // `api.manager:marketing,principal`) : ici on est sur la console
        // plateforme (`auth:super_admin_api`). Lecture = `marketing_os.view`
        // (rôle plateforme `marketing` inclus) ; écriture et confirmation de
        // mise en ligne = `marketing_os.manage`.
        // ─────────────────────────────────────────────────────────────────
        // Le controleur unique de 1 022 lignes a ete decoupe par ressource
        // (campagnes/idees, mediatheque, publications, visibilite) : chaque
        // surface porte un agregat HTTP, et les garanties transverses
        // (pagination bornee, echappement LIKE, gardes de rattachement tenant)
        // vivent dans le trait ResolvesMarketingTenant. Les chemins, methodes
        // et permissions sont INCHANGES — seul le controleur cible change.
        $marketingCampaigns = \App\Modules\Marketing\Interfaces\Api\V1\Controllers\MarketingCampaignsController::class;
        $marketingAssets = \App\Modules\Marketing\Interfaces\Api\V1\Controllers\MarketingAssetsController::class;
        $marketingPublications = \App\Modules\Marketing\Interfaces\Api\V1\Controllers\MarketingPublicationsController::class;
        $marketingVisibility = \App\Modules\Marketing\Interfaces\Api\V1\Controllers\MarketingVisibilityController::class;

        Route::get('/companies/{company}/marketing-os/overview', [$marketingVisibility, 'overview'])->middleware('platform.permission:marketing_os.view');
        Route::get('/companies/{company}/marketing-os/campaigns', [$marketingCampaigns, 'indexCampaigns'])->middleware('platform.permission:marketing_os.view');
        Route::post('/companies/{company}/marketing-os/campaigns', [$marketingCampaigns, 'storeCampaign'])->middleware('platform.permission:marketing_os.manage');
        Route::get('/companies/{company}/marketing-os/ideas', [$marketingCampaigns, 'indexIdeas'])->middleware('platform.permission:marketing_os.view');
        Route::post('/companies/{company}/marketing-os/ideas', [$marketingCampaigns, 'storeIdea'])->middleware('platform.permission:marketing_os.manage');
        Route::patch('/companies/{company}/marketing-os/ideas/{idea}', [$marketingCampaigns, 'updateIdea'])->whereNumber('idea')->middleware('platform.permission:marketing_os.manage');
        Route::post('/companies/{company}/marketing-os/ideas/{idea}/promote', [$marketingCampaigns, 'promoteIdea'])->whereNumber('idea')->middleware('platform.permission:marketing_os.manage');
        Route::get('/companies/{company}/marketing-os/assets', [$marketingAssets, 'indexAssets'])->middleware('platform.permission:marketing_os.view');
        Route::post('/companies/{company}/marketing-os/assets', [$marketingAssets, 'storeAsset'])->middleware('platform.permission:marketing_os.manage');
        Route::get('/companies/{company}/marketing-os/assets/{asset}/publications', [$marketingAssets, 'assetPublications'])->whereNumber('asset')->middleware('platform.permission:marketing_os.view');
        // #8675 — la mediatheque etait en ECRITURE SEULE : le binaire etait
        // stocke sur le disk prive mais aucune route ne le relisait. Le detail
        // et le telechargement sont donc ajoutes AVANT la route de detail
        // generique, et `{asset}` est contraint au numerique pour qu'aucun
        // segment texte (« download ») ne puisse etre pris pour un identifiant.
        Route::get('/companies/{company}/marketing-os/assets/{asset}/download', [$marketingAssets, 'downloadAsset'])->whereNumber('asset')->middleware('platform.permission:marketing_os.view');
        Route::get('/companies/{company}/marketing-os/assets/{asset}', [$marketingAssets, 'showAsset'])->whereNumber('asset')->middleware('platform.permission:marketing_os.view');
        Route::get('/companies/{company}/marketing-os/publications', [$marketingPublications, 'indexPublications'])->middleware('platform.permission:marketing_os.view');
        Route::post('/companies/{company}/marketing-os/publications', [$marketingPublications, 'storePublication'])->middleware('platform.permission:marketing_os.manage');
        Route::patch('/companies/{company}/marketing-os/publications/{publication}/status', [$marketingPublications, 'updatePublicationStatus'])->whereNumber('publication')->middleware('platform.permission:marketing_os.manage');
        // #8530 — remontee des statistiques REELLES de la plateforme (aucune
        // valeur inventee : « indisponible » est un etat explicite).
        Route::post('/companies/{company}/marketing-os/publications/{publication}/stats/refresh', [$marketingPublications, 'refreshPublicationStats'])->whereNumber('publication')->middleware('platform.permission:marketing_os.manage');

        // #8531 — objectifs de visibilite SEO/SEA/AEO/GEO rattaches aux contenus.
        Route::get('/companies/{company}/marketing-os/visibility-objectives', [$marketingVisibility, 'indexVisibilityObjectives'])->middleware('platform.permission:marketing_os.view');
        Route::post('/companies/{company}/marketing-os/visibility-objectives', [$marketingVisibility, 'storeVisibilityObjective'])->middleware('platform.permission:marketing_os.manage');

        // #8532 — matrice des capacites REELLES de publication par plateforme
        // (quelles plateformes autorisent le direct, et pourquoi les autres
        // restent en mode assiste).
        Route::get('/companies/{company}/marketing-os/publishing-capabilities', [$marketingVisibility, 'publishingCapabilities'])->middleware('platform.permission:marketing_os.view');

        // #8708 — Gestion et rédaction du Blog Vitrine depuis le Super Admin
        $blogController = \App\Modules\Marketing\Interfaces\Api\V1\Controllers\PlatformBlogController::class;
        Route::get('/blog/posts', [$blogController, 'index'])->middleware('platform.permission:marketing_os.view');
        Route::get('/blog/posts/{slug}', [$blogController, 'show'])->middleware('platform.permission:marketing_os.view');
        Route::post('/blog/posts', [$blogController, 'store'])->middleware('platform.permission:marketing_os.manage');
        Route::put('/blog/posts/{slug}', [$blogController, 'update'])->middleware('platform.permission:marketing_os.manage');
        Route::delete('/blog/posts/{slug}', [$blogController, 'destroy'])->middleware('platform.permission:marketing_os.manage');

        // #7496 — conversions du funnel d'acquisition par étape/jour/source
        // (dashboard admin CRM commercial, données acquisition_funnel_events).
        Route::get('/funnel/stats', [PlatformAcquisitionFunnelController::class, 'index'])->middleware('platform.permission:metrics.view');

        // #8020 — alertes flotte de TOUS les tenants (messages véhicule +
        // raison sociale) : données tenant cross-tenant → `companies.manage`.
        Route::get('/fleet/alerts', [PlatformAdminFleetAlertController::class, 'index'])->middleware('platform.permission:companies.manage');

        // #8020 — rapports RH cross-tenant (headcount, turnover, absentéisme,
        // résumé de paie, formation) : agrégats de rémunération de tous les
        // tenants → `companies.manage` (admin seul), même permission que
        // l'écran « Exports » du SPA. Le support/finance/ops en sont exclus.
        Route::get('/hr-reports', [PlatformHrReportController::class, 'generate'])->middleware('platform.permission:companies.manage');

        // Issue #2634 : équivalents /admin des vues Training et Webhooks
        // (les routes tenant /training/* et /webhooks* sont api.manager → 401 super-admin).
        // #8020 — vue cross-tenant des formations (cours, sessions,
        // inscriptions nominatives) : données RH de tous les tenants →
        // `companies.manage`.
        Route::get('/training/courses', [PlatformAdminTrainingController::class, 'indexCourses'])->middleware('platform.permission:companies.manage');
        Route::get('/training/sessions', [PlatformAdminTrainingController::class, 'indexSessions'])->middleware('platform.permission:companies.manage');
        Route::get('/training/enrollments', [PlatformAdminTrainingController::class, 'indexEnrollments'])->middleware('platform.permission:companies.manage');
        // #7973 — webhooks sortants vers une URL arbitraire = canal
        // d'exfiltration des événements plateforme : TOUT le bloc (lecture
        // comprise — les configs révèlent URLs cibles et secrets) exige
        // `webhooks.manage` (admin + ops).
        Route::get('/webhooks', [PlatformAdminWebhookController::class, 'index'])->middleware('platform.permission:webhooks.manage');
        Route::get('/webhooks/events', [PlatformAdminWebhookController::class, 'events'])->middleware('platform.permission:webhooks.manage');
        Route::post('/webhooks', [PlatformAdminWebhookController::class, 'store'])->middleware('platform.permission:webhooks.manage');
        Route::get('/webhooks/{webhookEndpoint}', [PlatformAdminWebhookController::class, 'show'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::put('/webhooks/{webhookEndpoint}', [PlatformAdminWebhookController::class, 'update'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::patch('/webhooks/{webhookEndpoint}', [PlatformAdminWebhookController::class, 'update'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::delete('/webhooks/{webhookEndpoint}', [PlatformAdminWebhookController::class, 'destroy'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::post('/webhooks/{webhookEndpoint}/test', [PlatformAdminWebhookController::class, 'test'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::get('/webhooks/{webhookEndpoint}/dead-letters', [PlatformAdminWebhookController::class, 'deadLetters'])->whereNumber('webhookEndpoint')->middleware('platform.permission:webhooks.manage');
        Route::post('/webhooks/{webhookEndpoint}/dead-letters/{delivery}/replay', [PlatformAdminWebhookController::class, 'replayDeadLetter'])->whereNumber('webhookEndpoint')->whereNumber('delivery')->middleware('platform.permission:webhooks.manage');

        // #7347 — édition des contenus d'e-mails depuis la plateforme admin
        // (Paramètres › E-mails). Surcharge par (template, locale) ; sans
        // surcharge, l'e-mail garde sa valeur par défaut du catalogue.
        // #7973 — bloc /admin des réglages plateforme sous `settings.manage`
        // (admin seul) : éditer les templates d'e-mails officiels = phishing
        // via mails légitimes ; réglages IA = clés chiffrées.
        Route::get('/email-templates', [PlatformEmailTemplateController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::put('/email-templates', [PlatformEmailTemplateController::class, 'update'])->middleware('platform.permission:settings.manage');
        Route::delete('/email-templates', [PlatformEmailTemplateController::class, 'reset'])->middleware('platform.permission:settings.manage');
        Route::post('/email-templates/preview', [PlatformEmailTemplateController::class, 'preview'])->middleware('platform.permission:settings.manage');

        Route::get('/platform/marketing/oauth-config', [PlatformMarketingOAuthConfigController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::put('/platform/marketing/oauth-config', [PlatformMarketingOAuthConfigController::class, 'update'])->middleware('platform.permission:settings.manage');

        // #7384 — assistant IA : réglages éditables depuis le cockpit. Les
        // valeurs sensibles sont chiffrées au repos et ne sont JAMAIS renvoyées.
        Route::get('/platform/ai/settings', [PlatformAiSettingsController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::put('/platform/ai/settings', [PlatformAiSettingsController::class, 'update'])->middleware('platform.permission:settings.manage');
        Route::post('/platform/ai/settings/reset', [PlatformAiSettingsController::class, 'reset'])->middleware('platform.permission:settings.manage');
        // Test à blanc du fournisseur : valider une clé AVANT d'activer l'IA.
        Route::post('/platform/ai/test-connection', [PlatformAiSettingsController::class, 'testConnection'])->middleware('platform.permission:settings.manage');

        // COULOIR 16 — M1 · seuil de catégories de la découverte publique.
        // Même permission que les autres réglages de plateforme : un super
        // admin de support n'hérite pas du réglage commercial. `PUT` et non
        // `POST` : rejouer la même valeur ne doit produire aucune écriture ni
        // aucune ligne d'audit.
        Route::get('/platform/discovery/settings', [PlatformDiscoverySettingsController::class, 'show'])->middleware('platform.permission:settings.manage');
        Route::put('/platform/discovery/settings', [PlatformDiscoverySettingsController::class, 'update'])->middleware('platform.permission:settings.manage');

        // Verinox hosted SaaS policy and seller setup. This prepares the offer
        // from the admin without publishing prices or opening the checkout.
        Route::get('/platform/verinox/commercial-settings', [PlatformVerinoxCommercialSettingsController::class, 'show'])->middleware('platform.permission:settings.manage');
        Route::put('/platform/verinox/commercial-settings', [PlatformVerinoxCommercialSettingsController::class, 'update'])->middleware('platform.permission:settings.manage');

        // #7385 — suivi de l'assistant, tous tenants (usage, coûts, erreurs).
        // #8020 — onglets de l'écran Paramètres › Assistant IA, dont la garde
        // SPA est `settings.manage` : même permission que le bloc
        // /admin/platform/ai/settings voisin (admin seul).
        Route::get('/platform/ai/monitoring', [PlatformAiMonitoringController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::get('/platform/ai/health', [PlatformAiMonitoringController::class, 'health'])->middleware('platform.permission:settings.manage');

        // #7973 — fériés nationaux + barèmes fiscaux + cotisations sociales
        // (intégrité de la paie nationale) + validation des taux : tout le
        // bloc réglages passe sous `settings.manage` (admin seul).
        // Public holidays (issue #1811) — super-admin : CRUD fériés nationaux.
        Route::get('/public-holidays', [PublicHolidayController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::post('/public-holidays', [PublicHolidayController::class, 'store'])->middleware('platform.permission:settings.manage');
        Route::put('/public-holidays/{publicHoliday}', [PublicHolidayController::class, 'update'])->whereNumber('publicHoliday')->middleware('platform.permission:settings.manage');
        Route::delete('/public-holidays/{publicHoliday}', [PublicHolidayController::class, 'destroy'])->whereNumber('publicHoliday')->middleware('platform.permission:settings.manage');

        // Islamic calendar (issue #1812) — super-admin : dates mobiles des
        // fêtes islamiques (Aïd, Maouloud, Tamkharit…) par année.
        Route::get('/islamic-calendar', [IslamicCalendarController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::post('/islamic-calendar/confirm-year/{year}', [IslamicCalendarController::class, 'confirmYear'])->whereNumber('year')->middleware('platform.permission:settings.manage');
        Route::put('/islamic-calendar/{holidayKey}/{year}', [IslamicCalendarController::class, 'update'])
            ->whereIn('holidayKey', ['eid_al_fitr', 'eid_al_adha', 'mawlid', 'tahmarit', 'muharram'])
            ->whereNumber('year')->middleware('platform.permission:settings.manage');

        // Issue #1814 — barèmes fiscaux nationaux (CRUD admin) + simulation.
        Route::get('/tax-slabs', [TaxSlabAdminController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::post('/tax-slabs', [TaxSlabAdminController::class, 'store'])->middleware('platform.permission:settings.manage');
        Route::put('/tax-slabs/{taxSlab}', [TaxSlabAdminController::class, 'update'])->whereNumber('taxSlab')->middleware('platform.permission:settings.manage');
        Route::delete('/tax-slabs/{taxSlab}', [TaxSlabAdminController::class, 'destroy'])->whereNumber('taxSlab')->middleware('platform.permission:settings.manage');
        Route::post('/tax-slabs/reset-defaults', [TaxSlabAdminController::class, 'resetDefaults'])->middleware('platform.permission:settings.manage');
        // #8020 — simulation sur les barèmes/paramètres nationaux, appelée par
        // les écrans Paramètres › Barèmes fiscaux et Cotisations sociales
        // (tous deux `settings.manage`) : même permission.
        Route::post('/payroll/simulate', [PayrollSimulationController::class, 'simulate'])->middleware('platform.permission:settings.manage');

        // Issue #1874 — audit des calculs de paie (vue plateforme, cross-tenant :
        // filtre company_id optionnel ; le platform_admin est autorisé par
        // PayrollAuditPolicy — pattern #1917).
        // #7973 — cas tranché en PR : traces salariales cross-tenant →
        // nouvelle permission `payroll.view` (finance + ops ; le support en
        // est exclu — données de rémunération). Le Gate PayrollAuditPolicy
        // reste en dessous (défense en profondeur).
        Route::get('/payroll/audit', [PayrollAuditController::class, 'index'])->middleware('platform.permission:payroll.view');
        Route::get('/payroll/audit/{correlationId}', [PayrollAuditController::class, 'show'])->whereUuid('correlationId')->middleware('platform.permission:payroll.view');

        // Issue #1815 — cotisations sociales nationales (CRUD admin).
        Route::get('/social-contributions', [SocialContributionAdminController::class, 'index'])->middleware('platform.permission:settings.manage');
        Route::post('/social-contributions', [SocialContributionAdminController::class, 'store'])->middleware('platform.permission:settings.manage');
        Route::put('/social-contributions/{socialContribution}', [SocialContributionAdminController::class, 'update'])->whereNumber('socialContribution')->middleware('platform.permission:settings.manage');
        Route::delete('/social-contributions/{socialContribution}', [SocialContributionAdminController::class, 'destroy'])->whereNumber('socialContribution')->middleware('platform.permission:settings.manage');

        // Issue #1813 — validation des modifications de taux légaux
        // (approbation/rejet réservés au platform_admin).
        Route::get('/rate-validation/pending', [RateValidationAdminController::class, 'pending'])->middleware('platform.permission:settings.manage');
        Route::put('/rate-validation/{table}/{id}/approve', [RateValidationAdminController::class, 'approve'])
            ->whereIn('table', ['tax_slabs', 'social_contributions'])->whereNumber('id')->middleware('platform.permission:settings.manage');
        Route::put('/rate-validation/{table}/{id}/reject', [RateValidationAdminController::class, 'reject'])
            ->whereIn('table', ['tax_slabs', 'social_contributions'])->whereNumber('id')->middleware('platform.permission:settings.manage');

        // Issue #2269 — gestion des utilisateurs plateforme (contrat SPA
        // UsersView/UserDetailView réels, plus de mocks).
        // #7973 — la consultation exige `users.view`, la modification
        // `users.manage` (la matrice #7553 portait déjà les deux).
        Route::get('/users', [PlatformUsersController::class, 'index'])->middleware('platform.permission:users.view');
        Route::get('/users/{user}', [PlatformUsersController::class, 'show'])->whereNumber('user')->middleware('platform.permission:users.view');
        Route::patch('/users/{user}', [PlatformUsersController::class, 'update'])->whereNumber('user')->middleware('platform.permission:users.manage');
    });
});
