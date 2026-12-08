<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\FarmOs;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * #10329 — les routes de la verticale Farm OS portent la pile tenant commune.
 *
 * Avant ce correctif, `api/routes/modules/farm_os.php` déclarait son groupe avec
 * le seul gate `module.farm_os` : `TenantMiddleware` n'était jamais exécuté,
 * `current_company` restait absent et `EnsureFarmOsModuleMiddleware` répondait
 * `403 COMPANY_NOT_FOUND` sur les 83 routes. Le module était inutilisable, et
 * la surface n'était pas authentifiée.
 *
 * Ces tests sont statiques (ils lisent la table de routes, sans base) : ils
 * échouent si la pile est retirée, si une écriture de pilotage perd son RBAC,
 * ou si une route Farm OS apparaît hors du groupe protégé.
 */
class FarmOsRouteProtectionTest extends TestCase
{
    /**
     * Middlewares que TOUTE route Farm OS doit porter.
     *
     * @var list<string>
     */
    private const REQUIRED = [
        'throttle:api',
        'auth:sanctum',
        'token.refresh',
        'tenant',
        'throttle:api-plan',
        'module.farm_os',
    ];

    /**
     * Écritures de pilotage : réservées au responsable (ou à un collaborateur
     * porteur d'un grant explicite du module).
     *
     * @var list<string>
     */
    private const MANAGER_WRITES = [
        'api/v1/farm/activities',
        'api/v1/farm/capabilities',
        'api/v1/farm/provision',
        'api/v1/farm/sites',
        'api/v1/farm/sites/{site}/parcels',
        'api/v1/farm/parcels/{parcel}/crop-cycles',
        'api/v1/farm/crop-cycles/{cycle}/close',
        'api/v1/farm/inputs',
        'api/v1/farm/inputs/{input}/receive',
        'api/v1/farm/inputs/{input}/issue',
        'api/v1/farm/inputs/{input}/adjust',
        'api/v1/farm/equipment',
        'api/v1/farm/equipment/{equipment}/usage',
        'api/v1/farm/equipment/{equipment}/meter-reset',
        'api/v1/farm/equipment/{equipment}/maintenances',
        'api/v1/farm/equipment/{equipment}/breakdowns',
        'api/v1/farm/equipment/{equipment}/documents',
        'api/v1/farm/equipment/maintenances/{maintenance}/complete',
        'api/v1/farm/equipment/breakdowns/{breakdown}/resolve',
        'api/v1/farm/livestock/batches',
        'api/v1/farm/livestock/batches/{batch}/events',
        'api/v1/farm/livestock/batches/{batch}/health-events',
        'api/v1/farm/livestock/batches/{batch}/reproduction-events',
        'api/v1/farm/livestock/batches/{batch}/production',
        'api/v1/farm/livestock/batches/{batch}/feed',
        'api/v1/farm/livestock/animals',
        'api/v1/farm/harvests/locations',
        'api/v1/farm/harvests/lots',
        'api/v1/farm/harvests/lots/{lot}/movements',
        'api/v1/farm/finance/campaigns',
        'api/v1/farm/finance/expenses',
        'api/v1/farm/finance/sale-links',
        'api/v1/farm/sync/conflicts/{conflict}/resolve',
    ];

    /**
     * Exécution terrain : un ouvrier agricole doit pouvoir la faire.
     *
     * @var list<string>
     */
    private const FIELD_WRITES = [
        'api/v1/farm/operations/{operation}/start',
        'api/v1/farm/operations/{operation}/complete',
        'api/v1/farm/operations/{operation}/skip',
        'api/v1/farm/operations/{operation}/cancel',
        'api/v1/farm/operations/{operation}/progress',
        'api/v1/farm/operations/{operation}/report-problem',
        'api/v1/farm/sync/operations',
    ];

