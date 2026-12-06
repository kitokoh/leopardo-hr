<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de mise a jour d'un type de billet (#10285).
 */
final class UpdateTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageTickets (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'price_minor' => ['sometimes', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'quota' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000000'],
            'min_per_order' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'max_per_order' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'sales_start_at' => ['sometimes', 'nullable', 'date'],
            'sales_end_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
