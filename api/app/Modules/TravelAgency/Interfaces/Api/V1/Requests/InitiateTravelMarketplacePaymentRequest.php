<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide l'initiation d'un paiement de réservation marketplace.
 */
class InitiateTravelMarketplacePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'booking_reference' => ['required', 'string', 'max:40'],
            'provider_code' => ['required', 'string', 'in:cash,pvit,momo,card'],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ];
    }
}
