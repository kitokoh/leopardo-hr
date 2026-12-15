<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Verification du code envoye a la nouvelle adresse e-mail Verinox.
 */
final class VerifyVerinoxEmailChangeRequest extends FormRequest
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
            'code' => ['required', 'string', 'regex:/^\d{8}$/'],
        ];
    }
}
