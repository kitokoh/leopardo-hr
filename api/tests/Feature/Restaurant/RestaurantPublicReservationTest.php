<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantHour;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReservation;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTable;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10165 — Réservation de table PUBLIQUE depuis la page par slug.
 *
 * Couvre : créneaux disponibles (public, sans auth), création d'une réservation
 * `pending` (201, référence RSV-…, aucune PII dans la réponse), branche non
 * publique → 404 fail-closed, idempotence par `idempotency_key` (rejeu → même
 * réservation, 200), créneau complet → 409, et visibilité côté back-office
 * (`GET /restaurant/reservations`).
 *
 * @see \App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers\RestaurantPublicReservationController
 */
class RestaurantPublicReservationTest extends TestCase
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
                'timezone' => 'UTC',
            ], $attributes))
        );
    }

    private function makeTable(Company $company, RestaurantBranch $branch, int $capacity = 4): RestaurantTable
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantTable => RestaurantTable::factory()->create([
                'branch_id' => $branch->id,
                'capacity' => $capacity,
                'status' => 'active',
            ])
        );
    }

    private function makeOpenHour(Company $company, RestaurantBranch $branch, int $dayOfWeek): RestaurantHour
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): RestaurantHour => RestaurantHour::factory()->create([
                'branch_id' => $branch->id,
                'day_of_week' => $dayOfWeek,
                'opens_at' => '12:00',
                'closes_at' => '14:00',
                'is_closed' => false,
            ])
        );
    }

    public function test_availability_is_public_and_returns_slots(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $this->makeTable($company, $branch, 4);

        $date = now()->addDays(2)->toDateString();
        $this->makeOpenHour($company, $branch, (int) now()->addDays(2)->dayOfWeekIso - 1);

        $response = $this->getJson("/api/v1/public/restaurants/chez-leo/reservations/availability?date={$date}&covers=2");

        $response->assertOk()
            ->assertJsonPath('data.date', $date)
            ->assertJsonPath('data.covers', 2);

        $this->assertNotEmpty($response->json('data.slots'));
        $this->assertArrayHasKey('time', $response->json('data.slots.0'));
        $this->assertArrayHasKey('available', $response->json('data.slots.0'));
    }

    public function test_creates_public_reservation_without_leaking_pii(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $this->makeTable($company, $branch, 4);

        $reservedAt = now()->addDays(2)->setTime(12, 30)->toIso8601String();

        $response = $this->postJson('/api/v1/public/restaurants/chez-leo/reservations', [
            'contact_name' => 'Awa Ndiaye',
            'contact_phone' => '+237690000001',
            'reserved_at' => $reservedAt,
            'covers' => 2,
            'note' => 'Près de la fenêtre',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.covers', 2)
            ->assertJsonPath('data.created', true);

        $this->assertStringStartsWith('RSV-', (string) $response->json('data.reference'));

        // Aucune PII ni identifiant interne dans la réponse publique.
        $payload = $response->json('data');
        $this->assertArrayNotHasKey('contact_name', $payload);
        $this->assertArrayNotHasKey('contact_phone', $payload);
        $this->assertArrayNotHasKey('company_id', $payload);
        $this->assertArrayNotHasKey('branch_id', $payload);
        $this->assertArrayNotHasKey('id', $payload);
    }

    public function test_unknown_or_private_slug_returns_404(): void
    {
        $company = $this->makeTenant();
        $this->makePublicBranch($company, ['public_slug' => 'prive', 'is_public' => false]);

        $this->postJson('/api/v1/public/restaurants/inconnu/reservations', [
            'contact_name' => 'Awa',
            'contact_phone' => '+237690000001',
            'reserved_at' => now()->addDays(2)->toIso8601String(),
            'covers' => 2,
        ])->assertNotFound();

        $this->postJson('/api/v1/public/restaurants/prive/reservations', [
            'contact_name' => 'Awa',
            'contact_phone' => '+237690000001',
            'reserved_at' => now()->addDays(2)->toIso8601String(),
            'covers' => 2,
        ])->assertNotFound();
    }

    public function test_idempotent_replay_returns_same_reservation(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $this->makeTable($company, $branch, 4);

        $payload = [
            'contact_name' => 'Awa Ndiaye',
            'contact_phone' => '+237690000001',
            'reserved_at' => now()->addDays(2)->setTime(12, 30)->toIso8601String(),
            'covers' => 2,
            'idempotency_key' => 'res-key-1',
        ];

        $first = $this->postJson('/api/v1/public/restaurants/chez-leo/reservations', $payload);
        $first->assertCreated();

        $second = $this->postJson('/api/v1/public/restaurants/chez-leo/reservations', $payload);
        $second->assertOk()
            ->assertJsonPath('data.reference', $first->json('data.reference'))
            ->assertJsonPath('data.created', false);

        $this->assertSame(1, RestaurantReservation::query()->count());
    }

    public function test_full_slot_returns_409(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        // Une seule table de 2 places : la capacité totale est 2.
        $this->makeTable($company, $branch, 2);

        $reservedAt = now()->addDays(2)->setTime(12, 30);

        app(TenantManager::class)->withinTenant($company, function () use ($branch, $reservedAt): void {
            RestaurantReservation::factory()->create([
                'branch_id' => $branch->id,
                'reserved_at' => $reservedAt,
                'covers' => 2,
                'status' => 'confirmed',
            ]);
        });

        $this->postJson('/api/v1/public/restaurants/chez-leo/reservations', [
            'contact_name' => 'Awa',
            'contact_phone' => '+237690000001',
            'reserved_at' => $reservedAt->toIso8601String(),
            'covers' => 2,
        ])->assertStatus(409);
    }

    public function test_public_reservation_is_visible_in_back_office(): void
    {
        $company = $this->makeTenant();
        $branch = $this->makePublicBranch($company, ['public_slug' => 'chez-leo']);
        $this->makeTable($company, $branch, 4);

        $this->postJson('/api/v1/public/restaurants/chez-leo/reservations', [
            'contact_name' => 'Awa Ndiaye',
            'contact_phone' => '+237690000001',
            'reserved_at' => now()->addDays(2)->setTime(12, 30)->toIso8601String(),
            'covers' => 2,
        ])->assertCreated();

        $count = app(TenantManager::class)->withinTenant(
            $company,
            fn (): int => RestaurantReservation::query()->where('branch_id', $branch->id)->count()
        );

        $this->assertSame(1, $count);
    }
}
