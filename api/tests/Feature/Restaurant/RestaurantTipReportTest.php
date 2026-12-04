<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderPayment;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10166 — Récapitulatif des pourboires par collaborateur.
 *
 * Couvre : total = somme des `tip_minor` de la période, répartition exacte par
 * employé, bloc « non attribué » (commandes sans serveur), isolation tenant,
 * bornes de dates inclusives, et garde de permission.
 *
 * @see \App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantTipReportController
 */
class RestaurantTipReportTest extends TestCase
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

    private function makeEmployee(Company $company, string $first, string $last): Employee
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): Employee => Employee::factory()->create([
                'company_id' => $company->id,
                'first_name' => $first,
                'last_name' => $last,
            ])
        );
    }

    /**
     * Acteur autorisé : la permission `restaurant.reports` est portée par la
     * direction (`principal`/`rh`) — voir RestaurantPermissions::canViewReports().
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

    private function makePaidOrderWithTip(
        Company $company,
        RestaurantBranch $branch,
        ?int $servedBy,
        int $tipMinor,
        string $paidAt,
    ): void {
        app(TenantManager::class)->withinTenant($company, function () use ($branch, $servedBy, $tipMinor, $paidAt): void {
            $order = RestaurantOrder::factory()->create([
                'branch_id' => $branch->id,
                'served_by_employee_id' => $servedBy,
                'status' => 'paid',
                'currency' => 'XAF',
            ]);

            RestaurantOrderPayment::factory()->create([
                'order_id' => $order->id,
                'provider_code' => 'cash',
                'amount_minor' => 1000,
                'tip_minor' => $tipMinor,
                'status' => 'confirmed',
                'paid_at' => $paidAt,
            ]);
        });
    }

    public function test_summary_totals_and_splits_by_employee(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makeBranch($company);
        $awa = $this->makeEmployee($company, 'Awa', 'Ndiaye');
        $kofi = $this->makeEmployee($company, 'Kofi', 'Mensah');
        $manager = $this->makeManager($company);

        $this->makePaidOrderWithTip($company, $branch, $awa->id, 500, now()->toDateTimeString());
        $this->makePaidOrderWithTip($company, $branch, $awa->id, 300, now()->toDateTimeString());
        $this->makePaidOrderWithTip($company, $branch, $kofi->id, 200, now()->toDateTimeString());
        // Commande publique sans serveur → non attribué.
        $this->makePaidOrderWithTip($company, $branch, null, 100, now()->toDateTimeString());

        $response = $this->actingAs($manager)->getJson('/api/v1/restaurant/tips/summary');

        $response->assertOk()
            ->assertJsonPath('data.total_tip_minor', 1100)
            ->assertJsonPath('data.attributed_tip_minor', 1000)
            ->assertJsonPath('data.unassigned_tip_minor', 100)
            ->assertJsonPath('data.orders_with_tip', 4);

        /** @var array<int, array<string, mixed>> $rows */
        $rows = (array) $response->json('data.by_employee');
        $byEmployee = [];
        foreach ($rows as $row) {
            $byEmployee[(int) $row['employee_id']] = $row;
        }
        $this->assertSame(800, $byEmployee[$awa->id]['tip_minor']);
        $this->assertSame(2, $byEmployee[$awa->id]['orders_count']);
        $this->assertSame(400, $byEmployee[$awa->id]['avg_tip_minor']);
        $this->assertSame(200, $byEmployee[$kofi->id]['tip_minor']);
    }

    public function test_period_bounds_are_inclusive(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makeBranch($company);
        $awa = $this->makeEmployee($company, 'Awa', 'Ndiaye');
        $manager = $this->makeManager($company);

        $this->makePaidOrderWithTip($company, $branch, $awa->id, 100, now()->subDays(3)->toDateTimeString());
        $this->makePaidOrderWithTip($company, $branch, $awa->id, 200, now()->toDateTimeString());

        $from = now()->subDays(3)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($manager)
            ->getJson("/api/v1/restaurant/tips/summary?from={$from}&to={$to}")
            ->assertOk()
            ->assertJsonPath('data.total_tip_minor', 300);
    }

    public function test_reversed_period_is_rejected(): void
    {
        $company = $this->makeTenant();
        $manager = $this->makeManager($company);

        $this->actingAs($manager)
            ->getJson('/api/v1/restaurant/tips/summary?from=2026-12-10&to=2026-12-01')
            ->assertStatus(422);
    }

    public function test_an_employee_without_reports_permission_is_forbidden(): void
    {
        $company = $this->makeTenant();
        $awa = $this->makeEmployee($company, 'Awa', 'Ndiaye');

        $this->actingAs($awa)
            ->getJson('/api/v1/restaurant/tips/summary')
            ->assertStatus(403);
    }

    public function test_tenant_isolation(): void
    {
        $companyA = $this->makeTenant();
        $branchA = $this->makeBranch($companyA);
        $awa = $this->makeEmployee($companyA, 'Awa', 'Ndiaye');
        $manager = $this->makeManager($companyA);
        $this->makePaidOrderWithTip($companyA, $branchA, $awa->id, 500, now()->toDateTimeString());

        $companyB = $this->makeTenant();
        $branchB = $this->makeBranch($companyB);
        $other = $this->makeEmployee($companyB, 'Other', 'Tenant');
        $this->makePaidOrderWithTip($companyB, $branchB, $other->id, 9999, now()->toDateTimeString());

        $this->actingAs($manager)
            ->getJson('/api/v1/restaurant/tips/summary')
            ->assertOk()
            ->assertJsonPath('data.total_tip_minor', 500);
    }
}
