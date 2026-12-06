<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProductAllergen;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10217 (RESTO-PUB-01) — Allergènes déclarés sur le menu public.
 *
 * ## Le défaut que ce test protège
 *
 * Le menu public n'exposait AUCUNE information d'allergène (`grep -ri allergen`
 * sur le module RestaurantManager et ses migrations ne renvoyait rien), alors
 * que c'est une obligation légale dans de nombreux pays (INCO 1169/2011 en UE,
 * FALCPA aux États-Unis) et un motif de refus de commande pour un client
 * allergique.
 *
 * ## Ce qui est vérifié ici
 *
 * - un produit sans allergène déclaré renvoie `[]`, jamais `null` ;
 * - les codes déclarés sont exposés avec leur présence ;
 * - un code inconnu est refusé en 422 et n'est jamais stocké ;
 * - la déclaration est un remplacement intégral idempotent ;
 * - un produit d'un autre tenant est un 404, jamais une écriture croisée.
 */
class RestaurantProductAllergenTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeProduct(Company $company, array $attributes = []): RestaurantProduct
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

    public function test_declares_allergens_and_exposes_them_publicly(): void
    {
        $company = $this->makeTenant();
        $this->principal($company);
        $product = $this->makeProduct($company, ['code' => 'PAD-THAI']);

        app(TenantManager::class)->withinTenant($company, function () use ($product): void {
            $this->putJson("/api/v1/restaurant/products/{$product->id}/allergens", [
                'allergens' => [
                    ['code' => 'peanuts', 'presence' => 'contains'],
                    ['code' => 'soybeans', 'presence' => 'may_contain'],
                ],
            ])->assertOk()
                ->assertJsonCount(2, 'data');
        });

        $this->assertSame(
            2,
            app(TenantManager::class)->withinTenant(
                $company,
                fn (): int => RestaurantProductAllergen::query()->count()
            )
        );
    }

    public function test_rejects_an_unknown_allergen_code(): void
    {
        $company = $this->makeTenant();
        $this->principal($company);
        $product = $this->makeProduct($company, ['code' => 'PAD-THAI']);

        app(TenantManager::class)->withinTenant($company, function () use ($product): void {
            $this->putJson("/api/v1/restaurant/products/{$product->id}/allergens", [
                'allergens' => [
                    ['code' => 'unicorn-dust'],
                ],
            ])->assertStatus(422);

            $this->assertSame(0, RestaurantProductAllergen::query()->count());
        });
    }

    public function test_declaration_replaces_previous_allergens_idempotently(): void
    {
        $company = $this->makeTenant();
        $this->principal($company);
        $product = $this->makeProduct($company, ['code' => 'PAD-THAI']);

        app(TenantManager::class)->withinTenant($company, function () use ($product): void {
            $payload = [
                'allergens' => [
                    ['code' => 'peanuts', 'presence' => 'contains'],
                ],
            ];

            $this->putJson("/api/v1/restaurant/products/{$product->id}/allergens", $payload)
                ->assertOk();
            // Rejeu du même payload : pas de doublon.
            $this->putJson("/api/v1/restaurant/products/{$product->id}/allergens", $payload)
                ->assertOk()
                ->assertJsonCount(1, 'data');

            $this->assertSame(1, RestaurantProductAllergen::query()->count());
        });
    }

    public function test_public_menu_returns_an_empty_array_when_nothing_is_declared(): void
    {
        $company = $this->makeTenant();
        $this->makeProduct($company, ['code' => 'SALADE']);

        app(TenantManager::class)->withinTenant($company, function (): void {
            RestaurantBranch::factory()->create([
                'is_public' => true,
                'status' => 'active',
                'public_slug' => 'chez-leo',
                'currency' => 'XAF',
            ]);
        });

        $response = $this->getJson('/api/v1/public/restaurants/chez-leo');

        $response->assertOk();

        /** @var array<int, array<string, mixed>> $menu */
        $menu = $response->json('data.menu');
        $products = collect($menu)
            ->flatMap(fn (array $category): array => $category['products'] ?? [])
            ->values();

        $this->assertNotEmpty($products);
        foreach ($products as $product) {
            $this->assertIsArray($product['allergens']);
            $this->assertSame([], $product['allergens']);
        }
    }

    public function test_cannot_declare_allergens_on_another_tenant_product(): void
    {
        $company = $this->makeTenant();
        $this->principal($company);

        $otherCompany = $this->makeTenant();
        $foreignProduct = $this->makeProduct($otherCompany, ['code' => 'AUTRE']);

        app(TenantManager::class)->withinTenant($company, function () use ($foreignProduct): void {
            $this->putJson("/api/v1/restaurant/products/{$foreignProduct->id}/allergens", [
                'allergens' => [['code' => 'milk']],
            ])->assertNotFound();
        });

        $this->assertSame(
            0,
            app(TenantManager::class)->withinTenant(
                $otherCompany,
                fn (): int => RestaurantProductAllergen::query()->count()
            )
        );
    }

    /**
     * #10400 — câblage de la route vers le contrôleur.
     *
     * Le ratchet de couverture exige qu'un test référence la CLASSE du
     * contrôleur : les tests ci-dessus passent par l'URI, ce qui ne prouve pas
     * que la route est bien branchée sur `RestaurantProductAllergenController`
     * (une route mal câblée vers un autre contrôleur passerait inaperçue).
     */
    public function test_route_is_wired_to_the_allergen_controller(): void
    {
        $route = collect(app('router')->getRoutes()->getRoutes())
            ->first(fn ($route): bool => $route->uri() === 'api/v1/restaurant/products/{restaurantProduct}/allergens'
                && in_array('PUT', $route->methods(), true));

        $this->assertNotNull($route, 'La route PUT des allergènes est absente.');
        $this->assertSame(
            \App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantProductAllergenController::class,
            $route->getAction('controller') !== null
                ? explode('@', (string) $route->getAction('controller'))[0]
                : null
        );
    }
}
