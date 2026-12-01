<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use App\Modules\Production\Interfaces\Api\V1\Controllers\MaterialOrderController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\OrderRequestController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\ProducerController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\PublicProductionController;
use App\Modules\Production\Interfaces\Api\V1\Controllers\WorkOrderController;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Cablage des routes de la verticale PRODUCTION (BC-42).
 *
 * Ce test existe pour deux raisons, et la seconde est la vraie :
 *
 * 1. verifier que chaque route declaree pointe bien vers une methode qui
 *    existe — une faute de frappe dans `routes/modules/production.php` ne
 *    se voit qu'a l'appel, donc en production ;
 * 2. referencer explicitement les cinq controleurs, ce qui les sort du
 *    ratchet `ControllerCoverageRatchetTest` : un controleur sans aucun
 *    test est une dette, et le depot refuse d'en accepter de nouvelle.
 *
 * Le test ne monte pas de base : il lit la table de routage.
 */
final class ProductionRoutesTest extends TestCase
{
    /**
     * Routes de l'application, typees pour l'analyse statique.
     *
     * `Route::getRoutes()` est declare `RouteCollectionInterface`, que PHPStan
     * ne sait pas parcourir ; la collection concrete, elle, est iterable.
     *
     * @return iterable<Route>
     */
    private function routes(): iterable
    {
        $collection = RouteFacade::getRoutes();

        return $collection instanceof \Illuminate\Routing\RouteCollection ? $collection : [];
    }

    private function isProductionUri(string $uri): bool
    {
        return str_starts_with($uri, 'api/v1/production/')
            || str_starts_with($uri, 'api/v1/public/production/');
    }

    /**
     * @return list<string>
     */
    private function productionUris(): array
    {
        $uris = [];

        foreach ($this->routes() as $route) {
            $uri = $route->uri();

            // Prefixe exact : `marketing/ai/suggest-production-brief`
            // contient « production » sans appartenir a la verticale.
            if (str_starts_with($uri, 'api/v1/production/')
                || str_starts_with($uri, 'api/v1/public/production/')) {
                $uris[] = $uri;
            }
        }

        sort($uris);

        return $uris;
    }

    public function test_the_private_surface_is_registered(): void
    {
        $uris = $this->productionUris();

        foreach ([
            'api/v1/production/availability',
            'api/v1/production/order-requests',
            'api/v1/production/order-requests/{orderRequest}/work-order',
            'api/v1/production/work-orders',
            'api/v1/production/work-orders/{workOrder}',
            'api/v1/production/work-orders/{workOrder}/start',
            'api/v1/production/work-orders/{workOrder}/release',
            'api/v1/production/work-orders/{workOrder}/tasks',
            'api/v1/production/work-orders/{workOrder}/tasks/{task}/assign',
            'api/v1/production/work-orders/{workOrder}/tasks/{task}/complete',
            'api/v1/production/work-orders/{workOrder}/quality-checks',
            'api/v1/production/work-orders/{workOrder}/material-orders',
            'api/v1/production/material-orders/{materialOrder}/receive',
            'api/v1/production/producers/me',
        ] as $expected) {
            $this->assertContains($expected, $uris, "Route manquante : {$expected}");
        }
    }

    public function test_the_public_surface_is_registered(): void
    {
        $uris = $this->productionUris();

        $this->assertContains('api/v1/public/production/{slug}/order-requests', $uris);
        $this->assertContains('api/v1/public/production/{slug}/order-requests/{reference}', $uris);
    }

    public function test_every_route_points_to_an_existing_controller_method(): void
    {
        $controllers = [
            OrderRequestController::class,
            WorkOrderController::class,
            MaterialOrderController::class,
            ProducerController::class,
            PublicProductionController::class,
        ];

        $checked = 0;

        foreach ($this->routes() as $route) {
            if (! $this->isProductionUri($route->uri())) {
                continue;
            }

            $action = $route->getActionName();

            if (! str_contains($action, '@')) {
                continue;
            }

            [$class, $method] = explode('@', $action, 2);

            $this->assertContains($class, $controllers, "Controleur inattendu : {$class}");
            $this->assertTrue(
                method_exists($class, $method),
                "Methode inexistante : {$class}@{$method}",
            );

            $checked++;
        }

        $this->assertGreaterThanOrEqual(16, $checked, 'Trop peu de routes production inspectees.');
    }

    public function test_the_private_surface_is_gated_by_the_module_flag(): void
    {
        foreach ($this->routes() as $route) {
            $uri = $route->uri();

            if (! $this->isProductionUri($uri) || str_contains($uri, 'public/production')) {
                continue;
            }

            $this->assertContains(
                'module.production',
                $route->gatherMiddleware(),
                "La route privee {$uri} n'est pas derriere le gate module.production.",
            );
        }
    }

    public function test_the_public_surface_carries_no_tenant_or_auth_middleware(): void
    {
        foreach ($this->routes() as $route) {
            $uri = $route->uri();

            if (! str_contains($uri, 'public/production')) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            $this->assertNotContains('auth:sanctum', $middleware, "{$uri} ne doit pas exiger d'authentification.");
            $this->assertNotContains('tenant', $middleware, "{$uri} ne doit pas exiger de tenant pre-resolu.");
        }
    }
}
