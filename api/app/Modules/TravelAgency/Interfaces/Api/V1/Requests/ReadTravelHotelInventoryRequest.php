<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Valide la fenêtre de lecture de la grille d’inventaire hôtelière.
 */
class ReadTravelHotelInventoryRequest extends FormRequest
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
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('from') || $validator->errors()->has('to')) {
                return;
            }

            $from = $this->input('from') ?: Carbon::today()->toDateString();
            $to = $this->input('to') ?: Carbon::today()->addDays(30)->toDateString();
            $fromDate = Carbon::parse((string) $from);
            $toDate = Carbon::parse((string) $to);

            if ($toDate->lt($fromDate)) {
                $validator->errors()->add('to', 'La date de fin doit être postérieure ou égale à la date de début.');

                return;
            }

            if ($fromDate->diffInDays($toDate) + 1 > 90) {
                $validator->errors()->add('to', 'La grille d’inventaire est limitée à 90 jours par demande.');
            }
        });
    }
}
