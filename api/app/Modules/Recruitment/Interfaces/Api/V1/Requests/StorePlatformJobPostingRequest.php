<?php

declare(strict_types=1);

namespace App\Modules\Recruitment\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Données validées d'une offre créée depuis la console plateforme.
 */
final class StorePlatformJobPostingRequest extends FormRequest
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
        return [
            'company_id' => ['required', 'string', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'location' => ['nullable', 'string', 'max:200'],
            'remote_policy' => ['nullable', 'in:onsite,hybrid,remote'],
            'contract_type' => ['nullable', 'in:cdi,cdd,stage,freelance'],
            'salary_range_min' => ['nullable', 'numeric', 'min:0'],
            'salary_range_max' => ['nullable', 'numeric', 'min:0', 'gte:salary_range_min'],
            'currency' => ['nullable', 'string', 'size:3'],
            'skills_required' => ['nullable', 'array'],
            'closes_at' => ['nullable', 'date', 'after:today'],
            'publish' => ['nullable', 'boolean'],
        ];
    }
}
