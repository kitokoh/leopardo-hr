<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Ouverture d'un inventaire physique (#10161).
 *
 * `location_id` doit appartenir au tenant de l'acteur : la regle `exists`
 * porte le filtre `company_id`, sinon un identifiant d'un autre tenant
 * passerait la validation puis echouerait en 404 plus loin.
 */
class StoreRetailInventoryCountRequest extends FormRequest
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
        /** @var Employee|null $user */
        $user = $this->user();

        return [
            'location_id' => [
                'required',
                'integer',
                Rule::exists('retail_locations', 'id')
                    ->where('company_id', (string) $user?->company_id),
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
