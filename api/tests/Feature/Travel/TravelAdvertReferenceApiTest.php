<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertPosition;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertPrice;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertType;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-905/906 (#6108/#6109) — Référentiels annonces (types, positions)
 * et grille tarifaire : CRUD, unicité par tenant, devise tenant.
 */
class TravelAdvertReferenceApiTest extends TestCase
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

    public function test_advert_type_crud(): void
    {
        $this->actingManager();

        $this->postJson('/api/v1/travel/advert-types', [
            'code' => 'sponso',
            'label' => 'Sponsoring',
        ])->assertStatus(201);

        $type = TravelAdvertType::query()->where('code', 'sponso')->firstOrFail();

        $this->getJson('/api/v1/travel/advert-types')
            ->assertOk()
            ->assertJsonFragment(['code' => 'sponso']);

        $this->deleteJson("/api/v1/travel/advert-types/{$type->id}")->assertStatus(204);
        self::assertNull(TravelAdvertType::query()->find($type->id));
    }

    public function test_advert_type_code_unique_per_tenant(): void
    {
        $this->actingManager();

        $this->postJson('/api/v1/travel/advert-types', ['code' => 'dup', 'label' => 'Un'])->assertStatus(201);

        $this->postJson('/api/v1/travel/advert-types', ['code' => 'dup', 'label' => 'Deux'])
            ->assertStatus(422); // unicité (company_id, code) validée applicativement
    }

    public function test_advert_position_crud(): void
    {
        $this->actingManager();

        $this->postJson('/api/v1/travel/advert-positions', [
            'code' => 'home_top',
            'label' => 'Haut de page d\'accueil',
        ])->assertStatus(201);

        $this->getJson('/api/v1/travel/advert-positions')
            ->assertOk()
            ->assertJsonFragment(['code' => 'home_top']);
    }

    public function test_advert_position_index_is_cursor_paginated_stable_and_tenant_isolated(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $expectedCodes = [];

        $this->tenants->withinTenant($this->company, function () use (&$expectedCodes): void {
            for ($index = 1; $index <= 64; $index++) {
                $code = sprintf('position_%03d', $index);
                TravelAdvertPosition::factory()->create([
                    'company_id' => $this->company->id,
                    'code' => $code,
                ]);
                $expectedCodes[] = $code;
            }
        });
        $this->tenants->withinTenant($companyB, function () use ($companyB): void {
            TravelAdvertPosition::factory()->create([
                'company_id' => $companyB->id,
                'code' => 'foreign_position',
            ]);
        });

        $this->actingManager();

        $firstPage = $this->getJson('/api/v1/travel/advert-positions')->assertOk();
        self::assertCount(50, $firstPage->json('data'));
        self::assertTrue($firstPage->json('meta.has_more'));
        self::assertSame(50, $firstPage->json('meta.per_page'));
        $cursor = $firstPage->json('meta.next_cursor');
        self::assertIsString($cursor);

        $secondPage = $this->getJson('/api/v1/travel/advert-positions?'.http_build_query(['cursor' => $cursor]))
            ->assertOk();
        self::assertCount(14, $secondPage->json('data'));
        self::assertFalse($secondPage->json('meta.has_more'));
        self::assertNull($secondPage->json('meta.next_cursor'));

        $codes = array_merge(
            array_column($firstPage->json('data'), 'code'),
            array_column($secondPage->json('data'), 'code'),
        );
        self::assertSame($expectedCodes, $codes);
        self::assertCount(64, array_unique($codes));
        self::assertNotContains('foreign_position', $codes);
    }

    public function test_advert_type_index_is_cursor_paginated_stable_and_tenant_isolated(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $expectedCodes = [];

        $this->tenants->withinTenant($this->company, function () use (&$expectedCodes): void {
            for ($index = 1; $index <= 64; $index++) {
                $code = sprintf('type_%03d', $index);
                TravelAdvertType::factory()->create([
                    'company_id' => $this->company->id,
                    'code' => $code,
                ]);
                $expectedCodes[] = $code;
            }
        });
        $this->tenants->withinTenant($companyB, function () use ($companyB): void {
            TravelAdvertType::factory()->create([
                'company_id' => $companyB->id,
                'code' => 'foreign_type',
            ]);
        });

        $this->actingManager();

        $firstPage = $this->getJson('/api/v1/travel/advert-types')->assertOk();
        self::assertCount(50, $firstPage->json('data'));
        self::assertTrue($firstPage->json('meta.has_more'));
        self::assertSame(50, $firstPage->json('meta.per_page'));
        $cursor = $firstPage->json('meta.next_cursor');
        self::assertIsString($cursor);

        $secondPage = $this->getJson('/api/v1/travel/advert-types?'.http_build_query(['cursor' => $cursor]))
            ->assertOk();
        self::assertCount(14, $secondPage->json('data'));
        self::assertFalse($secondPage->json('meta.has_more'));
        self::assertNull($secondPage->json('meta.next_cursor'));

        $codes = array_merge(
            array_column($firstPage->json('data'), 'code'),
            array_column($secondPage->json('data'), 'code'),
        );
        self::assertSame($expectedCodes, $codes);
        self::assertCount(64, array_unique($codes));
        self::assertNotContains('foreign_type', $codes);
    }

    public function test_advert_price_index_is_cursor_paginated_stable_and_tenant_isolated(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $expectedTypes = [];

        $this->tenants->withinTenant($this->company, function () use (&$expectedTypes): void {
            $position = TravelAdvertPosition::factory()->create(['company_id' => $this->company->id]);

            for ($index = 1; $index <= 64; $index++) {
                $code = sprintf('price_type_%03d', $index);
                $type = TravelAdvertType::factory()->create([
                    'company_id' => $this->company->id,
                    'code' => $code,
                ]);
                TravelAdvertPrice::factory()->create([
                    'company_id' => $this->company->id,
                    'advert_type_id' => $type->id,
                    'advert_position_id' => $position->id,
                ]);
                $expectedTypes[] = $code;
            }
        });
        $this->tenants->withinTenant($companyB, function () use ($companyB): void {
            $type = TravelAdvertType::factory()->create([
                'company_id' => $companyB->id,
                'code' => 'foreign_price_type',
            ]);
            $position = TravelAdvertPosition::factory()->create(['company_id' => $companyB->id]);
            TravelAdvertPrice::factory()->create([
                'company_id' => $companyB->id,
                'advert_type_id' => $type->id,
                'advert_position_id' => $position->id,
            ]);
        });

        $this->actingManager();

        $firstPage = $this->getJson('/api/v1/travel/advert-prices')->assertOk();
        self::assertCount(50, $firstPage->json('data'));
        self::assertTrue($firstPage->json('meta.has_more'));
        self::assertSame(50, $firstPage->json('meta.per_page'));
        $cursor = $firstPage->json('meta.next_cursor');
        self::assertIsString($cursor);

        $secondPage = $this->getJson('/api/v1/travel/advert-prices?'.http_build_query(['cursor' => $cursor]))
            ->assertOk();
        self::assertCount(14, $secondPage->json('data'));
        self::assertFalse($secondPage->json('meta.has_more'));
        self::assertNull($secondPage->json('meta.next_cursor'));

        $types = array_merge(
            array_column($firstPage->json('data'), 'advert_type'),
            array_column($secondPage->json('data'), 'advert_type'),
        );
        self::assertSame($expectedTypes, $types);
        self::assertCount(64, array_unique($types));
        self::assertNotContains('foreign_price_type', $types);
    }

    public function test_advert_price_requires_tenant_currency(): void
    {
        $this->actingManager();
        [$type, $position] = $this->tenants->withinTenant($this->company, function (): array {
            return [
                TravelAdvertType::factory()->create(),
                TravelAdvertPosition::factory()->create(),
            ];
        });

        // Devise incohérente avec le tenant (XAF) → 422.
        $this->postJson('/api/v1/travel/advert-prices', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'price_per_image_minor' => 5000,
            'price_per_character_minor' => 100,
            'currency' => 'USD',
        ])->assertStatus(422);

        // Devise cohérente → 201.
        $this->postJson('/api/v1/travel/advert-prices', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'price_per_image_minor' => 5000,
            'price_per_character_minor' => 100,
            'currency' => 'XAF',
        ])->assertStatus(201);
    }

    public function test_advert_price_rejects_zero_amounts(): void
    {
        $this->actingManager();
        [$type, $position] = $this->tenants->withinTenant($this->company, function (): array {
            return [
                TravelAdvertType::factory()->create(),
                TravelAdvertPosition::factory()->create(),
            ];
        });

        $this->postJson('/api/v1/travel/advert-prices', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'price_per_image_minor' => 0,
            'price_per_character_minor' => 100,
            'currency' => 'XAF',
        ])->assertStatus(422);
    }

    public function test_cross_tenant_reference_is_rejected(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $foreignType = $this->tenants->withinTenant($companyB, fn (): TravelAdvertType => TravelAdvertType::factory()->create());

        $this->actingManager();

        $this->postJson('/api/v1/travel/advert-prices', [
            'advert_type_id' => $foreignType->id,
            'advert_position_id' => 1,
            'price_per_image_minor' => 5000,
            'price_per_character_minor' => 100,
            'currency' => 'XAF',
        ])->assertStatus(422);
    }

    /* ── TRAVEL-914 (#6422) — PUT des référentiels (complétion CRUD) ── */

    public function test_advert_type_can_be_updated(): void
    {
        $this->actingManager();
        $type = $this->tenants->withinTenant($this->company, fn (): TravelAdvertType => TravelAdvertType::factory()->create());

        $this->putJson("/api/v1/travel/advert-types/{$type->id}", [
            'code' => 'sponso_v2',
            'label' => 'Sponsoring édition',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $type->id);

        $type->refresh();
        self::assertSame('sponso_v2', $type->code);
        self::assertSame('Sponsoring édition', $type->label);
    }

    public function test_advert_type_update_keeps_code_unique_per_tenant(): void
    {
        $this->actingManager();
        [$typeA, $typeB] = $this->tenants->withinTenant($this->company, function (): array {
            return [
                TravelAdvertType::factory()->create(['code' => 'sponso']),
                TravelAdvertType::factory()->create(['code' => 'autre']),
            ];
        });

        $this->putJson("/api/v1/travel/advert-types/{$typeB->id}", [
            'code' => 'sponso',
            'label' => 'Conflit',
        ])->assertStatus(422);
    }

    public function test_advert_position_can_be_updated(): void
    {
        $this->actingManager();
        $position = $this->tenants->withinTenant($this->company, fn (): TravelAdvertPosition => TravelAdvertPosition::factory()->create());

        $this->putJson("/api/v1/travel/advert-positions/{$position->id}", [
            'code' => 'hero_v2',
            'label' => 'Bannière héro (v2)',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $position->id);

        $position->refresh();
        self::assertSame('hero_v2', $position->code);
    }

    public function test_advert_price_can_be_updated(): void
    {
        $this->actingManager();
        [$type, $position, $price] = $this->tenants->withinTenant($this->company, function (): array {
            $type = TravelAdvertType::factory()->create();
            $position = TravelAdvertPosition::factory()->create();
            $price = TravelAdvertPrice::factory()->create([
                'advert_type_id' => $type->id,
                'advert_position_id' => $position->id,
                'price_per_image_minor' => 5000,
                'price_per_character_minor' => 100,
            ]);

            return [$type, $position, $price];
        });

        $this->putJson("/api/v1/travel/advert-prices/{$price->id}", [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'price_per_image_minor' => 7500,
            'price_per_character_minor' => 150,
            'currency' => 'XAF',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $price->id);

        $price->refresh();
        self::assertSame(7500, $price->price_per_image_minor);
        self::assertSame(150, $price->price_per_character_minor);
    }

    public function test_reference_update_is_isolated_per_tenant(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $foreignType = $this->tenants->withinTenant($companyB, fn (): TravelAdvertType => TravelAdvertType::factory()->create());

        $this->actingManager();

        $this->putJson("/api/v1/travel/advert-types/{$foreignType->id}", [
            'code' => 'pirate',
            'label' => 'Intrusion',
        ])->assertStatus(404);
    }
}
