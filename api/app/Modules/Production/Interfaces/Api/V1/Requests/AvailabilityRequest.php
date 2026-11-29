<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Verdict de disponibilite demande par un collaborateur (BC-42, #10052).
 *
 * `quantity` est bornee a 100000 pour la meme raison que dans
 * `StoreOrderRequestRequest` : garde-fou anti-abus, pas une regle metier.
 */
class AvailabilityRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ];
    }
}
