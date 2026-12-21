<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateBillingPortalSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'return_url' => ['required', 'url', 'max:500'],
        ];
    }
}
