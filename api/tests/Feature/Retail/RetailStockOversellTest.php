<?php

declare(strict_types=1);

namespace Tests\Feature\Retail;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Retail\Domain\Models\RetailInventoryMovement;
use App\Modules\Retail\Domain\Models\RetailOrder;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Modules\Retail\Domain\Models\RetailStockOversell;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10165 — survente tracee a la confirmation d'une commande en ligne.
 *
 * Avant : quand la quantite demandee depassait le stock, le service creait un
 * `adjustment` de regularisation puis la vente. Le stock restait coherent mais
 * l'ajustement etait indiscernable d'une correction manuelle, et la survente
 * n'apparaissait nulle part.
 *
 * Apres : une ligne `retail_stock_oversells` est creee, l'ajustement porte
 * `reference_type = 'retail_oversell'` et pointe sur elle, et l'API
 * `GET /retail/stock/oversells` la rend consultable.
 */
class RetailStockOversellTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Employee $principal;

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
        $this->principal = $principal;
    }

    private function act(): void
    {
        Sanctum::actingAs($this->principal);
    }

    private function enableShop(): void
    {
        $this->act();
        $this->putJson('/api/v1/retail/online/settings', [
            'enabled' => true,
            'shop_name' => 'Boutique Test',
            'city' => 'Dakar',
            'currency' => 'XOF',
        ])->assertStatus(200);
    }

    private function storeLocation(): int
    {
        $this->act();

        return (int) $this->postJson('/api/v1/retail/locations', [
            'name' => 'Boutique centre-ville',
            'code' => 'STORE-01',
        ])->assertStatus(201)->json('data.id');
    }

    private function storeOnlineProduct(): int
    {
        $this->act();

        $product = $this->postJson('/api/v1/retail/products', [
            'name' => 'Jus de bissap 50cl',
            'sku' => 'SKU-BISSAP-50',
            'price_minor' => 1_500,
            'currency' => 'XOF',
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/retail/products/{$product['id']}/publish")->assertStatus(200);
        $this->postJson("/api/v1/retail/products/{$product['id']}/publish-online")->assertStatus(200);

        return (int) $product['id'];
    }

    private function seedStock(int $locationId, int $productId, float $quantity): void
    {
        $this->act();

        $this->postJson('/api/v1/retail/stock/movements', [
            'location_id' => $locationId,
            'product_id' => $productId,
            'quantity_delta' => $quantity,
            'reason_code' => 'purchase',
        ])->assertStatus(201);
    }

    private function checkout(int $productId, int $quantity): RetailOrder
    {
        $reference = $this->postJson('/api/v1/public/market/orders', [
            'seller' => (string) $this->company->slug,
            'items' => [['product_id' => $productId, 'quantity' => $quantity]],
            'customer' => [
                'name' => 'Awa Ndiaye',
                'phone' => '+221770000000',
                'email' => 'awa@example.test',
            ],
            'delivery' => [
                'address' => '12 rue des Manguiers',
                'city' => 'Dakar',
            ],
            'payment_method' => 'cash',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertStatus(201)->json('data.reference');

        /** @var RetailOrder $order */
        $order = RetailOrder::query()
            ->where('company_id', (string) $this->company->id)
            ->where('reference', $reference)
            ->firstOrFail();

        return $order;
    }

    private function levelQuantity(int $locationId, int $productId): string
    {
        /** @var RetailStockLevel $level */
        $level = RetailStockLevel::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->firstOrFail();

        return (string) $level->quantity;
    }

    public function test_confirming_an_order_beyond_stock_records_an_oversell(): void
    {
        $this->enableShop();
        $locationId = $this->storeLocation();
        $productId = $this->storeOnlineProduct();
        $this->seedStock($locationId, $productId, 2.0);

        // Le client commande 5 alors que le stock n'en contient que 2.
        $order = $this->checkout($productId, 5);

        $this->act();
        $this->postJson("/api/v1/retail/online/orders/{$order->id}/confirm")->assertStatus(200);

        /** @var RetailStockOversell $oversell */
        $oversell = RetailStockOversell::query()
            ->where('company_id', (string) $this->company->id)
            ->where('order_id', $order->id)
            ->firstOrFail();

        $this->assertSame(RetailStockOversell::STATUS_OPEN, $oversell->status);
        $this->assertSame((int) $productId, (int) $oversell->product_id);
        $this->assertSame((int) $locationId, (int) $oversell->location_id);
        $this->assertSame('5.000', (string) $oversell->requested_quantity);
        $this->assertSame('2.000', (string) $oversell->available_quantity);
        $this->assertSame('3.000', (string) $oversell->shortfall);

        // Le stock reste coherent : jamais negatif, la vente est passee.
        $this->assertSame('0.000', $this->levelQuantity($locationId, $productId));
    }

    public function test_the_auto_adjustment_points_at_the_oversell(): void
    {
        $this->enableShop();
        $locationId = $this->storeLocation();
        $productId = $this->storeOnlineProduct();
        $this->seedStock($locationId, $productId, 1.0);

        $order = $this->checkout($productId, 4);

        $this->act();
        $this->postJson("/api/v1/retail/online/orders/{$order->id}/confirm")->assertStatus(200);

        /** @var RetailStockOversell $oversell */
        $oversell = RetailStockOversell::query()
            ->where('order_id', $order->id)
            ->firstOrFail();

        /** @var RetailInventoryMovement $adjustment */
        $adjustment = RetailInventoryMovement::query()
            ->where('company_id', (string) $this->company->id)
            ->where('reason_code', 'adjustment')
            ->where('reference_type', 'retail_oversell')
            ->where('reference_id', $oversell->id)
            ->firstOrFail();

        // L'ajustement n'est plus anonyme : il pointe sur la survente.
        $this->assertSame('3.000', (string) $adjustment->quantity_delta);
    }

    public function test_oversells_endpoint_lists_and_filters(): void
    {
        $this->enableShop();
        $locationId = $this->storeLocation();
        $productId = $this->storeOnlineProduct();
        $this->seedStock($locationId, $productId, 1.0);

        $order = $this->checkout($productId, 3);

        $this->act();
        $this->postJson("/api/v1/retail/online/orders/{$order->id}/confirm")->assertStatus(200);

        $this->getJson('/api/v1/retail/stock/oversells')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.product_id', $productId)
            ->assertJsonPath('data.0.status', 'open')
            ->assertJsonPath('data.0.shortfall', 2);

        $this->getJson('/api/v1/retail/stock/oversells?status=resolved')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }

    public function test_a_covered_order_records_no_oversell(): void
    {
        $this->enableShop();
        $locationId = $this->storeLocation();
        $productId = $this->storeOnlineProduct();
        $this->seedStock($locationId, $productId, 10.0);

        $order = $this->checkout($productId, 3);

        $this->act();
        $this->postJson("/api/v1/retail/online/orders/{$order->id}/confirm")->assertStatus(200);

        $this->assertSame(
            0,
            RetailStockOversell::query()->where('order_id', $order->id)->count()
        );
        $this->assertSame('7.000', $this->levelQuantity($locationId, $productId));
    }

    public function test_oversells_are_tenant_isolated(): void
    {
        $this->enableShop();
        $locationId = $this->storeLocation();
        $productId = $this->storeOnlineProduct();
        $this->seedStock($locationId, $productId, 1.0);

        $order = $this->checkout($productId, 2);

        $this->act();
        $this->postJson("/api/v1/retail/online/orders/{$order->id}/confirm")->assertStatus(200);

        // Un autre tenant ne voit rien.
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

        $this->getJson('/api/v1/retail/stock/oversells')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0);
    }
}
