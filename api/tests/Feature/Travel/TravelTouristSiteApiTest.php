<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Models\TravelCity;
use App\Modules\TravelAgency\Domain\Models\TravelTouristSite;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-909 (#6112) — Annuaire des sites touristiques.
 *
 * CRUD, recherche par ville/nom, isolation tenant.
 */
class TravelTouristSiteApiTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private TenantManager $tenants;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $company->setFeature('travelagency', true);
        $company->save();
        $this->company = $company;
        $this->tenants = app(TenantManager::class);
    }

    private function actingManager(): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $this->company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    public function test_crud_and_search_by_city(): void
    {
        $this->actingManager();

        $city = $this->tenants->withinTenant($this->company, fn (): TravelCity => TravelCity::factory()->create());

        $this->postJson('/api/v1/travel/tourist-sites', [
            'name' => 'Chutes de la Lobé',
            'description' => 'Cascades au sud du Cameroun',
            'city_id' => $city->id,
            'status' => 'active',
        ])->assertStatus(201);

        $this->getJson('/api/v1/travel/tourist-sites?city_id='.$city->id)
            ->assertOk()
            ->assertJsonFragment(['name' => 'Chutes de la Lobé']);

        $this->getJson('/api/v1/travel/tourist-sites?search=Lob')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Chutes de la Lobé']);

        $site = TravelTouristSite::query()->firstOrFail();

        $this->getJson('/api/v1/travel/tourist-sites/'.$site->id)->assertOk();
        $this->putJson('/api/v1/travel/tourist-sites/'.$site->id, [
            'name' => 'Chutes de la Lobé (rénové)',
        ])->assertOk();

        $this->deleteJson('/api/v1/travel/tourist-sites/'.$site->id)->assertStatus(204);
        self::assertNull(TravelTouristSite::query()->find($site->id));
    }

    public function test_foreign_city_is_rejected(): void
    {
        $this->actingManager();

        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $foreignCity = $this->tenants->withinTenant($companyB, fn (): TravelCity => TravelCity::factory()->create());

        $this->postJson('/api/v1/travel/tourist-sites', [
            'name' => 'Site avec ville étrangère',
            'city_id' => $foreignCity->id,
        ])->assertStatus(422);
    }

    public function test_sites_are_isolated_per_tenant(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelTouristSite::factory()->create(['name' => 'Site tenant B']);
        });

        $this->actingManager();

        $this->getJson('/api/v1/travel/tourist-sites')
            ->assertOk()
            ->assertJsonMissing(['name' => 'Site tenant B']);
    }

    public function test_index_and_city_search_paginate_all_sites_in_stable_order(): void
    {
        $this->actingManager();

        [$cityId, $expectedIds] = $this->tenants->withinTenant($this->company, function (): array {
            $city = TravelCity::factory()->create();
            $ids = [];

            for ($index = 0; $index < 65; $index++) {
                $ids[] = TravelTouristSite::factory()->create([
                    'name' => 'Site à nom identique',
                    'city_id' => $city->id,
                    'status' => 'active',
                ])->id;
            }

            return [$city->id, $ids];
        });

        $indexPages = [];
        $searchPages = [];

        foreach ([1, 2, 3] as $page) {
            $indexResponse = $this->getJson("/api/v1/travel/tourist-sites?per_page=25&page={$page}")
                ->assertOk()
                ->assertJsonPath('meta.current_page', $page)
                ->assertJsonPath('meta.per_page', 25)
                ->assertJsonPath('meta.total', 65)
                ->assertJsonPath('meta.last_page', 3);
            $indexPages[] = $indexResponse->json('data');

            $searchResponse = $this->getJson("/api/v1/travel/tourist-sites/search?city_id={$cityId}&per_page=25&page={$page}")
                ->assertOk()
                ->assertJsonPath('meta.current_page', $page)
                ->assertJsonPath('meta.per_page', 25)
                ->assertJsonPath('meta.total', 65)
                ->assertJsonPath('meta.last_page', 3);
            $searchPages[] = $searchResponse->json('data');
        }

        $this->assertCount(25, $indexPages[0]);
        $this->assertCount(25, $indexPages[1]);
        $this->assertCount(15, $indexPages[2]);

        $indexIds = array_merge(...array_map(static fn (array $page): array => array_column($page, 'id'), $indexPages));
        $searchIds = array_merge(...array_map(static fn (array $page): array => array_column($page, 'id'), $searchPages));
        $this->assertSame($expectedIds, $indexIds);
        $this->assertSame($expectedIds, $searchIds);
        $this->getJson('/api/v1/travel/tourist-sites?per_page=101')->assertUnprocessable();
    }

    public function test_cross_tenant_access_is_404(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $siteB = $this->tenants->withinTenant($companyB, fn (): TravelTouristSite => TravelTouristSite::factory()->create());

        $this->actingManager();

        $this->getJson('/api/v1/travel/tourist-sites/'.$siteB->id)->assertStatus(404);
    }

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

    private function activateTravel(Company $company): void
    {
        $company->setFeature('travelagency', true);
        $company->save();
    }

    public function test_site_can_be_created_and_searched_by_city(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $cityId = app(TenantManager::class)->withinTenant($company, function (): int {
            return TravelCity::factory()->create()->id;
        });

        $this->postJson('/api/v1/travel/community/tourist-sites', [
            'name' => 'Chutes de la Lobé',
            'description' => 'Cascade spectaculaire près de Kribi.',
            'city_id' => $cityId,
            'latitude' => 2.9412,
            'longitude' => 9.9078,
        ])->assertStatus(201)
            ->assertJsonPath('data.name', 'Chutes de la Lobé');

        // Recherche par ville (critère d'acceptation).
        $this->getJson("/api/v1/travel/community/tourist-sites/search?city_id={$cityId}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Chutes de la Lobé');
    }

    /**
     * #9676 — la route canonique `/travel/tourist-sites/search` doit être
     * résolue par le contrôleur `search`, et non capturée par la route
     * paramétrée `/travel/tourist-sites/{travelTouristSite}` (qui passait la
     * chaîne "search" au route-model-binding comme un id bigint → 500).
     */
    public function test_canonical_search_route_is_not_shadowed_by_the_show_route(): void
    {
        $this->actingManager();

        $city = $this->tenants->withinTenant($this->company, fn (): TravelCity => TravelCity::factory()->create());

        $this->postJson('/api/v1/travel/tourist-sites', [
            'name' => 'Chutes de la Lobé',
            'description' => 'Cascades au sud du Cameroun',
            'city_id' => $city->id,
            'status' => 'active',
        ])->assertStatus(201);

        // Route canonique (celle qui renvoyait 500 avant le correctif).
        $this->getJson("/api/v1/travel/tourist-sites/search?city_id={$city->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Chutes de la Lobé');

        // La route paramétrée reste fonctionnelle pour un id réel.
        $site = TravelTouristSite::query()->firstOrFail();
        $this->getJson('/api/v1/travel/tourist-sites/'.$site->id)->assertOk();
    }

    public function test_site_of_another_tenant_returns_404(): void
    {
        /** @var Company $companyA */
        $companyA = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($companyA);
        $this->principal($companyA);

        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $siteId = app(TenantManager::class)->withinTenant($companyB, function (): int {
            return TravelTouristSite::factory()->create()->id;
        });

        $this->deleteJson("/api/v1/travel/community/tourist-sites/{$siteId}")->assertStatus(404);
    }
}
