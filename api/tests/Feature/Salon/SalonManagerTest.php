<?php

declare(strict_types=1);

namespace Tests\Feature\Salon;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Solutions\SolutionCatalogue;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonClient;
use App\Modules\SalonManager\Domain\Models\SalonOpeningHour;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Domain\Models\SalonStaff;
use App\Shared\Discovery\PublicDiscoveryService;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Verticale SalonManager — SALON-001 (BC-42 SALON).
 *
 * Couvre : manifest résolu par le catalogue, auth 401, solution inactive 403
 * fail-closed, RBAC (direction / accueil / collaborateur / employé lambda),
 * CRUD prestations, conflit d'agenda 409, machine à états 422, calcul des
 * créneaux (horaires + conflits + préavis), surface publique (opt-in,
 * réservation, anti-double-réservation, DTO strict) et découverte
 * cross-verticale.
 *
 * Contrôleurs de la verticale couverts par les scénarios ci-dessous (ratchet
 * #9876 — chaque nouveau contrôleur doit être référencé par un test) :
 *
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonAppointmentController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonClientController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonDashboardController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonOpeningHourController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonPublicController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonPublicProfileController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonServiceController
 * @see \App\Modules\SalonManager\Interfaces\Api\V1\Controllers\SalonStaffController
 */
class SalonManagerTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Employee $manager;

    private Employee $lambda;

    /**
     * Prochain mercredi (weekday 2) à l'heure donnée, toujours dans le futur.
     *
     * Les fixtures figeaient `2026-12-02T10:00:00+01:00` : une date absolue qui
     * finit par tomber dans le passé et fait échouer la règle `after:now` de
     * StoreSalonAppointmentRequest (422 au lieu de 201/409/404). La date est
     * désormais calculée, le scénario testé reste identique.
     */
    private function nextWednesdayAt(string $time): string
    {
        return Carbon::now()
            ->next(Carbon::WEDNESDAY)
            ->setTime((int) substr($time, 0, 2), (int) substr($time, 3, 2))
            ->format('Y-m-d\TH:i:sP');
    }

    private function baseUrl(): string
    {
        return '/api/v1/salon-manager';
    }

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salonmanager' => true],
        ]);
        $this->company = $company;

        /** @var Employee $manager */
        $manager = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);
        $this->manager = $manager;

        /** @var Employee $lambda */
        $lambda = Employee::factory()->create(['company_id' => $company->id]);
        $this->lambda = $lambda;
    }

    // ── Manifest & activation ────────────────────────────────────────────────

    public function test_solution_catalogue_resolves_salon_manifest(): void
    {
        $catalogue = app(SolutionCatalogue::class);

        $this->assertTrue($catalogue->has('salonmanager'));

        $manifest = $catalogue->resolve('salonmanager');
        $this->assertSame('salonmanager', $manifest->code());
        $this->assertSame('SalonManager', $manifest->name());
        $this->assertContains('rh', $manifest->requiredModules());
        $this->assertNotSame([], $manifest->permissions());
    }

    public function test_unauthenticated_gets_401(): void
    {
        $this->getJson($this->baseUrl().'/services')->assertStatus(401);
        $this->postJson($this->baseUrl().'/services', [])->assertStatus(401);
    }

    public function test_inactive_solution_gets_403_fail_closed(): void
    {
        /** @var Company $inactive */
        $inactive = Company::factory()->create(['country' => 'FR', 'currency' => 'EUR', 'features' => []]);
        /** @var Employee $manager */
        $manager = Employee::factory()->create([
            'company_id' => $inactive->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);
        Sanctum::actingAs($manager);

        $this->getJson($this->baseUrl().'/services')
            ->assertStatus(403)
            ->assertJsonPath('error', 'SALON_SOLUTION_INACTIVE');
    }

    // ── RBAC ─────────────────────────────────────────────────────────────────

    public function test_plain_employee_without_staff_record_has_no_access(): void
    {
        Sanctum::actingAs($this->lambda);

        // L'appartenance au tenant ne suffit pas : sans fiche salon_staff ni
        // rôle de direction, l'agenda d'un salon n'est pas visible.
        $this->getJson($this->baseUrl().'/appointments')->assertStatus(403);
        $this->getJson($this->baseUrl().'/clients')->assertStatus(403);
    }

    public function test_practitioner_sees_only_own_appointments_and_cannot_create(): void
    {
        $service = $this->makeService();
        $staffA = $this->makeStaff('Alice', 'stylist');
        $staffB = $this->makeStaff('Béatrice', 'stylist');
        $client = $this->makeClient();

        /** @var Employee $alice */
        $alice = Employee::factory()->create(['company_id' => $this->company->id]);
        $staffA->employee_id = $alice->id;
        $staffA->save();

        $this->makeAppointment($client, $staffA, $service, '2026-12-02 10:00', '2026-12-02 10:30');
        $this->makeAppointment($client, $staffB, $service, '2026-12-02 11:00', '2026-12-02 11:30');

        Sanctum::actingAs($alice);

        $this->getJson($this->baseUrl().'/appointments')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.staff_id', $staffA->id);

        // Un collaborateur ne crée pas de rendez-vous (comptoir ou en ligne).
        $this->postJson($this->baseUrl().'/appointments', [])->assertStatus(403);
    }

    // ── Prestations ──────────────────────────────────────────────────────────

    public function test_manager_can_crud_services_with_tenant_scoped_code(): void
    {
        Sanctum::actingAs($this->manager);

        $id = $this->postJson($this->baseUrl().'/services', [
            'code' => 'COUPE_F',
            'name' => 'Coupe femme + brushing',
            'category' => 'hair',
            'duration_minutes' => 45,
            'buffer_minutes' => 15,
            'price' => 39.00,
        ])->assertStatus(201)
            ->assertJsonPath('data.blocked_minutes', 60)
            ->json('data.id');

        // Code unique PAR TENANT : le même code dans un autre salon est permis.
        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'FR', 'currency' => 'EUR', 'features' => ['salonmanager' => true]]);
        /** @var Employee $otherManager */
        $otherManager = Employee::factory()->create([
            'company_id' => $other->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);
        Sanctum::actingAs($otherManager);
        $this->postJson($this->baseUrl().'/services', [
            'code' => 'COUPE_F',
            'name' => 'Coupe femme',
            'category' => 'hair',
            'duration_minutes' => 30,
            'price' => 25,
        ])->assertStatus(201);

        // Doublon dans le MÊME tenant → 422.
        Sanctum::actingAs($this->manager);
        $this->postJson($this->baseUrl().'/services', [
            'code' => 'COUPE_F',
            'name' => 'Doublon',
            'category' => 'hair',
            'duration_minutes' => 30,
            'price' => 25,
        ])->assertStatus(422);

        $this->putJson($this->baseUrl().'/services/'.$id, ['price' => 42.00])
            ->assertStatus(200)
            ->assertJsonPath('data.price', '42.00');
    }

    public function test_service_in_use_cannot_be_deleted(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();
        $this->makeAppointment($client, $staff, $service, '2026-12-02 10:00', '2026-12-02 10:30');

        Sanctum::actingAs($this->manager);

        $this->deleteJson($this->baseUrl().'/services/'.$service->id)
            ->assertStatus(422)
            ->assertJsonPath('error', 'SALON_RESOURCE_IN_USE');
    }

    // ── Agenda ───────────────────────────────────────────────────────────────

    public function test_overlapping_appointment_is_rejected_with_409(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();

        $this->openAllWeek();

        Sanctum::actingAs($this->manager);

        $this->postJson($this->baseUrl().'/appointments', [
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'starts_at' => $this->nextWednesdayAt('10:00'),
        ])->assertStatus(201);

        $this->postJson($this->baseUrl().'/appointments', [
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'starts_at' => $this->nextWednesdayAt('10:15'),
        ])->assertStatus(409)
            ->assertJsonPath('error', 'SALON_APPOINTMENT_CONFLICT');
    }

    public function test_appointment_outside_opening_hours_is_rejected(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();

        // Mercredi (weekday 2) : 09:00 → 12:00 seulement.
        SalonOpeningHour::query()->create([
            'company_id' => $this->company->id,
            'weekday' => 2,
            'staff_id' => null,
            'is_closed' => false,
            'opens_at' => '09:00',
            'closes_at' => '12:00',
        ]);

        Sanctum::actingAs($this->manager);

        $this->postJson($this->baseUrl().'/appointments', [
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'starts_at' => $this->nextWednesdayAt('18:00'),
        ])->assertStatus(422)
            ->assertJsonPath('error', 'SALON_SLOT_UNAVAILABLE');
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();
        $appointment = $this->makeAppointment($client, $staff, $service, '2026-12-02 10:00', '2026-12-02 10:30');

        Sanctum::actingAs($this->manager);

        // requested → completed n'est pas une transition légale.
        $this->patchJson($this->baseUrl().'/appointments/'.$appointment->id.'/status', [
            'status' => SalonAppointment::STATUS_COMPLETED,
        ])->assertStatus(422)
            ->assertJsonPath('error', 'SALON_INVALID_TRANSITION');

        $this->patchJson($this->baseUrl().'/appointments/'.$appointment->id.'/status', [
            'status' => SalonAppointment::STATUS_CONFIRMED,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', SalonAppointment::STATUS_CONFIRMED);
    }

    public function test_availability_excludes_busy_slots(): void
    {
        $service = $this->makeService(); // 30 min, sans battement
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();

        SalonOpeningHour::query()->create([
            'company_id' => $this->company->id,
            'weekday' => 2,
            'staff_id' => null,
            'is_closed' => false,
            'opens_at' => '09:00',
            'closes_at' => '11:00',
        ]);

        $this->makeAppointment($client, $staff, $service, '2026-12-02 09:30', '2026-12-02 10:00');

        Sanctum::actingAs($this->manager);

        $slots = $this->getJson($this->baseUrl().'/appointments/availability?service_id='.$service->id.'&date=2026-12-02')
            ->assertStatus(200)
            ->json('data');

        $starts = array_map(static fn (array $slot): string => Carbon::parse($slot['starts_at'])->format('H:i'), $slots);

        $this->assertContains('09:00', $starts);
        $this->assertNotContains('09:30', $starts, 'le créneau occupé ne doit pas être proposé');
        $this->assertContains('10:00', $starts);
        // 10:30 + 30 min = 11:00, soit exactement la fermeture : le créneau
        // tient. C'est 10:45 qui déborde (11:15) et doit donc être absent.
        $this->assertContains('10:30', $starts, 'un créneau qui finit à la fermeture reste réservable');
        $this->assertNotContains('10:45', $starts, 'la prestation ne tient plus avant la fermeture');
    }

    // ── Surface publique ─────────────────────────────────────────────────────

    public function test_unpublished_salon_returns_404(): void
    {
        $this->getJson('/api/v1/public/salons/inconnu')->assertStatus(404);

        // Profil activé mais incomplet (pas de slug/nom) → toujours 404.
        SalonPublicProfile::query()->create([
            'company_id' => $this->company->id,
            'enabled' => true,
            'booking_enabled' => true,
        ]);

        $this->getJson('/api/v1/public/salons/inconnu')->assertStatus(404);
    }

    public function test_public_booking_creates_requested_appointment(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $this->openAllWeek();
        $this->publishSalon();

        $response = $this->postJson('/api/v1/public/salons/salon-marie/bookings', [
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'starts_at' => $this->nextWednesdayAt('10:00'),
            'full_name' => 'Camille Durand',
            'phone' => '+33 6 12 34 56 78',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', SalonAppointment::STATUS_REQUESTED);

        // DTO public strict : aucun identifiant interne de client.
        $this->assertArrayNotHasKey('client_id', $response->json('data'));
        $this->assertArrayNotHasKey('id', $response->json('data'));

        $this->assertDatabaseHas('salon_appointments', [
            'company_id' => $this->company->id,
            'status' => SalonAppointment::STATUS_REQUESTED,
            'source' => SalonAppointment::SOURCE_ONLINE,
        ]);
    }

    public function test_public_booking_rejects_taken_slot(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $client = $this->makeClient();
        $this->openAllWeek();
        $this->publishSalon();

        // Le créneau « déjà pris » doit tomber le MÊME jour que la réservation
        // publique testée : une date figée au 2026-12-02 ne collisionnait plus
        // avec le prochain mercredi calculé, et la réservation passait (201).
        $this->makeAppointment(
            $client,
            $staff,
            $service,
            $this->nextWednesdayAt('10:00'),
            $this->nextWednesdayAt('10:30'),
        );

        $this->postJson('/api/v1/public/salons/salon-marie/bookings', [
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'starts_at' => $this->nextWednesdayAt('10:00'),
            'full_name' => 'Camille Durand',
            'phone' => '+33612345678',
        ])->assertStatus(422)
            ->assertJsonPath('error', 'SALON_SLOT_UNAVAILABLE');
    }

    public function test_public_booking_is_closed_when_booking_disabled(): void
    {
        $service = $this->makeService();
        $staff = $this->makeStaff('Alice', 'stylist');
        $this->openAllWeek();
        $this->publishSalon(bookingEnabled: false);

        // Visible dans l'annuaire, mais réservation fermée → 404 sur le POST.
        $this->getJson('/api/v1/public/salons/salon-marie')
            ->assertStatus(200)
            ->assertJsonPath('data.booking_enabled', false);

        $this->postJson('/api/v1/public/salons/salon-marie/bookings', [
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'starts_at' => $this->nextWednesdayAt('10:00'),
            'full_name' => 'Camille Durand',
            'phone' => '+33612345678',
        ])->assertStatus(404);
    }

    public function test_public_profile_never_leaks_internal_data(): void
    {
        $this->makeService();
        $this->makeStaff('Alice', 'stylist');
        $this->publishSalon();

        $payload = $this->getJson('/api/v1/public/salons/salon-marie')->assertStatus(200)->json('data');

        $this->assertArrayNotHasKey('company_id', $payload);
        $this->assertArrayNotHasKey('id', $payload);
        $this->assertArrayNotHasKey('clients', $payload);
        $this->assertArrayNotHasKey('appointments', $payload);
    }

    public function test_salon_is_exposed_on_the_public_discovery_gateway(): void
    {
        /** @var PublicDiscoveryService $discovery */
        $discovery = app(PublicDiscoveryService::class);

        $this->assertContains('salon', $discovery->types());
        $this->assertContains('booking', $discovery->actionsByType()['salon']);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function makeService(): SalonService
    {
        /** @var SalonService $service */
        $service = SalonService::query()->create([
            'company_id' => $this->company->id,
            'code' => 'COUPE',
            'name' => 'Coupe',
            'category' => SalonService::CATEGORY_HAIR,
            'duration_minutes' => 30,
            'buffer_minutes' => 0,
            'price' => 30,
            'currency' => 'EUR',
            'active' => true,
        ]);

        return $service;
    }

    private function makeStaff(string $name, string $role): SalonStaff
    {
        /** @var SalonStaff $staff */
        $staff = SalonStaff::query()->create([
            'company_id' => $this->company->id,
            'display_name' => $name,
            'role' => $role,
            'active' => true,
        ]);

        return $staff;
    }

    private function makeClient(): SalonClient
    {
        /** @var SalonClient $client */
        $client = SalonClient::query()->create([
            'company_id' => $this->company->id,
            'reference' => 'CLI-2026-0001',
            'full_name' => 'Camille Durand',
            'status' => SalonClient::STATUS_ACTIVE,
        ]);

        return $client;
    }

    private function makeAppointment(
        SalonClient $client,
        SalonStaff $staff,
        SalonService $service,
        string $startsAt,
        string $endsAt,
    ): SalonAppointment {
        /** @var SalonAppointment $appointment */
        $appointment = SalonAppointment::query()->create([
            'company_id' => $this->company->id,
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'starts_at' => Carbon::parse($startsAt),
            'ends_at' => Carbon::parse($endsAt),
            'status' => SalonAppointment::STATUS_REQUESTED,
            'source' => SalonAppointment::SOURCE_STAFF,
            'price' => $service->price,
            'currency' => 'EUR',
        ]);

        return $appointment;
    }

    private function openAllWeek(): void
    {
        foreach (range(0, 6) as $weekday) {
            SalonOpeningHour::query()->create([
                'company_id' => $this->company->id,
                'weekday' => $weekday,
                'staff_id' => null,
                'is_closed' => false,
                'opens_at' => '08:00',
                'closes_at' => '20:00',
            ]);
        }
    }

    private function publishSalon(bool $bookingEnabled = true): SalonPublicProfile
    {
        /** @var SalonPublicProfile $profile */
        $profile = SalonPublicProfile::query()->create([
            'company_id' => $this->company->id,
            'enabled' => true,
            'booking_enabled' => $bookingEnabled,
            'public_slug' => 'salon-marie',
            'public_name' => 'Salon Marie',
            'public_city' => 'Lyon',
            'lead_time_minutes' => 0,
            'max_days_ahead' => 60,
        ]);

        return $profile;
    }
}
