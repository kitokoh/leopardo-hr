<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantDeliveryZone;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10219 (RESTO-PUB-03) — Frais de livraison sur la commande publique.
 *
 * ## Le défaut que ce test protège
 *
 * `restaurant_delivery_zones` portait `fee_minor` et `min_order_minor`, mais
 * `CreateOnlineOrderAction` créait la commande avec `zone_id = null` en dur et
 * `BillCalculator` n'avait aucune notion de frais : le total public ne les
 * incluait JAMAIS. Le restaurateur facturait 0 de livraison, ou corrigeait à
 * la main.
 *
 * ## Ce qui est vérifié ici
 *
 * - une commande livrée porte le frais de sa zone dans `total_minor` ;
 * - une commande à emporter ne porte jamais de frais ;
 * - une zone d'une autre branche est refusée en 422 (jamais un total faux) ;
 * - le minimum de commande de la zone est vérifié sur le sous-total serveur ;
 * - le frais n'est jamais accepté depuis le client.
 */
class RestaurantPublicDeliveryFeeTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makePublicBranch(Company $company, array $attributes = []): RestaurantBranch
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantBranch => RestaurantBranch::factory()->create(array_merge([
                'is_public' => true,
                'status' => 'active',
                'currency' => 'XAF',
            ], $attributes))
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makePublishedProduct(Company $company, array $attributes = []): RestaurantProduct
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantProduct => RestaurantProduct::factory()->create(array_merge([
                'branch_id' => null,
                'is_published_online' => true,
                'is_available' => true,
                'status' => 'active',
                'currency' => 'XAF',
                'tax_rate_id' => null,
                'price_minor' => 2500,
            ], $attributes))
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeZone(
        Company $company,
        RestaurantBranch $branch,
        array $attributes = [],
    ): RestaurantDeliveryZone {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantDeliveryZone => RestaurantDeliveryZone::factory()->create(array_merge([
                'branch_id' => $branch->id,
                'status' => 'active',
                'fee_minor' => 1500,
                'min_order_minor' => null,
            ], $attributes))
        );
    }

    public function test_delivery_order_includes_its_zone_fee_in_the_total(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01', 'price_minor' => 2500]);
        $zone = $this->makeZone($company, $branch, ['fee_minor' => 1500]);

        $response = $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'delivery',
            'delivery_address' => '12 rue des Palmiers, Douala',
            'delivery_zone_id' => $zone->id,
            'items' => [
                ['product_code' => $product->code, 'quantity' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal_minor', 5000)
            ->assertJsonPath('data.delivery_fee_minor', 1500)
            ->assertJsonPath('data.total_minor', 6500);

        $order = app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantOrder => RestaurantOrder::query()->firstOrFail()
        );

        $this->assertSame($zone->id, $order->zone_id);
        $this->assertSame(1500, (int) $order->delivery_fee_minor);
    }

    public function test_pickup_order_never_carries_a_delivery_fee(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01', 'price_minor' => 2500]);
        $zone = $this->makeZone($company, $branch, ['fee_minor' => 1500]);

        // Le client tente d'imposer une zone sur une commande à emporter : le
        // serveur l'ignore, le total ne porte aucun frais.
        $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'pickup',
            'delivery_zone_id' => $zone->id,
            'items' => [
                ['product_code' => $product->code, 'quantity' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.delivery_fee_minor', 0)
            ->assertJsonPath('data.total_minor', 2500);
    }

    public function test_rejects_a_zone_from_another_branch(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $otherBranch = $this->makePublicBranch($company, ['public_slug' => 'autre-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01']);
        $foreignZone = $this->makeZone($company, $otherBranch, ['fee_minor' => 100]);

        $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'delivery',
            'delivery_address' => '12 rue des Palmiers, Douala',
            'delivery_zone_id' => $foreignZone->id,
            'items' => [
                ['product_code' => $product->code, 'quantity' => 1],
            ],
        ])->assertStatus(422);
    }

    public function test_rejects_a_delivery_without_zone(): void
    {
        $company = $this->makeTenant();
        $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01']);

        $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'delivery',
            'delivery_address' => '12 rue des Palmiers, Douala',
            'items' => [
                ['product_code' => $product->code, 'quantity' => 1],
            ],
        ])->assertStatus(422);
    }

    public function test_rejects_an_order_below_the_zone_minimum(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01', 'price_minor' => 2500]);
        $zone = $this->makeZone($company, $branch, ['fee_minor' => 1500, 'min_order_minor' => 5000]);

        $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'delivery',
            'delivery_address' => '12 rue des Palmiers, Douala',
            'delivery_zone_id' => $zone->id,
            'items' => [
                ['product_code' => $product->code, 'quantity' => 1],
            ],
        ])->assertStatus(422);
    }

    public function test_ignores_a_client_supplied_delivery_fee(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $product = $this->makePublishedProduct($company, ['code' => 'PLAT-01', 'price_minor' => 2500]);
        $zone = $this->makeZone($company, $branch, ['fee_minor' => 1500]);

        $this->postJson('/api/v1/public/restaurants/chez-leo/orders', [
            'customer_name' => 'Awa Ndiaye',
            'customer_phone' => '+237690000001',
            'order_type' => 'delivery',
            'delivery_address' => '12 rue des Palmiers, Douala',
            'delivery_zone_id' => $zone->id,
            // Tentative de fraude : le client annonce 0 de frais.
            'delivery_fee_minor' => 0,
            'total_minor' => 2500,
            'items' => [
                ['product_code' => $product->code, 'quantity' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.delivery_fee_minor', 1500)
            ->assertJsonPath('data.total_minor', 4000);
    }
}
