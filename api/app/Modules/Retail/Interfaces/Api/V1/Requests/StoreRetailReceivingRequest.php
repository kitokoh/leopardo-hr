<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reception de marchandise (#10161).
 *
 * `idempotency_key` est optionnel mais, quand il est fourni, il permet de
 * rejouer un appel sans creer deux receptions : la contrainte d'unicite est
 * portee par le service, pas par cette regle.
 */
class StoreRetailReceivingRequest extends FormRequest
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
        $companyId = (string) $user?->company_id;

        return [
            'location_id' => [
                'required',
                'integer',
                Rule::exists('retail_locations', 'id')->where('company_id', $companyId),
            ],
            'purchase_order_id' => [
                'nullable',
                'integer',
                Rule::exists('retail_purchase_orders', 'id')->where('company_id', $companyId),
            ],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('retail_suppliers', 'id')->where('company_id', $companyId),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('retail_receivings', 'reference')->where('company_id', $companyId),
            ],
            'document_ref' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'min:8', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('retail_products', 'id')->where('company_id', $companyId),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost_minor' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
