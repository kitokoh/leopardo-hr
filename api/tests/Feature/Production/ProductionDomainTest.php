<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use App\Modules\Production\Domain\Enums\ProductionAvailability;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Support\ProductionReference;
use App\Modules\Production\Domain\ValueObjects\AvailabilityVerdict;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;
use PHPUnit\Framework\TestCase;

/**
 * Tests PURS du domaine Production (BC-42) — aucune base, aucun Laravel.
 *
 * C'est le point du socle : la machine a etats et le verdict de
 * disponibilite sont des objets sans dependance, donc testables en
 * millisecondes. Si ces tests exigent un jour une base, c'est que le
 * domaine a ete contamine par l'infrastructure.
 */
final class ProductionDomainTest extends TestCase
{
    public function test_state_machine_allows_the_nominal_path(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertTrue($machine->canTransition(WorkOrderStatus::PLANNED, WorkOrderStatus::IN_PROGRESS));
        $this->assertTrue($machine->canTransition(WorkOrderStatus::IN_PROGRESS, WorkOrderStatus::QUALITY_PENDING));
        $this->assertTrue($machine->canTransition(WorkOrderStatus::QUALITY_PENDING, WorkOrderStatus::RELEASED));
        $this->assertTrue($machine->canTransition(WorkOrderStatus::RELEASED, WorkOrderStatus::DELIVERED));
    }

    public function test_state_machine_allows_the_materials_detour(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertTrue($machine->canTransition(WorkOrderStatus::PLANNED, WorkOrderStatus::AWAITING_MATERIALS));
        $this->assertTrue($machine->canTransition(WorkOrderStatus::AWAITING_MATERIALS, WorkOrderStatus::IN_PROGRESS));
    }

    public function test_failed_quality_sends_the_order_back_to_the_workshop(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertTrue($machine->canTransition(WorkOrderStatus::QUALITY_PENDING, WorkOrderStatus::IN_PROGRESS));
    }

    public function test_state_machine_refuses_skipping_quality(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertFalse($machine->canTransition(WorkOrderStatus::IN_PROGRESS, WorkOrderStatus::RELEASED));
        $this->assertFalse($machine->canTransition(WorkOrderStatus::PLANNED, WorkOrderStatus::RELEASED));
    }

    public function test_terminal_states_are_closed(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertSame([], $machine->allowedFrom(WorkOrderStatus::DELIVERED));
        $this->assertSame([], $machine->allowedFrom(WorkOrderStatus::CANCELLED));
    }

    public function test_transition_throws_a_stable_error_code(): void
    {
        $machine = new ProductionStateMachine;

        try {
            $machine->transition(WorkOrderStatus::PLANNED, WorkOrderStatus::DELIVERED);
            $this->fail('Une transition interdite doit lever.');
        } catch (ProductionException $e) {
            $this->assertSame('INVALID_PRODUCTION_TRANSITION', $e->errorCode());
        }
    }

    public function test_materials_covered_moves_planned_and_awaiting_to_in_progress(): void
    {
        $machine = new ProductionStateMachine;

        $this->assertSame(
            WorkOrderStatus::IN_PROGRESS,
            $machine->afterMaterialsCovered(WorkOrderStatus::PLANNED),
        );
        $this->assertSame(
            WorkOrderStatus::IN_PROGRESS,
            $machine->afterMaterialsCovered(WorkOrderStatus::AWAITING_MATERIALS),
        );
        // Un ordre deja en production ne bouge pas.
        $this->assertSame(
            WorkOrderStatus::IN_PROGRESS,
            $machine->afterMaterialsCovered(WorkOrderStatus::IN_PROGRESS),
        );
    }

    public function test_available_verdict_does_not_require_a_work_order(): void
    {
        $verdict = AvailabilityVerdict::available(10.0, 4.0);

        $this->assertSame(ProductionAvailability::AVAILABLE, $verdict->availability);
        $this->assertFalse($verdict->requiresWorkOrder());
        $this->assertFalse($verdict->requiresPurchasing());
        $this->assertStringContainsString('Disponible en stock', $verdict->toArray()['reason']);
    }

    public function test_make_to_order_without_shortage_requires_no_purchasing(): void
    {
        $verdict = AvailabilityVerdict::makeToOrder(0.0, 4.0);

        $this->assertSame(ProductionAvailability::MAKE_TO_ORDER, $verdict->availability);
        $this->assertTrue($verdict->requiresWorkOrder());
        $this->assertFalse($verdict->requiresPurchasing());
    }

    public function test_make_to_order_with_shortage_requires_purchasing_and_names_the_material(): void
    {
        $verdict = AvailabilityVerdict::makeToOrder(0.0, 4.0, [
            ['material' => 'Tissu wax', 'required' => 8.0, 'available' => 2.0, 'shortfall' => 6.0, 'unit' => 'm'],
        ]);

        $this->assertSame(ProductionAvailability::MAKE_TO_ORDER_AWAITING_MATERIALS, $verdict->availability);
        $this->assertTrue($verdict->requiresPurchasing());

        $payload = $verdict->toArray();
        $this->assertStringContainsString('Tissu wax', $payload['reason']);
        $this->assertStringContainsString('6', $payload['reason']);
        $this->assertCount(1, $payload['shortages']);
    }

    public function test_reference_is_prefixed_dated_and_not_sequential(): void
    {
        $a = ProductionReference::make(ProductionReference::PREFIX_WORK_ORDER);
        $b = ProductionReference::make(ProductionReference::PREFIX_WORK_ORDER);

        $this->assertMatchesRegularExpression('/^OF-\d{4}-[A-Z0-9]{6}$/', $a);
        $this->assertNotSame($a, $b, 'Deux references ne doivent pas etre devinables l\'une de l\'autre.');
    }
}
