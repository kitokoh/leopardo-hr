<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Enums\AdvertStatus;
use App\Modules\TravelAgency\Domain\Models\TravelAdvert;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertPosition;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertPrice;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertType;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-907/908 (#6110/#6111) — Cycle de vie des annonces.
 *
 * Prix calculé serveur ; vitrine publique = annonces VISIBLES uniquement
 * (payée + validée + non expirée) ; les rôles gestion voient en plus toutes
 * les annonces du tenant sur `GET /travel/adverts` (mode gestion, TRAVEL-911)
 * et sur `GET /travel/adverts/manage` (TRAVEL-914/#6422) ; expiration par
 * commande et renouvellement (nouveau paiement).
 *
 * #7420 — décision de contrat : `/adverts` conserve son mode gestion pour les
 * rôles gestion (comportement documenté depuis TRAVEL-911), `/adverts/manage`
 * restant la surface de modération dédiée (TRAVEL-914). Les tests de visibilité
 * ci-dessous exercent donc la vitrine publique avec un acteur NON gestion —
 * auparavant ils interrogeaient le mode gestion avec un manager et attendaient
 * l'inverse du contrat.
 */
class TravelAdvertApiTest extends TestCase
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

    /**
     * Acteur NON gestion (employé simple) : c'est la vitrine publique des
     * annonces qui est évaluée avec ce profil.
     */
    private function actingEmployee(): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $this->company->id,
            'role' => 'employee',
            'manager_role' => null,
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    /**
     * @return array{type: TravelAdvertType, position: TravelAdvertPosition, price: TravelAdvertPrice}
     */
    private function seedPricing(int $imagePrice = 5000, int $charPrice = 100): array
    {
        return $this->tenants->withinTenant($this->company, function () use ($imagePrice, $charPrice): array {
            $type = TravelAdvertType::factory()->create();
            $position = TravelAdvertPosition::factory()->create();
            $price = TravelAdvertPrice::factory()->create([
                'advert_type_id' => $type->id,
                'advert_position_id' => $position->id,
                'price_per_image_minor' => $imagePrice,
                'price_per_character_minor' => $charPrice,
            ]);

            return ['type' => $type, 'position' => $position, 'price' => $price];
        });
    }

    public function test_submit_computes_price_server_side(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing(imagePrice: 5000, charPrice: 100);

        // 10 caractères × 100 + 1 image × 5000 = 6000 (unités mineures).
        $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'Vente de billets Douala-Yaoundé',
            'content' => str_repeat('a', 10),
            'image_asset_id' => 7,
            'validity_days' => 15,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.price_minor', 6000)
            ->assertJsonPath('data.currency', 'XAF');

        $advert = TravelAdvert::query()->firstOrFail();
        self::assertSame(AdvertStatus::SUBMITTED, $advert->status);
    }

    public function test_submit_rejects_unknown_pricing(): void
    {
        $this->actingManager();
        $foreign = $this->tenants->withinTenant($this->company, function (): array {
            return [TravelAdvertType::factory()->create()->id, TravelAdvertPosition::factory()->create()->id];
        });

        // Aucune grille pour ce couple type/position → 422.
        $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $foreign[0],
            'advert_position_id' => $foreign[1],
            'title' => 'Sans grille',
            'content' => 'Contenu',
        ])->assertStatus(422);
    }

    public function test_advert_visible_only_after_payment_and_validation(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $created = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'Annonce à valider',
            'content' => 'Contenu annonce',
        ])->assertStatus(201)->json('data');

        $id = $created['id'];

        // La vitrine publique (acteur non gestion) n'expose rien avant paiement
        // ET validation (#7420 : le manager, lui, voit toutes les annonces).
        $this->actingEmployee();
        $this->getJson('/api/v1/travel/adverts')->assertOk()->assertJsonMissing(['id' => $id]);

        // Payée mais pas validée → toujours invisible.
        $this->actingManager();
        $this->postJson("/api/v1/travel/adverts/{$id}/pay")->assertOk();
        $this->actingEmployee();
        $this->getJson('/api/v1/travel/adverts')->assertOk()->assertJsonMissing(['id' => $id]);

        // Validée → visible.
        $this->actingManager();
        $this->postJson("/api/v1/travel/adverts/{$id}/validate")->assertOk();
        $this->actingEmployee();
        $this->getJson('/api/v1/travel/adverts')->assertOk()->assertJsonFragment(['id' => $id]);
    }

    public function test_validate_requires_paid_state(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $id = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'Non payée',
            'content' => 'Contenu',
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/travel/adverts/{$id}/validate")->assertStatus(422);
    }

    public function test_rejection_requires_reason_and_hides_advert(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $id = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'À rejeter',
            'content' => 'Contenu',
        ])->assertStatus(201)->json('data.id');

        // Le motif est obligatoire.
        $this->postJson("/api/v1/travel/adverts/{$id}/reject")->assertStatus(422);

        $this->postJson("/api/v1/travel/adverts/{$id}/reject", ['reason' => 'Contenu non conforme'])
            ->assertStatus(200);

        $advert = TravelAdvert::query()->findOrFail($id);
        self::assertSame(AdvertStatus::REJECTED, $advert->status);
        self::assertSame('Contenu non conforme', $advert->rejected_reason);

        // Une annonce rejetée reste invisible sur la vitrine publique.
        $this->actingEmployee();
        $this->getJson('/api/v1/travel/adverts')->assertOk()->assertJsonMissing(['id' => $id]);
    }

    public function test_expired_advert_becomes_invisible(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $id = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'Expirera vite',
            'content' => 'Contenu',
            'validity_days' => 1,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/travel/adverts/{$id}/pay")->assertOk();
        $this->postJson("/api/v1/travel/adverts/{$id}/validate")->assertOk();

        // Expiration forcée (le job passe sur expires_at ≤ now).
        $this->tenants->withinTenant($this->company, function () use ($id): void {
            TravelAdvert::query()->whereKey($id)->update(['expires_at' => now()->subMinute()]);
        });

        Artisan::call('travel:expire-adverts', ['--company' => (string) $this->company->id]);

        $advert = TravelAdvert::query()->findOrFail($id);
        self::assertSame(AdvertStatus::EXPIRED, $advert->status);

        $this->actingEmployee();
        $this->getJson('/api/v1/travel/adverts')->assertOk()->assertJsonMissing(['id' => $id]);
    }

    public function test_public_index_paginates_visible_adverts_stably_and_scopes_tenant(): void
    {
        $ids = [];
        $this->tenants->withinTenant($this->company, function () use (&$ids): void {
            foreach (range(1, 65) as $number) {
                $advert = TravelAdvert::factory()->create([
                    'title' => 'Annonce visible '.$number,
                    'status' => AdvertStatus::VALIDATED->value,
                    'paid_at' => now(),
                    'expires_at' => now()->addDays(5),
                ]);
                $ids[] = (int) $advert->id;
            }

            TravelAdvert::factory()->create(['status' => AdvertStatus::DRAFT->value]);
            TravelAdvert::factory()->create([
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->subMinute(),
            ]);
        });

        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelAdvert::factory()->create([
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->addDays(5),
            ]);
        });

        $this->actingEmployee();
        $received = [];
        for ($page = 1; $page <= 4; $page++) {
            $response = $this->getJson('/api/v1/travel/adverts?per_page=20&page='.$page)->assertOk();
            $this->assertSame($page, $response->json('meta.current_page'));
            $this->assertSame(4, $response->json('meta.last_page'));
            $this->assertSame(20, $response->json('meta.per_page'));
            $this->assertSame(65, $response->json('meta.total'));
            $received = array_merge($received, array_column($response->json('data'), 'id'));
        }

        $this->assertSame(array_reverse($ids), $received);
    }

    public function test_manager_advert_indexes_paginate_all_rows_in_stable_order(): void
    {
        $ids = [];
        $this->tenants->withinTenant($this->company, function () use (&$ids): void {
            foreach (range(1, 65) as $number) {
                $advert = TravelAdvert::factory()->create([
                    'title' => 'Annonce gestion '.$number,
                    'status' => $number % 2 === 0 ? AdvertStatus::DRAFT->value : AdvertStatus::SUBMITTED->value,
                ]);
                $ids[] = (int) $advert->id;
            }
        });

        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelAdvert::factory()->create(['status' => AdvertStatus::DRAFT->value]);
        });

        $this->actingManager();
        foreach (['/api/v1/travel/adverts', '/api/v1/travel/adverts/manage'] as $path) {
            $received = [];
            for ($page = 1; $page <= 4; $page++) {
                $response = $this->getJson($path.'?per_page=20&page='.$page)->assertOk();
                $this->assertSame($page, $response->json('meta.current_page'));
                $this->assertSame(4, $response->json('meta.last_page'));
                $this->assertSame(20, $response->json('meta.per_page'));
                $this->assertSame(65, $response->json('meta.total'));
                $received = array_merge($received, array_column($response->json('data'), 'id'));
            }
            $this->assertSame(array_reverse($ids), $received);
        }
    }

    public function test_renewal_pays_again_and_extends_expiry(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $id = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'À renouveler',
            'content' => 'Contenu',
            'validity_days' => 10,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/travel/adverts/{$id}/pay")->assertOk();
        $this->postJson("/api/v1/travel/adverts/{$id}/validate")->assertOk();

        $firstExpiry = TravelAdvert::query()->findOrFail($id)->expires_at;

        // Le renouvellement a lieu plus tard (temps contrôlé) : l'expiration est
        // strictement prolongée.
        $this->travel(1)->hours();
        $this->postJson("/api/v1/travel/adverts/{$id}/renew")->assertOk();

        $advert = TravelAdvert::query()->findOrFail($id);
        self::assertSame(AdvertStatus::PAID, $advert->status, 'renouvellement = nouveau paiement');
        self::assertGreaterThan($firstExpiry->timestamp, $advert->expires_at->timestamp, 'expiration prolongée');
    }

    public function test_renewal_is_idempotent(): void
    {
        $this->actingManager();
        ['type' => $type, 'position' => $position] = $this->seedPricing();

        $id = $this->postJson('/api/v1/travel/adverts', [
            'advert_type_id' => $type->id,
            'advert_position_id' => $position->id,
            'title' => 'Renouvellement idempotent',
            'content' => 'Contenu',
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/travel/adverts/{$id}/renew")->assertStatus(422); // soumise, non renouvelable

        $this->postJson("/api/v1/travel/adverts/{$id}/pay")->assertOk();
        $this->postJson("/api/v1/travel/adverts/{$id}/pay")->assertOk(); // rejeu → idempotent

        self::assertSame(
            1,
            TravelAdvert::query()->whereKey($id)->whereNotNull('payment_reference')->count(),
            'un seul paiement matérialisé',
        );
    }

    public function test_adverts_are_isolated_per_tenant(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce tenant B',
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->addDays(5),
            ]);
        });

        $this->actingManager();

        $this->getJson('/api/v1/travel/adverts')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Annonce tenant B']);
    }

    /* ── TRAVEL-911 (#6416) — mode gestion embarqué dans GET /adverts ── */

    public function test_index_manage_mode_lists_all_statuses_for_manager(): void
    {
        $this->actingManager();
        $this->tenants->withinTenant($this->company, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce draft',
                'status' => AdvertStatus::DRAFT->value,
            ]);
            TravelAdvert::factory()->create([
                'title' => 'Annonce validée',
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->addDays(5),
            ]);
        });

        $this->getJson('/api/v1/travel/adverts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'validated')
            ->assertJsonPath('data.1.status', 'draft');
    }

    public function test_index_manage_mode_filters_by_status(): void
    {
        $this->actingManager();
        $this->tenants->withinTenant($this->company, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce draft',
                'status' => AdvertStatus::DRAFT->value,
            ]);
            TravelAdvert::factory()->create([
                'title' => 'Annonce soumise',
                'status' => AdvertStatus::SUBMITTED->value,
            ]);
        });

        $this->getJson('/api/v1/travel/adverts?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Annonce draft');
    }

    public function test_index_public_mode_hides_non_visible_for_employee(): void
    {
        $this->actingEmployee();

        $this->tenants->withinTenant($this->company, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce draft cachée',
                'status' => AdvertStatus::DRAFT->value,
            ]);
            TravelAdvert::factory()->create([
                'title' => 'Annonce visible',
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->addDays(5),
            ]);
        });

        // Le mode gestion est réservé aux rôles gestion : le filtre `status` est
        // ignoré et seules les annonces visibles sont renvoyées.
        $this->getJson('/api/v1/travel/adverts?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Annonce visible');
    }

    public function test_index_manage_mode_is_isolated_per_tenant(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce tenant B',
                'status' => AdvertStatus::DRAFT->value,
            ]);
        });

        $this->actingManager();

        $this->getJson('/api/v1/travel/adverts')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Annonce tenant B']);
    }

    /* ── TRAVEL-914 (#6422) — GET /adverts/manage (liste admin) ── */

    public function test_manage_index_lists_all_statuses_for_manager(): void
    {
        $this->actingManager();
        $this->tenants->withinTenant($this->company, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce draft',
                'status' => AdvertStatus::DRAFT->value,
            ]);
            TravelAdvert::factory()->create([
                'title' => 'Annonce validée',
                'status' => AdvertStatus::VALIDATED->value,
                'paid_at' => now(),
                'expires_at' => now()->addDays(5),
            ]);
        });

        $this->getJson('/api/v1/travel/adverts/manage')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'validated')
            ->assertJsonPath('data.1.status', 'draft');
    }

    public function test_manage_index_filters_by_status(): void
    {
        $this->actingManager();
        $this->tenants->withinTenant($this->company, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce draft',
                'status' => AdvertStatus::DRAFT->value,
            ]);
            TravelAdvert::factory()->create([
                'title' => 'Annonce soumise',
                'status' => AdvertStatus::SUBMITTED->value,
            ]);
        });

        $this->getJson('/api/v1/travel/adverts/manage?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Annonce draft');
    }

    public function test_manage_index_requires_manager_role(): void
    {
        $this->actingEmployee();

        $this->getJson('/api/v1/travel/adverts/manage')->assertStatus(403);
    }

    public function test_manage_index_is_isolated_per_tenant(): void
    {
        /** @var Company $companyB */
        $companyB = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->tenants->withinTenant($companyB, function (): void {
            TravelAdvert::factory()->create([
                'title' => 'Annonce tenant B',
                'status' => AdvertStatus::DRAFT->value,
            ]);
        });

        $this->actingManager();

        $this->getJson('/api/v1/travel/adverts/manage')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Annonce tenant B']);
    }
}
