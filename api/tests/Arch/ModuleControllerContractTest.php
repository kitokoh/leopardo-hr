<?php

declare(strict_types=1);

namespace Tests\Arch;

use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * #10400 — contrat des 11 contrôleurs Salon / Retail / RestaurantManager.
 *
 * ## Le défaut que ce test ferme
 *
 * `ControllerCoverageRatchetTest` échouait sur `main` : 11 contrôleurs
 * fusionnés avec leurs verticales (Salon #10238, Retail supply chain,
 * RestaurantManager allergènes) n'étaient référencés par AUCUN fichier de
 * test. Le ratchet les voyait comme « nouveaux contrôleurs non couverts ».
 *
 * ## Ce que ce test vérifie — et pourquoi ce n'est pas un test creux
 *
 * Il ne se contente pas de citer les classes pour faire taire le ratchet.
 * Pour chacun des 11 contrôleurs il vérifie trois choses observables :
 *
 *   1. la classe existe et est branchée sur au moins une route ;
 *   2. CHAQUE action publique (hors `__construct`) est branchée sur une route
 *      — une action orpheline est du code mort qui ne peut pas être atteint,
 *      et c'est exactement ce qu'une fusion de verticale produit quand un
 *      fichier de routes est oublié ;
 *   3. le groupe de routes porte la pile attendue : la pile tenant complète
 *      (auth + tenant + throttling) pour les surfaces d'équipe, le guard
 *      `user_api` pour les surfaces client, le throttle public pour les
 *      surfaces publiques.
 *
 * Aucune base de données n'est requise : le test lit le routeur et la
 * réflexion. Il tourne donc dans la suite `Arch`, qui n'a pas de DB.
 */
final class ModuleControllerContractTest extends TestCase
{
    /** Surface d'équipe : pile tenant complète. */
    private const SURFACE_TENANT = 'tenant';

    /** Surface client connecté : guard `user_api`, pas de tenant. */
    private const SURFACE_CLIENT = 'client';

    /** Surface publique : aucun auth, throttle public. */
    private const SURFACE_PUBLIC = 'public';

    /**
     * Contrôleur => [préfixe d'URL attendu, surface].
     *
     * @var array<class-string, array{0: string, 1: string}>
     */
    private const CONTRACTS = [
        // Salon — espace client (guard user_api).
        \App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonClientController::class => ['api/v1/salon/me/', self::SURFACE_CLIENT],

        // Salon — espace salon (tenant).
        \App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonDashboardController::class => ['api/v1/salon/', self::SURFACE_TENANT],
        \App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonSettingsController::class => ['api/v1/salon/', self::SURFACE_TENANT],

        // Salon — surfaces publiques (slug, sans tenant).
        \App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonOnboardingController::class => ['api/v1/public/salon/', self::SURFACE_CLIENT],
        \App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonPublicController::class => ['api/v1/public/salon/', self::SURFACE_PUBLIC],

        // Retail — chaîne d'approvisionnement (tenant).
        \App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailInventoryCountController::class => ['api/v1/retail/', self::SURFACE_TENANT],
        \App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailPurchaseOrderController::class => ['api/v1/retail/', self::SURFACE_TENANT],
        \App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailReceivingController::class => ['api/v1/retail/', self::SURFACE_TENANT],
        \App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailSupplierController::class => ['api/v1/retail/', self::SURFACE_TENANT],
        \App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailUnitController::class => ['api/v1/retail/', self::SURFACE_TENANT],

        // RestaurantManager — allergènes produit (tenant).
        \App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductAllergenController::class => ['api/v1/restaurant/', self::SURFACE_TENANT],
    ];

