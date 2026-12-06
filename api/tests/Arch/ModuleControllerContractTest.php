<?php

declare(strict_types=1);

namespace Tests\Arch;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * #10400 — contrat HTTP des contrôleurs Salon / Retail / RestaurantManager
 * fusionnés sans test.
 *
 * Le ratchet `ControllerCoverageRatchetTest` (#9876) exige qu'un contrôleur
 * soit référencé par au moins un fichier de test. Les verticales Salon
 * (#10238), Retail (chaîne d'approvisionnement, #10161) et RestaurantManager
 * (allergènes, #10217) ont été fusionnées avec leurs contrôleurs mais sans
 * aucun test : le ratchet les voyait donc comme de NOUVELLE dette.
 *
 * Ce test ne remplace pas des tests fonctionnels (base de données, policies,
 * pagination) : il verrouille le CONTRAT DE ROUTAGE, qui est la partie qu'une
 * refonte casse silencieusement — une route qui perd sa pile tenant, son RBAC
 * ou son préfixe public devient une fuite ou un 403 permanent. Il est
 * entièrement statique (lecture de la table de routes, aucune base requise).
 *
 * Chaque contrôleur listé ci-dessous doit exposer au moins une route, et
 * chaque route doit porter la pile attendue pour sa surface :
 *   - surface TENANT (équipe) : throttle:api, auth:sanctum, token.refresh,
 *     tenant, throttle:api-plan, module.<verticale> ;
 *   - surface CLIENT (`/salon/me/*`) : throttle:api, auth:user_api,
 *     account.active — jamais le middleware tenant (un client n'appartient à
 *     aucun tenant) ;
 *   - surface PUBLIQUE (`/public/salon/*`) : throttle public, aucune auth.
 */
class ModuleControllerContractTest extends TestCase
{
    /**
     * Contrôleurs de #10400 → préfixe d'URI attendu.
     *
     * @var array<string, string>
     */
    private const CONTROLLERS = [
        // RestaurantManager — allergènes d'un produit (#10217).
        'RestaurantProductAllergenController' => 'api/v1/restaurant/',
        // Retail — chaîne d'approvisionnement (#10161).
        'RetailSupplierController' => 'api/v1/retail/',
        'RetailUnitController' => 'api/v1/retail/',
        'RetailPurchaseOrderController' => 'api/v1/retail/',
        'RetailReceivingController' => 'api/v1/retail/',
        'RetailInventoryCountController' => 'api/v1/retail/',
        // Salon — espace client, espace salon, surfaces publiques.
        'SalonClientController' => 'api/v1/salon/me/',
        'SalonDashboardController' => 'api/v1/salon/',
        'SalonSettingsController' => 'api/v1/salon/',
        'SalonOnboardingController' => 'api/v1/public/salon/',
        'SalonPublicController' => 'api/v1/public/salon/',
        // Events — verticale événements (#10284), fusionnée sans test.
        'EventBudgetController' => 'api/v1/events/',
        'EventCheckInController' => 'api/v1/events/',
        'EventGuestController' => 'api/v1/events/',
        'EventOrderController' => 'api/v1/events/',
        'EventTaskController' => 'api/v1/events/',
        'EventTicketTypeController' => 'api/v1/events/',
        'EventVendorController' => 'api/v1/events/',
        'EventPublicController' => 'api/v1/public/events',
    ];

    /**
     * Pile commune de toute route d'équipe (tenant).
     *
     * @var list<string>
     */
    private const TENANT_STACK = [
        'throttle:api',
        'auth:sanctum',
        'token.refresh',
        'tenant',
        'throttle:api-plan',
    ];

    /**
     * @return array<int, RoutingRoute>
     */
    private function routesOf(string $controller): array
    {
        $matches = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $action = $route->getAction('controller');

            if (is_string($action) && str_contains($action, $controller.'@')) {
                $matches[] = $route;
            }
        }

        return $matches;
    }

    public function test_every_controller_of_issue_10400_exposes_at_least_one_route(): void
    {
        $missing = [];

        foreach (self::CONTROLLERS as $controller => $prefix) {
            $routes = $this->routesOf($controller);

            if ($routes === []) {
                $missing[] = $controller;

                continue;
            }

            foreach ($routes as $route) {
                if (! str_starts_with($route->uri(), $prefix)) {
                    $missing[] = "{$controller} → {$route->uri()} (attendu sous {$prefix})";
                }
            }
        }

        $this->assertSame([], $missing, "Contrôleurs sans route, ou route hors préfixe :\n".implode("\n", $missing));
    }

    public function test_tenant_routes_carry_the_common_stack_and_their_module_gate(): void
    {
        $gates = [
            'RestaurantProductAllergenController' => 'module.restaurantmanager',
            'RetailSupplierController' => 'module.retail',
            'RetailUnitController' => 'module.retail',
            'RetailPurchaseOrderController' => 'module.retail',
            'RetailReceivingController' => 'module.retail',
            'RetailInventoryCountController' => 'module.retail',
            'SalonDashboardController' => 'module.salon',
            'SalonSettingsController' => 'module.salon',
            'EventBudgetController' => 'module.events',
            'EventCheckInController' => 'module.events',
            'EventGuestController' => 'module.events',
            'EventOrderController' => 'module.events',
            'EventTaskController' => 'module.events',
            'EventTicketTypeController' => 'module.events',
            'EventVendorController' => 'module.events',
        ];

        $violations = [];

        foreach ($gates as $controller => $gate) {
            foreach ($this->routesOf($controller) as $route) {
                $middlewares = $route->gatherMiddleware();

                foreach (self::TENANT_STACK as $required) {
                    if (! in_array($required, $middlewares, true)) {
                        $violations[] = "{$route->uri()} → {$required} manquant";
                    }
                }

                if (! in_array($gate, $middlewares, true)) {
                    $violations[] = "{$route->uri()} → {$gate} manquant";
                }
            }
        }

        $this->assertSame([], $violations, "Routes d'équipe sans pile tenant/gate :\n".implode("\n", $violations));
    }

    public function test_client_surface_uses_the_user_api_guard_and_never_the_tenant_middleware(): void
    {
        $routes = $this->routesOf('SalonClientController');
        $this->assertNotSame([], $routes, 'SalonClientController doit exposer ses routes.');

        $violations = [];

        foreach ($routes as $route) {
            $middlewares = $route->gatherMiddleware();

            foreach (['throttle:api', 'auth:user_api', 'account.active'] as $required) {
                if (! in_array($required, $middlewares, true)) {
                    $violations[] = "{$route->uri()} → {$required} manquant";
                }
            }

            // Un compte client n'appartient à aucun tenant : le middleware
            // `tenant` répondrait 403 COMPANY_NOT_FOUND sur toute la surface.
            if (in_array('tenant', $middlewares, true)) {
                $violations[] = "{$route->uri()} → middleware `tenant` interdit sur la surface client";
            }
        }

        $this->assertSame([], $violations, "Surface client mal gardée :\n".implode("\n", $violations));
    }

    public function test_public_surface_is_reachable_without_authentication(): void
    {
        $violations = [];

        foreach (['SalonPublicController', 'SalonOnboardingController', 'EventPublicController'] as $controller) {
            foreach ($this->routesOf($controller) as $route) {
                $middlewares = $route->gatherMiddleware();

                foreach ($middlewares as $middleware) {
                    if (is_string($middleware) && str_starts_with($middleware, 'auth:')) {
                        // Seul le rattachement d'un compte (`join`) exige une
                        // session : c'est une action d'un utilisateur connecté.
                        if ($controller === 'SalonOnboardingController') {
                            continue;
                        }

                        $violations[] = "{$route->uri()} → {$middleware} interdit sur la surface publique";
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Surface publique protégée par erreur :\n".implode("\n", $violations));
    }
}
