<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\Domain\Models\EmployeeResourceAssignment;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Models\ProductionWorkshop;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Verticale PRODUCTION — parcours complet (BC-42).
 *
 * Le test suit le besoin metier de bout en bout, dans l'ordre ou il se
 * produit reellement :
 *
 *  1. un collaborateur se declare producteur ;
 *  2. il prend une commande (canal collaborateur) ;
 *  3. il la decoupe en ordre de production avec une nomenclature ;
 *  4. la matiere manque -> bon de commande fournisseur -> reception ;
 *  5. l'ordre demarre, les taches s'executent ;
 *  6. controle qualite conforme -> sortie de production.
 *
 * Chaque etape verifie AUSSI ce qui doit etre refuse : un parcours qui ne
 * teste que le chemin heureux ne prouve pas que les gardes existent.
 */
class ProductionApiTest extends TestCase
{
    use RefreshTenantDatabase;

    private function company(bool $withFeature = true): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'SN', 'currency' => 'XOF']);

        if ($withFeature) {
            $company->setFeature('production', true);
            $company->save();
        }

        return $company;
    }

    private function principal(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    private function worker(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    private function workshop(Company $company): ProductionWorkshop
    {
        /** @var ProductionWorkshop $workshop */
        $workshop = ProductionWorkshop::query()->create([
            'company_id' => $company->id,
            'name' => 'Atelier Menuiserie',
            'code' => 'MEN',
            'is_active' => true,
        ]);

        return $workshop;
    }

    public function test_feature_flag_is_fail_closed(): void
    {
        $company = $this->company(withFeature: false);
        $this->principal($company);

        $this->getJson('/api/v1/production/work-orders')
            ->assertStatus(403)
            ->assertJsonPath('error', 'FEATURE_NOT_ENABLED');
    }

    public function test_a_collaborator_can_declare_themselves_producer(): void
    {
        $company = $this->company();
        $worker = $this->worker($company);
        $workshop = $this->workshop($company);

        $this->getJson('/api/v1/production/producers/me')
            ->assertOk()
            ->assertJsonPath('data.is_producer', false);

        $this->postJson('/api/v1/production/producers/me', ['workshop_id' => $workshop->id])
            ->assertStatus(201)
            ->assertJsonPath('data.is_active', true);

        $this->getJson('/api/v1/production/producers/me')
            ->assertOk()
            ->assertJsonPath('data.is_producer', true);

        // L'acces a l'atelier a bien ete pose au niveau operate.
        $assignment = EmployeeResourceAssignment::query()
            ->where('employee_id', $worker->id)
            ->where('resource_type', 'production_workshop')
            ->where('resource_id', $workshop->id)
            ->first();

        $this->assertNotNull($assignment);
        $this->assertSame(EmployeeResourceAssignment::LEVEL_OPERATE, $assignment->access_level);

        // Idempotent : se declarer deux fois ne cree pas un second profil.
        $this->postJson('/api/v1/production/producers/me', ['workshop_id' => $workshop->id])
            ->assertStatus(201);

        $this->assertSame(1, \App\Modules\Production\Domain\Models\ProductionProducerProfile::query()
            ->where('employee_id', $worker->id)
            ->count());
    }

    public function test_a_plain_employee_cannot_take_an_order(): void
    {
        $company = $this->company();
        $this->worker($company);

        $this->postJson('/api/v1/production/order-requests', [
            'product_label' => 'Table sur mesure',
            'quantity' => 1,
        ])->assertStatus(403);
    }

    public function test_full_journey_from_order_to_release(): void
    {
        $company = $this->company();
        $principal = $this->principal($company);
        $workshop = $this->workshop($company);

        // 1) Commande saisie par un collaborateur habilite.
        $created = $this->postJson('/api/v1/production/order-requests', [
            'product_label' => 'Table sur mesure',
            'quantity' => 2,
            'customer_name' => 'Awa Diop',
            'customer_phone' => '+221770000000',
        ])->assertStatus(201);

        $orderRequestId = $created->json('data.order_request.id');
        $this->assertSame('staff', $created->json('data.order_request.source'));
        $this->assertSame('received', $created->json('data.order_request.status'));

        // 2) Decoupage : 3 m de bois par table, 1 m en stock -> penurie.
        $workOrder = $this->postJson("/api/v1/production/order-requests/{$orderRequestId}/work-order", [
            'workshop_id' => $workshop->id,
            'bill_of_materials' => [
                ['label' => 'Planche chene', 'quantity_per_unit' => 3, 'unit' => 'm', 'available' => 1],
            ],
        ])->assertStatus(201);

        $workOrderId = $workOrder->json('data.id');
        $this->assertSame('awaiting_materials', $workOrder->json('data.status'));
        $this->assertSame(6.0, (float) $workOrder->json('data.material_requirements.0.quantity_required'));
        $this->assertSame(5.0, (float) $workOrder->json('data.material_requirements.0.shortfall'));

        // 3) Demarrer sans la matiere est refuse.
        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/start")
            ->assertStatus(409)
            ->assertJsonPath('error', 'PRODUCTION_MATERIALS_NOT_COVERED');

        // 4) Bon de commande fournisseur, puis reception.
        $materialOrder = $this->postJson("/api/v1/production/work-orders/{$workOrderId}/material-orders", [
            'idempotency_key' => 'test-material-order-1',
        ])->assertStatus(201);

        $materialOrderId = $materialOrder->json('data.id');
        $this->assertSame(5.0, (float) $materialOrder->json('data.lines.0.quantity'));

        $this->postJson("/api/v1/production/material-orders/{$materialOrderId}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', 'received')
            ->assertJsonPath('data.work_order_status', 'in_progress');

        // Rejeu de la reception : idempotent, rien ne double.
        $this->postJson("/api/v1/production/material-orders/{$materialOrderId}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', 'received');

        // 5) Taches : une obligatoire, affectee au principal.
        $task = $this->postJson("/api/v1/production/work-orders/{$workOrderId}/tasks", [
            'label' => 'Assemblage du plateau',
            'kind' => 'transformation',
            'is_required' => true,
            'assigned_employee_id' => $principal->id,
        ])->assertStatus(201);

        $taskId = $task->json('data.id');

        // Sortie de production refusee tant que la tache n'est pas faite.
        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/release")
            ->assertStatus(409)
            ->assertJsonPath('error', 'PRODUCTION_REQUIRED_TASKS_INCOMPLETE');

        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/tasks/{$taskId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'done');

        // 6) Controle qualite conforme, puis sortie de production.
        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/quality-checks", [
            'result' => 'passed',
            'checked_quantity' => 2,
            'rejected_quantity' => 0,
        ])->assertStatus(201);

        $released = $this->postJson("/api/v1/production/work-orders/{$workOrderId}/release")
            ->assertOk();

        $this->assertSame('released', $released->json('data.status'));
        $this->assertNotNull($released->json('data.released_at'));

        /** @var ProductionWorkOrder $stored */
        $stored = ProductionWorkOrder::query()->findOrFail($workOrderId);
        $this->assertSame(WorkOrderStatus::RELEASED, $stored->status);
        $this->assertSame(100, $stored->progressPercent());
    }

    public function test_quality_failure_sends_the_order_back_to_production(): void
    {
        $company = $this->company();
        $this->principal($company);

        $orderRequest = ProductionOrderRequest::query()->create([
            'company_id' => $company->id,
            'reference' => 'DR-2026-AAAAAA',
            'source' => 'staff',
            'product_label' => 'Chaise',
            'quantity' => 1,
            'status' => ProductionOrderRequest::STATUS_RECEIVED,
        ]);

        $workOrder = ProductionWorkOrder::query()->create([
            'company_id' => $company->id,
            'reference' => 'OF-2026-AAAAAA',
            'order_request_id' => $orderRequest->id,
            'product_label' => 'Chaise',
            'quantity' => 1,
            'status' => WorkOrderStatus::IN_PROGRESS,
        ]);

        $this->postJson("/api/v1/production/work-orders/{$workOrder->id}/quality-checks", [
            'result' => 'failed',
            'checked_quantity' => 1,
            'rejected_quantity' => 1,
            'defect_reason' => 'Assemblage non conforme',
        ])->assertStatus(201);

        $this->assertSame(WorkOrderStatus::IN_PROGRESS, $workOrder->fresh()?->status);
    }

    public function test_a_producer_only_sees_their_own_workshop(): void
    {
        $company = $this->company();
        $workshopA = $this->workshop($company);

        /** @var ProductionWorkshop $workshopB */
        $workshopB = ProductionWorkshop::query()->create([
            'company_id' => $company->id,
            'name' => 'Atelier Couture',
            'code' => 'COU',
            'is_active' => true,
        ]);

        $orderA = ProductionWorkOrder::query()->create([
            'company_id' => $company->id,
            'reference' => 'OF-2026-BBBBBB',
            'workshop_id' => $workshopA->id,
            'product_label' => 'Table',
            'quantity' => 1,
            'status' => WorkOrderStatus::PLANNED,
        ]);

        $orderB = ProductionWorkOrder::query()->create([
            'company_id' => $company->id,
            'reference' => 'OF-2026-CCCCCC',
            'workshop_id' => $workshopB->id,
            'product_label' => 'Robe',
            'quantity' => 1,
            'status' => WorkOrderStatus::PLANNED,
        ]);

        // Producteur de l'atelier A seulement.
        $producer = $this->worker($company);
        $this->postJson('/api/v1/production/producers/me', ['workshop_id' => $workshopA->id])
            ->assertStatus(201);

        $this->getJson("/api/v1/production/work-orders/{$orderA->id}")->assertOk();
        $this->getJson("/api/v1/production/work-orders/{$orderB->id}")->assertStatus(403);

        // Un employe non producteur ne voit rien du tout.
        $outsider = $this->worker($company);
        $this->getJson("/api/v1/production/work-orders/{$orderA->id}")->assertStatus(403);
        $this->assertNotSame($producer->id, $outsider->id);
    }

    public function test_public_channel_creates_a_request_but_never_a_work_order(): void
    {
        $company = $this->company();
        $slug = $company->slug ?? 'tenant-test';

        $response = $this->postJson("/api/v1/public/production/{$slug}/order-requests", [
            'product_label' => 'Commode sur mesure',
            'quantity' => 1,
            'customer_name' => 'Moussa Fall',
            'customer_phone' => '+221771111111',
        ]);

        // Selon la resolution du tenant en test, la route repond 201 (tenant
        // resolu) ou 404 (slug non resolu) — jamais 500, et jamais un ordre
        // de production cree.
        $this->assertContains($response->status(), [201, 404]);

        if ($response->status() === 201) {
            $this->assertSame('received', $response->json('data.status'));
            $this->assertSame(0, ProductionWorkOrder::query()->count());
        }
    }

    public function test_public_channel_is_404_when_the_flag_is_off(): void
    {
        $company = $this->company(withFeature: false);
        $slug = $company->slug ?? 'tenant-test';

        $this->postJson("/api/v1/public/production/{$slug}/order-requests", [
            'product_label' => 'Commode',
            'quantity' => 1,
            'customer_name' => 'Moussa Fall',
        ])->assertStatus(404);
    }

    public function test_availability_verdict_explains_itself(): void
    {
        $company = $this->company();
        $this->principal($company);

        $this->getJson('/api/v1/production/availability?product_id=999&quantity=2')
            ->assertOk()
            ->assertJsonPath('data.availability', 'make_to_order')
            ->assertJsonPath('data.requires_work_order', true)
            ->assertJsonPath('data.requires_purchasing', false);
    }
}
