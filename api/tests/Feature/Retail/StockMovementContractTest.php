<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use App\Shared\Services\Inventory\StockMovementRegistry;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10166 — contrat d'ecriture de stock partage et vue consolidee.
 *
 * Verifie que :
 *  - le registre enumere les cinq verticales ;
 *  - l'implementation Retail traduit correctement le vocabulaire normalise
 *    (In -> purchase, Out -> sale, Adjustment -> adjustment) ;
 *  - les invariants metier sont preserves (stock jamais negatif, quantite
 *    strictement positive, emplacement obligatoire) ;
 *  - la vue consolidee agrege sans additionner des unites incomparables ;
 *  - l'isolation tenant tient.
 */
class StockMovementContractTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'SN', 'currency' => 'XOF']);
        $company->setFeature('retail', true);
        $company->save();
        $this->company = $company;

        /** @var Employee $principal */
        $principal = Employee::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);
        Sanctum::actingAs($principal);
    }

    private function registry(): StockMovementRegistry
    {
        return app(StockMovementRegistry::class);
    }

    private function retail(): StockMovementContract
    {
        $implementation = $this->registry()->for('retail');
        $this->assertNotNull($implementation);

        return $implementation;
    }

    private function location(): int
    {
        return (int) $this->postJson('/api/v1/retail/locations', [
            'name' => 'Entrepot principal',
            'code' => 'WH-01',
            'type' => 'warehouse',
        ])->assertStatus(201)->json('data.id');
    }

    private function product(): int
    {
        return (int) $this->postJson('/api/v1/retail/products', [
            'name' => 'Sac de riz 25kg',
            'sku' => 'SKU-RIZ-25',
            'price_minor' => 15_000,
            'currency' => 'XOF',
        ])->assertStatus(201)->json('data.id');
    }

    public function test_registry_lists_every_vertical(): void
    {
        $this->assertSame(
            ['retail', 'restaurant', 'pharmacy', 'farm', 'fuel'],
            $this->registry()->verticals()
        );

        foreach ($this->registry()->verticals() as $vertical) {
            $this->assertNotNull($this->registry()->for($vertical));
        }

        $this->assertNull($this->registry()->for('unknown'));
    }

    public function test_inbound_movement_is_translated_to_purchase(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $movementId = $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 10.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
            unitCostMinor: 12_000,
        );

        $this->assertGreaterThan(0, $movementId);

        $this->assertDatabaseHas('retail_inventory_movements', [
            'id' => $movementId,
            'reason_code' => 'purchase',
            'quantity_delta' => 10,
        ]);

        /** @var RetailStockLevel $level */
        $level = RetailStockLevel::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->firstOrFail();

        $this->assertSame('10.000', (string) $level->quantity);
        // Le cout moyen pondere est alimente par l'entree.
        $this->assertSame(12_000, (int) $level->avg_cost_minor);
    }

    public function test_outbound_movement_is_translated_to_sale(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 10.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
        );

        $movementId = $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 4.0,
            direction: StockMovementDirection::Out,
            locationId: $locationId,
        );

        $this->assertDatabaseHas('retail_inventory_movements', [
            'id' => $movementId,
            'reason_code' => 'sale',
            'quantity_delta' => -4,
        ]);

        /** @var RetailStockLevel $level */
        $level = RetailStockLevel::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->firstOrFail();

        $this->assertSame('6.000', (string) $level->quantity);
    }

    public function test_adjustment_is_translated_to_adjustment(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $movementId = $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 3.0,
            direction: StockMovementDirection::Adjustment,
            locationId: $locationId,
            note: 'Ecart d inventaire',
        );

        $this->assertDatabaseHas('retail_inventory_movements', [
            'id' => $movementId,
            'reason_code' => 'adjustment',
            'quantity_delta' => 3,
        ]);
    }

    public function test_negative_stock_is_still_refused_through_the_contract(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 2.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
        );

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 5.0,
            direction: StockMovementDirection::Out,
            locationId: $locationId,
        );
    }

    public function test_non_positive_quantity_is_refused(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $this->expectException(\InvalidArgumentException::class);

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 0.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
        );
    }

    public function test_retail_requires_a_location(): void
    {
        $productId = $this->product();

        $this->expectException(\InvalidArgumentException::class);

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 1.0,
            direction: StockMovementDirection::In,
        );
    }

    public function test_idempotency_key_prevents_double_application(): void
    {
        $locationId = $this->location();
        $productId = $this->product();
        $key = (string) Str::uuid();

        $first = $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 5.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
            idempotencyKey: $key,
        );

        $second = $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 5.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
            idempotencyKey: $key,
        );

        // Le rejeu renvoie le MEME mouvement : aucun delta reapplique.
        $this->assertSame($first, $second);

        /** @var RetailStockLevel $level */
        $level = RetailStockLevel::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->firstOrFail();

        $this->assertSame('5.000', (string) $level->quantity);
    }

    public function test_consolidated_snapshot_aggregates_verticals(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 10.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
            unitCostMinor: 1_000,
        );

        $response = $this->getJson('/api/v1/inventory/consolidated')
            ->assertStatus(200)
            ->assertJsonPath('data.totals.verticals', 5);

        /** @var array<int, array<string, mixed>> $verticalRows */
        $verticalRows = $response->json('data.verticals');
        /** @var \Illuminate\Support\Collection<string, array<string, mixed>> $verticals */
        $verticals = collect($verticalRows)
            ->keyBy('vertical');

        /** @var array<string, mixed> $retail */
        $retail = $verticals->get('retail', []);

        $this->assertSame(1, $retail['lines']);
        $this->assertSame(10.0, (float) $retail['total_quantity']);
        $this->assertSame(10_000, (int) $retail['total_value_minor']);

        // Le carburant n'a pas de valorisation : le total d'entreprise est
        // signale INCOMPLET plutot que faussement exact.
        /** @var array<string, mixed> $fuel */
        $fuel = $verticals->get('fuel', []);
        $this->assertNull($fuel['total_value_minor'] ?? null);
        $this->assertFalse($response->json('data.totals.value_complete'));
    }

    public function test_consolidated_snapshot_is_manager_only(): void
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $this->company->id,
            'status' => 'active',
            'role' => 'employee',
        ]);

        Sanctum::actingAs($employee);

        $this->getJson('/api/v1/inventory/consolidated')->assertStatus(403);
    }

    public function test_consolidated_snapshot_is_tenant_isolated(): void
    {
        $locationId = $this->location();
        $productId = $this->product();

        $this->retail()->recordMovement(
            itemId: $productId,
            quantity: 7.0,
            direction: StockMovementDirection::In,
            locationId: $locationId,
        );

        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'MA', 'currency' => 'MAD']);
        $other->setFeature('retail', true);
        $other->save();

        /** @var Employee $otherPrincipal */
        $otherPrincipal = Employee::factory()->create([
            'company_id' => $other->id,
            'status' => 'active',
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);

        Sanctum::actingAs($otherPrincipal);

        $response = $this->getJson('/api/v1/inventory/consolidated')->assertStatus(200);

        /** @var array<int, array<string, mixed>> $verticalRows */
        $verticalRows = $response->json('data.verticals');
        /** @var \Illuminate\Support\Collection<string, array<string, mixed>> $verticals */
        $verticals = collect($verticalRows)->keyBy('vertical');

        /** @var array<string, mixed> $retail */
        $retail = $verticals->get('retail', []);

        // Le tenant B ne voit AUCUNE ligne de stock du tenant A.
        $this->assertSame(0, $retail['lines']);
        $this->assertSame(0.0, (float) $retail['total_quantity']);
    }
}
