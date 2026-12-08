<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de creation d'un type de billet (#10285).
 *
 * `sold_count` n'est jamais accepte du client : c'est un compteur tenu par
 * le service d'emission. L'accepter permettrait de « liberer » des places
 * en ecrivant un chiffre.
 */
final class StoreTicketTypeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_minor' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'min_per_order' => ['nullable', 'integer', 'min:1', 'max:100'],
            'max_per_order' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => ['nullable', 'date', 'after_or_equal:sales_start_at'],
            'is_active' => ['nullable', 'boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
