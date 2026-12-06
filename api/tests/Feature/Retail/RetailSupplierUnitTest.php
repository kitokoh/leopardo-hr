<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use App\Modules\Retail\Domain\Models\RetailUnit;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * BC-17 RETAIL — fournisseurs et unites (#10161).
 *
 * Verrouille : CRUD tenant-scoped, 404 cross-tenant (jamais 403, qui
 * revelerait l'existence), unicite du code d'unite par tenant, refus d'un
 * facteur de conversion nul (qui effacerait un stock a la conversion).
 */
class RetailSupplierUnitTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $companyA;

    private Company $companyB;

    private Employee $principalA;

    private Employee $principalB;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $companyA */
        $companyA = Company::factory()->create(['country' => 'SN', 'currency' => 'XOF']);
        $companyA->setFeature('retail', true);
        $companyA->save();
        $this->companyA = $companyA;

        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'MA', 'currency' => 'MAD']);
        $companyB->setFeature('retail', true);
        $companyB->save();
        $this->companyB = $companyB;

        $this->principalA = $this->employee($this->companyA);
        $this->principalB = $this->employee($this->companyB);
    }

    private function employee(Company $company): Employee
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

    public function test_creates_and_lists_suppliers(): void
    {
        Sanctum::actingAs($this->principalA);

        $this->postJson('/api/v1/retail/suppliers', [
            'name' => 'Grossiste Dakar SARL',
            'contact_name' => 'Awa Ndiaye',
            'contact_phone' => '+221771234567',
            'email' => 'contact@grossiste-dakar.sn',
            'payment_terms' => '30 jours',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Grossiste Dakar SARL')
            ->assertJsonPath('data.status', 'active');

        $this->getJson('/api/v1/retail/suppliers')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Grossiste Dakar SARL');
    }

    public function test_supplier_of_another_tenant_is_404(): void
    {
        Sanctum::actingAs($this->principalB);

        $foreign = $this->postJson('/api/v1/retail/suppliers', [
            'name' => 'Fournisseur B',
        ])->assertStatus(201)->json('data.id');

        Sanctum::actingAs($this->principalA);

        $this->getJson('/api/v1/retail/suppliers/'.$foreign)->assertStatus(404);
        $this->putJson('/api/v1/retail/suppliers/'.$foreign, ['name' => 'Pirate'])->assertStatus(404);
        $this->deleteJson('/api/v1/retail/suppliers/'.$foreign)->assertStatus(404);
    }

    public function test_updates_and_deletes_a_supplier(): void
    {
        Sanctum::actingAs($this->principalA);

        $id = $this->postJson('/api/v1/retail/suppliers', ['name' => 'Ancien nom'])
            ->assertStatus(201)->json('data.id');

        $this->putJson('/api/v1/retail/suppliers/'.$id, [
            'name' => 'Nouveau nom',
            'status' => 'inactive',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.status', 'inactive');

        $this->deleteJson('/api/v1/retail/suppliers/'.$id)->assertStatus(200);

        $this->assertSame(0, RetailSupplier::query()->where('company_id', $this->companyA->id)->count());
    }

    public function test_creates_a_unit_with_a_conversion_factor(): void
    {
        Sanctum::actingAs($this->principalA);

        $this->postJson('/api/v1/retail/units', [
            'code' => 'CARTON12',
            'label' => 'Carton de 12',
            'conversion_factor' => 12,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'CARTON12')
            ->assertJsonPath('data.conversion_factor', '12.000');
    }

    public function test_unit_code_is_unique_per_tenant_but_shared_across_tenants(): void
    {
        Sanctum::actingAs($this->principalA);

        $this->postJson('/api/v1/retail/units', [
            'code' => 'KG',
            'label' => 'Kilogramme',
            'is_base' => true,
        ])->assertStatus(201);

        $this->postJson('/api/v1/retail/units', [
            'code' => 'KG',
            'label' => 'Doublon',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        // Le meme code reste valide dans un autre tenant.
        Sanctum::actingAs($this->principalB);

        $this->postJson('/api/v1/retail/units', [
            'code' => 'KG',
            'label' => 'Kilogramme',
            'is_base' => true,
        ])->assertStatus(201);
    }

    public function test_a_zero_conversion_factor_is_rejected(): void
    {
        Sanctum::actingAs($this->principalA);

        $this->postJson('/api/v1/retail/units', [
            'code' => 'ZERO',
            'label' => 'Facteur nul',
            'conversion_factor' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['conversion_factor']);
    }

    public function test_unit_converts_to_base_quantity(): void
    {
        /** @var RetailUnit $unit */
        $unit = RetailUnit::query()->create([
            'company_id' => $this->companyA->id,
            'code' => 'CARTON6',
            'label' => 'Carton de 6',
            'conversion_factor' => '6.000',
        ]);

        $this->assertSame(18.0, $unit->toBaseQuantity(3.0));
    }
}
