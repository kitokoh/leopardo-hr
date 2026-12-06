<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Horaires d'ouverture du salon (SALON-001).
 */
class UpdateSalonHoursRequest extends FormRequest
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
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.open_min' => ['required', 'integer', 'between:0,1439'],
            'hours.*.close_min' => ['required', 'integer', 'between:1,1440'],
            'hours.*.closed' => ['required', 'boolean'],
        ];
    }
}
