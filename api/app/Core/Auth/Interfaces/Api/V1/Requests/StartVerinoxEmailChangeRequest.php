<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Demarrage d'un changement d'adresse e-mail Verinox.
 */
final class StartVerinoxEmailChangeRequest extends FormRequest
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
            'new_email' => ['required', 'email', 'max:254'],
            'current_password' => ['required', 'string', 'max:1024'],
        ];
    }
}
