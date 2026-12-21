<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PlatformSsoMfaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'challenge_id' => ['required', 'string', 'size:64'],
            'two_fa_code' => ['required', 'string', 'max:32'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
