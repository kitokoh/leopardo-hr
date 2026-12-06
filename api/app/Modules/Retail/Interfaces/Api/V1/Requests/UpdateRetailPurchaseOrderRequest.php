<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Modification d'un bon de commande encore en brouillon (#10161).
 *
 * Le statut est verifie dans le controleur (seul un brouillon est modifiable) :
 * cette regle depend de l'etat de la ressource, pas de la requete.
 */
class UpdateRetailPurchaseOrderRequest extends FormRequest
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
            'expected_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => [
                'required_with:items',
                'integer',
                Rule::exists('retail_products', 'id')->where('company_id', $companyId),
            ],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price_minor' => ['required_with:items', 'integer', 'min:0'],
        ];
    }
}
