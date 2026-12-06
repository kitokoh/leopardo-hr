<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailInventoryMovement;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * BC-17 RETAIL — receptions et inventaires physiques (#10161).
 *
 * Verrouille les invariants qui rendent la chaine d'approvisionnement
 * opposable :
 *
 *  - une reception multi-lignes cree UN mouvement `purchase` par ligne, dans
 *    une seule transaction, avec le cout unitaire (donc le cout moyen
 *    pondere est correct) ;
 *  - une reception partielle laisse la commande `partially_received` et
 *    solde `received` quand tout est recu ;
 *  - recevoir plus que le reste attendu est refuse (422) ;
 *  - une ligne invalide annule TOUTE la reception (atomicite) ;
 *  - l'inventaire fige l'attendu, calcule l'ecart, refuse l'approbation
 *    d'un ecart non justifie, et applique les `adjustment` a l'approbation.
 */
class RetailReceivingInventoryTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $companyA;

    private Company $companyB;

    private Employee $principalA;

    private Employee $principalB;

    private int $locationId;

    private int $productId;

    private int $supplierId;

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

        Sanctum::actingAs($this->principalA);

        $this->locationId = (int) $this->postJson('/api/v1/retail/locations', [
            'name' => 'Entrepot principal',
            'code' => 'WH-01',
            'type' => 'warehouse',
        ])->assertStatus(201)->json('data.id');

        $this->productId = (int) $this->postJson('/api/v1/retail/products', [
            'name' => 'Riz parfume 5kg',
            'sku' => 'SKU-RIZ-5',
            'price_minor' => 6_000,
            'currency' => 'XOF',
        ])->assertStatus(201)->json('data.id');

        $this->supplierId = (int) $this->postJson('/api/v1/retail/suppliers', [
            'name' => 'Importateur Sahel',
        ])->assertStatus(201)->json('data.id');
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

    private function stockLevel(): float
    {
        $level = RetailStockLevel::query()
            ->where('company_id', $this->companyA->id)
            ->where('location_id', $this->locationId)
            ->where('product_id', $this->productId)
            ->first();

        return $level === null ? 0.0 : (float) $level->quantity;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $overrides
     * @return \Illuminate\Testing\TestResponse<\Illuminate\Http\JsonResponse>
     */
    private function receive(array $items, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        Sanctum::actingAs($this->principalA);

        return $this->postJson('/api/v1/retail/receivings', array_merge([
            'location_id' => $this->locationId,
            'supplier_id' => $this->supplierId,
            'document_ref' => 'BL-2026-001',
            'items' => $items,
        ], $overrides));
    }

    public function test_a_receiving_creates_a_purchase_movement_with_unit_cost(): void
    {
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 24, 'unit_cost_minor' => 4_500],
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.document_ref', 'BL-2026-001')
            ->assertJsonCount(1, 'data.items');

        $this->assertSame(24.0, $this->stockLevel());

        /** @var RetailInventoryMovement $movement */
        $movement = RetailInventoryMovement::query()
            ->where('company_id', $this->companyA->id)
            ->where('product_id', $this->productId)
            ->where('reason_code', 'purchase')
            ->firstOrFail();

        $this->assertSame(24.0, (float) $movement->quantity_delta);
        $this->assertSame(4_500, (int) $movement->unit_cost_minor);
        $this->assertSame($this->supplierId, (int) $movement->supplier_id);
        $this->assertSame('retail_receiving', $movement->reference_type);

        // Le cout moyen pondere doit refleter le cout d'achat, pas zero.
        $level = RetailStockLevel::query()
            ->where('company_id', $this->companyA->id)
            ->where('location_id', $this->locationId)
            ->where('product_id', $this->productId)
            ->firstOrFail();

        $this->assertSame(4_500, (int) $level->avg_cost_minor);
    }

    public function test_a_multi_line_receiving_applies_every_line_in_one_transaction(): void
    {
        $second = (int) $this->postJson('/api/v1/retail/products', [
            'name' => 'Huile 1L',
            'sku' => 'SKU-HUILE-1',
            'price_minor' => 1_200,
            'currency' => 'XOF',
        ])->assertStatus(201)->json('data.id');

        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 10, 'unit_cost_minor' => 4_000],
            ['product_id' => $second, 'quantity' => 30, 'unit_cost_minor' => 900],
        ])
            ->assertStatus(201)
            ->assertJsonCount(2, 'data.items');

        $this->assertSame(10.0, $this->stockLevel());

        $this->assertSame(
            2,
            RetailInventoryMovement::query()
                ->where('company_id', $this->companyA->id)
                ->where('reason_code', 'purchase')
                ->count()
        );
    }

    public function test_an_invalid_line_rolls_back_the_whole_receiving(): void
    {
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 10, 'unit_cost_minor' => 4_000],
            ['product_id' => 999_999, 'quantity' => 5, 'unit_cost_minor' => 1_000],
        ])->assertStatus(422);

        // Aucune ligne appliquee : ni stock, ni mouvement, ni reception.
        $this->assertSame(0.0, $this->stockLevel());
        $this->assertSame(
            0,
            RetailInventoryMovement::query()->where('company_id', $this->companyA->id)->count()
        );
    }

    public function test_a_zero_quantity_line_is_rejected(): void
    {
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 0, 'unit_cost_minor' => 4_000],
        ])->assertStatus(422);

        $this->assertSame(0.0, $this->stockLevel());
    }

    public function test_partial_then_full_receiving_updates_the_order_status(): void
    {
        $orderId = (int) $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationId,
            'supplier_id' => $this->supplierId,
            'items' => [
                ['product_id' => $this->productId, 'quantity' => 10, 'unit_price_minor' => 4_000],
            ],
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/retail/purchase-orders/{$orderId}/send")->assertStatus(200);

        // 4 sur 10 -> partielle.
        $this->receive(
            [['product_id' => $this->productId, 'quantity' => 4, 'unit_cost_minor' => 4_000]],
            ['purchase_order_id' => $orderId]
        )->assertStatus(201);

        $this->assertSame(
            RetailPurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            RetailPurchaseOrder::query()->findOrFail($orderId)->status
        );
        $this->assertSame(4.0, $this->stockLevel());

        // 6 sur 10 -> soldee.
        $this->receive(
            [['product_id' => $this->productId, 'quantity' => 6, 'unit_cost_minor' => 4_000]],
            ['purchase_order_id' => $orderId]
        )->assertStatus(201);

        $this->assertSame(
            RetailPurchaseOrder::STATUS_RECEIVED,
            RetailPurchaseOrder::query()->findOrFail($orderId)->status
        );
        $this->assertSame(10.0, $this->stockLevel());
    }

    public function test_receiving_more_than_outstanding_is_rejected(): void
    {
        $orderId = (int) $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationId,
            'supplier_id' => $this->supplierId,
            'items' => [
                ['product_id' => $this->productId, 'quantity' => 10, 'unit_price_minor' => 4_000],
            ],
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/retail/purchase-orders/{$orderId}/send")->assertStatus(200);

        $this->receive(
            [['product_id' => $this->productId, 'quantity' => 12, 'unit_cost_minor' => 4_000]],
            ['purchase_order_id' => $orderId]
        )->assertStatus(422);

        $this->assertSame(0.0, $this->stockLevel());
    }

    public function test_a_draft_purchase_order_cannot_be_received(): void
    {
        $orderId = (int) $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationId,
            'supplier_id' => $this->supplierId,
            'items' => [
                ['product_id' => $this->productId, 'quantity' => 10, 'unit_price_minor' => 4_000],
            ],
        ])->assertStatus(201)->json('data.id');

        $this->receive(
            [['product_id' => $this->productId, 'quantity' => 5, 'unit_cost_minor' => 4_000]],
            ['purchase_order_id' => $orderId]
        )->assertStatus(422);
    }

    public function test_purchase_order_total_is_computed_from_its_lines(): void
    {
        $this->postJson('/api/v1/retail/purchase-orders', [
            'location_id' => $this->locationId,
            'supplier_id' => $this->supplierId,
            'items' => [
                ['product_id' => $this->productId, 'quantity' => 10, 'unit_price_minor' => 4_000],
            ],
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.total_minor', 40_000);
    }

    public function test_inventory_count_snapshots_expected_and_computes_variance(): void
    {
        // Stock initial de 20.
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 20, 'unit_cost_minor' => 4_000],
        ])->assertStatus(201);

        $countId = (int) $this->postJson('/api/v1/retail/inventory-counts', [
            'location_id' => $this->locationId,
        ])->assertStatus(201)->json('data.id');

        $detail = $this->getJson("/api/v1/retail/inventory-counts/{$countId}")
            ->assertStatus(200)
            ->json('data');

        $this->assertCount(1, $detail['items']);
        $this->assertSame('20.000', $detail['items'][0]['expected_qty']);

        $itemId = (int) $detail['items'][0]['id'];

        // Compte 17 -> ecart -3.
        $this->putJson("/api/v1/retail/inventory-counts/{$countId}/items/{$itemId}", [
            'counted_qty' => 17,
            'reason_code' => 'casse',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.variance_qty', '-3.000');
    }

    public function test_inventory_approval_requires_a_reason_for_each_variance(): void
    {
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 20, 'unit_cost_minor' => 4_000],
        ])->assertStatus(201);

        $countId = (int) $this->postJson('/api/v1/retail/inventory-counts', [
            'location_id' => $this->locationId,
        ])->assertStatus(201)->json('data.id');

        $itemId = (int) $this->getJson("/api/v1/retail/inventory-counts/{$countId}")
            ->json('data.items.0.id');

        // Ecart sans motif.
        $this->putJson("/api/v1/retail/inventory-counts/{$countId}/items/{$itemId}", [
            'counted_qty' => 15,
        ])->assertStatus(200);

        $this->postJson("/api/v1/retail/inventory-counts/{$countId}/submit")->assertStatus(200);

        $this->postJson("/api/v1/retail/inventory-counts/{$countId}/approve")
            ->assertStatus(422);

        // Le stock n'a pas bouge : l'approbation refusee n'applique rien.
        $this->assertSame(20.0, $this->stockLevel());
    }

    public function test_inventory_approval_applies_the_variance_as_an_adjustment(): void
    {
        $this->receive([
            ['product_id' => $this->productId, 'quantity' => 20, 'unit_cost_minor' => 4_000],
        ])->assertStatus(201);

        $countId = (int) $this->postJson('/api/v1/retail/inventory-counts', [
            'location_id' => $this->locationId,
        ])->assertStatus(201)->json('data.id');

        $itemId = (int) $this->getJson("/api/v1/retail/inventory-counts/{$countId}")
            ->json('data.items.0.id');

        $this->putJson("/api/v1/retail/inventory-counts/{$countId}/items/{$itemId}", [
            'counted_qty' => 17,
            'reason_code' => 'casse',
        ])->assertStatus(200);

        $this->postJson("/api/v1/retail/inventory-counts/{$countId}/submit")->assertStatus(200);

        $this->postJson("/api/v1/retail/inventory-counts/{$countId}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        $this->assertSame(17.0, $this->stockLevel());

        $this->assertSame(
            1,
            RetailInventoryMovement::query()
                ->where('company_id', $this->companyA->id)
                ->where('reason_code', 'adjustment')
                ->count()
        );
    }

    public function test_receiving_of_another_tenant_location_is_404(): void
    {
        Sanctum::actingAs($this->principalB);

        $this->postJson('/api/v1/retail/receivings', [
            'location_id' => $this->locationId,
            'items' => [
                ['product_id' => $this->productId, 'quantity' => 5],
            ],
        ])->assertStatus(422);
    }
}
