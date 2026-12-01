<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ajout d'une tache a un ordre de production (BC-42, #10054).
 *
 * `is_required` vaut `true` par defaut : une tache ajoutee sans precision
 * est presque toujours une etape du process. Le defaut inverse laisserait
 * passer des taches optionnelles qui ne bloquent rien — et l'atelier
 * croirait que la gamme est complete alors qu'il manque une etape.
 */
class StoreProductionTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:190'],
            'kind' => ['nullable', 'string', 'in:preparation,transformation,finishing,inspection,packaging'],
            'is_required' => ['nullable', 'boolean'],
            'assigned_employee_id' => ['nullable', 'integer', 'min:1'],
            'estimated_hours' => ['nullable', 'numeric', 'gt:0', 'max:10000'],
            'due_at' => ['nullable', 'date'],
        ];
    }
}
