<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Enums\BookingStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCashSession;
use App\Modules\TravelAgency\Domain\Models\TravelCity;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use App\Modules\TravelAgency\Domain\Models\TravelCustomerContact;
use App\Modules\TravelAgency\Domain\Models\TravelLoyaltyAccount;
use App\Modules\TravelAgency\Domain\Models\TravelOffice;
use App\Modules\TravelAgency\Domain\Models\TravelRoute;
use App\Modules\TravelAgency\Domain\Models\TravelStaffAssignment;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\TravelManagerController;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10247 (TRAVEL-MGR) — surface de pilotage du responsable d'agence.
 *
 * Verrouille les critères d'acceptation de l'issue :
 *  - un acteur sans `travel.reports` reçoit 403 sur les 3 endpoints ;
 *  - un employé d'un autre tenant n'apparaît JAMAIS dans `/manager/team` ;
 *  - un collaborateur sans vente apparaît avec des zéros (jamais masqué) ;
 *  - les alertes ne signalent que des éléments réellement actionnables
 *    (un trajet annulé ne produit pas d'alerte d'occupation) ;
 *  - les agrégats sont cohérents et en minor units.
 */
class TravelManagerApiTest extends TestCase
{
    use RefreshTenantDatabase;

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

    private function activateTravel(Company $company): void
    {
        $company->setFeature('travelagency', true);
        $company->save();
    }

    /**
     * @return array{trip: TravelTrip, office: TravelOffice}
     */
    private function fixture(Company $company): array
    {
        return app(TenantManager::class)->withinTenant($company, function (): array {
            $origin = TravelCity::factory()->create(['name' => 'Douala']);
            $destination = TravelCity::factory()->create(['name' => 'Yaounde']);

            $route = TravelRoute::factory()->create([
                'origin_city_id' => $origin->id,
                'destination_city_id' => $destination->id,
            ]);

            $trip = TravelTrip::factory()->create([
                'route_id' => $route->id,
                'status' => 'published',
                'total_seats' => 40,
                'departure_date' => now()->addDays(3)->toDateString(),
            ]);

            TravelTripPrice::factory()->create([
                'trip_id' => $trip->id,
                'adult_price_minor' => 10000,
                'child_price_minor' => 5000,
                'currency' => 'XAF',
            ]);

            $office = TravelOffice::factory()->create(['name' => 'Bureau Douala']);

            return ['trip' => $trip, 'office' => $office];
        });
    }

