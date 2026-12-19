<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the amount used to record a reservation deposit. */
final class DepositRestaurantReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // RestaurantReservationPolicy::update() remains authoritative in the controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount_minor' => ['required', 'integer', 'min:1'],
        ];
    }
}
