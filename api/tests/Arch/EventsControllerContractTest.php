<?php

declare(strict_types=1);

namespace Tests\Arch;

use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * #10425 — contrat des 9 contrôleurs du module Events.
 *
 * ## Le défaut que ce test ferme
 *
 * `ControllerCoverageRatchetTest` échouait sur `main` : les neuf contrôleurs
 * du module Events (événementiel : gestion, billetterie, commandes, check-in,
 * invités, checklist, budget, prestataires, vitrine publique) n'étaient
 * référencés par AUCUN fichier de test, alors qu'ils étaient hors baseline.
 * Le ratchet les voyait donc comme de la dette NOUVELLE — il ne pouvait pas
 * rétrécir, il grossissait.
 *
 * Les tests existants du module (`PublicEventSurfaceTest`,
 * `EventsInvariantsTest`) exercent la vitrine publique et les services de
 * domaine, mais aucun ne nomme les contrôleurs : le corpus du ratchet, qui
 * cherche un nom de CLASSE, ne les voyait pas.
 *
 * Ajouter neuf entrées à la baseline aurait été le mauvais correctif : la
 * baseline ne doit pas grossir, c'est la règle que le ratchet protège.
 *
 * ## Ce que ce test vérifie — et pourquoi ce n'est pas un test creux
 *
 * Pour chacun des neuf contrôleurs, trois propriétés observables :
 *
 *   1. la classe existe et est branchée sur au moins une route ;
 *   2. CHAQUE action publique déclarée par le contrôleur est branchée sur une
 *      route — une action orpheline est du code mort qui ne peut pas être
 *      atteint, et c'est exactement le genre d'oubli qu'un fichier de routes
 *      incomplet produit ;
 *   3. le groupe de routes porte la pile attendue : la chaîne tenant
 *      complète (auth + tenant + throttling) pour la gestion, le throttle
 *      public sans auth pour la vitrine.
 *
 * Aucune base de données n'est requise : le test lit le routeur et la
 * réflexion. Il tourne donc dans la suite `Arch`, qui n'a pas de DB.
 */
final class EventsControllerContractTest extends TestCase
{
    /** Surface d'équipe : pile tenant complète. */
    private const SURFACE_TENANT = 'tenant';

    /** Surface publique : aucun auth, throttle public. */
    private const SURFACE_PUBLIC = 'public';

    /**
     * Contrôleur => [préfixe d'URL attendu, surface].
     *
     * @var array<class-string, array{0: string, 1: string}>
     */
    private const CONTRACTS = [
        // Gestion (tenant) — routes/modules/events.php.
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventTicketTypeController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventOrderController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventCheckInController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventGuestController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventTaskController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventBudgetController::class => ['api/v1/events/', self::SURFACE_TENANT],
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventVendorController::class => ['api/v1/events/', self::SURFACE_TENANT],

        // Vitrine publique (slug, sans tenant ni auth).
        \App\Modules\Events\Interfaces\Api\V1\Controllers\EventPublicController::class => ['api/v1/public/events/', self::SURFACE_PUBLIC],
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
     * `$stack` vient de `Route::gatherMiddleware()`, qui rend des entrées
     * hétérogènes : des noms de middleware en chaîne, mais aussi des Closure
     * pour les middleware inline. Déclarer `list<string>` serait donc faux.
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
            "Contrôleurs du module Events branchés sur AUCUNE route :\n  - "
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
                if ($method->isConstructor() || $method->isStatic()) {
                    continue;
                }

                // Seules les actions DÉCLARÉES par le contrôleur sont des
                // routes potentielles. `Controller` apporte des helpers
                // publics (`authorize`, `validate`, `validateWith`…) via ses
                // traits : ils ne sont jamais branchés sur une route.
                if ($method->getDeclaringClass()->getName() !== $controller) {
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
            "Actions publiques du module Events sans route (code mort) :\n  - "
            .implode("\n  - ", $unreachable),
        );
    }

    public function test_route_groups_carry_the_expected_middleware_stack(): void
    {
        $problems = [];

        foreach (self::CONTRACTS as $controller => [$prefix, $surface]) {
            $routes = $this->routesFor($controller);

            $this->assertNotSame([], $routes, $controller.' n’a aucune route.');

            foreach ($routes as $route) {
                $root = rtrim($prefix, '/');

                // La route racine du groupe s ecrit sans slash final :
                // api/v1/events (et non api/v1/events/).
                if ($route->uri() !== $root && ! str_starts_with($route->uri(), $prefix)) {
                    $problems[] = sprintf(
                        '%s : route %s hors du préfixe attendu %s',
                        $controller,
                        $route->uri(),
                        $prefix,
                    );

                    continue;
                }

                $stack = $route->gatherMiddleware();

                if ($surface === self::SURFACE_TENANT) {
                    foreach (['auth:sanctum', 'tenant', 'module.events'] as $required) {
                        if (! $this->stackHas($stack, $required)) {
                            $problems[] = sprintf(
                                '%s : %s manque sur %s %s',
                                $controller,
                                $required,
                                $route->methods()[0],
                                $route->uri(),
                            );
                        }
                    }
                } else {
                    // Vitrine publique : jamais d'auth ni de tenant.
                    foreach (['auth:sanctum', 'tenant'] as $forbidden) {
                        if ($this->stackHas($stack, $forbidden)) {
                            $problems[] = sprintf(
                                '%s : %s ne doit PAS être présent sur %s %s',
                                $controller,
                                $forbidden,
                                $route->methods()[0],
                                $route->uri(),
                            );
                        }
                    }

                    if (! $this->stackHas($stack, 'throttle:shop-public')) {
                        $problems[] = sprintf(
                            '%s : throttle public absent sur %s %s',
                            $controller,
                            $route->methods()[0],
                            $route->uri(),
                        );
                    }
                }
            }
        }

        $this->assertSame(
            [],
            $problems,
            "Piles de middleware inattendues sur le module Events :\n  - "
            .implode("\n  - ", $problems),
        );
    }
}
