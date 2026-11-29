<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Affectation d'une tache de production a un collaborateur (BC-42, #10054).
 *
 * L'appartenance de l'employe au tenant est verifiee par l'action, pas ici :
 * une regle `exists` sur une table tenant ne verrait pas le bon schema et
 * laisserait passer un identifiant d'un autre tenant.
 */
class AssignTaskRequest extends FormRequest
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
            'employee_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