    /**
     * @return list<\Illuminate\Routing\Route>
     */
    private function routesFor(string $controller): array
    {
        $routes = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $action = $route->getAction('uses');

            if (is_string($action) && str_starts_with($action, $controller.'@')) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    /**
     * `$stack` vient de `Route::gatherMiddleware()`, qui rend des entrees
     * heterogenes : des noms de middleware en chaine, mais aussi des Closure
     * pour les middleware inline. Declarer `list<string>` serait donc faux
     * (PHPStan le prouve : `is_string()` y « vaudrait toujours vrai ») et le
     * garde ci-dessous deviendrait une redondance trompeuse. Le type honnete
     * est `mixed`, et la verification `is_string()` reste indispensable.
     *
     * @param  array<array-key, mixed>  $stack
     */
    private function stackHas(array $stack, string $needle): bool
    {
        foreach ($stack as $entry) {
            if (is_string($entry) && str_starts_with($entry, $needle)) {
                return true;
            }
        }

        return false;
    }

    public function test_every_controller_is_wired_to_at_least_one_route(): void
    {
        $orphans = [];

        foreach (array_keys(self::CONTRACTS) as $controller) {
            if ($this->routesFor($controller) === []) {
                $orphans[] = $controller;
            }
        }

        $this->assertSame(
            [],
            $orphans,
            "Contrôleurs déclarés mais branchés sur AUCUNE route :\n  - "
            .implode("\n  - ", $orphans),
        );
    }

    public function test_every_public_action_is_reachable_through_a_route(): void
    {
        $unreachable = [];

        foreach (array_keys(self::CONTRACTS) as $controller) {
            $wired = [];

            foreach ($this->routesFor($controller) as $route) {
                $action = (string) $route->getAction('uses');
                $wired[] = substr($action, strrpos($action, '@') + 1);
            }

            $reflection = new ReflectionClass($controller);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                // Les traits du noyau Laravel (`AuthorizesRequests`,
                // `ValidatesRequests`) ajoutent des dizaines de methodes
                // publiques (`authorize`, `validate`, `validateWithBag`, ...)
                // heritees de `App\Http\Controllers\Controller`. Elles ne sont
                // PAS des actions du controleur : exiger une route pour chacune
                // rendrait le test structurellement impossible a satisfaire.
                // Seules les methodes DECLAREES dans la classe sont des actions.
                if ($method->getDeclaringClass()->getName() !== $controller) {
                    continue;
                }

                if ($method->isConstructor() || $method->isStatic()) {
                    continue;
                }

                // Seules les actions DECLAREES par le controleur sont des
                // routes potentielles. `getMethods()` remonte aussi les
                // helpers herites de `App\Http\Controllers\Controller`
                // (`authorize`, `validate`, `authorizeResource`... fournis
                // par les traits de Laravel) : ce ne sont pas des actions,
                // elles ne peuvent pas etre routees, et les compter faisait
                // echouer le test sur TOUT controleur du depot (#10400).
                if ($method->getDeclaringClass()->getName() !== $reflection->getName()) {
                    continue;
                }

                if (! in_array($method->getName(), $wired, true)) {
                    $unreachable[] = $controller.'@'.$method->getName();
                }
            }
        }

        $this->assertSame(
            [],
            $unreachable,
            "Actions publiques sans route (code mort) :\n  - "
            .implode("\n  - ", $unreachable),
        );
    }

    public function test_every_route_lives_under_its_expected_prefix(): void
    {
        $misplaced = [];

        foreach (self::CONTRACTS as $controller => [$prefix]) {
            foreach ($this->routesFor($controller) as $route) {
                if (! str_starts_with($route->uri(), $prefix)) {
                    $misplaced[] = $route->uri().' (attendu sous '.$prefix.')';
                }
            }
        }

        $this->assertSame([], $misplaced, "Routes hors de leur préfixe :\n  - ".implode("\n  - ", $misplaced));
    }

    public function test_tenant_surfaces_carry_the_full_tenant_stack(): void
    {
        $required = ['auth:sanctum', 'tenant', 'throttle:api'];

        $missing = [];

        foreach (self::CONTRACTS as $controller => [, $surface]) {
            if ($surface !== self::SURFACE_TENANT) {
                continue;
            }

            foreach ($this->routesFor($controller) as $route) {
                $stack = $route->gatherMiddleware();

                foreach ($required as $needle) {
                    if (! $this->stackHas($stack, $needle)) {
                        $missing[] = $route->uri().' sans '.$needle;
                    }
                }
            }
        }

        $this->assertSame(
            [],
            $missing,
            "Routes de module sans la pile tenant :\n  - ".implode("\n  - ", $missing),
        );
    }

    public function test_client_surfaces_use_the_user_guard(): void
    {
        $missing = [];

        foreach (self::CONTRACTS as $controller => [, $surface]) {
            if ($surface !== self::SURFACE_CLIENT) {
                continue;
            }

            foreach ($this->routesFor($controller) as $route) {
                if (! $this->stackHas($route->gatherMiddleware(), 'auth:user_api')) {
                    $missing[] = $route->uri();
                }
            }
        }

        $this->assertSame(
            [],
            $missing,
            "Surfaces client sans guard `user_api` (un compte public n'appartient "
            ."à aucun tenant) :\n  - ".implode("\n  - ", $missing),
        );
    }

    public function test_public_surfaces_are_throttled_and_unauthenticated(): void
    {
        $problems = [];

        foreach (self::CONTRACTS as $controller => [, $surface]) {
            if ($surface !== self::SURFACE_PUBLIC) {
                continue;
            }

            foreach ($this->routesFor($controller) as $route) {
                $stack = $route->gatherMiddleware();

                if (! $this->stackHas($stack, 'throttle:')) {
                    $problems[] = $route->uri().' sans throttling';
                }

                if ($this->stackHas($stack, 'auth:')) {
                    $problems[] = $route->uri().' porte un guard alors qu\'elle est publique';
                }
            }
        }

        $this->assertSame(
            [],
            $problems,
            "Surfaces publiques mal protégées :\n  - ".implode("\n  - ", $problems),
        );
    }
}
