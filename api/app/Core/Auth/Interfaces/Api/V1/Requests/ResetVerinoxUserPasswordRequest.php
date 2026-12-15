<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use App\Shared\Rules\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reinitialisation effective du mot de passe d'un compte Verinox.
 */
final class ResetVerinoxUserPasswordRequest extends FormRequest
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
            'token' => ['required', 'string', 'size:64', 'regex:/^[A-Za-z0-9]{64}$/'],
            'password' => PasswordPolicy::required(confirmed: true),
        ];
    }
}
