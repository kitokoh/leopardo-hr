<?php

use App\AI\Exceptions\TokenBudgetExceededException;
use App\Core\Http\Middleware\HttpCacheMiddleware;
use App\Core\Http\Middleware\IdempotencyMiddleware;
use App\Exceptions\AccountLockedException;
use App\Exceptions\DomainException;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApiVersionMiddleware;
use App\Http\Middleware\AuthenticateZktecoDevice;
use App\Http\Middleware\Cameras\EnsureCameraModuleMiddleware;
use App\Http\Middleware\Communication\EnsureCommunicationModuleMiddleware;
use App\Http\Middleware\CompressResponse;
use App\Http\Middleware\Delivery\EnsureDeliveryModuleMiddleware;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureApiManagerMiddleware;
use App\Http\Middleware\EnsureAppContextMiddleware;
use App\Http\Middleware\EnsureKioskSearchPathReset;
use App\Http\Middleware\PartnerLinkMiddleware;
use App\Http\Middleware\RequestIdMiddleware;
use App\Http\Middleware\RequireTenantCountry;
use App\Http\Middleware\ResilientThrottleRequests;
use App\Http\Middleware\Restaurant\EnsureRestaurantManagerModuleMiddleware;
use App\Http\Middleware\Restaurant\EnsureRestaurantPublicShopAccess;
use App\Http\Middleware\RetryTransientDatabaseErrors;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SentryContextMiddleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\StructuredLogging;
use App\Http\Middleware\TenantMiddleware;
use App\Http\Middleware\TokenAutoRefreshMiddleware;
use App\Http\Middleware\Travel\EnsureTravelAgencyModuleMiddleware;
use App\Http\Middleware\Travel\TravelPartnerAuthMiddleware;
use App\Http\Middleware\Web\EnsureEmployeeMiddleware;
use App\Http\Middleware\Web\EnsureManagerMiddleware;
use App\Http\Middleware\Web\EnsureManagerRoleMiddleware;
use App\Modules\RestaurantManager\Domain\Exceptions\PaymentGatewayException as RestaurantPaymentGatewayException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    // #9741 — `Application::configure()` active la DÉCOUVERTE d'événements par
    // défaut (Laravel 11). Ce dépôt enregistre tous ses listeners
    // explicitement dans `App\Providers\EventServiceProvider::$listen`, donc
    // chaque listener déclaré là était enregistré DEUX fois (forme nue
    // `Class` par `$listen`, forme `Class@handle` par la découverte) et
    // s'exécutait deux fois : deux reçus de paiement par facture payée, deux
    // commissions, deux leads CRM pour une demande de contact publique.
    // `withEvents(discover: false)` coupe la découverte à la source ; le seul
    // listener qui en dépendait (`NotifyCrmTaskOverdue`) est désormais
    // enregistré explicitement.
    ->withEvents(discover: false)
    // BOS-006A (#8139) — le bloc `withSchedule()` a été SUPPRIMÉ : toutes les
    // entrées planifiées vivent désormais dans `routes/console.php` (source
    // UNIQUE de planification). Les définir ici ET là faisait tourner 8
    // commandes en double (horaires/paramètres contradictoires) : double
    // acquisition de congés, double génération de factures, deux expireurs
    // Travel publiant `travel.booking.expired.v1` ET
    // `travel.booking.cancelled.v1`.
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Render sits as the single edge proxy in front of this app; without
        // trusting it explicitly, Illuminate\Http\Request::ip() falls back to
        // undefined behaviour for X-Forwarded-For, which weakens per-IP rate
        // limiting (RateLimiter::for('api', ...) etc). See
        // docs/security/AUDIT_API_2026-07-19.md, section 5.
        //
        // Issue #4494 : `at: '*'` trustait n'importe quel proxy — un client
        // internet direct pouvait forger X-Forwarded-For et changer d'IP à
        // chaque requête, contournant TOUS les limiteurs IP (auth-sensitive,
        // trial signup, public-careers, webhooks-inbound, kiosk-punch…).
        // On ne fait confiance qu'aux réseaux privés (loopback + RFC1918 +
        // ULA) : Render atteint l'app depuis son réseau privé, donc XFF y est
        // honoré ; un peer public hors liste → XFF ignoré → `$request->ip()`
        // reflète l'IP réelle. CIDR documenté dans render.yaml.
        $middleware->trustProxies(
            at: [
                '127.0.0.1',
                '::1',
                '10.0.0.0/8',
                '172.16.0.0/12',
                '192.168.0.0/16',
                'fc00::/7',
            ],
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );

        // Issue #7479 — erreurs Postgres TRANSITOIRES (pooler : « cached plan must
        // not change result type », transaction avortée, connexion coupée) : rejeu
        // unique des requêtes idempotentes + 503 documenté. En tête du groupe pour
        // envelopper `auth:sanctum` (c'est LUI qui interroge la base pour
        // `GET /auth/me`), le middleware tenant et le contrôleur.
        $middleware->api(prepend: [RetryTransientDatabaseErrors::class, RequestIdMiddleware::class, ApiVersionMiddleware::class, SetLocale::class, StructuredLogging::class, SentryContextMiddleware::class, CompressResponse::class]);

        // RTMX (#5277) — socle plateforme temps réel / réseau faible :
        // GET conditionnels (ETag/304) + rejeu idempotent des écritures.
        // Append : sur la requête, ces middleware s'exécutent après les
        // prepend du groupe mais avant les middleware de route (auth:sanctum,
        // tenant) — l'IdempotencyMiddleware ne lit que le header Authorization
        // brut (jamais l'utilisateur résolu) ; en sortie, ils voient la réponse
        // AVANT CompressResponse → ETag calculé sur le corps non compressé
        // (stable quelle que soit l'encodage).
        $middleware->api(append: [
            IdempotencyMiddleware::class,
            HttpCacheMiddleware::class,
        ]);

        $middleware->web(append: [
            PartnerLinkMiddleware::class,
        ]);

        // Defence-in-depth security headers on every response (issue #1469).
        $middleware->append(SecurityHeaders::class);

        // #10400 (suite) — ORDRE `tenant` AVANT `SubstituteBindings`.
        //
        // Laravel resout les parametres de route (`{event}`, `{guest}`...) dans
        // `SubstituteBindings`, qui figure dans la liste de priorite par defaut
        // AVANT les middleware de route. Sans cette declaration, le modele etait
        // charge AVANT que `TenantMiddleware` ne lie `current_company` : le
        // scope global `BelongsToCompany` ne s'appliquait pas, la ligne d'un
        // AUTRE tenant etait donc trouvee, puis la policy repondait 403 —
        // confirmant l'existence de la ressource et permettant d'enumerer les
        // identifiants d'un tenant voisin. Le contrat attendu est 404 uniforme.
        //
        // En placant `tenant` avant `SubstituteBindings`, le binding s'execute
        // sous le scope tenant : une ressource d'un autre tenant n'existe
        // simplement pas (404), et le fail-closed `tenant_scope_required` reste
        // arme pour toute requete qui tenterait de contourner le scope.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: TenantMiddleware::class,
        );

        $middleware->alias([
            'tenant' => TenantMiddleware::class,
            // BC-38 PAIEMENTS (#8689) — authentification service-a-service de
            // l'API interne (jamais de session utilisateur pour un BC
            // consommateur). Fail-closed : sans jeton configure, 503.
            'paiements.service' => \App\Modules\Paiements\Interfaces\Http\Middleware\EnsurePaymentServiceToken::class,
            'manager' => EnsureManagerMiddleware::class,
            'manager_role' => EnsureManagerRoleMiddleware::class,
            'employee' => EnsureEmployeeMiddleware::class,
            'module.cameras' => EnsureCameraModuleMiddleware::class,
            // BC-24 TRAVEL — gate feature flag travelagency (TRAVEL-102/#6007).
            'module.travelagency' => EnsureTravelAgencyModuleMiddleware::class,
            // BC-24 TRAVEL — API entrante transporteurs (TRAVEL-807/#6086).
            'travel.partner' => TravelPartnerAuthMiddleware::class,
            // BC-24 TRAVEL — lecture distributeurs par clé scopée (TRAVEL-DISTRIBUTION/#7641).
            'travel.distributor' => \App\Http\Middleware\Travel\TravelDistributorAuthMiddleware::class,
            // BC-25 RESTAURANT — gate feature flag restaurantmanager (RESTO-102/#6159).
            'module.restaurantmanager' => EnsureRestaurantManagerModuleMiddleware::class,
            // BC-27 SHOWCASE — gate feature flag company_showcase (#6865/#6866).
            'module.showcase' => \App\Http\Middleware\Showcase\EnsureShowcaseModuleMiddleware::class,
            // Issue #5742 (CRM PRE) — gate `crm.enabled` des routes /api/v1/crm/* (CrmFeatureGateTest).
            'crm.enabled' => \App\Http\Middleware\Crm\EnsureCrmEnabledMiddleware::class,
            // RESTO-805 (#6226) — boutique publique RestaurantManager (jeton signé par tenant).
            'restaurant.public.shop' => EnsureRestaurantPublicShopAccess::class,
            // REST-OS-3 — bridge d'impression local RestaurantManager (jeton partagé, hash env).
            'restaurant.print.bridge' => \App\Http\Middleware\Restaurant\EnsureRestaurantPrintBridgeAccess::class,
            // TRAVEL-1001 (#6114) — boutique publique (jeton tenant signé).
            'travel.public.shop' => \App\Http\Middleware\EnsurePublicShopAccess::class,
            'module.delivery' => EnsureDeliveryModuleMiddleware::class,
            // BC-34 GEO (GEO-02/#8351) — gate feature flag geo (core géospatial transverse).
            'module.geo' => \App\Http\Middleware\Geo\EnsureGeoModuleMiddleware::class,
            // BC-34 GEO (GEO-05/#8354) — garde admin tenant (supervision geo).
            'geo.admin' => \App\Http\Middleware\Geo\EnsureGeoAdminMiddleware::class,
            // BC-35 VTC (VTC-01/#8357) — gate feature flag vtc (verticale VTC/taxi).
            'module.vtc' => \App\Http\Middleware\Vtc\EnsureVtcModuleMiddleware::class,
            // BC-37 FARM OS — gate feature flag farm_os (verticale agricole).
            'module.farm_os' => \App\Modules\FarmOs\Interfaces\Http\Middleware\EnsureFarmOsModuleMiddleware::class,
            // BC-35 VTC (VTC-05/#8361) — matrice RBAC vtc.role (driver/dispatcher/admin).
            'vtc.role' => \App\Http\Middleware\Vtc\EnsureVtcRoleMiddleware::class,
            // BC-36 TRADE (TRADE-001/#8476) — gate feature flag trade (verticale International Trade OS).
            'module.trade' => \App\Http\Middleware\Trade\EnsureTradeModuleMiddleware::class,
            // BC-36 TRADE (TRADE-001/#8476) — matrice RBAC trade.role (admin/purchase/sales/logistics/reports).
            'trade.role' => \App\Http\Middleware\Trade\EnsureTradeRoleMiddleware::class,
            // BC-28 CATALOG — gate feature flag b2b_catalog (#6881).
            'module.catalog' => \App\Http\Middleware\Catalog\EnsureCatalogModuleMiddleware::class,
            // BC-17 RETAIL — gate feature flag retail (#7672).
            'module.retail' => \App\Http\Middleware\Retail\EnsureRetailModuleMiddleware::class,
            // #10163 — gate d'une capacite Retail precise (`retail.stock`,
            // `retail.pos`, `retail.online`) : permet d'activer le stock sans
            // la caisse ni la boutique en ligne.
            'module.retail.cap' => \App\Http\Middleware\Retail\EnsureRetailCapabilityMiddleware::class,
            // SALON-001 (#10238, #10400) — gate de la verticale Salon : tenant
            // sans le flag `salon` → 403 (fail-closed). Le groupe d'équipe de
            // routes/modules/salon.php n'avait AUCUN gate de module.
            'module.salon' => \App\Http\Middleware\Salon\EnsureSalonModuleMiddleware::class,
            // BC-29 COMMUNICATION — gate feature flag communication (R0 #7685).
            'module.communication' => EnsureCommunicationModuleMiddleware::class,
            'module.fundraising' => \App\Modules\Fundraising\Interfaces\Http\Middleware\EnsureFundraisingModuleMiddleware::class,
            // BC-42 PRODUCTION (#10051) — gate de la verticale fabrication sur
            // commande : tenant sans le flag `production` → 403 (fail-closed).
            'module.production' => \App\Modules\Production\Interfaces\Http\Middleware\EnsureProductionModuleMiddleware::class,
            // EVENTS (#10284) — gate de la verticale événements : tenant sans le
            // flag `events` → 403 (fail-closed). La surface publique n'emprunte
            // pas ce gate : elle répond 404 uniforme (anti-énumération).
            'module.events' => \App\Modules\Events\Interfaces\Http\Middleware\EnsureEventsModuleMiddleware::class,
            // C-PUBLIC #6882 — accès public par slug (catalogue vitrine).
            'catalog.public' => \App\Http\Middleware\Catalog\EnsureCatalogPublicAccess::class,
            // BC-17 #7807 — marketplace publique Leopardo Marché (slug vendeur, fail-closed 404).
            'market.public' => \App\Http\Middleware\Retail\EnsureMarketPublicAccess::class,
            // BC-17 #7814 — compte acheteur marketplace (jeton opaque plateforme, 401 fail-closed).
            'market.buyer' => \App\Http\Middleware\Retail\EnsureMarketBuyerAuth::class,
            // BC-26-D05 (#8181) — garde RBAC fine Delivery câblée sur les routes
            // (matrice docs/architecture/DELIVERY_RBAC.md ; deny-by-default).
            // #8185 : garde unique — l'alias parallèle `delivery.permission`
            // (0 route, définitions divergentes) a été retiré.
            'delivery.role' => \App\Http\Middleware\Delivery\EnsureDeliveryRoleMiddleware::class,
            // #7553 — permission interne plateforme (`platform.permission:team.manage`).
            'platform.permission' => \App\Http\Middleware\EnsurePlatformPermissionMiddleware::class,
            // #9096 (IAM-L6) — la MFA est IMPOSÉE aux comptes de plateforme : un
            // compte sans second facteur n'obtient qu'un jeton d'enrôlement.
            'platform.mfa' => \App\Http\Middleware\EnsurePlatformMfaEnrolled::class,
            'admin' => AdminMiddleware::class,
            'api.manager' => EnsureApiManagerMiddleware::class,
            // #7761 — grant de module OU manager (ex. tickets support délégables).
            'api.module.grant' => \App\Http\Middleware\EnsureModuleGrantMiddleware::class,
            'app.context' => EnsureAppContextMiddleware::class,
            'account.active' => EnsureAccountIsActive::class,
            'token.refresh' => TokenAutoRefreshMiddleware::class,
            // MULTI-PAYS (#1867) : pays légal du tenant obligatoire et supporté
            // avant toute opération RH/paie sensible.
            'tenant.country' => RequireTenantCountry::class,
            // #3368 : restaure le search_path après chaque requête kiosque
            // (les handlers basculent vers le schéma tenant sans try/finally).
            'kiosk.search_path' => EnsureKioskSearchPathReset::class,
            // ATT-004 (#6769) : authentification appareil kiosque centralisée
            // (X-Kiosk-Token) pour les routes versionnées — pose `kiosk_device`.
            'kiosk.device' => \App\Http\Middleware\ResolveKioskDevice::class,
            // ATT-004 (#6769) : Idempotency-Key obligatoire (écritures kiosque).
            'kiosk.idempotency' => \App\Http\Middleware\RequireKioskIdempotencyKey::class,
            // #4934 (audit web client 2026-08-17) : auth device ZKTeco
            // (heartbeat / sync-attendance) — fail-closed, search_path-safe.
            'zkteco.device' => AuthenticateZktecoDevice::class,
            // Issue #1774 : variante résiliente du middleware de throttling —
            // un échec du stockage du compteur répond 429 dégradé (au lieu d'un
            // 500) et les exceptions du pipeline en aval ne sont jamais masquées.
            'throttle' => ResilientThrottleRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);

        // #10442 / #3810 (suite) — `SetLocale` vit dans le groupe `api`, donc il
        // ne s'exécute JAMAIS quand aucune route ne matche : un 404 ou un 405
        // était rendu avec `config('app.locale')` ('en') alors qu'un 401
        // (route trouvée, middleware exécuté) sortait en français
        // (`Language::DEFAULT` = 'fr'). Mesuré sur l'API servie :
        //   401 -> "Connexion requise."   (fr)
        //   404 -> "Resource not found."  (en)
        //   405 -> "This HTTP method…"    (en)
        // On rejoue ici la MÊME résolution que le middleware — en déléguant à
        // `SetLocale::resolveLocale()` plutôt qu'en dupliquant la logique
        // (préférence utilisateur → Accept-Language → défaut) — pour que TOUTE
        // réponse d'erreur soit localisée de façon cohérente.
        $resolveErrorLocale = static fn (Request $request): string => SetLocale::resolveLocale($request);

        // BC-23-D10 (issue #6238) : budget de tokens AI dépassé → 422
        // fail-closed avec code stable AI_TOKEN_BUDGET_EXCEEDED. Le message
        // interne (détails de service) ne fuite jamais : il est tracé en logs
        // (report) et dans ai_audit_logs par l'Orchestrator. Enregistré AVANT
        // le renderer DomainException (TokenBudgetExceededException en hérite).
        $exceptions->render(function (TokenBudgetExceededException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            report($exception);

            return new JsonResponse([
                'error' => $exception->errorCode(),
                'message' => $exception->errorCode(),
                'localized_message' => __('errors.AI_TOKEN_BUDGET_EXCEEDED'),
            ], $exception->statusCode());
        });

        // #6685 : verrouillage anti-brute-force compréhensible — la date de
        // déverrouillage est passée en paramètre de traduction (jamais le
        // message brut français de l'exception).
        $exceptions->render(function (AccountLockedException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => $exception->errorCode(),
                'message' => $exception->errorCode(),
                'localized_message' => __('errors.ACCOUNT_LOCKED', [
                    'date' => $exception->unlockDate()->format('d/m/Y H:i'),
                ]),
            ], $exception->statusCode());
        });

        // #7728 : erreur normalisée des passerelles de paiement Restaurant —
        // JAMAIS un 500. `online_payment_not_configured` (aucun profil de
        // paiement tenant actif) est un message UTILISATEUR avec fallback
        // « paiement sur place » ; les autres codes gardent un message
        // générique (aucun détail PSP ne fuite).
        $exceptions->render(function (RestaurantPaymentGatewayException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            $status = $exception->getCode() >= 400 && $exception->getCode() < 600
                ? (int) $exception->getCode()
                : 422;

            $payload = [
                'error' => $exception->errorCode,
                'message' => $exception->errorCode,
                'localized_message' => $exception->errorCode === 'online_payment_not_configured'
                    ? __('errors.RESTAURANT_ONLINE_PAYMENT_NOT_CONFIGURED')
                    : __('errors.SERVER_ERROR'),
            ];

            if ($exception->errorCode === 'online_payment_not_configured') {
                // Le client public peut toujours régler sur place (POS).
                $payload['fallback'] = 'pay_on_site';
            } else {
                report($exception);
            }

            return new JsonResponse($payload, $status);
        });

        // #EVAL — une violation d'unicité (code de gare/transporteur/véhicule/
        // ligne déjà pris, clé d'idempotence rejouée…) remontait en 500 avec la
        // trace SQL. C'est une erreur de SAISIE : on renvoie un 422 stable et
        // lisible, sans jamais exposer le nom de la contrainte ni la requête.
        $exceptions->render(function (UniqueConstraintViolationException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            report($exception);

            return new JsonResponse([
                'error' => 'DUPLICATE_RESOURCE',
                'message' => 'DUPLICATE_RESOURCE',
                'localized_message' => __('errors.DUPLICATE_RESOURCE'),
            ], 422);
        });

        $exceptions->render(function (DomainException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            $errorCode = $exception->errorCode();
            $translatedMessage = __('errors.'.$errorCode);
            $catalogHasCode = $translatedMessage !== 'errors.'.$errorCode;

            // #4171 : quand le code n'est pas au catalogue, le message brut de
            // l'exception (français interne, détails de service) ne doit
            // JAMAIS fuiter vers le client — réponse générique localisée +
            // trace serveur pour le diagnostic.
            if (! $catalogHasCode) {
                report($exception);
            }

            $message = $catalogHasCode
                ? $translatedMessage
                : __('errors.SERVER_ERROR');

            return new JsonResponse([
                'error' => $errorCode,
                'message' => $errorCode,
                'localized_message' => $message,
            ], $exception->statusCode());
        });

        // 429 : ThrottleRequestsException (quota dépassé) — réponse API
        // structurée + localisée (#4955), même contrat que les autres erreurs.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            $response = new JsonResponse([
                'error' => 'TOO_MANY_REQUESTS',
                'message' => 'TOO_MANY_REQUESTS',
                'localized_message' => __('errors.TOO_MANY_REQUESTS'),
            ], 429);

            // Issue #1774 / #5034 : préserver les headers du throttling
            // (Retry-After, X-RateLimit-*) posés par ThrottleRequestsException —
            // sans eux, le 429 est inexploitable côté client (retry).
            foreach ($exception->getHeaders() as $headerName => $headerValue) {
                $response->headers->set($headerName, $headerValue);
            }

            return $response;
        });

        // Handle oversized file uploads gracefully (PHP rejects them before Laravel
        // validation runs, so we must catch PostTooLargeException explicitly).
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => 'VALIDATION_ERROR',
                'message' => 'VALIDATION_ERROR',
                'localized_message' => __('errors.FILE_TOO_LARGE'),
                'errors' => [
                    'file' => [__('errors.FILE_TOO_LARGE')],
                ],
            ], 422);
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => 'VALIDATION_ERROR',
                'message' => 'VALIDATION_ERROR',
                'localized_message' => __('errors.VALIDATION_ERROR'),
                'errors' => $exception->errors(),
            ], 422);
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => 'RESOURCE_NOT_FOUND',
                'message' => 'RESOURCE_NOT_FOUND',
                'localized_message' => __('errors.NOT_FOUND'),
            ], 404);
        });

        // #6689 : en Laravel 12, `prepareException()` convertit
        // AuthorizationException → Symfony AccessDeniedHttpException AVANT
        // l'invocation des callbacks de rendu — le renderer AuthorizationException
        // ci-dessous n'est donc JAMAIS atteint via $this->authorize()/Gate::denies().
        // Sans ce renderer dédié, le 403 sortait avec le message brut
        // « This action is unauthorized. » comme code machine.
        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => 'FORBIDDEN',
                'message' => 'FORBIDDEN',
                'localized_message' => __('errors.FORBIDDEN'),
            ], 403);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return new JsonResponse([
                'error' => 'FORBIDDEN',
                'message' => 'FORBIDDEN',
                'localized_message' => __('errors.FORBIDDEN'),
            ], 403);
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($resolveErrorLocale) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            // #10442 / #3810 (suite) — `SetLocale` est déclaré dans le groupe
            // `api` : il ne s'exécute QUE si une route a été trouvée. Les 404
            // (route inconnue) et 405 (méthode non supportée) sont rendus AVANT
            // lui, donc avec `config('app.locale')` : la même API répondait 401
            // en français et 404/405 en anglais. On rejoue la résolution du
            // middleware lui-même (préférence utilisateur → Accept-Language →
            // défaut), sans dupliquer la logique.
            $errorLocale = $resolveErrorLocale($request);

            if ($exception->getStatusCode() === 404) {
                return new JsonResponse([
                    'error' => 'RESOURCE_NOT_FOUND',
                    'message' => 'RESOURCE_NOT_FOUND',
                    'localized_message' => __('errors.NOT_FOUND', [], $errorLocale),
                ], 404);
            }

            $statusCode = $exception->getStatusCode();

            // Issue #3810 : ne jamais exposer de message brut issu d'une
            // exception interne (SQLSTATE, chemins serveur, traces) dans les
            // réponses JSON. Les messages statiques passés à abort() par les
            // contrôleurs (codes stables ou textes localisés volontaires)
            // restent exposés ; tout message à signature interne est remplacé
            // par un code stable + message générique localisé, et le détail
            // est conservé côté serveur (logs).
            // #4689 (audit 360° 2026-08-16) : code stable mappé par statut —
            // utilisé par les deux branches (leak → remplacement complet,
            // message statique → localized_message systématique).
            $code = match ($statusCode) {
                400 => 'BAD_REQUEST',
                401 => 'UNAUTHENTICATED',
                403 => 'FORBIDDEN',
                // #3810 (suite) / #10441 — sans cette branche, un 405 tombait
                // dans `default => 'HTTP_ERROR'` et sortait avec le message brut
                // du framework (« The DELETE method is not supported for route
                // api/v1/health. Supported methods: GET, HEAD. ») comme code
                // machine : anglais non localisé, instable d'une route à
                // l'autre, et révélant le chemin + l'énumération des méthodes
                // autorisées. Observé sur `DELETE /api/v1/health` — 200 sur
                // `GET`, 405 sur `DELETE`.
                405 => 'METHOD_NOT_ALLOWED',
                409 => 'CONFLICT',
                422 => 'VALIDATION_FAILED',
                429 => 'TOO_MANY_REQUESTS',
                500 => 'SERVER_ERROR',
                503 => 'SERVICE_UNAVAILABLE',
                default => 'HTTP_ERROR',
            };
            $rawMessage = (string) $exception->getMessage();
            $leakSignature = preg_match(
                '/SQLSTATE|PDOException|QueryException|RuntimeException|ErrorException|TypeError|'
                .'\\/var\\/www|vendor\\/laravel|getMessage\\(\\)|stack trace|#[0-9]+ \\/|\.php on line|'
                .'\.php:[0-9]+/i',
                $rawMessage
            );

            // #4955 (audit web client 2026-08-17) : le 429 de ThrottleRequests
            // porte toujours le message Laravel brut ("Too Many Attempts.") qui
            // n'est PAS un message statique volontaire. On sert systématiquement
            // le code stable + message localisé (headers Retry-After conservés).
            // Issue #6689 : le 403 de Policy/Gate arrive ici sous forme
            // d'AccessDeniedHttpException au message Laravel par défaut
            // (« This action is unauthorized. ») — prepareException() convertit
            // AuthorizationException AVANT les renderers (vendor Laravel), donc
            // le renderer AuthorizationException dédié ne se déclenche jamais.
            // Ce message générique ne doit pas servir de code machine : code
            // stable FORBIDDEN + message localisé, comme tout 403 de l'API.
            // #10441 — le 405 de Symfony porte TOUJOURS un message construit
            // par le framework (méthode + chemin + méthodes autorisées), jamais
            // un message volontaire de contrôleur : ni localisé ni stable, et
            // il énumère les méthodes autorisées. Il rejoint donc
            // systématiquement la branche assainie, comme le 429.
            if ($statusCode === 429
                // #3810 (suite) — `MethodNotAllowedHttpException` porte le
                // message du framework (« The DELETE method is not supported
                // for route … »), pas un message volontaire de contrôleur. Il
                // n'est ni localisé ni stable, et il énumère les méthodes
                // autorisées : il prend donc la branche assainie.
                || $statusCode === 405
                || $leakSignature === 1
                || trim($rawMessage) === '') {

                Log::warning('HTTP exception rendered with sanitized message (issue #3810)', [
                    'status' => $statusCode,
                    'code' => $code,
                    'exception' => get_class($exception),
                    'message' => $rawMessage,
                    'url' => $request->fullUrl(),
                ]);

                $response = new JsonResponse([
                    'error' => $code,
                    'message' => $code,
                    'localized_message' => __("errors.{$code}", [], $errorLocale),
                ], $statusCode);

                // Issue #1774 : préserver les headers du throttling
                // (Retry-After, X-RateLimit-*) posés par ThrottleRequestsException —
                // sans eux, le 429 dégradé/limite est inexploitable côté client.
                foreach ($exception->getHeaders() as $headerName => $headerValue) {
                    /** @var array<string>|string|null $headerValue */
                    $response->headers->set($headerName, $headerValue);
                }

                return $response;
            }

            $response = new JsonResponse([
                'error' => $rawMessage ?: 'HTTP_ERROR',
                'message' => $rawMessage ?: 'HTTP_ERROR',
                // #4689 (audit 360° 2026-08-16) : toute réponse d'erreur HTTP
                // porte désormais localized_message (forme standard API) —
                // error/message gardent le contrat existant (messages
                // statiques volontaires exposés, cf. #3810).
                'localized_message' => __("errors.{$code}", [], $errorLocale),
            ], $statusCode);

            // Issue #1774 : préserver les headers du throttling
            // (Retry-After, X-RateLimit-*) posés par ThrottleRequestsException —
            // sans eux, le 429 dégradé/limite est inexploitable côté client.
            foreach ($exception->getHeaders() as $headerName => $headerValue) {
                /** @var array<string>|string|null $headerValue */
                $response->headers->set($headerName, $headerValue);
            }

            return $response;
        });

        // QA 2026-08-15 (#2653) : une requête non authentifiée sur /api/*
        // doit répondre 401 JSON conforme au contrat, quel que soit le client
        // (avec ou sans header `Accept: application/json`). Sans ce renderer,
        // Laravel redirige vers /login en HTML — inutilisable pour kiosk,
        // edge et scripts.
        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($resolveErrorLocale) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            // #10442 — le 401 est rendu par ce renderer, AVANT que le middleware
            // `SetLocale` (groupe `api`) n'ait posé la locale : sans cette
            // résolution explicite, il sortait en français alors que le 404/405
            // sortait en anglais. On rejoue la résolution du middleware pour que
            // les trois erreurs partagent la même langue.
            return new JsonResponse([
                'error' => 'UNAUTHENTICATED',
                'message' => 'UNAUTHENTICATED',
                'localized_message' => __('errors.UNAUTHENTICATED', [], $resolveErrorLocale($request)),
            ], 401);
        });

        // QA 2026-08-15 (#2653) : dernier filet — toute exception non mappée
        // sur /api/* rend un 500 conforme au contrat (error/localized_message),
        // loggué et remonté à Sentry, sans jamais exposer le message interne.
        // Enregistré en dernier pour laisser les renderers spécifiques gagner.
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! ($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            report($exception);

            return new JsonResponse([
                'error' => 'INTERNAL_ERROR',
                'message' => 'INTERNAL_ERROR',
                'localized_message' => __('errors.SERVER_ERROR'),
            ], 500);
        });

    })->create();
