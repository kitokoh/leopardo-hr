<?php

namespace App\Providers;

use App\AI\LLMClient;
use App\AI\Privacy\AiCloudPolicy;
use App\AI\Providers\ClaudeClient;
use App\AI\Providers\FakeLLMClient;
use App\AI\Providers\GroqClient;
use App\AI\Providers\OpenAIClient;
use App\AI\ResilientLLMClient;
use App\AI\Support\LLMCircuitBreaker;
use App\Contracts\Queue\OutboundWebhookSigner;
use App\Contracts\Queue\OutboundWebhookTransport;
use App\Core\AI\Domain\Contracts\SpeechToTextPort;
use App\Core\AI\Infrastructure\Adapters\GroqWhisperAdapter;
use App\Core\AI\Infrastructure\Adapters\UnavailableSpeechToTextAdapter;
use App\Core\Auth\Domain\Contracts\InvitationActivationContract;
use App\Core\Auth\Domain\Contracts\SmsCodeSenderContract;
use App\Core\Auth\Domain\Contracts\TokenRevocationContract;
use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;
use App\Core\Auth\Domain\Models\Employee;
use App\Core\Auth\Infrastructure\Services\AccountStatusGuard;
use App\Core\Auth\Infrastructure\Services\TokenRevocationService;
use App\Core\Auth\Infrastructure\Services\VerinoxMailConfig;
use App\Core\Auth\Infrastructure\Sms\LogOnlySmsCodeSender;
use App\Core\Notifications\Contracts\InAppNotifier;
use App\Core\Outbox\Contracts\OutboxPublisher;
use App\Core\Outbox\Infrastructure\DatabaseOutboxPublisher;
use App\Core\Privacy\Infrastructure\Services\PiiRegistry;
use App\Core\Security\InsecureConfigurationGuard;
use App\Core\Solutions\Contracts\SolutionPermissionInstaller;
use App\Core\Solutions\Contracts\VerticalPermissionCatalogue;
use App\Core\Solutions\Infrastructure\Services\CatalogueVerticalPermissionCatalogue;
use App\Core\Solutions\Infrastructure\Services\ManifestSolutionPermissionInstaller;
use App\Core\Tenant\TenantManager;
use App\Jobs\Services\HmacWebhookSigner;
use App\Jobs\Services\HttpOutboundWebhookTransport;
use App\Modules\Billing\Domain\Enums\PlanCode;
use App\Modules\Billing\Domain\Services\EntitlementGuard;
use App\Modules\HR\Infrastructure\Services\InvitationActivationService;
use App\Modules\HR\Infrastructure\Services\PiiLifecycleService;
use App\Modules\Notification\Infrastructure\Services\InAppNotifierAdapter;
use App\Modules\Payroll\Infrastructure\Services\IslamicCalendarService;
use App\Modules\Payroll\Infrastructure\Services\PublicHolidayService;
use App\Policies\CrmDashboardPolicy;
use App\Policies\CrmSearchPolicy;
use App\Policies\CrmTaskPolicy;
use App\Policies\ExpenseClaimPolicy;
use App\Policies\ExportPolicy;
use App\Policies\RecruitmentPolicy;
use App\Shared\Contracts\Discovery\PublicActivityProvider;
use App\Shared\Contracts\Discovery\PublicDiscoverableProvider;
use App\Shared\Contracts\Discovery\PublicProfileResolver;
use App\Shared\Contracts\Entitlements\FeatureEntitlements;
use App\Shared\Contracts\Establishments\EstablishmentProvider;
use App\Shared\Contracts\Geo\GeoServiceContract;
use App\Shared\Discovery\PublicActivityLocator;
use App\Shared\Discovery\PublicDiscoveryService;
use App\Shared\Discovery\PublicProfileLocator;
use App\Shared\Establishments\EstablishmentAggregationService;
use App\Shared\Services\Inventory\StockMovementRegistry;
use App\Shared\Services\PublicCommerce\PlatformSettingsRepository;
use App\Shared\Support\Entitlements\ContainerFeatureEntitlements;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(VerinoxMailSettings::class, VerinoxMailConfig::class);

        // BOS-021 (#8210) — primitive unique de signature des webhooks
        // SORTANTS (BC-14 INTEGRATION). Les producteurs (Billing, Travel)
        // dépendent du contrat, pas de l'implémentation : une rotation de
        // secret ou un passage à un KMS se fait ici, sans toucher aux
        // verticales.
        $this->app->bind(OutboundWebhookSigner::class, HmacWebhookSigner::class);

        // #10166 — registre des verticales qui exposent le contrat d'ECRITURE
        // de stock. Cinq modules ont chacun leur stock (Retail, Restaurant,
        // Pharmacy, FarmOs, FuelStation) et s'ignoraient : ce registre les
        // enumere derriere un vocabulaire commun, sans fusionner leurs tables.
        //
        // Les implementations sont resolues paresseusement : un tenant qui
        // n'exploite qu'une activite ne construit pas les quatre autres.
        $this->app->singleton(StockMovementRegistry::class, function ($app): StockMovementRegistry {
            return new StockMovementRegistry($app, [
                'retail' => \App\Modules\Retail\Infrastructure\Services\RetailStockMovementProvider::class,
                'restaurant' => \App\Modules\RestaurantManager\Infrastructure\Services\RestaurantStockMovementProvider::class,
                'pharmacy' => \App\Modules\Pharmacy\Infrastructure\Services\PharmacyStockMovementProvider::class,
                'farm' => \App\Modules\FarmOs\Infrastructure\Services\FarmStockMovementProvider::class,
                'fuel' => \App\Modules\FuelStation\Infrastructure\Services\FuelStockMovementProvider::class,
            ]);
        });

        // BOS-021 (#8210) — transport unique de LIVRAISON des webhooks
        // sortants. Même raison d'être que la primitive ci-dessus : deux
        // producteurs frappaient un endpoint tiers avec deux politiques
        // différentes, et l'une des deux (`Http::withoutVerifying()`) ne
        // vérifiait ni le certificat TLS ni l'hôte. Un seul transport = une
        // seule garde anti-SSRF, appliquée à tout le monde.
        $this->app->bind(OutboundWebhookTransport::class, HttpOutboundWebhookTransport::class);

        // #8726 — pont d'inversion de dépendance : le BC PAGES a besoin de
        // lire les entitlements, mais un module ne peut pas importer un autre
        // module (garde d'isolation #5584). Le module dépend du contrat
        // `FeatureEntitlements`, cet adaptateur — qui vit dans Shared — est le
        // seul endroit qui connaît à la fois le contrat et `EntitlementGuard`.
        $this->app->singleton(FeatureEntitlements::class, static function (Application $app): FeatureEntitlements {
            /** @var EntitlementGuard $guard */
            $guard = $app->make(EntitlementGuard::class);

            return new ContainerFeatureEntitlements($guard);
        });

        // #8209 / #8396 — les six verticales (CRM, EduManager, FuelStation,
        // Platform, RestaurantManager, TravelAgency) publient dans leur outbox
        // via le CONTRAT `OutboxPublisher`, jamais via l'implementation
        // concrete. Sans cette liaison, chaque module devait instancier
        // `DatabaseOutboxPublisher` lui-meme : c'etait une arete
        // Modules -> Core concrete, refusee par
        // IdentityLayerBoundariesArchitectureTest (#8717, ecart I-3).
        $this->app->bind(OutboxPublisher::class, DatabaseOutboxPublisher::class);

        // #8717 (ecart I-3) / BOS-013 (#8200) — le catalogue des permissions
        // VERTICALES et l'installeur de permissions de manifest sont consommes
        // par les modules (HR pour la delegation, TravelAgency pour
        // l'activation). Ils passent par le CONTRAT, jamais par la classe
        // concrete : sans cela, chaque module importait une arete
        // Modules -> Core concrete, refusee par
        // IdentityLayerBoundariesArchitectureTest (#8717, ecart I-3).
        $this->app->singleton(
            VerticalPermissionCatalogue::class,
            CatalogueVerticalPermissionCatalogue::class,
        );
        $this->app->singleton(
            SolutionPermissionInstaller::class,
            ManifestSolutionPermissionInstaller::class,
        );

        // SUPERAPP-P0 — decouverte publique cross-verticale : agregateur de
        // lecture seule (aucune table, aucune migration). Chaque verticale
        // fournit son provider tague `public.discoverable` depuis son propre
        // ServiceProvider (inversion de dependance, garde d'isolation #5584).
        $this->app->singleton(PublicDiscoveryService::class, function (Application $app): PublicDiscoveryService {
            /** @var iterable<PublicDiscoverableProvider> $providers */
            $providers = $app->tagged('public.discoverable');

            return new PublicDiscoveryService(
                $providers,
                $app->make(GeoServiceContract::class),
                // COULOIR 16 — seuil de catégories réglable (Superadmin).
                $app->make(PlatformSettingsRepository::class),
            );
        });
        // SUPERAPP-P1 (#8760) — RESOLUTION d'un profil public vers son tenant
        // (« ce slug est-il joignable MAINTENANT ? »). Meme inversion de
        // dependance que la decouverte : chaque verticale tague son
        // `PublicProfileResolver` sous `public.profile_resolver`, ce service
        // n'importe aucune classe `App\Modules\*` (garde #5584).
        $this->app->singleton(PublicProfileLocator::class, function (Application $app): PublicProfileLocator {
            /** @var iterable<PublicProfileResolver> $resolvers */
            $resolvers = $app->tagged('public.profile_resolver');

            return new PublicProfileLocator($resolvers);
        });
        // COULOIR 16 — M3 (#9105) — LECTURE d'une activite publique (commande,
        // reservation) dans le schema de son tenant. Meme inversion de
        // dependance que la decouverte et la resolution de profil : chaque
        // verticale tague son `PublicActivityProvider` sous
        // `public.activity_provider`, ce service n'importe aucune classe
        // `App\Modules\*` (garde #5584). Un module sans provider n'apparait
        // donc pas dans l'onglet Activites.
        $this->app->singleton(PublicActivityLocator::class, function (Application $app): PublicActivityLocator {
            /** @var iterable<PublicActivityProvider> $providers */
            $providers = $app->tagged('public.activity_provider');

            return new PublicActivityLocator($providers);
        });
        // Hub \u00ab Mes \u00e9tablissements \u00bb (#7910) \u2014 agr\u00e9gateur de LECTURE des
        // \u00e9tablissements cross-verticale. Registre PAR MODULE (d\u00e9cision
        // propri\u00e9taire) : chaque verticale tague son `EstablishmentProvider`
        // sous `establishments.provider` depuis son propre ServiceProvider, ce
        // service n'importe aucune classe `App\Modules\*` (garde #5584).
        // Ajouter une verticale au hub ne demande donc aucune modification ici.
        $this->app->singleton(EstablishmentAggregationService::class, function (Application $app): EstablishmentAggregationService {
            /** @var iterable<EstablishmentProvider> $providers */
            $providers = $app->tagged('establishments.provider');

            return new EstablishmentAggregationService($providers);
        });
        // Contrat transversal de notification in-app (garde cross-module #5584) :
        // les modules métier type-hintent le contrat Core, l'implémentation vit
        // dans le module Notification (BC-13).
        $this->app->bind(InAppNotifier::class, InAppNotifierAdapter::class);

        // #8738 — canal SMS du code OTP. Le contrat vit dans Core/Auth (pas dans
        // un module), l'implementation par defaut est audit-only tant qu'aucun
        // fournisseur de production n'est contractualise : brancher un vrai
        // fournisseur ne demande que de re-lier cette interface.
        $this->app->singleton(SmsCodeSenderContract::class, LogOnlySmsCodeSender::class);

        // #9852 — contrat de revocation/bannissement. Le contrat vit dans
        // Core/Auth/Domain/Contracts pour que les Modules (ex. Platform) n'aient
        // pas a importer la classe concrete d'Infrastructure (garde #8717).
        $this->app->singleton(
            TokenRevocationContract::class,
            TokenRevocationService::class,
        );

        // Activation d'invitation employé — contrat dans Core/Auth, implémentation
        // dans le module HR (garde #8717 : Core ne dépend pas d'un service
        // concret de module). Une seule règle d'activation pour
        // `/auth/register` et `/onboarding/invitation/{token}/activate`.
        $this->app->bind(
            InvitationActivationContract::class,
            InvitationActivationService::class,
        );

        // Canonical singleton — tous les nouveaux usages
        $this->app->singleton(TenantManager::class);

        // MAT-011 (#5869) — classification PII + cycle de vie RGPD.
        $this->app->singleton(PiiRegistry::class, fn (): PiiRegistry => new PiiRegistry((array) config('pii')));
        $this->app->singleton(PiiLifecycleService::class);

        // Issue #1811 : service jours fériés — cache Redis (repository par défaut).
        // Issue #1812 : le calendrier islamique (dates mobiles saisies par
        // l'admin) est fusionné dans le calcul des jours ouvrés.
        $this->app->singleton(IslamicCalendarService::class, fn (): IslamicCalendarService => new IslamicCalendarService(Cache::store()));
        $this->app->singleton(
            PublicHolidayService::class,
            fn (): PublicHolidayService => new PublicHolidayService(Cache::store(), app(IslamicCalendarService::class)),
        );

        $this->app->bind(LLMClient::class, function (): LLMClient {
            // A1 (#6848) — sélecteur par `ai.driver` (AI_LLM_DRIVER) ;
            // rétrocompat : `ai.provider` legacy (claude → ClaudeClient).
            $driver = (string) config('ai.driver', 'fake');
            $client = ($driver === 'claude' || (string) config('ai.provider', 'openai') === 'claude')
                ? new ClaudeClient
                : $this->llmClientForDriver($driver);

            // BOS-031 (#8221) — décorateur de résilience (retry, fallback,
            // circuit breaker, politique cloud par candidat), activé par
            // config. Flag OFF (défaut livré) = client direct : parité
            // stricte, rollback instantané par bascule d'environnement.
            if (! (bool) config('ai.resilience.enabled', false)) {
                return $client;
            }

            return new ResilientLLMClient(
                $client,
                $this->resilienceFallbacks($client->provider()),
                app(LLMCircuitBreaker::class),
                app(AiCloudPolicy::class),
                app(TenantManager::class),
            );
        });

        $this->app->singleton(LLMCircuitBreaker::class, fn (): LLMCircuitBreaker => new LLMCircuitBreaker);
        $this->app->singleton(AiCloudPolicy::class, fn (): AiCloudPolicy => new AiCloudPolicy);

        // A2 (#6849) — STT : adaptateur explicite (AI_STT_ADAPTER), sinon
        // Groq si GROQ_API_KEY posée, sinon fail-closed Unavailable (503).
        $this->app->bind(SpeechToTextPort::class, function (): SpeechToTextPort {
            $adapter = (string) (config('ai.models.stt.adapter') ?? '');

            if ($adapter === '') {
                $adapter = (string) (config('ai.providers.groq.key') ?? '') !== ''
                    ? GroqWhisperAdapter::class
                    : UnavailableSpeechToTextAdapter::class;
            }

            return app($adapter);
        });

        // Resolution des factories pour les modeles deplaces en DDD (Core/Modules/*).
        // Toutes les factories vivent a plat dans database/factories/{Model}Factory.php ;
        // le guesser par defaut de Laravel calcule le namespace complet du modele
        // (ex: Database\Factories\Core\Tenant\Domain\Models\CompanyFactory) qui n'existe
        // pas. On ne garde que le nom court de la classe.
        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            $shortName = Str::afterLast($modelName, '\\');

            return 'Database\\Factories\\'.$shortName.'Factory';
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // #9353 (audit sécurité 2026-11-10, F11) — refus de SERVIR avec un
        // mot de passe base de données vide ou égal à une valeur de
        // développement connue.
        //
        // Le contrôle est volontairement limité au runtime de service
        // (`runningInConsole() === false`) : les étapes de BUILD (composer
        // install → `artisan package:discover`, `config:cache`, migrations de
        // CI) n'ont pas de secret de production à disposition et ne doivent
        // pas échouer ici — c'est le rôle du déploiement. Un serveur réel
        // (php-fpm, Octane) n'est pas en console : il est donc bien couvert.
        if ($this->app->runningInConsole() === false) {
            InsecureConfigurationGuard::check(
                (string) $this->app->environment(),
                config('database.connections.pgsql.password') !== null
                    ? (string) config('database.connections.pgsql.password')
                    : null,
            );
        }

        // Issue #9808 / #9809 — la validité d'un jeton est décidée ICI, une
        // fois, pour TOUS les guards à jeton (employé, public, travel,
        // super-admin, mobile, kiosque).
        //
        // `authenticateAccessTokensUsing` est le hook officiel de Sanctum : il
        // remplace la résolution par défaut (`PersonalAccessToken::findToken`)
        // sans réécrire le guard. On garde la résolution standard puis on
        // ajoute les deux refus que Sanctum ne connaît pas :
        //   - jeton révoqué (liste de révocation, #9808) ;
        //   - compte banni ou non `active` (#9808 / #9809).
        //
        // Fail-closed : si la vérification lève (cache injoignable), on renvoie
        // `null` — Sanctum répond 401. Un cache muet ne prouve pas qu'un jeton
        // est valide.
        Sanctum::authenticateAccessTokensUsing(
            static function (PersonalAccessToken $token, bool $isValid): bool {
                if (! $isValid) {
                    return false;
                }

                try {
                    return app(AccountStatusGuard::class)->tokenIsUsableForRequest($token);
                } catch (\Throwable $e) {
                    Log::channel('structured')->error('auth.token_check_failed', [
                        'token_id' => $token->id,
                        'error' => $e->getMessage(),
                    ]);

                    return false;
                }
            }
        );

        // PA2-ARCH-008 : point d'enregistrement unique. Tous les Gate::policy(...)
        // vivent exclusivement dans AuthServiceProvider::boot() (y compris
        // WebhookEndpoint) ; ce provider ne garde que les Gate::define(...).
        Gate::define('export', [ExportPolicy::class, 'export']);
        Gate::define('viewExportHistory', [ExportPolicy::class, 'viewHistory']);
        Gate::define('downloadExport', [ExportPolicy::class, 'download']);

        // Issue #5719 — recherche CRM client tenant-scoped (Policy CRM).
        Gate::define('crm.search', [CrmSearchPolicy::class, 'search']);
        // Issue #5720 — timeline d'activités d'un account CRM.
        Gate::define('crm.timeline', [CrmTaskPolicy::class, 'viewTimeline']);
        // Issue #5721 — dashboard CRM pipeline & qualité des données.
        Gate::define('crm.dashboard', [CrmDashboardPolicy::class, 'viewDashboard']);

        // Issue #9680 — KPIs de recrutement (`GET /recruitment/stats`).
        // La Gate était appelée par le contrôleur mais jamais définie :
        // `cannot()` renvoyait toujours vrai → 403 pour tout le monde.
        Gate::define('recruitment.view', [RecruitmentPolicy::class, 'view']);

        // Issue #9550 — KPIs des notes de frais (`GET /expense/stats`).
        // Même trou que #9680 : le contrôleur appelle `expense.reports` /
        // `expense.manage` mais aucune Gate n'était définie, donc `cannot()`
        // renvoyait toujours vrai → 403 pour TOUS les profils, y compris le
        // principal et le comptable. On branche les Gates sur la policy
        // existante (approbation = principal/comptable/rh).
        Gate::define('expense.reports', [ExpenseClaimPolicy::class, 'viewAny']);
        Gate::define('expense.manage', [ExpenseClaimPolicy::class, 'approve']);

        Gate::define('viewApiDocs', function (?Employee $user = null) {
            // Pour l'instant, on autorise l'accès à la doc en dev, ou on peut exiger un accès Super Admin
            return app()->environment('local') || ($user && $user->company_id);
        });

        Model::preventLazyLoading(app()->isLocal());

        RateLimiter::for('api', function (Request $request) {
            // Exclure les healthchecks du rate limiting
            if ($request->is('api/v1/health')) {
                return Limit::none();
            }

            $employee = $request->user();
            if ($employee && $employee->company_id) {
                // 300 requêtes par minute par entreprise
                return Limit::perMinute(300)->by('company:'.$employee->company_id);
            }

            // 60 requêtes par minute par IP pour les non-authentifiés
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('api-plan', function (Request $request) {
            $user = $request->user();
            if (! $user instanceof Employee || ! $user->company_id) {
                return Limit::perMinute((int) config('security.plan_rate_limits.default_per_minute', 100))
                    ->by('plan:ip:'.$request->ip());
            }

            $plan = $this->resolveCompanyPlan((string) $user->company_id);
            $limit = $this->resolvePlanLimit($plan);
            $normalizedPlan = $this->normalizePlan($plan);

            if ($limit <= 0) {
                return Limit::none();
            }

            return Limit::perMinute($limit)->by('plan:'.$normalizedPlan.':company:'.$user->company_id);
        });

        // FUEL-020 (#5814) : bornes dédiées aux écritures FuelStation
        // (relevés, ventes, livraisons, ajustements, imports, transitions)
        // — anti-abus par tenant, distinct du quota API global.
        RateLimiter::for('fuel-sensitive', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee && $user->company_id
                ? 'company:'.$user->company_id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.fuel_per_minute', 120))
                ->by('fuel:'.$key);
        });

        RateLimiter::for('auth-sensitive', function (Request $request) {
            $email = strtolower((string) $request->input('email', 'anonymous'));

            return Limit::perMinute((int) config('security.rate_limits.auth_per_minute', 10))
                ->by('auth:'.$email.'|'.$request->ip());
        });

        RateLimiter::for('privacy-sensitive', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee
                ? 'employee:'.$user->company_id.':'.$user->id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.privacy_per_minute', 20))
                ->by('privacy:'.$key);
        });

        RateLimiter::for('payroll-sensitive', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee && $user->company_id
                ? 'company:'.$user->company_id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.payroll_per_minute', 60))
                ->by('payroll:'.$key);
        });

        // FUEL-020 (#5814) — rate limit dédié de la verticale FuelStation :
        // les écritures (livraisons, ventes, relevés, imports, transitions)
        // sont bornées par tenant pour limiter l'abus et le scraping.
        RateLimiter::for('fuel', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee && $user->company_id
                ? 'company:'.$user->company_id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.fuel_per_minute', 120))
                ->by('fuel:'.$key);
        });

        RateLimiter::for('metrics', function (Request $request) {
            // #4694 : les métriques plateforme sont du matériel de
            // fingerprinting (versions PHP/Laravel, drivers, compteurs
            // tenants/employés) — même authentifié, on borne la fréquence
            // d'interrogation (anti-scraping, anti-recon).
            $user = $request->user('super_admin_api');
            $key = $user instanceof AuthenticatableContract
                ? $user->getAuthIdentifier()
                : $request->ip();

            return Limit::perMinute((int) config('security.rate_limits.metrics_per_minute', 30))
                ->by('metrics:'.$key);
        });

        RateLimiter::for('platform-sensitive', function (Request $request) {
            $user = $request->user('super_admin_api');
            $userId = $user instanceof AuthenticatableContract ? $user->getAuthIdentifier() : null;
            $key = $userId !== null ? 'super-admin:'.$userId : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.platform_per_minute', 60))
                ->by('platform:'.$key);
        });

        RateLimiter::for('ai-sensitive', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee && $user->company_id
                ? 'company:'.$user->company_id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.ai_per_minute', 20))
                ->by('ai:'.$key);
        });

        RateLimiter::for('client-analytics', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee && $user->company_id
                ? 'company:'.$user->company_id
                : 'ip:'.$request->ip();

            return Limit::perMinute((int) config('security.rate_limits.client_analytics_per_minute', 120))
                ->by('client-analytics:'.$key);
        });

        // PA2-API-005 — Inbound partner/provider webhooks (Stripe, Chargily) are
        // public and unauthenticated by nature (verified by signature inside the
        // controller, not by Sanctum), so they need their own throttle bucket
        // instead of relying on the generic 'api' limiter which only applies to
        // authenticated routes further down the group. Keyed by IP since the
        // caller is a third-party payment provider, not a tenant.
        // TRAVEL-1001 (#6114) — boutique publique : throttling renforcé
        // (endpoints publics, sans auth utilisateur) — anti-scraping par IP.
        // BOS-050 (#8208) — bucket PARTAGÉ par toutes les surfaces publiques
        // « shop » (travel, catalog, showcase, retail/market, restaurant) :
        // enregistré UNE SEULE FOIS ici (toute redéfinition écraserait
        // silencieusement celle-ci — garde : test d'introspection
        // PublicRateLimiterRegistrationTest).
        RateLimiter::for('shop-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.shop_public_per_minute', 30))
                ->by('shop-public:'.$request->ip());
        });

        RateLimiter::for('webhooks-inbound', function (Request $request) {
            $perMinute = (int) config('security.rate_limits.webhooks_inbound_per_minute', 60);

            // #6555 — les passerelles de paiement (Stripe/Chargily) et les
            // fournisseurs email partagent des IP entre TOUS les tenants :
            // un bucket par IP 429 les webhooks légitimes dès que N tenants
            // reçoivent des événements. Clé par gateway (segment de route)
            // quand il existe, sinon par signature (identité du webhook).
            $gateway = $request->route('gateway');
            if (is_string($gateway) && $gateway !== '') {
                return Limit::perMinute($perMinute)->by('webhooks-inbound:gw:'.$gateway);
            }

            $signature = (string) $request->header('Stripe-Signature', $request->header('X-Chargily-Signature', ''));
            if ($signature !== '') {
                return Limit::perMinute($perMinute)->by('webhooks-inbound:sig:'.md5($signature));
            }

            // #8134 — fallback sans signature : discriminer par chemin EN PLUS
            // de l'IP. L'IP seule met stripe/chargily (et tout endpoint public
            // partageant ce limiter) dans le MÊME bucket — 429 croisés entre
            // passerelles, contraire à #6555. Le chemin seul créerait un bucket
            // GLOBAL par endpoint (DoS trivial) : on garde donc l'IP dans la clé.
            return Limit::perMinute($perMinute)->by('webhooks-inbound:'.$request->path().':'.$request->ip());
        });

        // #6555 — ZKTeco : les devices derrière un NAT partagent une IP ; le
        // bucket générique `api` (par IP) 429 les pointages légitimes de
        // plusieurs devices. Bucket dédié clé par serial_number + IP.
        RateLimiter::for('zkteco-device', function (Request $request) {
            $serial = strtoupper((string) $request->route('serialNumber', 'unknown'));

            return Limit::perMinute((int) config('security.rate_limits.zkteco_per_minute', 120))
                ->by('zkteco-device:'.$serial.'|'.$request->ip());
        });

        // RESTO-805 (#6226) — boutique en ligne publique RestaurantManager :
        // throttling renforcé (endpoints publics sans auth utilisateur),
        // anti-scraping par IP (pattern shop-public TRAVEL-1001/#6114).
        RateLimiter::for('restaurant-shop-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.restaurant_shop_public_per_minute', 30))
                ->by('restaurant-shop-public:'.$request->ip());
        });

        // RESTO-902 (#7747) — soumission d'avis clients publics : throttle
        // STRICT dédié (anti-spam d'avis), en plus du throttle shop-public du
        // groupe. Clé par IP — la preuve d'achat (référence de commande non
        // énumérable) limite déjà fortement la surface.
        RateLimiter::for('restaurant-reviews-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.restaurant_reviews_public_per_minute', 5))
                ->by('restaurant-reviews-public:'.$request->ip());
        });

        // Audit expert 2026-08-15 (issue #2621) — GET /trial/status est pollé
        // par l'UI vitrine toutes les 5 s (jusqu'à ~12 requêtes/min) ; il doit
        // avoir son propre bucket, distinct de `5,15` réservé aux mutations
        // (signup/verify). Clé par IP + token pour limiter le scraping.
        RateLimiter::for('trial-status', function (Request $request) {
            $token = strtolower((string) $request->query('token', 'anonymous'));

            return Limit::perMinute(60)->by('trial-status:'.$token.'|'.$request->ip());
        });

        // Issue #7609 — le verrou applicatif de `/trial/verify` (5 échecs →
        // `otp_locked_until`, réponse `OTP_TOO_MANY_ATTEMPTS`) était MASQUÉ par
        // le throttle : `/trial/signup`, `/trial/verify` et
        // `/trial/set-password` partageaient `throttle:5,15`, et la 5e
        // vérification recevait le 429 du THROTTLE (`TOO_MANY_REQUESTS`) au
        // lieu du message de verrou — mesuré : 4 échecs visibles puis
        // `TOO_MANY_REQUESTS`, jamais le verrou. Seau DÉDIÉ clé par e-mail + IP
        // (10/15 min) : le verrou applicatif redevient le comportement
        // observable, la garde anti-spam de l'inscription reste intacte
        // (`throttle:5,15` conservé sur `/trial/signup`, verrouillé par un
        // test), et la clé par e-mail évite qu'un poste derrière un NAT
        // étrangle tous les inscrits.
        RateLimiter::for('trial-verify', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinutes(15, 10)->by('trial-verify:'.$email.'|'.$request->ip());
        });

        // #7865 — import du jeu de démonstration d'une verticale : opération
        // coûteuse (seeders référentiel + enregistrements) déclenchée depuis
        // le dashboard — seau dédié 6/min par utilisateur (repli IP avant
        // auth), l'idempotence des seeders rendant tout rejeu inutile.
        RateLimiter::for('demo-data-import', function (Request $request) {
            $user = $request->user();
            $key = $user instanceof Employee
                ? 'user:'.$user->id
                : 'ip:'.$request->ip();

            return Limit::perMinute(6)->by('demo-data-import:'.$key);
        });

        // Issue #4217 (audit 360° 2026-08-16) — GET /supported-countries devient
        // public (registre multi-pays canonique #1867, aucune PII) : bucket
        // dédié 60/min par IP pour la vitrine/onboarding/mobile pré-login.
        RateLimiter::for('public-registry', function (Request $request) {
            return Limit::perMinute(60)->by('public-registry:'.$request->ip());
        });

        // HOSP-006 (#7948, spec §6) — vitrine publique HospitalityManager
        // (/stay) : bucket dédié par IP pour la fiche / disponibilités /
        // réservation en ligne (pattern `shop-public`, TRAVEL-1001/#6114).
        RateLimiter::for('hospitality-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.hospitality_public_per_minute', 30))
                ->by('hospitality-public:'.$request->ip());
        });

        // BC-17 #7814 — comptes acheteurs marketplace : register/login sont
        // des surfaces d'attaque credentials (bruteforce/enumeration) →
        // bucket STRICT dedie par IP, en plus du shop-public du groupe.
        RateLimiter::for('market-account-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.market_account_per_minute', 10))
                ->by('market-account-public:'.$request->ip());
        });

        // BC-17 #7814 — soumission d'avis acheteurs : throttle strict
        // anti-spam (pattern restaurant-reviews-public RESTO-902/#7747),
        // en plus de la preuve d'achat (commande delivered du buyer).
        RateLimiter::for('market-reviews-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.market_reviews_public_per_minute', 5))
                ->by('market-reviews-public:'.$request->ip());
        });

        // #10165 — réservation de table en ligne publique : bucket STRICT
        // dédié par IP (anti-spam), en plus du shop-public du groupe.
        RateLimiter::for('restaurant-reservations-public', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.restaurant_reservations_public_per_minute', 5))
                ->by('restaurant-reservations-public:'.$request->ip());
        });

        // PA2-API-005 — Session-based web login forms (employee login, super-admin
        // platform login) are not covered by the API 'auth-sensitive' limiter
        // above, which only guards the Sanctum token endpoints. Keyed by e-mail +
        // IP, mirroring 'auth-sensitive', to slow down brute-force credential
        // stuffing without needing a Sanctum token.
        RateLimiter::for('web-login', function (Request $request) {
            $email = strtolower((string) $request->input('email', 'anonymous'));

            return Limit::perMinute((int) config('security.rate_limits.web_login_per_minute', 10))
                ->by('web-login:'.$email.'|'.$request->ip());
        });

        // #4498 — invitation activation (public, token-based, sets the employee
        // password) : same brute-force exposure as the API twin
        // /onboarding/invitation/{token} (throttled 10/min). Dedicated bucket
        // keyed by token + IP.
        RateLimiter::for('web-activate', function (Request $request) {
            $token = (string) $request->route('token', 'unknown');

            return Limit::perMinute((int) config('security.rate_limits.web_activate_per_minute', 10))
                ->by('web-activate:'.$token.'|'.$request->ip());
        });

        // PA2-API-005 — The kiosk web punch endpoint (public, device-code based,
        // no Sanctum auth) needs its own throttle bucket keyed by device code so a
        // single compromised/misbehaving kiosk cannot exhaust another kiosk's
        // quota, while still bounding brute-force attempts against a device code.
        RateLimiter::for('kiosk-punch', function (Request $request) {
            $deviceCode = strtoupper((string) $request->route('deviceCode', 'unknown'));

            return Limit::perMinute((int) config('security.rate_limits.kiosk_punch_per_minute', 30))
                ->by('kiosk-punch:'.$deviceCode.'|'.$request->ip());
        });

        // #4607 : GET de la page kiosk (device_code = seule credential) —
        // bucket DÉDIÉ (120/min) pour ne pas partager le quota d'écriture
        // kiosk-punch (30/min) : une borne active qui recharge la page à
        // chaque pointage consommerait GET+PUNCH dans le même bucket → 429
        // sur le flux légitime. 120/min borne quand même l'énumération.
        RateLimiter::for('kiosk-show', function (Request $request) {
            $deviceCode = strtoupper((string) $request->route('deviceCode', 'unknown'));

            return Limit::perMinute((int) config('security.rate_limits.kiosk_show_per_minute', 120))
                ->by('kiosk-show:'.$deviceCode.'|'.$request->ip());
        });

        // Public careers portal (job listing/detail/feed + candidate
        // applications) has no Sanctum guard, so it needs its own IP-keyed
        // throttle bucket rather than relying on the authenticated 'api' one.
        RateLimiter::for('public-careers', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.public_careers_per_minute', 60))
                ->by('public-careers:'.$request->ip());
        });

        // BC-10 (#9100) — bucket STRICT dédié à la candidature publique, en
        // plus du `public-careers` du groupe. Un visiteur qui consulte 60
        // offres par minute est légitime ; un visiteur qui envoie 60
        // candidatures par minute ne l'est pas. Séparer les deux évite de
        // choisir entre brider la lecture et laisser passer le spam.
        RateLimiter::for('public-careers-apply', function (Request $request) {
            return Limit::perMinute((int) config('security.rate_limits.public_careers_apply_per_minute', 5))
                ->by('public-careers-apply:'.$request->ip());
        });

        // ATS (#9461) — suivi de candidature par le candidat. Bucket TRÈS
        // strict, par IP ET par email visé : cette route rend l'état d'un
        // dossier à partir d'une simple adresse email, donc elle est une
        // surface d'énumération. 5/min par IP empêche de balayer une liste
        // d'adresses, et la clé par email empêche qu'un attaquant réparti sur
        // plusieurs IP martèle une même victime.
        RateLimiter::for('public-careers-track', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute((int) config('security.rate_limits.public_careers_track_per_minute', 5))
                ->by('public-careers-track:'.$request->ip().'|'.$email);
        });

        // EDU-013 (#5829) : consommation des liens du portail guardian (route
        // publique). Bucket dédié par token + IP — 10/min borne l'énumération
        // et le bruteforce sans affamer le flux légitime (un lien est à usage
        // unique, 1-2 requêtes max par utilisateur).
        RateLimiter::for('guardian-portal', function (Request $request) {
            $token = (string) $request->route('token', 'unknown');

            return Limit::perMinute((int) config('security.rate_limits.guardian_portal_per_minute', 10))
                ->by('guardian-portal:'.substr(hash('sha256', $token), 0, 16).'|'.$request->ip());
        });

        // #8750 [BOS-CHAT] — anti-spam de l'envoi de messages.
        //
        // Un participant authentifié peut inonder un fil : chaque message
        // déclenche une notification in-app ET un push FCM (coût réel + charge),
        // donc le débit est borné côté serveur, sur les DEUX dimensions qui
        // comptent : l'employé (empêche un compte de noyer les autres fils) et
        // le fil (empêche un groupe d'être monopolisé par plusieurs comptes).
        //
        // Bucket DÉDIÉ et non partagé avec `api` : un client qui poll
        // l'historique (#8749) ne doit pas consommer le quota d'écriture, sinon
        // une lecture légitime provoquerait un 429 à l'envoi.
        RateLimiter::for('chat-send', function (Request $request) {
            $employeeId = $request->user()?->getKey() ?? $request->ip();
            $threadId = (string) $request->route('thread', 'unknown');

            return [
                Limit::perMinute((int) config('security.rate_limits.chat_send_per_minute', 30))
                    ->by('chat-send:user:'.$employeeId),
                Limit::perMinute((int) config('security.rate_limits.chat_send_thread_per_minute', 60))
                    ->by('chat-send:thread:'.$threadId),
            ];
        });

        // #8750 — création de fils et de groupes : plus coûteuse qu'un message
        // (résolution de participants, notifications multiples), donc quota
        // distinct et plus serré.
        RateLimiter::for('chat-create', function (Request $request) {
            $employeeId = $request->user()?->getKey() ?? $request->ip();

            return Limit::perMinute((int) config('security.rate_limits.chat_create_per_minute', 10))
                ->by('chat-create:'.$employeeId);
        });

    }

    private function resolvePlanLimit(string $plan): int
    {
        $normalized = $this->normalizePlan($plan);

        return match ($normalized) {
            'enterprise' => (int) config('security.plan_rate_limits.enterprise_per_minute', 0),
            'operations' => (int) config('security.plan_rate_limits.operations_per_minute', 1000),
            'pilot' => (int) config('security.plan_rate_limits.pilot_per_minute', 100),
            'free' => (int) config('security.plan_rate_limits.free_per_minute', 60),
            default => (int) config('security.plan_rate_limits.default_per_minute', 100),
        };
    }

    private function resolveCompanyPlan(string $companyId): string
    {
        // #9793 — lire les tables CANONIQUES, jamais un homonyme du
        // search_path : en requete tenant le chemin est
        // `shared_tenants,public` (fixture MVP) et la cle etrangere
        // `companies.plan_id -> plans.id` vise `public.plans` (migration
        // 000001, entierement qualifiee, comme l'exige S-3/#1663). Un
        // `companies`/`plans` NON qualifie pouvait resoudre ailleurs : le
        // plan de la societe retombait alors silencieusement sur Free
        // (`free_per_minute` 60 au lieu du plan reel —
        // `ApiVersionAndPlanRateLimitTest` l'asserte desormais).
        $planName = DB::table('public.companies')
            ->leftJoin('public.plans', 'public.plans.id', '=', 'public.companies.plan_id')
            ->where('public.companies.id', $companyId)
            ->value('public.plans.name');

        if (is_string($planName) && $planName !== '') {
            return $planName;
        }

        return PlanCode::Free->value;
    }

    private function normalizePlan(string $plan): string
    {
        try {
            return PlanCode::normalize($plan)->value;
        } catch (\InvalidArgumentException) {
            return strtolower(trim($plan));
        }
    }

    /**
     * BOS-031 (#8221) — client correspondant à un driver connu (mêmes
     * correspondances que le binding historique `LLMClient`).
     */
    private function llmClientForDriver(string $driver): LLMClient
    {
        return match ($driver) {
            'fake' => new FakeLLMClient,
            'groq' => new GroqClient,
            'claude' => new ClaudeClient,
            default => new OpenAIClient,
        };
    }

    /**
     * BOS-031 (#8221) — chaîne de fallback configurée
     * (`ai.resilience.fallback_chain`) : dédupliquée, primaire exclu,
     * entrées inconnues ignorées avec un log d'avertissement (jamais
     * d'exception depuis le binding — spec §4.1).
     *
     * @return list<LLMClient>
     */
    private function resilienceFallbacks(string $primaryProvider): array
    {
        /** @var list<mixed> $chain */
        $chain = (array) config('ai.resilience.fallback_chain', []);
        $fallbacks = [];
        $seen = [$primaryProvider => true];

        foreach ($chain as $driver) {
            if (! is_string($driver) || $driver === '') {
                continue;
            }

            if (! in_array($driver, ['fake', 'groq', 'openai', 'claude'], true)) {
                Log::warning('ai.resilience.unknown_fallback_driver', ['driver' => $driver]);

                continue;
            }

            $candidate = $this->llmClientForDriver($driver);
            $provider = $candidate->provider();

            if (isset($seen[$provider])) {
                continue;
            }

            $seen[$provider] = true;
            $fallbacks[] = $candidate;
        }

        return $fallbacks;
    }
}
