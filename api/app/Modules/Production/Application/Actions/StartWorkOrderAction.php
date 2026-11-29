<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Demarre la production d'un ordre (BC-42, issue #10051).
 *
 * ## La garde qui compte
 *
 * On ne demarre PAS si la matiere n'est pas couverte. C'est ce qui donne un
 * sens a l'etat `awaiting_materials` : sans cette garde, l'etat serait
 * decoratif et l'atelier decouvrirait le manque au milieu du travail.
 *
 * ## Pourquoi une action separee de la creation
 *
 * Le decoupage (creation + taches) et le demarrage sont deux decisions
 * distinctes : on peut decouper une gamme aujourd'hui et demarrer demain
 * quand la matiere arrive. Les fusionner obligerait a tout faire d'un coup.
 */
final class StartWorkOrderAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
        private readonly ProductionStateMachine $machine = new ProductionStateMachine) {}

    public function execute(ProductionWorkOrder $workOrder): ProductionWorkOrder
    {
        return $this->transactions->run(function () use ($workOrder): ProductionWorkOrder {
            if (! $workOrder->materialsCovered()) {
                $missing = $workOrder->materialRequirements()
                    ->where('status', '!=', 'covered')
                    ->count();

                throw ProductionException::materialsNotCovered($missing);
            }

            $workOrder->transitionTo(WorkOrderStatus::IN_PROGRESS, $this->machine);
            $workOrder->save();

            return $workOrder;
        });
    }
}
