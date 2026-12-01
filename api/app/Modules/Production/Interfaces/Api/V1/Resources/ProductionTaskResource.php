<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Resources;

use App\Modules\Production\Domain\Models\ProductionTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation d'une tache de production (BC-42).
 *
 * `is_mine` est calcule cote serveur a partir de l'acteur : le client
 * mobile affiche le bouton « terminer » sur cette seule base. Laisser le
 * client comparer `assigned_employee_id` a son propre identifiant marcherait
 * aussi, mais dupliquerait une regle d'autorisation dans l'interface — et
 * une regle dupliquee finit par diverger.
 *
 * @mixin ProductionTask
 */
class ProductionTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ProductionTask $task */
        $task = $this->resource;

        $actorId = $request->user()?->id;

        return [
            'id' => $task->id,
            'work_order_id' => $task->work_order_id,
            'label' => $task->label,
            'kind' => $task->kind->value,
            'kind_label' => $task->kind->label(),
            'status' => $task->status->value,
            'status_label' => $task->status->label(),
            'is_required' => (bool) $task->is_required,
            'assigned_employee_id' => $task->assigned_employee_id,
            'is_mine' => $actorId !== null && $task->isAssignedTo((int) $actorId),
            'estimated_hours' => $task->estimated_hours !== null ? (float) $task->estimated_hours : null,
            'due_at' => $task->due_at?->toIso8601String(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'position' => $task->position,
        ];
    }
}
