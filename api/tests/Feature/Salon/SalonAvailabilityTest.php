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
use App\Modules\Salon\Domain\Models\SalonTimeOff;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use App\Modules\Salon\Infrastructure\Services\SalonAvailabilityService;
use Illuminate\Support\Carbon;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Moteur de disponibilité et anti-double-réservation — SALON-002 (#10239).
 *
 * Couvre : créneaux bornés par les horaires, durée de la prestation, pas de
 * 15 min, congés (salon entier et coiffeur), rendez-vous existants, créneaux
 * adjacents autorisés, conflit 409, machine à états.
 */
class SalonAvailabilityTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Salon $salon;

    private SalonService $service;

    private SalonStaffMember $staff;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'FR',
            'currency' => 'EUR',
            'features' => ['salon' => true],
        ]);
        $this->company = $company;

        /** @var Salon $salon */
        $salon = Salon::query()->create([
            'company_id' => $company->id,
            'slug' => 'atelier-coiffure',
            'name' => 'Atelier Coiffure',
            'timezone' => 'Europe/Paris',
            'currency' => 'EUR',
        ]);
        $this->salon = $salon;

        /** @var SalonService $service */
        $service = SalonService::query()->create([
            'company_id' => $company->id,
            'name' => 'Coupe femme',
            'duration_min' => 60,
            'price_cents' => 4500,
            'active' => true,
        ]);
        $this->service = $service;

        /** @var SalonStaffMember $staff */
        $staff = SalonStaffMember::query()->create([
            'company_id' => $company->id,
            'name' => 'Léa',
            'active' => true,
        ]);
        $this->staff = $staff;

        // Ouvert tous les jours 09:00 → 12:00 (180 min).
        foreach (range(1, 7) as $weekday) {
            SalonHour::query()->create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'open_min' => 540,
                'close_min' => 720,
                'closed' => false,
            ]);
        }
    }

    private function availability(): SalonAvailabilityService
    {
        return app(SalonAvailabilityService::class);
    }

    private function appointments(): SalonAppointmentService
    {
        return app(SalonAppointmentService::class);
    }

    private function nextMonday(): Carbon
    {
        return Carbon::now()->addWeek()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    public function test_slots_are_bounded_by_opening_hours_and_service_duration(): void
    {
        $date = $this->nextMonday();
        $slots = $this->availability()->slotsFor((string) $this->company->id, $this->service, $this->staff, $date);

        // 09:00 → 12:00, prestation de 60 min, pas de 15 min :
        // départs 09:00, 09:15, …, 11:00 → 9 créneaux.
        $this->assertCount(9, $slots);
        $this->assertSame('09:00', Carbon::parse($slots[0]['start_at'])->format('H:i'));
        $this->assertSame('11:00', Carbon::parse($slots[8]['start_at'])->format('H:i'));

        // Le dernier créneau tient entièrement dans les horaires.
        $this->assertSame('12:00', Carbon::parse($slots[8]['end_at'])->format('H:i'));
    }

    public function test_closed_day_has_no_slots(): void
    {
        SalonHour::query()
            ->where('company_id', $this->company->id)
            ->where('weekday', 1)
            ->update(['closed' => true]);

        $slots = $this->availability()->slotsFor(
            (string) $this->company->id,
            $this->service,
            $this->staff,
            $this->nextMonday(),
        );

        $this->assertSame([], $slots);
    }

    public function test_existing_appointment_removes_overlapping_slots(): void
    {
        $date = $this->nextMonday();

        $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(10, 0),
            'end_at' => $date->copy()->setTime(11, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $slots = $this->availability()->slotsFor((string) $this->company->id, $this->service, $this->staff, $date);
        $starts = array_map(static fn (array $slot): string => Carbon::parse($slot['start_at'])->format('H:i'), $slots);

        // 09:00 (finit 10:00) et 11:00 (commence à la fin) restent libres.
        $this->assertContains('09:00', $starts);
        $this->assertContains('11:00', $starts);
        // Tout ce qui recouvre 10:00–11:00 disparaît.
        $this->assertNotContains('09:15', $starts);
        $this->assertNotContains('10:00', $starts);
        $this->assertNotContains('10:45', $starts);
    }

    public function test_cancelled_appointment_frees_the_slot(): void
    {
        $date = $this->nextMonday();

        $appointment = $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(10, 0),
            'end_at' => $date->copy()->setTime(11, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $this->appointments()->transition($appointment, SalonAppointment::STATUS_CANCELLED);

        $slots = $this->availability()->slotsFor((string) $this->company->id, $this->service, $this->staff, $date);
        $starts = array_map(static fn (array $slot): string => Carbon::parse($slot['start_at'])->format('H:i'), $slots);

        $this->assertContains('10:00', $starts);
    }

    public function test_salon_wide_time_off_blocks_every_slot(): void
    {
        $date = $this->nextMonday();

        SalonTimeOff::query()->create([
            'company_id' => $this->company->id,
            'staff_id' => null,
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(12, 0),
            'reason' => 'Jour férié',
        ]);

        $slots = $this->availability()->slotsFor((string) $this->company->id, $this->service, $this->staff, $date);

        $this->assertSame([], $slots);
    }

    public function test_staff_time_off_only_blocks_that_staff_member(): void
    {
        $date = $this->nextMonday();

        /** @var SalonStaffMember $other */
        $other = SalonStaffMember::query()->create([
            'company_id' => $this->company->id,
            'name' => 'Nadia',
            'active' => true,
        ]);

        SalonTimeOff::query()->create([
            'company_id' => $this->company->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(12, 0),
            'reason' => 'Formation',
        ]);

        $blocked = $this->availability()->slotsFor((string) $this->company->id, $this->service, $this->staff, $date);
        $free = $this->availability()->slotsFor((string) $this->company->id, $this->service, $other, $date);

        $this->assertSame([], $blocked);
        $this->assertCount(9, $free);
    }

    public function test_double_booking_is_refused_with_409(): void
    {
        $date = $this->nextMonday();

        $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(10, 0),
            'end_at' => $date->copy()->setTime(11, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $this->expectException(\App\Modules\Salon\Domain\Exceptions\SalonAppointmentConflictException::class);

        $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Sofia',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(10, 30),
            'end_at' => $date->copy()->setTime(11, 30),
            'status' => SalonAppointment::STATUS_PENDING,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_CLIENT,
        ]);
    }

    public function test_adjacent_appointments_are_allowed(): void
    {
        $date = $this->nextMonday();

        $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(10, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $second = $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Sofia',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(10, 0),
            'end_at' => $date->copy()->setTime(11, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $this->assertSame(SalonAppointment::STATUS_CONFIRMED, $second->status);
    }

    public function test_invalid_status_transition_is_refused(): void
    {
        $date = $this->nextMonday();

        $appointment = $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(10, 0),
            'status' => SalonAppointment::STATUS_PENDING,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_CLIENT,
        ]);

        $this->expectException(\App\Modules\Salon\Domain\Exceptions\SalonInvalidTransitionException::class);

        // pending → completed est interdit (il faut confirmer d'abord).
        $this->appointments()->transition($appointment, SalonAppointment::STATUS_COMPLETED);
    }

    public function test_reschedule_moves_the_appointment_and_resets_to_pending(): void
    {
        $date = $this->nextMonday();

        $appointment = $this->appointments()->create((string) $this->company->id, [
            'client_name' => 'Camille',
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(10, 0),
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'price_cents' => 4500,
            'created_by' => SalonAppointment::CREATED_BY_SALON,
        ]);

        $moved = $this->appointments()->reschedule(
            $appointment,
            $date->copy()->setTime(11, 0),
            $date->copy()->setTime(12, 0),
        );

        $this->assertSame('11:00', $moved->start_at->format('H:i'));
        $this->assertSame(SalonAppointment::STATUS_PENDING, $moved->status);
    }
}
