<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'une tache de checklist (#10289).
 *
 * @mixin EventTask
 */
final class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventTask $task */
        $task = $this->resource;

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'priority' => $task->priority->value,
            'priority_label' => $task->priority->label(),
            'due_at' => $task->due_at?->toIso8601String(),
            'assigned_employee_id' => $task->assigned_employee_id,
            'is_done' => (bool) $task->is_done,
            'is_overdue' => $task->isOverdue(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'position' => $task->position,
        ];
    }
}
