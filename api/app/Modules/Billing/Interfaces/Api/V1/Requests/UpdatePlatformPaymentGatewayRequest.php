<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use App\Modules\Billing\Domain\Models\PaymentGatewaySetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePlatformPaymentGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route applies platform.auth and platform.permission middleware.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'gateway' => ['required', Rule::in(PaymentGatewaySetting::GATEWAYS)],
            'mode' => ['sometimes', Rule::in(PaymentGatewaySetting::MODES)],
            'is_active' => ['sometimes', 'boolean'],
            'config' => ['sometimes', 'array'],
            'config.*' => ['nullable', 'string', 'max:255'],
            'secrets' => ['sometimes', 'array'],
            'secrets.*' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
