<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Creation d'une prestation salon (SALON-001).
 */
class StoreSalonServiceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_min' => ['required', 'integer', 'between:5,480'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
            'active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
