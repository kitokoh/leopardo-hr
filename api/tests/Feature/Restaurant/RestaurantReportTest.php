<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderItem;
use App\Modules\RestaurantManager\Domain\Models\RestaurantPosSession;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTable;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTableSession;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\Support\AssignsResourceAccess;
use Tests\TestCase;

/**
 * RESTO-701 (#6214) — Rapports ventes/occupation/produits/COGS/caisses.
 * RESTO-703 (#6216) — Dashboard KPIs (cohérence avec les rapports).
 */
class RestaurantReportTest extends TestCase
{
    use AssignsResourceAccess;
    use RefreshTenantDatabase;

    private function principal(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    private function activateRestaurant(Company $company): void
    {
        $company->setFeature('restaurantmanager', true);
        $company->save();
    }

    public function test_sales_and_kpis_are_consistent(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateRestaurant($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            $branch = RestaurantBranch::factory()->create();
            $table = RestaurantTable::factory()->create(['branch_id' => $branch->id, 'capacity' => 4]);

            // 2 commandes payées aujourd'hui : 10000 + 5000 = 15000.
            RestaurantOrder::factory()->create(['branch_id' => $branch->id, 'status' => 'paid', 'total_minor' => 10000, 'tax_minor' => 1900, 'discount_minor' => 0]);
            RestaurantOrder::factory()->create(['branch_id' => $branch->id, 'status' => 'paid', 'total_minor' => 5000, 'tax_minor' => 950, 'discount_minor' => 500]);

            // 2 sessions de table aujourd'hui.
            //
            // Les horaires sont ancrés sur le DÉBUT de la journée, pas sur
            // `now()->subHours(3)` : un run lancé avant 03:00 UTC faisait
            // basculer la première session sur la veille, et le rapport
            // (borné à la journée courante) n'en comptait plus qu'une.
            $dayStart = now()->startOfDay();
            RestaurantTableSession::factory()->create(['branch_id' => $branch->id, 'table_id' => $table->id, 'covers' => 2, 'opened_at' => $dayStart->copy()->addHour(), 'closed_at' => $dayStart->copy()->addHours(2)]);
            RestaurantTableSession::factory()->create(['branch_id' => $branch->id, 'table_id' => $table->id, 'covers' => 4, 'opened_at' => $dayStart->copy()->addHours(3), 'closed_at' => null]);

            // Rapports.
            $this->getJson('/api/v1/restaurant/reports/sales')
                ->assertOk()
                ->assertJsonPath('data.report.revenue_minor', 15000)
                ->assertJsonPath('data.report.orders_count', 2)
                ->assertJsonPath('data.report.avg_basket_minor', 7500)
                ->assertJsonPath('data.report.tax_minor', 2850);

            $this->getJson('/api/v1/restaurant/reports/occupancy')
                ->assertOk()
                ->assertJsonPath('data.report.sessions_count', 2)
                ->assertJsonPath('data.report.rotation', 2.0);

            // KPIs du jour cohérents avec les rapports.
            $this->getJson('/api/v1/restaurant/dashboard/kpis')
                ->assertOk()
                ->assertJsonPath('data.revenue_minor', 15000)
                ->assertJsonPath('data.orders_count', 2)
                ->assertJsonPath('data.avg_basket_minor', 7500)
                ->assertJsonPath('data.sessions_count', 2);
        });
    }

