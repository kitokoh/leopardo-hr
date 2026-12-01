<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Horaire d'ouverture (salon ou dérogation collaborateur) — SALON-001.
 *
 * `is_closed = true` n'exige AUCUNE heure : c'est le cas « fermé le
 * dimanche ». Sinon `opens_at` et `closes_at` sont requis et ordonnés.
 */
class StoreSalonOpeningHourRequest extends FormRequest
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
            'weekday' => ['required', 'integer', 'between:0,6'],
            'staff_id' => ['nullable', 'integer'],
            'is_closed' => ['nullable', 'boolean'],
            'opens_at' => ['nullable', 'date_format:H:i', 'required_if:is_closed,false'],
            'closes_at' => ['nullable', 'date_format:H:i', 'required_if:is_closed,false', 'after:opens_at'],
        ];
    }
}
