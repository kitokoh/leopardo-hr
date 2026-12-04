<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailProduct;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * BC-17 RETAIL — resolution EXACTE par code-barres (#10160).
 *
 * L'audit a montre que le seul chemin de lecture par code-barres etait la
 * recherche `?q=` (`ilike '%code%'` sur nom/slug/sku/barcode) : un scan
 * pouvait renvoyer plusieurs produits ou un faux positif. Ce fichier
 * verrouille le contrat du nouvel endpoint :
 *
 *  - resolution exacte (un code court ne matche pas un code plus long) ;
 *  - 404 sur un code inconnu (jamais 200 avec une liste vide) ;
 *  - isolation cross-tenant (le code d'un autre tenant est invisible) ;
 *  - unicite du code-barres par tenant (422 a la creation, pas 500 SQL) ;
 *  - le meme code reste autorise dans DEUX tenants differents.
 */
class RetailProductBarcodeTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function storeProduct(Employee $actor, array $overrides = []): array
    {
        Sanctum::actingAs($actor);

        return $this->postJson('/api/v1/retail/products', array_merge([
            'name' => 'Jus de bissap 50cl',
            'sku' => 'SKU-BISSAP-50',
            'price_minor' => 1_500,
            'currency' => 'XOF',
        ], $overrides))
            ->assertStatus(201)
            ->json('data');
    }

    public function test_resolves_a_product_by_its_exact_barcode(): void
    {
        $this->storeProduct($this->principalA, [
            'sku' => 'SKU-EAN-1',
            'barcode' => '6001234567890',
        ]);

        Sanctum::actingAs($this->principalA);

        $this->getJson('/api/v1/retail/products/by-barcode/6001234567890')
            ->assertStatus(200)
            ->assertJsonPath('data.barcode', '6001234567890')
            ->assertJsonPath('data.sku', 'SKU-EAN-1');
    }

    public function test_unknown_barcode_returns_404_not_an_empty_list(): void
    {
        $this->storeProduct($this->principalA, [
            'sku' => 'SKU-EAN-2',
            'barcode' => '6001234567890',
        ]);

        Sanctum::actingAs($this->principalA);

        $this->getJson('/api/v1/retail/products/by-barcode/9999999999999')
            ->assertStatus(404);
    }

    /**
     * Le defaut d'origine : `?q=6001` matchait `6001234567890` par `ilike`.
     * La resolution exacte ne doit PAS reproduire ce faux positif.
     */
    public function test_a_prefix_of_a_barcode_does_not_resolve(): void
    {
        $this->storeProduct($this->principalA, [
            'sku' => 'SKU-EAN-3',
            'barcode' => '6001234567890',
        ]);

        Sanctum::actingAs($this->principalA);

        $this->getJson('/api/v1/retail/products/by-barcode/6001')
            ->assertStatus(404);
    }

    public function test_barcode_of_another_tenant_is_invisible(): void
    {
        $this->storeProduct($this->principalB, [
            'sku' => 'SKU-B-1',
            'barcode' => '7009876543210',
        ]);

        Sanctum::actingAs($this->principalA);

        $this->getJson('/api/v1/retail/products/by-barcode/7009876543210')
            ->assertStatus(404);
    }

    public function test_duplicate_barcode_in_the_same_tenant_is_rejected_with_422(): void
    {
        $this->storeProduct($this->principalA, [
            'sku' => 'SKU-DUP-1',
            'barcode' => '6001111111111',
        ]);

        Sanctum::actingAs($this->principalA);

        $this->postJson('/api/v1/retail/products', [
            'name' => 'Autre produit',
            'sku' => 'SKU-DUP-2',
            'price_minor' => 900,
            'currency' => 'XOF',
            'barcode' => '6001111111111',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['barcode']);
    }

    public function test_the_same_barcode_is_allowed_in_two_different_tenants(): void
    {
        $this->storeProduct($this->principalA, [
            'sku' => 'SKU-SHARED-A',
            'barcode' => '6002222222222',
        ]);

        $this->storeProduct($this->principalB, [
            'sku' => 'SKU-SHARED-B',
            'barcode' => '6002222222222',
        ]);

        $this->assertSame(
            1,
            RetailProduct::query()
                ->where('company_id', $this->companyA->id)
                ->where('barcode', '6002222222222')
                ->count()
        );

        $this->assertSame(
            1,
            RetailProduct::query()
                ->where('company_id', $this->companyB->id)
                ->where('barcode', '6002222222222')
                ->count()
        );
    }

    public function test_several_products_may_have_no_barcode(): void
    {
        $this->storeProduct($this->principalA, ['sku' => 'SKU-NOBAR-1']);
        $this->storeProduct($this->principalA, ['sku' => 'SKU-NOBAR-2']);

        $this->assertSame(
            2,
            RetailProduct::query()
                ->where('company_id', $this->companyA->id)
                ->whereNull('barcode')
                ->count()
        );
    }
}
