<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisie d'une quantite comptee sur une ligne d'inventaire (#10161).
 */
class RecordRetailInventoryCountItemRequest extends FormRequest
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
            'counted_qty' => ['required', 'numeric', 'min:0'],
            'reason_code' => ['nullable', 'string', 'max:30'],
        ];
    }
}
