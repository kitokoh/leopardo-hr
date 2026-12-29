<?php

declare(strict_types=1);

namespace Tests\Feature\Contracts;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\HR\Domain\Models\Contract;
use App\Modules\HR\Domain\Models\ContractAmendment;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

class ContractWorkflowTest extends TestCase
{
    use RefreshTenantDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createContractSchemaIfNeeded();
    }

    private function createContractSchemaIfNeeded(): void
    {
        if (Schema::hasTable('contracts')) {
            return;
        }

        Schema::create('contracts', function ($t) {
            $t->increments('id');
            $t->uuid('company_id');
            $t->unsignedInteger('employee_id');
            $t->string('contract_type', 20);
            $t->string('reference', 50)->nullable();
            $t->date('start_date');
            $t->date('end_date')->nullable();
            $t->string('job_title', 150)->nullable();
            $t->unsignedInteger('department_id')->nullable();
            $t->unsignedInteger('position_id')->nullable();
            $t->decimal('base_salary', 12, 2)->default(0);
            $t->string('currency', 3)->default('DZD');
            $t->string('salary_frequency', 10)->default('monthly');
            $t->decimal('work_hours_per_week', 5, 2)->nullable();
            $t->date('probation_end_date')->nullable();
            $t->json('benefits')->nullable();
            $t->json('clauses')->nullable();
            $t->string('status', 20)->default('draft');
            $t->timestamp('signed_at')->nullable();
            $t->string('signed_document_path')->nullable();
            $t->text('termination_reason')->nullable();
            $t->timestamp('terminated_at')->nullable();
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });

        if (! Schema::hasTable('contract_amendments')) {
            Schema::create('contract_amendments', function ($t) {
                $t->increments('id');
                $t->unsignedInteger('contract_id');
                $t->uuid('company_id');
                $t->string('amendment_type', 30);
                $t->json('changes');
                $t->date('effective_date');
                $t->text('reason')->nullable();
                $t->unsignedInteger('approved_by')->nullable();
                $t->string('document_path')->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    private function makeManagerAndCompany(): array
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'name' => 'Contract Co',
            'slug' => 'contract-co',
            'sector' => 'construction',
            'country' => 'DZ',
            'city' => 'Oran',
            'email' => 'contract@test.com',
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
        ]);

        /** @var Employee $manager */
        $manager = new Employee([
            'matricule' => 'MGR-C01',
            'first_name' => 'Boss',
            'last_name' => 'RH',
            'email' => 'boss@contract-co.test',
        ]);
        $manager->forceFill(['password_hash' => Hash::make('password')])->save();
        $manager->forceFill([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'rh',
            'status' => 'active',
        ])->save();

        /** @var Employee $employee */
        $employee = new Employee([
            'matricule' => 'EMP-C01',
            'first_name' => 'Yacine',
            'last_name' => 'B',
            'email' => 'yacine@contract-co.test',
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        return [$company, $manager, $employee];
    }

    private function makeOtherTenant(string $suffix = '02'): array
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'name' => "Other Contract Co {$suffix}",
            'slug' => "other-contract-co-{$suffix}",
            'sector' => 'services',
            'country' => 'DZ',
            'city' => 'Alger',
            'email' => "other-contract-{$suffix}@test.com",
            'schema_name' => 'shared_tenants',
            'tenancy_type' => 'shared',
            'status' => 'active',
        ]);

        /** @var Employee $manager */
        $manager = new Employee([
            'matricule' => "MGR-C{$suffix}",
            'first_name' => 'Other',
            'last_name' => 'Manager',
            'email' => "boss-{$suffix}@contract-co.test",
        ]);
        $manager->forceFill(['password_hash' => Hash::make('password')])->save();
        $manager->forceFill([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'rh',
            'status' => 'active',
        ])->save();

        /** @var Employee $employee */
        $employee = new Employee([
            'matricule' => "EMP-C{$suffix}",
            'first_name' => 'Other',
            'last_name' => 'Employee',
            'email' => "employee-{$suffix}@contract-co.test",
        ]);
        $employee->forceFill(['password_hash' => Hash::make('password')])->save();
        $employee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        return [$company, $manager, $employee];
    }

    public function test_create_draft_contract(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/v1/contracts', [
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-06-01',
            'base_salary' => 85000,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'draft');
        $response->assertJsonPath('data.contract_type', 'cdi');
    }

    public function test_manager_cannot_create_contract_for_other_tenant_employee(): void
    {
        [, $manager] = $this->makeManagerAndCompany();
        [, , $otherEmployee] = $this->makeOtherTenant();
        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/v1/contracts', [
            'employee_id' => $otherEmployee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-06-01',
            'base_salary' => 85000,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('employee_id');
        $this->assertDatabaseMissing('contracts', [
            'employee_id' => $otherEmployee->id,
            'base_salary' => 85000,
        ]);
    }

    public function test_contract_index_is_scoped_to_actor_company(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        [$otherCompany, , $otherEmployee] = $this->makeOtherTenant();
        Sanctum::actingAs($manager);

        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-01-01',
            'base_salary' => 55000,
            'status' => 'active',
            'created_by' => $manager->id,
        ]);
        Contract::query()->create([
            'company_id' => $otherCompany->id,
            'employee_id' => $otherEmployee->id,
            'contract_type' => 'cdd',
            'start_date' => '2026-01-01',
            'base_salary' => 99000,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/contracts');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.company_id', $company->id);
    }

    public function test_expiring_contracts_support_opt_in_pagination_with_stable_order_and_tenant_scope(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        [$otherCompany, , $otherEmployee] = $this->makeOtherTenant();

        $expectedIds = [];
        foreach ([12, 4, 8] as $days) {
            $contract = Contract::query()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_type' => 'cdd',
                'start_date' => now()->subMonths(6)->toDateString(),
                'end_date' => now()->addDays($days)->toDateString(),
                'base_salary' => 45000,
                'status' => 'active',
            ]);
            $expectedIds[$days] = $contract->id;
        }
        Contract::query()->create([
            'company_id' => $otherCompany->id,
            'employee_id' => $otherEmployee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subMonths(6)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'base_salary' => 90000,
            'status' => 'active',
        ]);

        Sanctum::actingAs($manager);

        $firstPage = $this->getJson('/api/v1/contracts/expiring?days=30&page=1&per_page=2');
        $firstPage->assertOk();
        $firstPage->assertJsonCount(2, 'data');
        $firstPage->assertJsonPath('meta.current_page', 1);
        $firstPage->assertJsonPath('meta.last_page', 2);
        $firstPageIds = array_column($firstPage->json('data'), 'id');

        $secondPage = $this->getJson('/api/v1/contracts/expiring?days=30&page=2&per_page=2');
        $secondPage->assertOk();
        $secondPage->assertJsonCount(1, 'data');
        $secondPage->assertJsonPath('meta.current_page', 2);
        $allIds = [...$firstPageIds, ...array_column($secondPage->json('data'), 'id')];
        $this->assertSame([
            $expectedIds[4],
            $expectedIds[8],
            $expectedIds[12],
        ], $allIds);
        $this->assertCount(3, array_unique($allIds));
        $this->assertSame([$company->id], array_values(array_unique([
            ...array_column($firstPage->json('data'), 'company_id'),
            ...array_column($secondPage->json('data'), 'company_id'),
        ])));
    }

    public function test_activate_draft_contract(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($manager);

        $contract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => '2026-06-01',
            'end_date' => '2027-06-01',
            'base_salary' => 50000,
            'status' => 'draft',
            'created_by' => $manager->id,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/activate");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'active');
        $this->assertNotNull($contract->fresh()->signed_at);
    }

    public function test_suspend_active_contract(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($manager);

        $contract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-01-01',
            'base_salary' => 70000,
            'status' => 'active',
            'signed_at' => now(),
            'created_by' => $manager->id,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/suspend");

        $response->assertOk();
        $response->assertJsonPath('data.status', 'suspended');
    }

    public function test_terminate_contract_requires_reason(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($manager);

        $contract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-01-01',
            'base_salary' => 60000,
            'status' => 'active',
            'signed_at' => now(),
            'created_by' => $manager->id,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/terminate", [
            'termination_reason' => 'End of project',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.status', 'terminated');
        $this->assertNotNull($contract->fresh()->terminated_at);
    }

    public function test_renew_creates_new_contract(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($manager);

        $contract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => '2025-06-01',
            'end_date' => '2026-06-01',
            'base_salary' => 45000,
            'status' => 'active',
            'signed_at' => now(),
            'created_by' => $manager->id,
        ]);

        $response = $this->postJson("/api/v1/contracts/{$contract->id}/renew", [
            'start_date' => '2026-06-02',
            'end_date' => '2027-06-01',
            'base_salary' => 50000,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'draft');
        $response->assertJsonPath('data.base_salary', 50000);
        $this->assertEquals('expired', $contract->fresh()->status);
    }

    public function test_self_service_my_contracts(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($employee);

        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-01-01',
            'base_salary' => 55000,
            'status' => 'active',
            'created_by' => $manager->id,
        ]);

        $response = $this->getJson('/api/v1/me/contracts');

        $response->assertOk();
        $response->assertJsonStructure(['data' => [['id', 'contract_type', 'status']]]);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonMissingPath('meta.current_page');
    }

    public function test_self_service_my_contracts_supports_opt_in_pagination_without_cross_employee_or_tenant_rows(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        [$otherCompany, $otherManager, $otherTenantEmployee] = $this->makeOtherTenant('03');

        $sameCompanyEmployee = new Employee([
            'matricule' => 'EMP-C02',
            'first_name' => 'Other',
            'last_name' => 'Employee',
            'email' => 'other.employee@contract-co.test',
        ]);
        $sameCompanyEmployee->forceFill(['password_hash' => Hash::make('password')])->save();
        $sameCompanyEmployee->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();

        $startDate = now()->toDateString();
        $expectedIds = [];
        for ($index = 0; $index < 5; $index++) {
            $contract = Contract::query()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_type' => 'cdi',
                'start_date' => $startDate,
                'base_salary' => 55000 + $index,
                'status' => 'active',
                'created_by' => $manager->id,
            ]);
            $expectedIds[] = $contract->id;
        }

        foreach ([
            [$company, $sameCompanyEmployee, $manager],
            [$otherCompany, $otherTenantEmployee, $otherManager],
        ] as [$foreignCompany, $foreignEmployee, $creator]) {
            Contract::query()->create([
                'company_id' => $foreignCompany->id,
                'employee_id' => $foreignEmployee->id,
                'contract_type' => 'cdi',
                'start_date' => $startDate,
                'base_salary' => 90000,
                'status' => 'active',
                'created_by' => $creator->id,
            ]);
        }

        Sanctum::actingAs($employee);

        $allIds = [];
        foreach ([1, 2, 3] as $page) {
            $response = $this->getJson("/api/v1/me/contracts?page={$page}&per_page=2");
            $response->assertOk()
                ->assertJsonPath('meta.current_page', $page)
                ->assertJsonPath('meta.last_page', 3)
                ->assertJsonPath('meta.total', 5);

            foreach ($response->json('data') as $row) {
                $this->assertSame($company->id, $row['company_id']);
                $this->assertSame($employee->id, $row['employee_id']);
                $allIds[] = $row['id'];
            }
        }

        $this->assertSame(array_reverse($expectedIds), $allIds);
        $this->assertCount(5, array_unique($allIds));
    }

    public function test_self_service_my_active_contract_returns_the_currently_active_one(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($employee);

        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subYears(2)->toDateString(),
            'end_date' => now()->subYear()->toDateString(),
            'base_salary' => 40000,
            'status' => 'expired',
            'created_by' => $manager->id,
        ]);
        $activeContract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdi',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => null,
            'base_salary' => 60000,
            'status' => 'active',
            'created_by' => $manager->id,
        ]);

        $response = $this->getJson('/api/v1/me/contract');

        $response->assertOk();
        $response->assertJsonPath('data.id', $activeContract->id);
        $response->assertJsonPath('data.status', 'active');
    }

    public function test_self_service_my_active_contract_falls_back_to_most_recent_when_none_active(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($employee);

        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subYears(2)->toDateString(),
            'end_date' => now()->subYears(1)->toDateString(),
            'base_salary' => 40000,
            'status' => 'expired',
            'created_by' => $manager->id,
        ]);
        $mostRecent = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subMonths(6)->toDateString(),
            'end_date' => now()->subMonths(1)->toDateString(),
            'base_salary' => 45000,
            'status' => 'expired',
            'created_by' => $manager->id,
        ]);

        $response = $this->getJson('/api/v1/me/contract');

        $response->assertOk();
        $response->assertJsonPath('data.id', $mostRecent->id);
    }

    public function test_self_service_my_active_contract_returns_404_when_none_exist(): void
    {
        [, , $employee] = $this->makeManagerAndCompany();
        Sanctum::actingAs($employee);

        $response = $this->getJson('/api/v1/me/contract');

        $response->assertStatus(404);
    }

    public function test_self_service_my_active_contract_is_scoped_to_the_actor(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        /** @var Employee $coworker */
        $coworker = new Employee([
            'matricule' => 'EMP-C04',
            'first_name' => 'Coworker',
            'last_name' => 'Two',
            'email' => 'coworker2@contract-co.test',
        ]);
        $coworker->forceFill(['password_hash' => Hash::make('password')])->save();
        $coworker->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();
        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $coworker->id,
            'contract_type' => 'cdi',
            'start_date' => now()->subMonths(1)->toDateString(),
            'base_salary' => 55000,
            'status' => 'active',
            'created_by' => $manager->id,
        ]);

        Sanctum::actingAs($employee);

        $response = $this->getJson('/api/v1/me/contract');

        $response->assertStatus(404);
    }

    public function test_expiring_contracts_are_tenant_scoped(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        [$otherCompany, , $otherEmployee] = $this->makeOtherTenant();
        Sanctum::actingAs($manager);

        Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subMonths(6)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'base_salary' => 45000,
            'status' => 'active',
        ]);
        Contract::query()->create([
            'company_id' => $otherCompany->id,
            'employee_id' => $otherEmployee->id,
            'contract_type' => 'cdd',
            'start_date' => now()->subMonths(6)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'base_salary' => 90000,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/contracts/expiring?days=30');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.company_id', $company->id);
        $response->assertJsonMissingPath('meta.current_page');
    }

    public function test_employee_cannot_view_coworker_contract_pdf_or_amendments(): void
    {
        [$company, $manager, $employee] = $this->makeManagerAndCompany();
        /** @var Employee $coworker */
        $coworker = new Employee([
            'matricule' => 'EMP-C03',
            'first_name' => 'Coworker',
            'last_name' => 'RH',
            'email' => 'coworker@contract-co.test',
        ]);
        $coworker->forceFill(['password_hash' => Hash::make('password')])->save();
        $coworker->forceFill([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ])->save();
        $contract = Contract::query()->create([
            'company_id' => $company->id,
            'employee_id' => $coworker->id,
            'contract_type' => 'cdi',
            'start_date' => '2026-01-01',
            'base_salary' => 55000,
            'status' => 'active',
            'created_by' => $manager->id,
        ]);
        ContractAmendment::query()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'amendment_type' => 'salary_change',
            'changes' => ['base_salary' => 60000],
            'effective_date' => '2026-07-01',
            'approved_by' => $manager->id,
        ]);

        Sanctum::actingAs($employee);

        $this->getJson("/api/v1/contracts/{$contract->id}")->assertForbidden();
        $this->getJson("/api/v1/contracts/{$contract->id}/generate-pdf")->assertForbidden();
        $this->getJson("/api/v1/contracts/{$contract->id}/amendments")->assertForbidden();
    }
}
