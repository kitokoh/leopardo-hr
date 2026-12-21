<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class VerifyUserPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('user_api') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone_e164' => ['required', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'size:2'],
            'current_password' => ['required', 'string', 'max:1024'],
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ];
    }
}
