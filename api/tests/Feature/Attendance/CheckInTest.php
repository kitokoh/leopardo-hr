<?php

namespace Tests\Feature\Attendance;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Attendance\Domain\Models\AttendanceLog;
use App\Modules\Planning\Domain\Models\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_employee_can_check_in_and_uses_server_time(): void
    {
        $company = Company::query()->create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'sector' => 'restaurant',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => 'a@company.test',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
            'plan_id' => 1,
            'subscription_start' => '2026-01-01',
            'subscription_end' => '2027-01-01',
            'language' => 'fr',
            'currency' => 'DZD',
            'timezone' => 'UTC',
        ]);

        $schedule = Schedule::query()->create([
            'company_id' => $company->id,
            'name' => 'Day',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'overtime_threshold_daily' => 8.0,
            'is_default' => true,
        ]);

        $employee = new Employee([
            'first_name' => 'Test',
            'last_name' => 'User',
            'schedule_id' => $schedule->id,
            'email' => 'employee@a.test',
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password123')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        Sanctum::actingAs($employee);

        $this->travelTo(Carbon::parse('2026-04-04 08:00:00', 'UTC'));

        $headers = ['Authorization' => 'Bearer check-in-test', 'Idempotency-Key' => 'check-in-test-replay'];
        $payload = [
            'client_time' => '1999-01-01 00:00:00',
            'gps_lat' => 36.7538,
            'gps_lng' => 3.0588,
            'gps_accuracy' => 18.5,
            'device_timezone' => 'Africa/Algiers',
        ];

        $response = $this->postJson('/api/v1/attendance/check-in', $payload, $headers);
        $response->assertStatus(201);
        $response->assertJsonPath('data.status', 'ontime');
        $response->assertJsonPath('data.timezone', 'UTC');
        $response->assertJsonPath('data.device_timezone', 'Africa/Algiers');
        $response->assertJsonPath('data.gps.accuracy_m', 18.5);

        $this->postJson('/api/v1/attendance/check-in', $payload, $headers)
            ->assertCreated()
            ->assertHeader('Idempotent-Replayed', 'true')
            ->assertJsonPath('data.id', $response->json('data.id'));
        $this->assertSame(1, AttendanceLog::query()->where('employee_id', $employee->id)->count());

        $employee->forceFill(['status' => 'suspended'])->save();
        $this->postJson('/api/v1/attendance/check-in', $payload, $headers)
            ->assertForbidden()
            ->assertHeaderMissing('Idempotent-Replayed');

        $log = AttendanceLog::query()->firstOrFail();

        $this->assertSame($company->id, $log->company_id);
        $this->assertSame($employee->id, $log->employee_id);
        $this->assertSame('2026-04-04', $log->date->format('Y-m-d'));
        $this->assertSame('2026-04-04 08:00:00', $log->check_in->setTimezone('UTC')->format('Y-m-d H:i:s'));
        $this->assertSame('36.75380000', $log->gps_lat);
        $this->assertSame('3.05880000', $log->gps_lng);
        $this->assertSame('Africa/Algiers', $log->punch_meta['device_timezone']);
        $this->assertSame(18.5, $log->punch_meta['gps_accuracy']);
    }

    public function test_check_in_returns_soft_geofence_context_without_blocking_outside_site(): void
    {
        $company = Company::query()->create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'sector' => 'restaurant',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => 'a@company.test',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
            'plan_id' => 1,
            'subscription_start' => '2026-01-01',
            'subscription_end' => '2027-01-01',
            'language' => 'fr',
            'currency' => 'DZD',
            'timezone' => 'Africa/Algiers',
            'metadata' => [
                'attendance_geofence' => [
                    'lat' => 36.7538,
                    'lng' => 3.0588,
                    'radius_meters' => 100,
                ],
            ],
        ]);

        $schedule = Schedule::query()->create([
            'company_id' => $company->id,
            'name' => 'Day',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'overtime_threshold_daily' => 8.0,
            'is_default' => true,
        ]);

        $employee = new Employee([
            'first_name' => 'Test',
            'last_name' => 'User',
            'schedule_id' => $schedule->id,
            'email' => 'employee@a.test',
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password123')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        Sanctum::actingAs($employee);
        $this->travelTo(Carbon::parse('2026-04-04 08:00:00', 'UTC'));

        $response = $this->postJson('/api/v1/attendance/check-in', [
            'gps_lat' => 36.7600,
            'gps_lng' => 3.0588,
            'device_timezone' => 'Europe/Istanbul',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.geofence.configured', true);
        $response->assertJsonPath('data.geofence.inside', false);
        $response->assertJsonPath('data.geofence.source', 'company_metadata');
        $response->assertJsonPath('data.device_timezone', 'Europe/Istanbul');

        $log = AttendanceLog::query()->firstOrFail();

        $this->assertFalse($log->punch_meta['geofence']['inside']);
        $this->assertGreaterThan(100, $log->punch_meta['geofence']['distance_meters']);
    }

    public function test_employee_cannot_check_in_twice_without_check_out(): void
    {
        $company = Company::query()->create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'sector' => 'restaurant',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => 'a@company.test',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
            'plan_id' => 1,
            'subscription_start' => '2026-01-01',
            'subscription_end' => '2027-01-01',
            'language' => 'fr',
            'currency' => 'DZD',
            'timezone' => 'UTC',
        ]);

        $schedule = Schedule::query()->create([
            'company_id' => $company->id,
            'name' => 'Day',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'overtime_threshold_daily' => 8.0,
            'is_default' => true,
        ]);

        $employee = new Employee([
            'first_name' => 'Test',
            'last_name' => 'User',
            'schedule_id' => $schedule->id,
            'email' => 'employee@a.test',
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password123')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        Sanctum::actingAs($employee);

        $this->travelTo(Carbon::parse('2026-04-04 08:00:00', 'UTC'));

        $ok = $this->postJson('/api/v1/attendance/check-in');
        $ok->assertStatus(201);

        $dup = $this->postJson('/api/v1/attendance/check-in');
        $dup->assertStatus(422);
        $dup->assertJsonPath('error', 'ALREADY_CHECKED_IN');
    }

    public function test_late_status_when_check_in_after_tolerance(): void
    {
        $company = Company::query()->create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'sector' => 'restaurant',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => 'a@company.test',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
            'plan_id' => 1,
            'subscription_start' => '2026-01-01',
            'subscription_end' => '2027-01-01',
            'language' => 'fr',
            'currency' => 'DZD',
            'timezone' => 'UTC',
        ]);

        $schedule = Schedule::query()->create([
            'company_id' => $company->id,
            'name' => 'Day',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'overtime_threshold_daily' => 8.0,
            'is_default' => true,
        ]);

        $employee = new Employee([
            'first_name' => 'Test',
            'last_name' => 'User',
            'schedule_id' => $schedule->id,
            'email' => 'employee@a.test',
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password123')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        Sanctum::actingAs($employee);

        $this->travelTo(Carbon::parse('2026-04-04 08:20:00', 'UTC'));

        $response = $this->postJson('/api/v1/attendance/check-in');
        $response->assertStatus(201);
        $response->assertJsonPath('data.status', 'late');
    }

    public function test_manager_cannot_check_in(): void
    {
        $company = Company::query()->create([
            'name' => 'Company A',
            'slug' => 'company-a',
            'sector' => 'restaurant',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => 'a@company.test',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
            'plan_id' => 1,
            'subscription_start' => '2026-01-01',
            'subscription_end' => '2027-01-01',
            'language' => 'fr',
            'currency' => 'DZD',
            'timezone' => 'UTC',
        ]);

        $schedule = Schedule::query()->create([
            'company_id' => $company->id,
            'name' => 'Day',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 15,
            'overtime_threshold_daily' => 8.0,
            'is_default' => true,
        ]);

        $manager = new Employee([
            'first_name' => 'Test',
            'last_name' => 'User',
            'schedule_id' => $schedule->id,
            'email' => 'manager@a.test',
        ]);
        $manager->forceFill(['password_hash' => Hash::make('password123')])->save();
        $manager->forceFill([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ])->save();

        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/v1/attendance/check-in');

        $response->assertStatus(403);
    }
}
