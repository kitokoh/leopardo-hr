<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailInventoryCount;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailProduct;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailReceiving;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use App\Modules\Retail\Domain\Models\RetailUnit;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailInventoryCountController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailPurchaseOrderController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailReceivingController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailSupplierController;
use App\Modules\Retail\Interfaces\Api\V1\Controllers\RetailUnitController;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10400 — chaîne d'approvisionnement Retail (#10161) : fournisseurs, unités,
 * bons de commande, réceptions et inventaires physiques.
 *
 * Ces cinq contrôleurs n'étaient référencés par AUCUN test (ratchet
 * `ControllerCoverageRatchetTest`). Ce fichier les couvre réellement :
 * CRUD/actions principales, RBAC deny-by-default (403 sans rôle), isolation
 * tenant (404 cross-tenant, jamais 403 qui révélerait l'existence).
 *
 * @see RetailSupplierController
 * @see RetailUnitController
 * @see RetailPurchaseOrderController
 * @see RetailReceivingController
 * @see RetailInventoryCountController
 */
class RetailSupplyChainTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $companyA;

    private Company $companyB;

    private Employee $principalA;

    private Employee $employeeA;

    private RetailLocation $locationA;

    private RetailProduct $productA;

    private RetailSupplier $supplierA;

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

        $this->principalA = $this->employee($this->companyA, 'principal');
        $this->employeeA = $this->employee($this->companyA, 'employee');
        // Employe cree pour peupler le tenant B (isolation) ; jamais lu
        // directement par un test, donc pas de propriete dediee.
        $this->employee($this->companyB, 'principal');

        /** @var RetailLocation $location */
        $location = RetailLocation::query()->create([
            'company_id' => $this->companyA->id,
            'name' => 'Boutique Plateau',
            'code' => 'PLT',
            'type' => 'store',
            'is_active' => true,
        ]);
        $this->locationA = $location;

        /** @var RetailProduct $product */
        $product = RetailProduct::query()->create([
            'company_id' => $this->companyA->id,
            'name' => 'Jus de bissap 50cl',
            'slug' => 'jus-bissap-50',
            'sku' => 'SKU-BISSAP-50',
            'price_minor' => 1500,
            'currency' => 'XOF',
            'status' => 'published',
        ]);
        $this->productA = $product;

        /** @var RetailSupplier $supplier */
        $supplier = RetailSupplier::query()->create([
            'company_id' => $this->companyA->id,
            'name' => 'Grossiste Dakar',
            'status' => 'active',
        ]);
        $this->supplierA = $supplier;
    }

    private function employee(Company $company, string $managerRole = 'employee'): Employee
    {
        $attributes = ['company_id' => $company->id, 'status' => 'active'];

        if ($managerRole === 'employee') {
            $attributes['role'] = 'employee';
        } else {
            $attributes['role'] = 'manager';
            $attributes['manager_role'] = $managerRole;
        }

        /** @var Employee $employee */
        $employee = Employee::factory()->create($attributes);

        return $employee;
    }

    private function actingAsUser(Employee $employee): void
    {
        Sanctum::actingAs($employee);
    }

    // ── Fournisseurs ────────────────────────────────────────────────────────

    public function test_supplier_crud_and_tenant_isolation(): void
    {
        $this->actingAsUser($this->principalA);

        $created = $this->postJson('/api/v1/retail/suppliers', [
            'name' => 'Fournisseur Thiès',
            'email' => 'contact@thies.test',
        ])->assertStatus(201)->json('data');

        $this->assertSame($this->companyA->id, $created['company_id']);

        $this->getJson('/api/v1/retail/suppliers?q=Thiès')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->putJson("/api/v1/retail/suppliers/{$created['id']}", ['name' => 'Fournisseur Thiès 2'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Fournisseur Thiès 2');

        $this->deleteJson("/api/v1/retail/suppliers/{$created['id']}")->assertOk();
        $this->getJson("/api/v1/retail/suppliers/{$created['id']}")->assertStatus(404);
    }

    public function test_supplier_write_requires_a_manager_role(): void
    {
        $this->actingAsUser($this->employeeA);

        $this->postJson('/api/v1/retail/suppliers', ['name' => 'Interdit'])->assertStatus(403);
        // La lecture reste ouverte aux membres du tenant.
        $this->getJson('/api/v1/retail/suppliers')->assertOk();
    }

    public function test_supplier_of_another_tenant_is_404(): void
    {
        /** @var RetailSupplier $foreign */
        $foreign = RetailSupplier::query()->create([
            'company_id' => $this->companyB->id,
            'name' => 'Fournisseur B',
            'status' => 'active',
        ]);

        $this->actingAsUser($this->principalA);

        $this->getJson("/api/v1/retail/suppliers/{$foreign->id}")->assertStatus(404);
        $this->putJson("/api/v1/retail/suppliers/{$foreign->id}", ['name' => 'Pirate'])->assertStatus(404);
        $this->deleteJson("/api/v1/retail/suppliers/{$foreign->id}")->assertStatus(404);
    }

    // ── Unités ──────────────────────────────────────────────────────────────

    public function test_unit_crud_and_unique_code_per_tenant(): void
    {
        $this->actingAsUser($this->principalA);

        $created = $this->postJson('/api/v1/retail/units', [
            'code' => 'CTN',
            'label' => 'Carton',
            'conversion_factor' => 12,
        ])->assertStatus(201)->json('data');

        $this->assertSame('CTN', $created['code']);

        // Code déjà pris dans le tenant → 422.
        $this->postJson('/api/v1/retail/units', ['code' => 'CTN', 'label' => 'Doublon'])
            ->assertStatus(422);

        $this->getJson('/api/v1/retail/units')->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("/api/v1/retail/units/{$created['id']}", [
            'code' => 'CTN',
            'label' => 'Carton 12',
        ])->assertOk()->assertJsonPath('data.label', 'Carton 12');

        $this->deleteJson("/api/v1/retail/units/{$created['id']}")->assertOk();
    }

    public function test_unit_write_requires_a_manager_role_and_is_tenant_scoped(): void
    {
        /** @var RetailUnit $foreign */
        $foreign = RetailUnit::query()->create([
            'company_id' => $this->companyB->id,
            'code' => 'KG',
            'label' => 'Kilogramme',
            'conversion_factor' => 1,
            'is_base' => true,
            'status' => 'active',
        ]);

        $this->actingAsUser($this->employeeA);
        $this->postJson('/api/v1/retail/units', ['code' => 'PCE', 'label' => 'Pièce'])
            ->assertStatus(403);

        $this->actingAsUser($this->principalA);
        $this->getJson("/api/v1/retail/units/{$foreign->id}")->assertStatus(404);
    }

    // ── Bons de commande ────────────────────────────────────────────────────

    public function test_purchase_order_lifecycle_and_total_recomputation(): void
    {
        $this->actingAsUser($this->principalA);

        $order = $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationA->id,
            'supplier_id' => $this->supplierA->id,
            'reference' => 'PO-0001',
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 10, 'unit_price_minor' => 900],
            ],
        ])->assertStatus(201)->json('data');

        // Le total est recalculé depuis les lignes, jamais fourni par le client.
        $this->assertSame(9000, $order['total_minor']);
        $this->assertSame(RetailPurchaseOrder::STATUS_DRAFT, $order['status']);

        $this->postJson("/api/v1/retail/purchase-orders/{$order['id']}/send")
            ->assertOk()
            ->assertJsonPath('data.status', RetailPurchaseOrder::STATUS_ORDERED);

        // Une commande envoyée ne se réécrit plus.
        $this->putJson("/api/v1/retail/purchase-orders/{$order['id']}", [
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price_minor' => 1]],
        ])->assertStatus(422);

        $this->postJson("/api/v1/retail/purchase-orders/{$order['id']}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', RetailPurchaseOrder::STATUS_CANCELLED);
    }

    public function test_purchase_order_cannot_be_sent_without_lines(): void
    {
        $this->actingAsUser($this->principalA);

        // `items` est requis à la création : on crée puis on vide via le modèle
        // pour vérifier la garde du contrôleur (pas de commande vide envoyée).
        $order = $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationA->id,
            'supplier_id' => $this->supplierA->id,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price_minor' => 100]],
        ])->assertStatus(201)->json('data');

        \App\Modules\Retail\Domain\Models\RetailPurchaseOrderItem::query()
            ->where('purchase_order_id', $order['id'])
            ->delete();

        $this->postJson("/api/v1/retail/purchase-orders/{$order['id']}/send")->assertStatus(422);
    }

    public function test_purchase_order_rbac_and_cross_tenant(): void
    {
        $this->actingAsUser($this->employeeA);
        $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationA->id,
            'supplier_id' => $this->supplierA->id,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price_minor' => 100]],
        ])->assertStatus(403);

        /** @var RetailPurchaseOrder $foreign */
        $foreign = RetailPurchaseOrder::query()->create([
            'company_id' => $this->companyB->id,
            'location_id' => 1,
            'supplier_id' => 1,
            'reference' => 'PO-B-1',
            'status' => RetailPurchaseOrder::STATUS_DRAFT,
            'currency' => 'MAD',
        ]);

        $this->actingAsUser($this->principalA);
        $this->getJson("/api/v1/retail/purchase-orders/{$foreign->id}")->assertStatus(404);
    }

    // ── Réceptions ──────────────────────────────────────────────────────────

    public function test_receiving_creates_stock_movement(): void
    {
        $this->actingAsUser($this->principalA);

        $receiving = $this->postJson('/api/v1/retail/receivings', [
            'location_id' => $this->locationA->id,
            'supplier_id' => $this->supplierA->id,
            'reference' => 'REC-0001',
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 5, 'unit_cost_minor' => 800],
            ],
        ])->assertStatus(201)->json('data');

        $this->assertSame($this->companyA->id, $receiving['company_id']);
        $this->assertCount(1, $receiving['items']);
        $this->assertNotNull($receiving['items'][0]['movement_id']);

        $this->getJson('/api/v1/retail/receivings')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/retail/receivings/{$receiving['id']}")->assertOk();
    }

    public function test_receiving_rbac_and_cross_tenant(): void
    {
        $this->actingAsUser($this->employeeA);
        $this->postJson('/api/v1/retail/receivings', [
            'location_id' => $this->locationA->id,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1]],
        ])->assertStatus(403);

        /** @var RetailReceiving $foreign */
        $foreign = RetailReceiving::query()->create([
            'company_id' => $this->companyB->id,
            'location_id' => 1,
            'reference' => 'REC-B-1',
        ]);

        $this->actingAsUser($this->principalA);
        $this->getJson("/api/v1/retail/receivings/{$foreign->id}")->assertStatus(404);
    }

    // ── Inventaires ─────────────────────────────────────────────────────────

    public function test_inventory_count_workflow(): void
    {
        $this->actingAsUser($this->principalA);

        $count = $this->postJson('/api/v1/retail/inventory-counts', [
            'location_id' => $this->locationA->id,
            'note' => 'Comptage mensuel',
        ])->assertStatus(201)->json('data');

        $this->assertSame(RetailInventoryCount::STATUS_DRAFT, $count['status']);

        $this->getJson('/api/v1/retail/inventory-counts')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/retail/inventory-counts/{$count['id']}")->assertOk();

        $this->postJson("/api/v1/retail/inventory-counts/{$count['id']}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', RetailInventoryCount::STATUS_SUBMITTED);

        $this->postJson("/api/v1/retail/inventory-counts/{$count['id']}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', RetailInventoryCount::STATUS_APPROVED);
    }

    public function test_inventory_count_rbac_and_cross_tenant(): void
    {
        $this->actingAsUser($this->employeeA);
        $this->postJson('/api/v1/retail/inventory-counts', ['location_id' => $this->locationA->id])
            ->assertStatus(403);

        /** @var RetailInventoryCount $foreign */
        $foreign = RetailInventoryCount::query()->create([
            'company_id' => $this->companyB->id,
            'location_id' => 1,
            'status' => RetailInventoryCount::STATUS_DRAFT,
        ]);

        $this->actingAsUser($this->principalA);
        $this->getJson("/api/v1/retail/inventory-counts/{$foreign->id}")->assertStatus(404);
    }
}
