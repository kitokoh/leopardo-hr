<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\FarmOs;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Farm OS — garde de NON-RÉGRESSION du contrat de middlewares (issue #10329).
 *
 * Régression d'origine : `routes/modules/farm_os.php` ne portait que
 * `module.farm_os`. Conséquences mesurées sur `main` :
 *   - aucune authentification sur les 83 routes ;
 *   - `current_company` jamais lié (pas de `tenant`) ⇒ `EnsureFarmOsModuleMiddleware`
 *     répondait 403 COMPANY_NOT_FOUND partout, module inutilisable ;
 *   - aucun throttling, aucun RBAC.
 *
 * Ces tests verrouillent la pile complète, route par route, pour que la classe
 * entière de défaut ne puisse pas réapparaître.
 */
final class FarmOsRouteMiddlewareTest extends TestCase
{
    use RefreshTenantDatabase;

    /**
     * @return list<\Illuminate\Routing\Route>
     */
    private function farmRoutes(): array
    {
        /** @var \Illuminate\Routing\RouteCollection $collection */
        $collection = Route::getRoutes();

        $routes = [];

        foreach ($collection->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/v1/farm/')) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    /**
     * `gatherMiddleware()` renvoie les ALIAS déclarés dans bootstrap/app.php
     * (`auth:sanctum`, `tenant`, `throttle:api`, `api.manager:…`) et non les
     * noms de classes. On teste donc l'alias ET le nom de classe, pour rester
     * valide si un alias est un jour remplacé par la classe directement.
     *
     * @param  list<string>  $needles
     */
    private function routeHasMiddleware(\Illuminate\Routing\Route $route, array $needles): bool
    {
        foreach ($route->gatherMiddleware() as $entry) {
            $entry = (string) $entry;

            foreach ($needles as $needle) {
                if (str_contains($entry, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function test_farm_surface_is_not_empty(): void
    {
        $this->assertNotSame([], $this->farmRoutes(), 'Aucune route Farm OS trouvée.');
    }

    public function test_every_farm_route_requires_authentication(): void
    {
        $missing = [];

        foreach ($this->farmRoutes() as $route) {
            if (! $this->routeHasMiddleware($route, ['auth:sanctum', 'Authenticate'])) {
                $missing[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $this->assertSame([], $missing, 'Routes Farm OS sans authentification : '.implode(', ', $missing));
    }

    public function test_every_farm_route_resolves_the_tenant(): void
    {
        $missing = [];

        foreach ($this->farmRoutes() as $route) {
            if (! $this->routeHasMiddleware($route, ['tenant', 'TenantMiddleware'])) {
                $missing[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $this->assertSame([], $missing, 'Routes Farm OS sans middleware tenant : '.implode(', ', $missing));
    }

    public function test_every_farm_route_is_throttled(): void
    {
        $missing = [];

        foreach ($this->farmRoutes() as $route) {
            if (! $this->routeHasMiddleware($route, ['throttle', 'ThrottleRequests'])) {
                $missing[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $this->assertSame([], $missing, 'Routes Farm OS sans throttling : '.implode(', ', $missing));
    }

    public function test_financial_writes_require_manager_access(): void
    {
        $guarded = [
            'POST api/v1/farm/finance/expenses',
            'POST api/v1/farm/finance/campaigns',
            'POST api/v1/farm/finance/sale-links',
            'PUT api/v1/farm/capabilities',
            'PUT api/v1/farm/activities',
            'POST api/v1/farm/provision',
        ];

        foreach ($this->farmRoutes() as $route) {
            $signature = $route->methods()[0].' '.$route->uri();

            if (! in_array($signature, $guarded, true)) {
                continue;
            }

            $this->assertTrue(
                $this->routeHasMiddleware($route, ['api.manager', 'EnsureApiManagerMiddleware']),
                'Écriture sensible sans RBAC manager : '.$route->methods()[0].' '.$route->uri()
            );
        }
    }

    public function test_anonymous_caller_gets_401_not_403(): void
    {
        $this->getJson('/api/v1/farm/sites')->assertUnauthorized();
        $this->getJson('/api/v1/farm/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/farm/settings')->assertUnauthorized();
    }

    public function test_authenticated_tenant_with_flag_reaches_the_module(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('farm_os', true);
        $company->save();

        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        // Avant le correctif : 403 COMPANY_NOT_FOUND (contexte tenant absent).
        $this->getJson('/api/v1/farm/sites')->assertOk();
    }

    public function test_tenant_without_the_flag_is_refused(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();

        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/farm/sites')->assertForbidden();
    }

    public function test_simple_employee_cannot_write_financial_data(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('farm_os', true);
        $company->save();

        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
            'manager_role' => null,
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        $this->postJson('/api/v1/farm/finance/expenses', [])->assertForbidden();
        $this->putJson('/api/v1/farm/capabilities', [])->assertForbidden();
    }
}
