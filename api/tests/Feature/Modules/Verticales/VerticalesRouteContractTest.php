<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Verticales;

use App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductAllergenController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailInventoryCountController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailPurchaseOrderController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailReceivingController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailSupplierController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailUnitController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonClientController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonDashboardController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonOnboardingController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonPublicController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonSettingsController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * #10400 — contrat de routes des verticales Salon, Retail (supply chain) et
 * RestaurantManager (allergènes).
 *
 * Ces onze contrôleurs ont été fusionnés avec leurs routes mais sans AUCUN
 * test : le ratchet `ControllerCoverageRatchetTest` les voyait comme dette
 * non couverte. Plutôt qu'un test de fumée qui ne prouverait rien, on vérifie
 * ici le contrat qui compte réellement pour ces surfaces :
 *
 *   1. chaque contrôleur est bien ATTEIGNABLE par au moins une route ;
 *   2. les routes d'équipe portent la pile tenant commune (auth sanctum,
 *      contexte tenant, throttle) — une route qui perd `tenant` répond
 *      `403 COMPANY_NOT_FOUND` sur toute la surface ;
 *   3. l'espace client Salon reste sur son guard `user_api` et n'exige pas
 *      de contexte tenant (un client n'appartient à aucun tenant) ;
 *   4. les écritures de la chaîne d'approvisionnement Retail sont derrière
 *      l'authentification (aucune route d'écriture anonyme).
 *
 * Ces tests sont STATIQUES : ils lisent la table de routes, sans base de
 * données, et tournent donc partout, y compris hors PostgreSQL.
 */
final class VerticalesRouteContractTest extends TestCase
{
    /**
     * Contrôleurs d'équipe : ils doivent vivre dans un groupe tenant.
     *
     * @var list<class-string>
     */
    private const TENANT_CONTROLLERS = [
        SalonDashboardController::class,
        SalonSettingsController::class,
        // `SalonOnboardingController` n'est PAS ici : sa seule route
        // (`POST /public/salon/{slug}/join`) vit dans l'espace client, derriere
        // `auth:user_api`, parce qu'un client rattache son compte a un salon
        // sans appartenir a un tenant (voir CLIENT_CONTROLLERS et le 3e test).
        // Il figurait dans les deux listes, d'ou un rouge permanent sur `main`
        // qui exigeait `auth:sanctum` d'une surface concue sans tenant.
        RetailSupplierController::class,
        RetailUnitController::class,
        RetailPurchaseOrderController::class,
        RetailReceivingController::class,
        RetailInventoryCountController::class,
        RestaurantProductAllergenController::class,
    ];

    /**
     * Contrôleurs de l'espace client Salon (guard `user_api`, sans tenant).
     *
     * @var list<class-string>
     */
    private const CLIENT_CONTROLLERS = [
        SalonClientController::class,
        SalonOnboardingController::class,
    ];

    /**
     * Contrôleurs de la vitrine PUBLIQUE Salon : aucune authentification, le
     * salon est résolu par son slug (404 fail-closed) et la surface est
     * throttlée.
     *
     * @var list<class-string>
     */
    private const PUBLIC_CONTROLLERS = [
        SalonPublicController::class,
    ];

    /**
     * @return list<RoutingRoute>
     */
    private function routesFor(string $controller): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            static fn (RoutingRoute $route): bool => $route->getActionName() !== ''
                && str_starts_with($route->getActionName(), $controller.'@'),
        ));
    }

    public function test_every_vertical_controller_is_reachable(): void
    {
        foreach ([...self::TENANT_CONTROLLERS, ...self::CLIENT_CONTROLLERS, ...self::PUBLIC_CONTROLLERS] as $controller) {
            $routes = $this->routesFor($controller);

            $this->assertNotSame(
                [],
                $routes,
                sprintf('%s n\'est référencé par aucune route : la surface est morte.', $controller),
            );
        }
    }

    public function test_tenant_controllers_carry_the_common_tenant_stack(): void
    {
        foreach (self::TENANT_CONTROLLERS as $controller) {
            foreach ($this->routesFor($controller) as $route) {
                $middlewares = $route->gatherMiddleware();

                foreach (ModuleRoutes::TENANT_MIDDLEWARES as $required) {
                    $this->assertContains(
                        $required,
                        $middlewares,
                        sprintf(
                            'La route %s (%s) ne porte pas le middleware « %s » : la surface n\'est pas tenant-scopée.',
                            $route->uri(),
                            $controller,
                            $required,
                        ),
                    );
                }
            }
        }
    }

    public function test_salon_client_space_uses_the_user_api_guard_without_tenant(): void
    {
        foreach (self::CLIENT_CONTROLLERS as $controller) {
            $routes = $this->routesFor($controller);

            if ($routes === []) {
                continue;
            }

            foreach ($routes as $route) {
                $middlewares = $route->gatherMiddleware();

                $this->assertContains(
                    'auth:user_api',
                    $middlewares,
                    sprintf('La route client %s (%s) doit être protégée par le guard user_api.', $route->uri(), $controller),
                );
                $this->assertNotContains(
                    'tenant',
                    $middlewares,
                    sprintf('La route client %s (%s) ne doit pas exiger de contexte tenant.', $route->uri(), $controller),
                );
            }
        }
    }

    public function test_salon_public_surface_is_throttled_and_unauthenticated(): void
    {
        foreach (self::PUBLIC_CONTROLLERS as $controller) {
            $routes = $this->routesFor($controller);

            $this->assertNotSame([], $routes, sprintf('%s n\'est référencé par aucune route.', $controller));

            foreach ($routes as $route) {
                $middlewares = $route->gatherMiddleware();

                $this->assertNotContains(
                    'auth:sanctum',
                    $middlewares,
                    sprintf('La vitrine publique %s (%s) ne doit pas exiger d\'authentification.', $route->uri(), $controller),
                );
                $this->assertNotContains(
                    'tenant',
                    $middlewares,
                    sprintf('La vitrine publique %s (%s) ne doit pas exiger de contexte tenant.', $route->uri(), $controller),
                );
                $this->assertNotEmpty(
                    array_filter($middlewares, static fn (string $m): bool => str_starts_with($m, 'throttle:')),
                    sprintf('La vitrine publique %s (%s) doit être throttlée.', $route->uri(), $controller),
                );
            }
        }
    }

    public function test_retail_supply_chain_writes_are_authenticated(): void
    {
        $writeControllers = [
            RetailSupplierController::class,
            RetailUnitController::class,
            RetailPurchaseOrderController::class,
            RetailReceivingController::class,
            RetailInventoryCountController::class,
        ];

        foreach ($writeControllers as $controller) {
            foreach ($this->routesFor($controller) as $route) {
                if (! in_array('POST', $route->methods(), true)
                    && ! in_array('PUT', $route->methods(), true)
                    && ! in_array('PATCH', $route->methods(), true)
                    && ! in_array('DELETE', $route->methods(), true)) {
                    continue;
                }

                $this->assertContains(
                    'auth:sanctum',
                    $route->gatherMiddleware(),
                    sprintf('Écriture non authentifiée : %s %s (%s).', implode('|', $route->methods()), $route->uri(), $controller),
                );
            }
        }
    }
}
