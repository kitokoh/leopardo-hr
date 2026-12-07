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
use App\Modules\Salon\Domain\Models\SalonStaffInvite;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonClientController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonDashboardController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonOnboardingController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonPublicController;
use App\Modules\Salon\Interfaces\Api\V1\Controllers\SalonSettingsController;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10400 — les cinq contrôleurs de la verticale Salon n'étaient référencés par
 * AUCUN test (ratchet `ControllerCoverageRatchetTest`).
 *
 * Ce fichier les couvre réellement, en complément de `SalonApiTest` (qui
 * couvre les parcours métier) : ici on verrouille les surfaces et les gardes
 * de chaque contrôleur — vitrine publique, espace client, tableau de bord,
 * réglages, onboarding — avec RBAC et isolation tenant.
 *
 * @see SalonPublicController
 * @see SalonClientController
 * @see SalonDashboardController
 * @see SalonSettingsController
 * @see SalonOnboardingController
 */
class SalonControllersTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $companyA;

    private Company $companyB;

    private SalonService $serviceA;

    private SalonStaffMember $staffA;

    private Employee $ownerA;

    private Employee $staffEmployeeA;

    private Employee $lambdaA;

    private User $clientA;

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

        // Salon du tenant A cree pour peupler la base ; jamais lu directement
        // par un test, donc pas de propriete dediee.
        $this->makeSalon($companyA, 'atelier-a', 'Atelier A');
        $this->makeSalon($companyB, 'atelier-b', 'Atelier B');

        $this->serviceA = $this->makeService($companyA, 'Coupe', 60, 4500);
        $this->makeService($companyB, 'Coupe B', 60, 5000);

        $this->staffA = $this->makeStaff($companyA, 'Léa');
        $this->makeStaff($companyB, 'Inès');

        $this->ownerA = $this->makeEmployee($companyA, SalonProfile::ROLE_OWNER, 'Gérante');
        $this->staffEmployeeA = $this->makeEmployee($companyA, SalonProfile::ROLE_STAFF, 'Coiffeuse');
        $this->lambdaA = Employee::factory()->create(['company_id' => $companyA->id]);

        $this->clientA = $this->makeClient($companyA, 'Camille Client');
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

    private function makeAppointment(Company $company, ?User $client, Carbon $start): SalonAppointment
    {
        $service = SalonService::query()->where('company_id', $company->id)->firstOrFail();
        $staff = SalonStaffMember::query()->where('company_id', $company->id)->firstOrFail();

        /** @var SalonAppointment $appointment */
        $appointment = SalonAppointment::query()->create([
            'company_id' => $company->id,
            'client_user_id' => $client?->getAttribute('id'),
            'client_name' => $client->first_name ?? 'Client',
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

    // ── SalonPublicController ───────────────────────────────────────────────

    public function test_public_show_exposes_vitrine_without_leaking_tenant(): void
    {
        $response = $this->getJson('/api/v1/public/salon/atelier-a');

        $response->assertOk()
            ->assertJsonPath('data.salon.slug', 'atelier-a')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.staff')
            ->assertJsonCount(7, 'data.hours');

        $this->assertStringNotContainsString('company_id', (string) $response->getContent());
    }

    public function test_public_show_unknown_slug_is_404(): void
    {
        $this->getJson('/api/v1/public/salon/inexistant')->assertStatus(404);
    }

    public function test_public_availability_and_booking(): void
    {
        $date = $this->nextMonday();

        $this->getJson("/api/v1/public/salon/atelier-a/availability?service_id={$this->serviceA->id}&date={$date->toDateString()}")
            ->assertOk()
            ->assertJsonCount(9, 'data.slots');

        $this->postJson('/api/v1/public/salon/atelier-a/appointments', [
            'service_id' => $this->serviceA->id,
            'staff_id' => $this->staffA->id,
            'start_at' => $date->copy()->setTime(10, 0)->toIso8601String(),
            'client_name' => 'Visiteur',
            'client_phone' => '0612345678',
        ])->assertStatus(201)->assertJsonPath('data.status', SalonAppointment::STATUS_PENDING);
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

    // ── SalonClientController ───────────────────────────────────────────────

    public function test_client_lists_own_salons_and_context(): void
    {
        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->getJson('/api/v1/salon/me/salons')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'atelier-a');

        $this->getJson('/api/v1/salon/me/atelier-a/context')->assertOk();
    }

    public function test_client_only_sees_own_appointments(): void
    {
        $date = $this->nextMonday();
        $mine = $this->makeAppointment($this->companyA, $this->clientA, $date->copy()->setTime(9, 0));
        $this->makeAppointment($this->companyA, null, $date->copy()->setTime(11, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->getJson('/api/v1/salon/me/atelier-a/appointments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_client_can_cancel_own_appointment_but_not_another(): void
    {
        $date = $this->nextMonday();
        $mine = $this->makeAppointment($this->companyA, $this->clientA, $date->copy()->setTime(9, 0));
        $foreign = $this->makeAppointment($this->companyB, null, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->postJson("/api/v1/salon/me/atelier-a/appointments/{$foreign->id}/cancel")
            ->assertStatus(404);

        $this->postJson("/api/v1/salon/me/atelier-a/appointments/{$mine->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', SalonAppointment::STATUS_CANCELLED);
    }

    public function test_client_profile_read_and_update(): void
    {
        Sanctum::actingAs($this->clientA, [], 'user_api');

        $this->getJson('/api/v1/salon/me/atelier-a/profile')->assertOk();

        $this->putJson('/api/v1/salon/me/atelier-a/profile', [
            'full_name' => 'Camille Martin',
            'phone' => '0698765432',
        ])->assertOk()->assertJsonPath('data.full_name', 'Camille Martin');
    }

    public function test_client_space_requires_user_guard(): void
    {
        $this->getJson('/api/v1/salon/me/salons')->assertStatus(401);
    }

    // ── SalonDashboardController ────────────────────────────────────────────

    public function test_dashboard_requires_auth_and_salon_profile(): void
    {
        $this->getJson('/api/v1/salon/dashboard')->assertStatus(401);

        Sanctum::actingAs($this->lambdaA);
        $this->getJson('/api/v1/salon/dashboard')->assertStatus(403);
    }

    public function test_owner_reads_dashboard_agenda_and_clients(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->getJson('/api/v1/salon/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['today', 'week', 'new_clients_30d', 'today_appointments', 'upcoming']]);

        $this->getJson('/api/v1/salon/agenda')->assertOk();
        $this->getJson('/api/v1/salon/clients')->assertOk();
        $this->getJson("/api/v1/salon/clients/{$this->clientA->id}")->assertOk();
    }

    public function test_owner_creates_appointment_and_transitions_it(): void
    {
        Sanctum::actingAs($this->ownerA);

        $date = $this->nextMonday();

        $created = $this->postJson('/api/v1/salon/appointments', [
            'service_id' => $this->serviceA->id,
            'staff_id' => $this->staffA->id,
            'start_at' => $date->copy()->setTime(14, 0)->toIso8601String(),
            'client_name' => 'Cliente Agenda',
        ])->assertStatus(201)->json('data');

        $this->postJson("/api/v1/salon/appointments/{$created['id']}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('data.status', SalonAppointment::STATUS_COMPLETED);
    }

    public function test_owner_adds_private_client_note(): void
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

    public function test_dashboard_settings_are_owner_only(): void
    {
        Sanctum::actingAs($this->staffEmployeeA);
        $this->getJson('/api/v1/salon/settings')->assertStatus(403);

        Sanctum::actingAs($this->ownerA);
        $this->getJson('/api/v1/salon/settings')->assertOk();
        $this->putJson('/api/v1/salon/settings', ['name' => 'Atelier A+'])
            ->assertOk();
    }

    public function test_cross_tenant_appointment_is_404(): void
    {
        $date = $this->nextMonday();
        $foreign = $this->makeAppointment($this->companyB, null, $date->copy()->setTime(9, 0));

        Sanctum::actingAs($this->ownerA);

        $this->postJson("/api/v1/salon/appointments/{$foreign->id}/status", ['status' => 'confirmed'])
            ->assertStatus(404);
    }

    // ── SalonSettingsController ─────────────────────────────────────────────

    public function test_owner_manages_services(): void
    {
        Sanctum::actingAs($this->ownerA);

        $created = $this->postJson('/api/v1/salon/services', [
            'name' => 'Brushing',
            'duration_min' => 30,
            'price_cents' => 2500,
        ])->assertStatus(201)->json('data');

        $this->getJson('/api/v1/salon/services')->assertOk();

        $this->putJson("/api/v1/salon/services/{$created['id']}", [
            'name' => 'Brushing long',
            'duration_min' => 45,
            'price_cents' => 3000,
        ])->assertOk()->assertJsonPath('data.name', 'Brushing long');

        $this->deleteJson("/api/v1/salon/services/{$created['id']}")->assertOk();
    }

    public function test_staff_cannot_manage_team_invites_or_hours(): void
    {
        // RBAC documente du controleur : prestations = owner + staff ;
        // equipe / invitations / horaires / conges = owner uniquement.
        Sanctum::actingAs($this->staffEmployeeA);

        // Payloads VALIDES : la validation passe avant le contrôleur, donc un
        // corps invalide renverrait 422 et masquerait le 403 attendu.
        $this->postJson('/api/v1/salon/staff', ['name' => 'Nouveau'])->assertStatus(403);
        $this->postJson('/api/v1/salon/invites', [
            'email' => 'x@example.test',
            'name' => 'X',
        ])->assertStatus(403);

        $hours = [];
        foreach (range(1, 7) as $weekday) {
            $hours[] = ['weekday' => $weekday, 'open_min' => 600, 'close_min' => 1140, 'closed' => false];
        }
        $this->putJson('/api/v1/salon/hours', ['hours' => $hours])->assertStatus(403);

        $this->postJson('/api/v1/salon/time-off', [
            'start_at' => $this->nextMonday()->setTime(9, 0)->toIso8601String(),
            'end_at' => $this->nextMonday()->setTime(12, 0)->toIso8601String(),
            'reason' => 'Formation',
        ])->assertStatus(403);

        // Les prestations restent accessibles au staff (lecture + ecriture).
        $this->getJson('/api/v1/salon/services')->assertOk();
        $this->postJson('/api/v1/salon/services', [
            'name' => 'Coupe enfant',
            'duration_min' => 30,
            'price_cents' => 2000,
        ])->assertStatus(201);
    }

    public function test_owner_manages_staff_invites_and_hours(): void
    {
        Sanctum::actingAs($this->ownerA);

        $this->postJson('/api/v1/salon/staff', ['name' => 'Nadia', 'title' => 'Coiffeuse'])
            ->assertStatus(201);

        $invite = $this->postJson('/api/v1/salon/invites', [
            'email' => 'nadia@example.test',
            'name' => 'Nadia',
        ])->assertStatus(201)->json('data');

        $this->getJson('/api/v1/salon/invites')->assertOk();
        $this->deleteJson("/api/v1/salon/invites/{$invite['id']}")->assertOk();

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
        $this->getJson('/api/v1/salon/hours')->assertOk();

        $this->postJson('/api/v1/salon/time-off', [
            'start_at' => $this->nextMonday()->setTime(9, 0)->toIso8601String(),
            'end_at' => $this->nextMonday()->setTime(12, 0)->toIso8601String(),
            'reason' => 'Formation',
        ])->assertStatus(201);
    }

    // ── SalonOnboardingController ───────────────────────────────────────────

    public function test_join_assigns_owner_then_staff_then_client(): void
    {
        /** @var Company $companyC */
        $companyC = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salon' => true],
        ]);
        $this->makeSalon($companyC, 'atelier-c', 'Atelier C');

        $first = $this->makeBareUser('premiere@example.test', 'Première', 'Gérante');
        Sanctum::actingAs($first, [], 'user_api');
        $this->postJson('/api/v1/public/salon/atelier-c/join', ['full_name' => 'Première Gérante'])
            ->assertStatus(201)
            ->assertJsonPath('data.role', SalonProfile::ROLE_OWNER);

        // Invitation d'équipe → rôle staff.
        SalonStaffInvite::query()->create([
            'company_id' => $companyC->id,
            'email' => 'coiffeuse@example.test',
            'name' => 'Coiffeuse',
            'role' => SalonProfile::ROLE_STAFF,
        ]);

        $second = $this->makeBareUser('coiffeuse@example.test', 'Coiffeuse', 'Invitée');
        Sanctum::actingAs($second, [], 'user_api');
        $this->postJson('/api/v1/public/salon/atelier-c/join', ['full_name' => 'Coiffeuse Invitée'])
            ->assertStatus(201)
            ->assertJsonPath('data.role', SalonProfile::ROLE_STAFF);

        // Tout autre compte → client.
        $third = $this->makeBareUser('visiteur@example.test', 'Visiteur', 'Simple');
        Sanctum::actingAs($third, [], 'user_api');
        $this->postJson('/api/v1/public/salon/atelier-c/join', ['full_name' => 'Visiteur Simple'])
            ->assertStatus(201)
            ->assertJsonPath('data.role', SalonProfile::ROLE_CLIENT);
    }

    public function test_join_unknown_salon_is_404_and_requires_auth(): void
    {
        $this->postJson('/api/v1/public/salon/inexistant/join', ['full_name' => 'X'])
            ->assertStatus(401);

        Sanctum::actingAs($this->clientA, [], 'user_api');
        $this->postJson('/api/v1/public/salon/inexistant/join', ['full_name' => 'X'])
            ->assertStatus(404);
    }

    private function makeBareUser(string $email, string $first, string $last): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        return $user;
    }
}
