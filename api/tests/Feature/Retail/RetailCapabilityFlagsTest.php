<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Support\RetailFeatures;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10163 — capacites Retail separees (`retail.stock`, `retail.pos`,
 * `retail.online`).
 *
 * Verifie qu'un tenant peut activer le STOCK SEUL : ses routes de stock
 * repondent, ses routes de caisse et de boutique en ligne repondent 403. Et
 * que la compatibilite ascendante tient : un tenant portant le seul flag
 * parapluie `retail` garde tout.
 */
class RetailCapabilityFlagsTest extends TestCase
{
    use RefreshTenantDatabase;

    /**
     * @param  array<string, bool>  $features
     */
    private function company(array $features): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'SN', 'currency' => 'XOF']);

        foreach ($features as $key => $value) {
            $company->setFeature($key, $value);
        }

        $company->save();

        return $company;
    }

    private function principal(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);

        return $employee;
    }

    public function test_stock_only_tenant_reaches_stock_routes(): void
    {
        $company = $this->company([RetailFeatures::STOCK => true]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/stock/levels')->assertStatus(200);
        $this->getJson('/api/v1/retail/locations')->assertStatus(200);
        $this->getJson('/api/v1/retail/suppliers')->assertStatus(200);
    }

    public function test_stock_only_tenant_is_denied_pos_routes(): void
    {
        $company = $this->company([RetailFeatures::STOCK => true]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/pos/sessions')
            ->assertStatus(403)
            ->assertJsonPath('error', 'FEATURE_NOT_ENABLED')
            ->assertJsonPath('capability', RetailFeatures::POS);
    }

    public function test_stock_only_tenant_is_denied_online_routes(): void
    {
        $company = $this->company([RetailFeatures::STOCK => true]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/online/orders')
            ->assertStatus(403)
            ->assertJsonPath('capability', RetailFeatures::ONLINE);
    }

    public function test_umbrella_flag_keeps_every_capability(): void
    {
        $company = $this->company([RetailFeatures::RETAIL => true]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/stock/levels')->assertStatus(200);
        $this->getJson('/api/v1/retail/pos/sessions')->assertStatus(200);
        $this->getJson('/api/v1/retail/online/orders')->assertStatus(200);
    }

    public function test_explicit_false_closes_a_capability_even_with_umbrella(): void
    {
        $company = $this->company([
            RetailFeatures::RETAIL => true,
            RetailFeatures::POS => false,
        ]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/stock/levels')->assertStatus(200);
        $this->getJson('/api/v1/retail/pos/sessions')->assertStatus(403);
    }

    public function test_tenant_without_any_retail_flag_is_rejected(): void
    {
        $company = $this->company([]);
        Sanctum::actingAs($this->principal($company));

        $this->getJson('/api/v1/retail/stock/levels')
            ->assertStatus(403)
            ->assertJsonPath('error', 'FEATURE_NOT_ENABLED');
    }

    public function test_resolution_rules_are_pure(): void
    {
        $stockOnly = $this->company([RetailFeatures::STOCK => true]);

        $this->assertTrue(RetailFeatures::enabled($stockOnly, RetailFeatures::STOCK));
        $this->assertFalse(RetailFeatures::enabled($stockOnly, RetailFeatures::POS));
        $this->assertTrue(RetailFeatures::anyEnabled($stockOnly));

        $umbrella = $this->company([RetailFeatures::RETAIL => true]);
        $this->assertTrue(RetailFeatures::enabled($umbrella, RetailFeatures::POS));

        $closed = $this->company([
            RetailFeatures::RETAIL => true,
            RetailFeatures::ONLINE => false,
        ]);
        $this->assertFalse(RetailFeatures::enabled($closed, RetailFeatures::ONLINE));
        $this->assertTrue(RetailFeatures::enabled($closed, RetailFeatures::STOCK));

        $this->assertFalse(RetailFeatures::enabled(null, RetailFeatures::STOCK));
    }
}
