<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\ProductionTaskStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionTask;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Affecte une tache a un collaborateur (BC-42, issue #10054).
 *
 * ## Le controle cross-tenant est un 404, pas un 403
 *
 * Si l'employe cible n'appartient pas au tenant courant, on repond
 * « introuvable » (404). Un 403 confirmerait son existence dans un autre
 * tenant — c'est une fuite d'information, et c'est la convention du depot
 * pour toute ressource cross-tenant.
 *
 * ## Pourquoi on ne verifie pas ici que l'employe est producteur
 *
 * L'affectation est faite par un responsable qui decoupe ; l'employe
 * affecte peut etre n'importe quel collaborateur de l'atelier (un apprenti
 * fait une tache sans etre « producteur »). Exiger le profil producteur ici
 * interdirait de faire travailler un apprenti. Le profil producteur sert au
 * PERIMETRE DE LECTURE (voir `ProductionProducerPolicy`), pas a
 * l'affectation.
 */
final class AssignTaskAction
{

    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}
    public function execute(ProductionTask $task, int $employeeId): ProductionTask
    {
        return $this->transactions->run(function () use ($task, $employeeId): ProductionTask {
            $employee = Employee::query()->find($employeeId);

            if (! $employee instanceof Employee) {
                throw ProductionException::employeeNotFound();
            }

            if (! $task->status->isOpen()) {
                throw ProductionException::workOrderClosedForTasks($task->status->value);
            }

            $task->assigned_employee_id = $employee->id;
            $task->save();

            return $task;
        });
    }
}
