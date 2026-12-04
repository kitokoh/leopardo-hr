<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use App\Modules\RestaurantManager\Domain\Enums\RestaurantAllergen;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProductAllergen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * #10217 (RESTO-PUB-01) — Déclaration des allergènes d'un produit.
 *
 * `allergens` remplace intégralement la déclaration du produit (idempotent :
 * rejouer le même payload ne crée pas de doublon). Chaque code appartient au
 * référentiel figé `RestaurantAllergen` : un code inconnu est refusé en 422,
 * donc aucun libellé libre non traduit ne peut entrer en base.
 */
class UpdateRestaurantProductAllergensRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Garde de permission portée par la route.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'allergens' => ['present', 'array', 'max:14'],
            'allergens.*.code' => [
                'required',
                'string',
                Rule::in(RestaurantAllergen::codes()),
            ],
            'allergens.*.presence' => [
                'sometimes',
                'string',
                Rule::in([
                    RestaurantProductAllergen::PRESENCE_CONTAINS,
                    RestaurantProductAllergen::PRESENCE_MAY_CONTAIN,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'allergens.*.code.in' => __('restaurant.allergens.unknown_code'),
        ];
    }
}
