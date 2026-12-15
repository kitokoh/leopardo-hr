<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateVerinoxCustomerAccountStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:active,suspended'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ];
    }
}
