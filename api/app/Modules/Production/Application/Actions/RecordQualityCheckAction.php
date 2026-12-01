<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\QualityCheckResult;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionQualityCheck;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Support\TransactionRunner;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;

/**
 * Enregistre un controle qualite (BC-42, issue #10056).
 *
 * ## Les trois issues possibles, et ce qu'elles declenchent
 *
 * - `passed` : l'ordre passe en `quality_pending` puis peut etre valide
 *   (`ReleaseWorkOrderAction`). On ne le valide PAS ici : le controle et la
 *   decision de sortie sont deux actes, souvent deux personnes.
 * - `failed` : l'ordre RETOURNE en `in_progress`. On reprend, on ne jette
 *   pas — et le rebut est enregistre pour que le compte de livraison soit
 *   juste.
 * - `pending` : rien ne bouge, le controle est ouvert.
 *
 * ## La garde d'entree
 *
 * On ne peut controler que ce qui est en production ou deja en attente de
 * controle. Controler un ordre `planned` reviendrait a valider un travail
 * qui n'a pas commence.
 */
final class RecordQualityCheckAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
        private readonly ProductionStateMachine $machine = new ProductionStateMachine) {}

    public function execute(
        ProductionWorkOrder $workOrder,
        QualityCheckResult $result,
        float $checkedQuantity,
        float $rejectedQuantity = 0.0,
        ?string $defectReason = null,
        ?int $checkedBy = null,
    ): ProductionQualityCheck {
        if (! $workOrder->status->acceptsQualityCheck()) {
            throw ProductionException::invalidTransition($workOrder->status->value, 'quality_check');
        }

        if ($rejectedQuantity < 0 || $rejectedQuantity > $checkedQuantity) {
            throw ProductionException::invalidQuantity('le rebut doit etre compris entre 0 et la quantite controlee.');
        }

        return $this->transactions->run(function () use ($workOrder, $result, $checkedQuantity, $rejectedQuantity, $defectReason, $checkedBy): ProductionQualityCheck {
            $check = new ProductionQualityCheck([
                'company_id' => $workOrder->company_id,
                'work_order_id' => $workOrder->id,
                'result' => $result,
                'checked_quantity' => $checkedQuantity,
                'rejected_quantity' => $rejectedQuantity,
                'defect_reason' => $defectReason,
                'checked_by' => $checkedBy,
                'checked_at' => now(),
            ]);

            $check->save();

            if ($result === QualityCheckResult::PASSED && $workOrder->status === WorkOrderStatus::IN_PROGRESS) {
                $workOrder->transitionTo(WorkOrderStatus::QUALITY_PENDING, $this->machine);
                $workOrder->save();
            }

            if ($result === QualityCheckResult::FAILED && $workOrder->status === WorkOrderStatus::QUALITY_PENDING) {
                // Retour atelier : le graphe autorise quality_pending -> in_progress.
                $workOrder->transitionTo(WorkOrderStatus::IN_PROGRESS, $this->machine);
                $workOrder->save();
            }

            return $check;
        });
    }
}
