<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Emission d'un bon de commande matiere (BC-42, #10055).
 *
 * `idempotency_key` est optionnelle mais FORTEMENT recommandee : c'est elle
 * qui empeche un retry reseau de creer deux bons. Le client mobile la
 * genere une fois et la reutilise sur tous les retries de la meme action.
 */
class StoreMaterialOrderRequest extends FormRequest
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
            'supplier_id' => ['nullable', 'integer', 'min:1'],
            'expected_at' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
