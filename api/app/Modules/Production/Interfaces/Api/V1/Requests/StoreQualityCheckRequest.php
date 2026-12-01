<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Enregistrement d'un controle qualite (BC-42, #10056).
 *
 * `rejected_quantity` est validee contre `checked_quantity` dans l'action
 * (pas ici) : la regle « rebut <= controle » est un invariant metier, et
 * elle doit tenir meme si un autre appelant que ce FormRequest invoque
 * l'action. Une regle de validation HTTP n'est pas une regle de domaine.
 */
class StoreQualityCheckRequest extends FormRequest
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
            'result' => ['required', 'string', 'in:pending,passed,failed'],
            'checked_quantity' => ['required', 'numeric', 'min:0'],
            'rejected_quantity' => ['nullable', 'numeric', 'min:0'],
            'defect_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
