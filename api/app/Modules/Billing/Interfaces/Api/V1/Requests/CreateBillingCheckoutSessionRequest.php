<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Billing\Domain\Enums\PlanCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateBillingCheckoutSessionRequest extends FormRequest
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
            'plan' => ['required', Rule::in(PlanCode::values())],
            'billing' => ['sometimes', Rule::in(['monthly', 'annual'])],
            'success_url' => ['required', 'url', 'max:500'],
            'cancel_url' => ['required', 'url', 'max:500'],
        ];
    }
}