    /**
     * Routes Farm OS indexées par « VERBE uri ».
     *
     * Une même URI peut porter plusieurs verbes (GET + POST sur `/sites`,
     * `/inputs`, `/equipment`, ...) et les middlewares DIFFÈRENT d'un verbe à
     * l'autre : le GET est ouvert à tout membre du tenant, le POST est réservé
     * au manager. Indexer par URI seule et garder la première route rencontrée
     * faisait donc lire le GET pour une assertion d'écriture — le test
     * signalait un faux manque de RBAC sur des routes correctement gardées.
     *
     * On indexe par couple (verbe, URI) et on résout explicitement le verbe
     * attendu : POST pour une écriture, GET pour une lecture.
     *
     * @return array<string, RoutingRoute>
     */
    private function farmRoutes(): array
    {
        $routes = [];

        foreach ($this->farmRouteList() as $route) {
            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $routes[$method.' '.$route->uri()] ??= $route;
            }
        }

        return $routes;
    }

    /**
     * Route d'écriture (POST) pour une URI donnée.
     *
     * @param  array<string, RoutingRoute>  $routes
     */
    /**
     * @param  array<string, RoutingRoute>  $routes
     */
    private function writeRoute(array $routes, string $uri): ?RoutingRoute
    {
        return $routes['POST '.$uri] ?? $routes['PUT '.$uri] ?? $routes['PATCH '.$uri] ?? null;
    }

    /**
     * Toutes les routes Farm OS, une entrée par couple (verbe, URI).
     *
     * @return list<RoutingRoute>
     */
    private function farmRouteList(): array
    {
        $routes = [];

        /** @var array<int, RoutingRoute> $all */
        $all = Route::getRoutes()->getRoutes();

        foreach ($all as $route) {
            if (str_starts_with($route->uri(), 'api/v1/farm/')) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    public function test_farm_os_exposes_routes(): void
    {
        // 83 déclarations dans routes/modules/farm_os.php ; 10 URI portent deux
        // verbes (GET + POST), d'où 73 URI distinctes. On compte les routes.
        $this->assertGreaterThanOrEqual(80, count($this->farmRouteList()), 'La verticale Farm OS doit exposer ses routes.');
    }

    public function test_every_farm_route_carries_the_tenant_middleware_stack(): void
    {
        $missing = [];

        foreach ($this->farmRoutes() as $key => $route) {
            $middlewares = $route->gatherMiddleware();

            foreach (self::REQUIRED as $required) {
                if (! in_array($required, $middlewares, true)) {
                    $missing[] = "{$key} → {$required}";
                }
            }
        }

        $this->assertSame([], $missing, "Routes Farm OS sans la pile tenant commune :\n".implode("\n", $missing));
    }

    public function test_manager_writes_require_manager_access(): void
    {
        $routes = $this->farmRoutes();
        $missing = [];

        foreach (self::MANAGER_WRITES as $uri) {
            $route = $this->writeRoute($routes, $uri);
            $this->assertNotNull($route, "Route d'écriture absente : {$uri}");

            $middlewares = $route->gatherMiddleware();
            $guarded = false;

            foreach ($middlewares as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'api.manager')) {
                    $guarded = true;
                }
            }

            if (! $guarded) {
                $missing[] = $uri;
            }
        }

        $this->assertSame([], $missing, "Écritures de pilotage sans RBAC manager :\n".implode("\n", $missing));
    }

    public function test_field_execution_stays_open_to_employees(): void
    {
        $routes = $this->farmRoutes();
        $overGuarded = [];

        foreach (self::FIELD_WRITES as $uri) {
            $route = $this->writeRoute($routes, $uri);
            $this->assertNotNull($route, "Route terrain absente : {$uri}");

            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'api.manager')) {
                    $overGuarded[] = $uri;
                }
            }
        }

        $this->assertSame([], $overGuarded, "Exécution terrain fermée aux employés :\n".implode("\n", $overGuarded));
    }
}
