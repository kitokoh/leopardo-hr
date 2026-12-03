<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mise à jour d'une prestation — SALON-001.
 *
 * `code` unique par tenant, en IGNORANT la prestation éditée (sinon un simple
 * changement de nom échouerait sur sa propre ligne).
 */
class UpdateSalonServiceRequest extends FormRequest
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
        $serviceId = $this->route('service');

        return [
            'code' => [
                'sometimes', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('salon_services', 'code')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($serviceId),
            ],
            'name' => ['sometimes', 'string', 'max:191'],
            'category' => ['sometimes', Rule::in(SalonService::CATEGORIES)],
            'duration_minutes' => ['sometimes', 'integer', 'min:5', 'max:600'],
            'buffer_minutes' => ['sometimes', 'integer', 'min:0', 'max:120'],
            'price' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
