<?php

declare(strict_types=1);

namespace Tests\Feature\Salon;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Auth\Domain\Models\User;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Salon\Domain\Models\Salon;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonHour;
use App\Modules\Salon\Domain\Models\SalonProfile;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * API de la verticale Salon — SALON-003/004/005 (#10240, #10241, #10242).
 *
 * Couvre : vitrine publique, créneaux, réservation sans compte, espace client
 * (isolation stricte : un client ne voit que ses rendez-vous), espace salon
 * (RBAC owner/staff, 403 pour un client), isolation cross-tenant (404).
 */
class SalonApiTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $companyA;

    private Company $companyB;

    private Salon $salonA;

    private Salon $salonB;

    private SalonService $serviceA;

    private SalonStaffMember $staffA;

    private Employee $ownerA;

    private Employee $staffEmployeeA;

    private Employee $lambdaA;

    private User $clientA;

    private User $otherClientA;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $companyA */
        $companyA = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salon' => true],
        ]);
        $this->companyA = $companyA;

        /** @var Company $companyB */
        $companyB = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salon' => true],
        ]);
        $this->companyB = $companyB;

        $this->salonA = $this->makeSalon($companyA, 'atelier-a', 'Atelier A');
        $this->salonB = $this->makeSalon($companyB, 'atelier-b', 'Atelier B');

        $this->serviceA = $this->makeService($companyA, 'Coupe', 60, 4500);
        $this->makeService($companyB, 'Coupe B', 60, 5000);

        $this->staffA = $this->makeStaff($companyA, 'Léa');
        $this->makeStaff($companyB, 'Inès');

        $this->ownerA = $this->makeEmployee($companyA, SalonProfile::ROLE_OWNER, 'Gérante');
        $this->staffEmployeeA = $this->makeEmployee($companyA, SalonProfile::ROLE_STAFF, 'Coiffeuse');
        $this->lambdaA = Employee::factory()->create(['company_id' => $companyA->id]);

        $this->clientA = $this->makeClient($companyA, 'Camille Client');
        $this->otherClientA = $this->makeClient($companyA, 'Sofia Autre');
    }

    private function makeSalon(Company $company, string $slug, string $name): Salon
    {
        /** @var Salon $salon */
        $salon = Salon::query()->create([
            'company_id' => $company->id,
            'slug' => $slug,
            'name' => $name,
            'timezone' => 'Europe/Paris',
            'currency' => 'EUR',
        ]);

        foreach (range(1, 7) as $weekday) {
            SalonHour::query()->create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'open_min' => 540,
                'close_min' => 720,
                'closed' => false,
            ]);
        }

        return $salon;
    }

    private function makeService(Company $company, string $name, int $duration, int $price): SalonService
    {
        /** @var SalonService $service */
        $service = SalonService::query()->create([
            'company_id' => $company->id,
            'name' => $name,
            'duration_min' => $duration,
            'price_cents' => $price,
            'active' => true,
        ]);

        return $service;
    }

    private function makeStaff(Company $company, string $name): SalonStaffMember
    {
        /** @var SalonStaffMember $staff */
        $staff = SalonStaffMember::query()->create([
            'company_id' => $company->id,
            'name' => $name,
            'active' => true,
        ]);

        return $staff;
    }

    private function makeEmployee(Company $company, string $role, string $name): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create(['company_id' => $company->id]);

        SalonProfile::query()->create([
            'company_id' => $company->id,
            'user_id' => (int) $employee->getAttribute('id'),
            'user_type' => SalonProfile::USER_TYPE_EMPLOYEE,
            'role' => $role,
            'full_name' => $name,
        ]);

        return $employee;
    }

    private function makeClient(Company $company, string $name): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'first_name' => explode(' ', $name)[0],
            'last_name' => explode(' ', $name)[1] ?? 'Client',
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        SalonProfile::query()->create([
            'company_id' => $company->id,
            'user_id' => (int) $user->getAttribute('id'),
            'user_type' => SalonProfile::USER_TYPE_USER,
            'role' => SalonProfile::ROLE_CLIENT,
            'full_name' => $name,
        ]);

        return $user;
    }

    private function nextMonday(): Carbon
    {
        return Carbon::now()->addWeek()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    // ── Public ────────────────────────────────────────────────────────────

    public function test_public_vitrine_is_reachable_without_auth(): void
    {
        $response = $this->getJson('/api/v1/public/salon/atelier-a');

        $response->assertOk()
            ->assertJsonPath('data.salon.name', 'Atelier A')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.staff')
            ->assertJsonCount(7, 'data.hours');

        // Aucune fuite : ni company_id, ni notes.
        $this->assertStringNotContainsString('company_id', $response->getContent());
    }

    public function test_public_vitrine_unknown_slug_is_404(): void
    {
        $this->getJson('/api/v1/public/salon/inconnu')->assertStatus(404);
    }

    public function test_public_availability_returns_slots(): void
    {
        $date = $this->nextMonday()->toDateString();

        $this->getJson("/api/v1/public/salon/atelier-a/availability?service_id={$this->serviceA->id}&date={$date}")
            ->assertOk()
            ->assertJsonCount(9, 'data.slots');
    }

    public function test_public_booking_creates_pending_appointment(): void
    {
        $date = $this->nextMonday();

        $response = $this->postJson('/api/v1/public/salon/atelier-a/appointments', [
            'service_id' => $this->serviceA->id,
            'staff_id' => $this->staffA->id,
            'start_at' => $date->copy()->setTime(10, 0)->toIso8601String(),
            'client_name' => 'Visiteur',
            'client_phone' => '0612345678',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.status', SalonAppointment::STATUS_PENDING);

        $this->assertDatabaseHas('salon_appointments', [
            'company_id' => $this->companyA->id,
            'client_name' => 'Visiteur',
            'status' => SalonAppointment::STATUS_PENDING,
        ]);
    }

    public function test_public_booking_on_taken_slot_is_409(): void
    {
        $date = $this->nextMonday();

        $payload = [
            'service_id' => $this->serviceA->id,
            'staff_id' => $this->staffA->id,
            'start_at' => $date->copy()->setTime(10, 0)->toIso8601String(),
            'client_name' => 'Premier',
        ];

        $this->postJson('/api/v1/public/salon/atelier-a/appointments', $payload)->assertStatus(201);
        $this->postJson('/api/v1/public/salon/atelier-a/appointments', $payload)->assertStatus(409);
    }

    // ── Espace client ─────────────────────────────────────────────────────

    public function test_client_only_sees_own_appointments(): void
    {
        $date = $this->nextMonday();

        $mine = $this->makeAppointment($this->companyA, $this->clientA, $date->copy()->setTime(9, 0));
        $theirs = $this->makeAppointment($this->companyA, $this->otherClientA, $date->copy()->setTime(11, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $response = $this->getJson('/api/v1/salon/me/atelier-a/appointments');
        $response->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $mine->id);

        $ids = array_column($response->json('data'), 'id');
        $this->assertNotContains($theirs->id, $ids);
    }

    public function test_client_cannot_cancel_someone_elses_appointment(): void
    {
        $date = $this->nextMonday();
        $theirs = $this->makeAppointment($this->companyA, $this->otherClientA, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->postJson("/api/v1/salon/me/atelier-a/appointments/{$theirs->id}/cancel")->assertStatus(404);
    }

    public function test_client_can_cancel_own_appointment(): void
    {
        $date = $this->nextMonday();
        $mine = $this->makeAppointment($this->companyA, $this->clientA, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->postJson("/api/v1/salon/me/atelier-a/appointments/{$mine->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', SalonAppointment::STATUS_CANCELLED);
    }

    public function test_client_never_receives_internal_notes(): void
    {
        $date = $this->nextMonday();
        $this->makeAppointment($this->companyA, $this->clientA, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $content = $this->getJson('/api/v1/salon/me/atelier-a/appointments')->getContent();

        $this->assertStringNotContainsString('notes', $content);
        $this->assertStringNotContainsString('client_notes', $content);
    }

    public function test_client_can_update_own_profile(): void
    {
        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->putJson('/api/v1/salon/me/atelier-a/profile', [
            'full_name' => 'Camille Martin',
            'phone' => '0698765432',
        ])->assertOk()->assertJsonPath('data.full_name', 'Camille Martin');
    }

    public function test_client_salons_endpoint_lists_memberships(): void
    {
        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->getJson('/api/v1/salon/me/salons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'atelier-a');
    }

    // ── Espace salon ──────────────────────────────────────────────────────

    public function test_unauthenticated_team_endpoint_is_401(): void
    {
        $this->getJson('/api/v1/salon/dashboard')->assertStatus(401);
    }

    public function test_owner_can_read_dashboard(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->getJson('/api/v1/salon/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['today', 'week', 'new_clients_30d', 'today_appointments', 'upcoming']]);
    }

    public function test_staff_can_read_agenda_but_not_settings(): void
    {
        Sanctum::actingAs($this->staffEmployeeA);

        $this->getJson('/api/v1/salon/agenda')->assertOk();
        $this->getJson('/api/v1/salon/clients')->assertOk();
        $this->getJson('/api/v1/salon/settings')->assertStatus(403);
        $this->getJson('/api/v1/salon/staff')->assertOk();
        $this->postJson('/api/v1/salon/staff', ['name' => 'Nouveau'])->assertStatus(403);
    }

    public function test_employee_without_salon_profile_is_403(): void
    {
        Sanctum::actingAs($this->lambdaA);

        $this->getJson('/api/v1/salon/dashboard')->assertStatus(403);
    }

    public function test_client_guard_cannot_open_team_space(): void
    {
        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->getJson('/api/v1/salon/dashboard')->assertStatus(401);
    }

    public function test_owner_can_create_service_and_staff(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->postJson('/api/v1/salon/services', [
            'name' => 'Brushing',
            'duration_min' => 30,
            'price_cents' => 2500,
        ])->assertStatus(201);

        $this->postJson('/api/v1/salon/staff', ['name' => 'Nadia', 'title' => 'Coiffeuse'])
            ->assertStatus(201);
    }

    public function test_owner_can_add_private_client_note(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->postJson("/api/v1/salon/clients/{$this->clientA->id}/notes", [
            'body' => 'Formule 6.0, sensible au cuir chevelu.',
        ])->assertStatus(201);

        $this->assertDatabaseHas('salon_client_notes', [
            'company_id' => $this->companyA->id,
            'client_user_id' => $this->clientA->id,
        ]);
    }

    public function test_cross_tenant_appointment_is_404(): void
    {
        $date = $this->nextMonday();
        $foreign = $this->makeAppointment($this->companyB, null, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->ownerA);

        $this->postJson("/api/v1/salon/appointments/{$foreign->id}/status", ['status' => 'confirmed'])
            ->assertStatus(404);
    }

    public function test_team_cannot_see_other_tenant_clients(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->getJson("/api/v1/salon/clients/{$this->otherClientA->id}")->assertOk();

        // Un client du salon B n'existe pas pour le salon A.
        $foreignClient = $this->makeClient($this->companyB, 'Client B');
        $this->getJson("/api/v1/salon/clients/{$foreignClient->id}")->assertStatus(404);
    }

    public function test_owner_can_update_hours_and_time_off(): void
    {
        Sanctum::actingAs($this->ownerA);

        $hours = [];
        foreach (range(1, 7) as $weekday) {
            $hours[] = [
                'weekday' => $weekday,
                'open_min' => 600,
                'close_min' => 1140,
                'closed' => $weekday === 7,
            ];
        }

        $this->putJson('/api/v1/salon/hours', ['hours' => $hours])->assertOk();

        $this->postJson('/api/v1/salon/time-off', [
            'start_at' => $this->nextMonday()->setTime(9, 0)->toIso8601String(),
            'end_at' => $this->nextMonday()->setTime(12, 0)->toIso8601String(),
            'reason' => 'Formation',
        ])->assertStatus(201);
    }

    public function test_join_assigns_owner_then_client_roles(): void
    {
        // Salon C vierge : le premier compte rattaché devient gérant.
        /** @var Company $companyC */
        $companyC = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salon' => true],
        ]);
        $this->makeSalon($companyC, 'atelier-c', 'Atelier C');

        /** @var User $first */
        $first = User::query()->create([
            'first_name' => 'Première',
            'last_name' => 'Gérante',
            'email' => 'premiere@example.test',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($first, [], 'user_api');
        $this->postJson('/api/v1/public/salon/atelier-c/join', ['full_name' => 'Première Gérante'])
            ->assertStatus(201)
            ->assertJsonPath('data.role', SalonProfile::ROLE_OWNER);

        /** @var User $second */
        $second = User::query()->create([
            'first_name' => 'Second',
            'last_name' => 'Client',
            'email' => 'second@example.test',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($second, [], 'user_api');
        $this->postJson('/api/v1/public/salon/atelier-c/join', ['full_name' => 'Second Client'])
            ->assertStatus(201)
            ->assertJsonPath('data.role', SalonProfile::ROLE_CLIENT);
    }

    private function makeAppointment(Company $company, ?User $client, Carbon $start): SalonAppointment
    {
        $service = SalonService::query()->where('company_id', $company->id)->firstOrFail();
        $staff = SalonStaffMember::query()->where('company_id', $company->id)->firstOrFail();

        /** @var SalonAppointment $appointment */
        $appointment = SalonAppointment::query()->create([
            'company_id' => $company->id,
            'client_user_id' => $client?->getAttribute('id'),
            'client_name' => $client?->first_name ?? 'Client',
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addMinutes((int) $service->duration_min),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => $service->price_cents,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        return $appointment;
    }
}
