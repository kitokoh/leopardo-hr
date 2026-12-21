<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Billing\Domain\Models\TenantPaymentProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreTenantPaymentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof Employee && $actor->isManager();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(TenantPaymentProfile::TYPES)],
            'label' => ['required', 'string', 'max:120'],
            'details' => ['sometimes', 'array'],
            'details.*' => ['nullable', 'string', 'max:255'],
            'details.mode' => ['sometimes', 'required', 'string', Rule::in(['test', 'live'])],
            'secrets' => ['sometimes', 'array'],
            'secrets.*' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
