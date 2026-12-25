<?php

namespace Tests\Feature\HR;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\HR\Domain\Models\Department;
use App\Modules\HR\Domain\Models\Position;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Référentiels organisation (issue #5263 — complément de couverture HR) :
 * CRUD départements + positions, RBAC manager, isolation tenant.
 */
class OrgReferentialCrudTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_manager_principal_crud_departments(): void
    {
        [$company, $manager] = $this->createActors();

        Sanctum::actingAs($manager);

        $created = $this->postJson('/api/v1/departments', ['name' => 'Production']);
        $created->assertStatus(201)->assertJsonPath('data.name', 'Production');

        $departmentId = $created->json('data.id');

        $this->getJson('/api/v1/departments')->assertOk();

        $this->putJson("/api/v1/departments/{$departmentId}", ['name' => 'Production & Logistique'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Production & Logistique');

        $this->deleteJson("/api/v1/departments/{$departmentId}")
            ->assertOk()
            ->assertJsonPath('message', __('errors.DEPARTMENT_DELETED'));

        $this->assertDatabaseMissing('departments', ['id' => $departmentId]);
    }

    public function test_position_selector_is_complete_stable_and_scoped_by_company_and_department(): void
    {
        [$other, $otherManager] = $this->createActors();
        [$company, $manager] = $this->createActors();
        app()->instance('current_company', $other);
        $foreign = $this->createDepartment($other->id, 'Atelier', $otherManager);
        Position::query()->create([
            'company_id' => $other->id,
            'department_id' => $foreign->id,
            'name' => 'Technicien',
        ]);

        app()->instance('current_company', $company);
        Sanctum::actingAs($manager);
        $workshop = $this->createDepartment($company->id, 'Atelier', $manager);
        $office = $this->createDepartment($company->id, 'Bureau', null);
        $ids = [];
        foreach (range(1, 64) as $i) {
            $ids[] = Position::query()->create([
                'company_id' => $company->id,
                'department_id' => $workshop->id,
                'name' => 'Technicien',
            ])->id;
        }
        $first = Position::query()->create([
            'company_id' => $company->id,
            'department_id' => $office->id,
            'name' => 'Assistant',
        ]);

        $all = $this->getJson('/api/v1/positions')->assertOk()->assertJsonCount(65, 'data');
        $this->assertSame([$first->id, ...$ids], array_column($all->json('data'), 'id'));

        $filtered = $this->getJson('/api/v1/positions?department_id='.$workshop->id)
            ->assertOk()->assertJsonCount(64, 'data');
        $this->assertSame($ids, array_column($filtered->json('data'), 'id'));
    }

    public function test_manager_principal_crud_positions(): void
    {
        [$company, $manager] = $this->createActors();
        $department = $this->createDepartment($company->id, 'Prod', $manager);

        Sanctum::actingAs($manager);

        $created = $this->postJson('/api/v1/positions', [
            'name' => 'Opérateur',
            'department_id' => $department->id,
        ]);
        $created->assertStatus(201)->assertJsonPath('data.name', 'Opérateur');

        $positionId = $created->json('data.id');

        $this->getJson('/api/v1/positions')->assertOk();

        $this->patchJson("/api/v1/positions/{$positionId}", ['name' => 'Opérateur senior'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Opérateur senior');

        $this->deleteJson("/api/v1/positions/{$positionId}")
            ->assertOk()
            ->assertJsonPath('message', __('errors.POSITION_DELETED'));

        $this->assertDatabaseMissing('positions', ['id' => $positionId]);
    }

    public function test_employee_cannot_manage_referentials(): void
    {
        [$company, $manager, $employee] = $this->createActors();

        Sanctum::actingAs($employee);

        $department = $this->createDepartment($company->id, 'Existant', null);

        $this->postJson('/api/v1/departments', ['name' => 'Interdit'])->assertForbidden();
        $this->postJson('/api/v1/positions', ['name' => 'Interdit'])->assertForbidden();
        $this->deleteJson("/api/v1/departments/{$department->id}")->assertForbidden();
    }

    /**
     * #eval-2026-11-23 — la creation d'un departement est reservee a
     * `principal` et `rh` (DepartmentPolicy::create). Avant le correctif, la
     * route ne portait qu'un `api.manager` sans liste de roles : comptable et
     * superviseur obtenaient 201.
     */
    public function test_only_principal_and_rh_can_create_departments(): void
    {
        [$company] = $this->createActors();

        $suffix = substr((string) $company->id, 0, 8);

        $allowed = [
            'principal' => $this->createEmployee($company, 'principal.'.$suffix.'@a.test', 'manager', 'principal'),
            'rh' => $this->createEmployee($company, 'rh.'.$suffix.'@a.test', 'manager', 'rh'),
        ];

        $denied = [
            'comptable' => $this->createEmployee($company, 'comptable.'.$suffix.'@a.test', 'manager', 'comptable'),
            'superviseur' => $this->createEmployee($company, 'superviseur.'.$suffix.'@a.test', 'manager', 'superviseur'),
        ];

        foreach ($allowed as $role => $actor) {
            Sanctum::actingAs($actor);

            $this->postJson('/api/v1/departments', ['name' => 'Dept '.$role])
                ->assertStatus(201);
        }

        foreach ($denied as $role => $actor) {
            Sanctum::actingAs($actor);

            $this->postJson('/api/v1/departments', ['name' => 'Dept '.$role])
                ->assertForbidden();
        }
    }

    public function test_cross_tenant_department_is_404(): void
    {
        [$companyA, $managerA] = $this->createActors();
        [, , $employeeB] = $this->createActors();

        $departmentB = $this->createDepartment((string) $employeeB->company_id, 'Dept B', null);

        Sanctum::actingAs($managerA);

        // #10400 — binding sous scope tenant → 404 uniforme (autre tenant).
        $this->getJson("/api/v1/departments/{$departmentB->id}")->assertNotFound();
        $this->putJson("/api/v1/departments/{$departmentB->id}", ['name' => 'Intrusion'])->assertNotFound();
    }

    // ── Fixtures ────────────────────────────────────────────────────────────

    /**
     * @return array{0: Company, 1: Employee, 2: Employee}
     */
    private function createActors(): array
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'schema_name' => 'shared_tenants',
            'country' => 'DZ',
            'timezone' => 'UTC',
        ]);

        $suffix = substr((string) $company->id, 0, 8);
        $manager = $this->createEmployee($company, 'manager.'.$suffix.'@a.test', 'manager', 'principal');
        $employee = $this->createEmployee($company, 'employee.'.$suffix.'@a.test', 'employee', null);

        return [$company, $manager, $employee];
    }

    private function createEmployee(
        Company $company,
        string $email,
        ?string $role,
        ?string $managerRole,
    ): Employee {
        $employee = new Employee(['email' => $email]);
        $employee->forceFill([
            'password_hash' => Hash::make('password123'),
            'first_name' => 'Test',
            'last_name' => strtoupper((string) strstr($email, '@', true)),
        ])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => $role,
            'manager_role' => $managerRole,
            'status' => 'active',
        ])->save();

        /** @var Employee $employee */
        return $employee;
    }

    private function createDepartment(string $companyId, string $name, ?Employee $manager): Department
    {
        $department = Department::create(['name' => $name, 'manager_id' => $manager?->id]);
        $department->company_id = $companyId;
        $department->save();

        return $department;
    }
}
