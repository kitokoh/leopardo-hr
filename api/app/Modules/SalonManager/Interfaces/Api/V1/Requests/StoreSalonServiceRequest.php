<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une prestation — SALON-001.
 *
 * `code` unique PAR TENANT (contrainte `salon_services_company_code_unique`) :
 * la règle `unique` est donc scopée `company_id`, sinon deux salons ne
 * pourraient pas utiliser le même code `COUPE`.
 */
class StoreSalonServiceRequest extends FormRequest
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
        $companyId = $this->user()?->getAttribute('company_id');

        return [
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('salon_services', 'code')->where(
                    fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'name' => ['required', 'string', 'max:191'],
            'category' => ['required', Rule::in(SalonService::CATEGORIES)],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
