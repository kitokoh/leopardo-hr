<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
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
        $routeUnit = $this->route('unit');
        $ignoreId = is_numeric($routeUnit) ? (int) $routeUnit : 0;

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
