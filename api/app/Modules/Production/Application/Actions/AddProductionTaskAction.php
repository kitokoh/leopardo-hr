<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\ProductionTaskKind;
use App\Modules\Production\Domain\Enums\ProductionTaskStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionTask;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Ajoute une tache a un ordre de production (BC-42, issue #10054).
 *
 * ## Pourquoi refuser une tache sur un ordre clos
 *
 * Une fois le controle qualite demande, ajouter une tache OBLIGATOIRE
 * rendrait l'invariant « toutes les taches obligatoires terminees »
 * impossible a satisfaire sans rouvrir l'ordre. On refuse la tache au lieu
 * de laisser l'atelier se peindre dans un coin.
 *
 * ## L'avancement est recalcule, jamais incremente
 *
 * Apres chaque ajout, `recalculateProgress()` recompte depuis les taches.
 * Un compteur incremente finit par mentir (tache annulee, rejeu) ; un
 * recalcul ne peut pas deriver.
 */
final class AddProductionTaskAction
{

    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}
    public function execute(
        ProductionWorkOrder $workOrder,
        string $label,
        ProductionTaskKind $kind = ProductionTaskKind::TRANSFORMATION,
        bool $isRequired = true,
        ?int $assignedEmployeeId = null,
        ?float $estimatedHours = null,
        ?string $dueAt = null,
    ): ProductionTask {
        if (! $workOrder->status->acceptsNewTasks()) {
            throw ProductionException::workOrderClosedForTasks($workOrder->status->value);
        }

        return $this->transactions->run(function () use ($workOrder, $label, $kind, $isRequired, $assignedEmployeeId, $estimatedHours, $dueAt): ProductionTask {
            $position = (int) $workOrder->tasks()->max('position') + 1;

            $task = new ProductionTask([
                'company_id' => $workOrder->company_id,
                'work_order_id' => $workOrder->id,
                'label' => $label,
                'kind' => $kind,
                'status' => ProductionTaskStatus::TODO,
                'is_required' => $isRequired,
                'assigned_employee_id' => $assignedEmployeeId,
                'estimated_hours' => $estimatedHours,
                'due_at' => $dueAt,
                'position' => $position,
            ]);

            $task->save();

            $workOrder->recalculateProgress()->save();

            return $task;
        });
    }
}
