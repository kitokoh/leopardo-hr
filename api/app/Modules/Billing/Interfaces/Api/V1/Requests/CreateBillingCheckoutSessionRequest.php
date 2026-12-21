<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use App\Modules\Billing\Domain\Enums\PlanCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateBillingCheckoutSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'plan' => ['required', Rule::in(PlanCode::values())],
            'billing' => ['sometimes', Rule::in(['monthly', 'annual'])],
            'success_url' => ['required', 'url', 'max:500'],
            'cancel_url' => ['required', 'url', 'max:500'],
        ];
    }
}
