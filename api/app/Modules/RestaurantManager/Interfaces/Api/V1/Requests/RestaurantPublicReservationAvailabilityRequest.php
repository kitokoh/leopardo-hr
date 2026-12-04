<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * #10165 — validation des créneaux publics d'une branche.
 *
 * Route publique SANS auth : l'existence/publicité de la branche est tranchée
 * fail-closed par `RestaurantPublicBranchResolver` (404). Seuls la date et le
 * nombre de couverts sont acceptés du client.
 */
class RestaurantPublicReservationAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route publique : garde-fous fail-closed dans le contrôleur.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'covers' => ['sometimes', 'integer', 'min:1', 'max:999'],
        ];
    }
}
