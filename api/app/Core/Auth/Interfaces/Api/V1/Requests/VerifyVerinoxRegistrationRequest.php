<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use App\Shared\Rules\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Verification du code e-mail et creation du compte Verinox.
 */
final class VerifyVerinoxRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:254'],
            'code' => ['required', 'string', 'regex:/^\d{8}$/'],
            'password' => PasswordPolicy::required(confirmed: true),
        ];
    }
}
