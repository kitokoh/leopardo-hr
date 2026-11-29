<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Encaissement d'une commande publique (RESTO, #7728).
 *
 * `provider_code` reste optionnel : sans lui, le service retient le premier
 * provider EN LIGNE configure du tenant (carte prioritaire). Le service
 * fail-closed refuse cash/terminal sur ce chemin public.
 */
class PayPublicOrderRequest extends FormRequest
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
            'provider_code' => ['sometimes', 'nullable', 'string', 'max:30'],
            'idempotency_key' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
