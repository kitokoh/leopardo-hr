<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListPlatformVerinoxCustomerAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'in:active,suspended'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
