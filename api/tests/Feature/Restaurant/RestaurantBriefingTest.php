<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReservation;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10167 — Briefing du jour pour le responsable.
 *
 * Couvre : structure complète en un appel, cohérence avec les données,
 * branche vide → zéros (pas de 500), isolation tenant, garde de permission.
 *
 * @see \App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantBriefingController
 */
class RestaurantBriefingTest extends TestCase
{
    use RefreshTenantDatabase;

    private function makeTenant(): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $company->setFeature('restaurantmanager', true);
        $company->save();

        return $company;
    }

    private function makeBranch(Company $company): RestaurantBranch
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantBranch => RestaurantBranch::factory()->create([
                'status' => 'active',
                'currency' => 'XAF',
            ])
        );
    }

    private function makeEmployee(Company $company): Employee
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): Employee => Employee::factory()->create([
                'company_id' => $company->id,
                'first_name' => 'Awa',
                'last_name' => 'Ndiaye',
            ])
        );
    }

    /**
     * Acteur autorisé : `restaurant.reports` est portée par la direction
     * (`principal`/`rh`) — voir RestaurantPermissions::canViewReports().
     */
    private function makeManager(Company $company): Employee
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): Employee => Employee::factory()->manager()->create([
                'company_id' => $company->id,
            ])
        );
    }

    public function test_briefing_returns_all_blocks(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makeBranch($company);
        $awa = $this->makeManager($company);

        app(TenantManager::class)->withinTenant($company, function () use ($branch): void {
            RestaurantReservation::factory()->create([
                'branch_id' => $branch->id,
                'reserved_at' => now()->setTime(19, 0),
                'covers' => 4,
                'status' => 'confirmed',
            ]);
            RestaurantReservation::factory()->create([
                'branch_id' => $branch->id,
                'reserved_at' => now()->setTime(20, 0),
                'covers' => 2,
                'status' => 'pending',
            ]);
            RestaurantOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'in_preparation',
                'currency' => 'XAF',
            ]);
        });

        $response = $this->actingAs($awa)->getJson('/api/v1/restaurant/dashboard/briefing');

        $response->assertOk()
            ->assertJsonPath('data.reservations.total', 2)
            ->assertJsonPath('data.reservations.confirmed', 1)
            ->assertJsonPath('data.reservations.pending', 1)
            ->assertJsonPath('data.reservations.expected_covers', 6)
            ->assertJsonPath('data.orders.in_preparation', 1)
            ->assertJsonPath('data.orders.total_active', 1)
            ->assertJsonStructure([
                'data' => [
                    'date',
                    'reservations' => ['total', 'pending', 'confirmed', 'seated', 'expected_covers'],
                    'orders' => ['open', 'in_preparation', 'ready', 'total_active'],
                    'stock' => ['count', 'top'],
                    'pos_session' => ['is_open', 'opening_cash_minor', 'opened_at'],
                    'revenue' => ['revenue_minor', 'orders_count', 'avg_basket_minor'],
                ],
            ]);
    }

    public function test_empty_branch_returns_zeros_not_error(): void
    {
        $company = $this->makeTenant();
        $this->makeBranch($company);
        $awa = $this->makeManager($company);

        $this->actingAs($awa)
            ->getJson('/api/v1/restaurant/dashboard/briefing')
            ->assertOk()
            ->assertJsonPath('data.reservations.total', 0)
            ->assertJsonPath('data.orders.total_active', 0)
            ->assertJsonPath('data.stock.count', 0)
            ->assertJsonPath('data.pos_session.is_open', false)
            ->assertJsonPath('data.revenue.revenue_minor', 0);
    }

    public function test_tenant_isolation(): void
    {
        $companyA = $this->makeTenant();
        $branchA = $this->makeBranch($companyA);
        $awa = $this->makeManager($companyA);

        $companyB = $this->makeTenant();
        $branchB = $this->makeBranch($companyB);
        app(TenantManager::class)->withinTenant($companyB, function () use ($branchB): void {
            RestaurantReservation::factory()->create([
                'branch_id' => $branchB->id,
                'reserved_at' => now()->setTime(19, 0),
                'covers' => 4,
                'status' => 'confirmed',
            ]);
        });

        $this->actingAs($awa)
            ->getJson('/api/v1/restaurant/dashboard/briefing')
            ->assertOk()
            ->assertJsonPath('data.reservations.total', 0);
    }

    public function test_an_employee_without_reports_permission_is_forbidden(): void
    {
        $company = $this->makeTenant();
        $this->makeBranch($company);
        $awa = $this->makeEmployee($company);

        $this->actingAs($awa)
            ->getJson('/api/v1/restaurant/dashboard/briefing')
            ->assertStatus(403);
    }
}
