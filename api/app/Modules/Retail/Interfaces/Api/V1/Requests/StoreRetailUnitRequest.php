<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation / modification d'une unite de stock Retail (#10161).
 *
 * `code` est unique par tenant ; l'identifiant a ignorer en modification est
 * lu sur la route (`unit`), ce qui evite de dupliquer la regle dans le
 * controleur.
 */
class StoreRetailUnitRequest extends FormRequest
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
        /** @var Employee $actor */
        $actor = $this->user();

        $companyId = (string) $actor->company_id;

        // #10400 — `route('unit')` est un MODELE lie (route-model binding), pas
        // un entier : `(int) $model` levait « Object of class RetailUnit could
        // not be converted to int » sur CHAQUE mise a jour d'unite (500).
        $routeUnit = $this->route('unit');
        $ignoreId = $routeUnit instanceof RetailUnit ? (int) $routeUnit->getKey() : 0;

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('retail_units', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($ignoreId),
            ],
            'label' => ['required', 'string', 'max:60'],
            // Un facteur nul ou negatif effacerait un stock a la conversion :
            // on l'interdit plutot que de le corriger silencieusement.
            'conversion_factor' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'is_base' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }
}
