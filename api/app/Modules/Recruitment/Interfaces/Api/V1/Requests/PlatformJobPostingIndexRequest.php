<?php

declare(strict_types=1);

namespace App\Modules\Recruitment\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtres de la liste plateforme des offres de recrutement.
 */
final class PlatformJobPostingIndexRequest extends FormRequest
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
            'company_id' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,published,closed,archived'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
