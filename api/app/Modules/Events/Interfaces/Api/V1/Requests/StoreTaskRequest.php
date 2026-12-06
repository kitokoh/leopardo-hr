<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de creation d'une tache de checklist (#10289).
 *
 * `is_done` et `completed_at` ne sont pas acceptes a la creation : une
 * tache nait ouverte. Le passage a « terminee » se fait par PATCH, qui pose
 * les deux champs ensemble.
 */
final class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageBudget (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'due_at' => ['nullable', 'date'],
            'assigned_employee_id' => ['nullable', 'integer', 'min:1'],
            'position' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