    public function test_top_products_and_cogs(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateRestaurant($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            $branch = RestaurantBranch::factory()->create();
            $productA = RestaurantProduct::factory()->create(['branch_id' => $branch->id]);
            $productB = RestaurantProduct::factory()->create(['branch_id' => $branch->id]);

            $order = RestaurantOrder::factory()->create(['branch_id' => $branch->id, 'status' => 'closed']);
            RestaurantOrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productA->id, 'quantity' => 2, 'line_total_minor' => 4000]);
            RestaurantOrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $productB->id, 'quantity' => 1, 'line_total_minor' => 1000]);

            $this->getJson('/api/v1/restaurant/reports/products')
                ->assertOk()
                ->assertJsonPath('data.report.top_products.0.product_id', $productA->id)
                ->assertJsonPath('data.report.top_products.0.revenue_minor', 4000);

            $this->getJson('/api/v1/restaurant/reports/cogs')
                ->assertOk()
                ->assertJsonPath('data.report.cogs_minor', 0);
        });
    }

    /**
     * Couverture unique repêchée du doublon `RestaurantReportsTest` (contrat
     * plat mort, retiré — #8193) : `/reports/pos` n'était testé QUE là-bas.
     * Assertions portées sur le contrat vivant enveloppé `data.report.*`
     * (clés réelles de `RestaurantReportService::posSessions`).
     */
    public function test_pos_report_aggregates_closings(): void
    {
        // Le rapport borne les clôtures à la journée courante. Fixer l'heure
        // à midi évite que `now()->subHour()` tombe la veille quand la CI
        // exécute ce test juste après minuit UTC.
        $this->travelTo(now()->startOfDay()->addHours(12));

        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateRestaurant($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            $branch = RestaurantBranch::factory()->create();

            // 1 clôture aujourd'hui : écart -100.
            RestaurantPosSession::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'closed',
                'opening_cash_minor' => 5000,
                'expected_cash_minor' => 45000,
                'counted_cash_minor' => 44900,
                'variance_minor' => -100,
                'opened_at' => now()->subHours(6),
                'closed_at' => now()->subHour(),
            ]);
            // Une session encore ouverte (défaut factory) ne compte pas.
            RestaurantPosSession::factory()->create(['branch_id' => $branch->id]);

            $this->getJson('/api/v1/restaurant/reports/pos')
                ->assertOk()
                ->assertJsonPath('data.report.sessions_count', 1)
                ->assertJsonPath('data.report.opening_cash_minor', 5000)
                ->assertJsonPath('data.report.counted_cash_minor', 44900)
                ->assertJsonPath('data.report.variance_minor', -100);
        });
    }

    public function test_ordinary_employee_cannot_read_reports(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateRestaurant($company);

        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
        ]);
        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/restaurant/reports/sales')->assertStatus(403);
        $this->getJson('/api/v1/restaurant/dashboard/kpis')->assertStatus(403);
    }

    /**
     * #8180 — la permission `restaurant.reports` suit la règle canonique
     * #7599 ({@see RestaurantPermissions::canViewReports()}, invoquée par le
     * Gate `restaurant.reports`) : dès qu'une assignation `restaurant_branch`
     * existe, le scoping est actif et fail-closed — niveau `manage` requis,
     * `view` ne suffit pas, `principal` toujours admis.
     */
    public function test_reports_follow_branch_scoped_rbac(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateRestaurant($company);

        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::factory()->create(['company_id' => $company->id]);

        // Manager de succursale (assignation `manage`) → accès aux rapports.
        /** @var Employee $manager */
        $manager = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
        ]);
        $this->assignResourceAccess($manager, 'restaurant_branch', $branch->id, 'manage');
        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/restaurant/reports/sales')->assertOk();
        $this->getJson('/api/v1/restaurant/dashboard/kpis')->assertOk();
        $this->postJson('/api/v1/restaurant/reports/export', ['report_type' => 'sales'])->assertOk();

        // Assignation `view` uniquement → 403 (les rapports sont un geste de
        // gestion, #7599).
        /** @var Employee $viewer */
        $viewer = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
        ]);
        $this->assignResourceAccess($viewer, 'restaurant_branch', $branch->id, 'view');
        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/restaurant/reports/sales')->assertStatus(403);

        // Scoping actif mais `principal` → bypass historique conservé.
        $this->principal($company);

        $this->getJson('/api/v1/restaurant/reports/sales')->assertOk();
    }
}
