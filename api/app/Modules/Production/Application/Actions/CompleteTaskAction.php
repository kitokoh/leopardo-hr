<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\ProductionTaskStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionTask;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Termine une tache de production (BC-42, issue #10054).
 *
 * ## Deux gardes, et elles sont differentes
 *
 * 1. **La tache doit etre ouverte.** Rouvrir une tache terminee invaliderait
 *    une validation qualite deja prononcee sur cet etat.
 * 2. **Un employe ne termine que SES taches.** Un responsable (droit
 *    `production.tasks.manage`) peut terminer n'importe laquelle — c'est
 *    necessaire quand un employe est absent et que la production ne peut
 *    pas attendre son retour.
 *
 * ## Pourquoi la tache doit avoir un responsable
 *
 * Terminer une tache non affectee reviendrait a dire « c'est fait » sans
 * que personne n'en reponde. On refuse : affecter d'abord, terminer ensuite.
 */
final class CompleteTaskAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}

    public function execute(
        ProductionTask $task,
        int $actorEmployeeId,
        bool $actorCanManageAll = false,
        ?string $note = null,
    ): ProductionTask {
        return $this->transactions->run(function () use ($task, $actorEmployeeId, $actorCanManageAll, $note): ProductionTask {
            if (! $task->status->isOpen()) {
                throw ProductionException::workOrderClosedForTasks($task->status->value);
            }

            if ($task->assigned_employee_id === null) {
                throw ProductionException::taskNotAssignedToEmployee();
            }

            if (! $actorCanManageAll && ! $task->isAssignedTo($actorEmployeeId)) {
                throw ProductionException::taskNotAssignedToEmployee();
            }

            $task->status = ProductionTaskStatus::DONE;
            $task->completed_at = now();
            $task->completed_by = $actorEmployeeId;

            if ($note !== null) {
                $task->note = $note;
            }

            $task->save();

            $workOrder = $task->workOrder;

            if ($workOrder !== null) {
                $workOrder->recalculateProgress()->save();
            }

            return $task;
        });
    }
}