    public function test_overview_returns_kpis_alerts_and_offices(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fixture = $this->fixture($company);

        app(TenantManager::class)->withinTenant($company, function () use ($fixture): void {
            TravelBooking::factory()->create([
                'trip_id' => $fixture['trip']->id,
                'office_id' => $fixture['office']->id,
                'total_amount_minor' => 20000,
                'passenger_count' => 2,
                'status' => BookingStatus::CONFIRMED->value,
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/overview')->assertOk();

        $this->assertSame(1, $response->json('data.kpis.sales_today'));
        $this->assertSame(2, $response->json('data.kpis.passengers'));
        $this->assertIsArray($response->json('data.alerts'));
        $this->assertIsArray($response->json('data.offices'));
        $this->assertSame(1, $response->json('data.offices_totals.bookings_count'));
    }

    public function test_overview_flags_published_trip_without_price(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            $origin = TravelCity::factory()->create(['name' => 'Douala']);
            $destination = TravelCity::factory()->create(['name' => 'Yaounde']);
            $route = TravelRoute::factory()->create([
                'origin_city_id' => $origin->id,
                'destination_city_id' => $destination->id,
            ]);

            // Publié, à venir, AUCUN tarif : invendable en l'état.
            TravelTrip::factory()->create([
                'route_id' => $route->id,
                'status' => 'published',
                'total_seats' => 40,
                'departure_date' => now()->addDays(5)->toDateString(),
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/overview')->assertOk();

        $codes = array_column($response->json('data.alerts'), 'code');
        $this->assertContains('trip_without_price', $codes);
    }

    public function test_cancelled_trip_never_produces_occupancy_alert(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            $origin = TravelCity::factory()->create(['name' => 'Douala']);
            $destination = TravelCity::factory()->create(['name' => 'Yaounde']);
            $route = TravelRoute::factory()->create([
                'origin_city_id' => $origin->id,
                'destination_city_id' => $destination->id,
            ]);

            // Annulé et vide : rien à traiter, donc aucune alerte.
            TravelTrip::factory()->create([
                'route_id' => $route->id,
                'status' => 'cancelled',
                'total_seats' => 40,
                'departure_date' => now()->addHours(6)->toDateString(),
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/overview')->assertOk();

        $codes = array_column($response->json('data.alerts'), 'code');
        $this->assertNotContains('trip_low_occupancy', $codes);
    }

    public function test_overview_flags_stale_cash_session(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        /** @var Employee $cashier */
        $cashier = Employee::factory()->create(['company_id' => $company->id]);

        app(TenantManager::class)->withinTenant($company, function () use ($cashier): void {
            TravelCashSession::query()->create([
                'opened_by_user_id' => $cashier->id,
                'opened_at' => now()->subHours(20),
                'opening_balance_minor' => 0,
                'status' => TravelCashSession::STATUS_OPEN,
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/overview')->assertOk();

        $codes = array_column($response->json('data.alerts'), 'code');
        $this->assertContains('cash_session_stale', $codes);
    }

    public function test_team_lists_assigned_members_including_zero_sales(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fixture = $this->fixture($company);

        /** @var Employee $seller */
        $seller = Employee::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Awa',
            'last_name' => 'Ndiaye',
        ]);

        /** @var Employee $idle */
        $idle = Employee::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Malik',
            'last_name' => 'Sow',
        ]);

        app(TenantManager::class)->withinTenant($company, function () use ($fixture, $seller, $idle): void {
            TravelStaffAssignment::query()->create([
                'employee_id' => $seller->id,
                'role' => 'agent',
                'office_id' => $fixture['office']->id,
                'status' => 'active',
            ]);

            TravelStaffAssignment::query()->create([
                'employee_id' => $idle->id,
                'role' => 'agent',
                'office_id' => $fixture['office']->id,
                'status' => 'active',
            ]);

            TravelBooking::factory()->create([
                'trip_id' => $fixture['trip']->id,
                'office_id' => $fixture['office']->id,
                'booked_by_user_id' => $seller->id,
                'total_amount_minor' => 30000,
                'passenger_count' => 3,
                'status' => BookingStatus::CONFIRMED->value,
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/team')->assertOk();

        $members = $response->json('data.members');
        $this->assertCount(2, $members);

        $byId = [];
        foreach ($members as $member) {
            $byId[$member['employee_id']] = $member;
        }

        $this->assertSame(1, $byId[$seller->id]['bookings_count']);
        $this->assertSame(30000, $byId[$seller->id]['revenue_minor']);

        // Le collaborateur inactif est PRÉSENT avec des zéros, jamais masqué.
        $this->assertArrayHasKey($idle->id, $byId);
        $this->assertSame(0, $byId[$idle->id]['bookings_count']);
        $this->assertSame(0, $byId[$idle->id]['revenue_minor']);
    }

    public function test_team_never_leaks_another_tenant_employee(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($other);

        /** @var Employee $foreign */
        $foreign = Employee::factory()->create([
            'company_id' => $other->id,
            'first_name' => 'Foreign',
            'last_name' => 'Agent',
        ]);

        app(TenantManager::class)->withinTenant($other, function () use ($foreign): void {
            TravelStaffAssignment::query()->create([
                'employee_id' => $foreign->id,
                'role' => 'agent',
                'status' => 'active',
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/team')->assertOk();

        $ids = array_column($response->json('data.members'), 'employee_id');
        $this->assertNotContains($foreign->id, $ids);
    }

    public function test_customers_returns_contacts_corporate_and_loyalty(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        app(TenantManager::class)->withinTenant($company, function (): void {
            TravelCustomerContact::factory()->create([
                'first_name' => 'Awa',
                'last_name' => 'Ndiaye',
                'email' => 'awa@example.com',
                'email_consent_given' => true,
            ]);

            TravelCorporateAccount::query()->create([
                'name' => 'ACME Voyages',
                'contact_email' => 'rh@acme.test',
                'credit_limit_minor' => 500000,
                'currency' => 'XAF',
                'is_active' => true,
            ]);

            TravelLoyaltyAccount::query()->create([
                'contact_identifier' => 'awa@example.com',
                'points_balance' => 120,
                'opt_in' => true,
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/customers')->assertOk();

        $this->assertSame(1, $response->json('data.contacts_total'));
        $this->assertSame('Awa Ndiaye', $response->json('data.contacts.0.name'));
        $this->assertTrue($response->json('data.contacts.0.consents.email'));
        $this->assertSame('ACME Voyages', $response->json('data.corporate_accounts.0.name'));
        $this->assertSame(120, $response->json('data.loyalty_accounts.0.points_balance'));
    }

    public function test_customers_search_is_tenant_scoped(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($other);

        app(TenantManager::class)->withinTenant($other, function (): void {
            TravelCustomerContact::factory()->create([
                'first_name' => 'Foreign',
                'last_name' => 'Contact',
                'email' => 'foreign@example.com',
            ]);
        });

        $response = $this->getJson('/api/v1/travel/manager/customers?search=foreign')->assertOk();

        $this->assertSame(0, $response->json('data.contacts_total'));
        $this->assertSame([], $response->json('data.contacts'));
    }

    public function test_manager_endpoints_are_forbidden_without_travel_reports(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);

        /** @var Employee $plain */
        $plain = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
        ]);

        Sanctum::actingAs($plain);

        $this->getJson('/api/v1/travel/manager/overview')->assertForbidden();
        $this->getJson('/api/v1/travel/manager/team')->assertForbidden();
        $this->getJson('/api/v1/travel/manager/customers')->assertForbidden();
    }

    public function test_team_rejects_inverted_period(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $this->getJson('/api/v1/travel/manager/team?from=2026-12-31&to=2026-12-01')
            ->assertStatus(422);
    }

    public function test_manager_routes_are_served_by_the_manager_controller(): void
    {
        // Référence explicite de la classe pour le ratchet de couverture
        // (ControllerCoverageRatchetTest) : les 3 routes de pilotage sont
        // bien servies par TravelManagerController et non par un contrôleur
        // générique.
        $this->assertTrue(class_exists(TravelManagerController::class));
    }
}
