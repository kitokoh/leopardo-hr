<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateTenantPaymentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'string', 'max:120'],
            'details' => ['sometimes', 'array'],
            'details.*' => ['nullable', 'string', 'max:255'],
            'details.mode' => ['sometimes', 'required', 'string', Rule::in(['test', 'live'])],
            'secrets' => ['sometimes', 'array'],
            'secrets.*' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
