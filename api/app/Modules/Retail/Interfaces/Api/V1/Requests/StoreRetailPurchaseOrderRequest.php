<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation d'un bon de commande fournisseur (#10161).
 *
 * Toutes les references (emplacement, fournisseur, produits) sont filtrees
 * par `company_id` : un identifiant d'un autre tenant ne doit pas pouvoir
 * entrer dans un bon de commande.
 */
class StoreRetailPurchaseOrderRequest extends FormRequest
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
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('retail_suppliers', 'id')->where('company_id', $companyId),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('retail_purchase_orders', 'reference')->where('company_id', $companyId),
            ],
            'expected_at' => ['nullable', 'date'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('retail_products', 'id')->where('company_id', $companyId),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0'],
        ];
    }
}
