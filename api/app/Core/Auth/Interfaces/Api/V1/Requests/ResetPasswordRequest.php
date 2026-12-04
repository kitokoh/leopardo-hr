<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use App\Shared\Rules\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reinitialisation de mot de passe par jeton (endpoint public `reset`).
 *
 * #10138 — validation en ligne deplacee dans une classe nommee (garde
 * « FormRequest partout », #9699/#9706).
 *
 * #5620 — `PasswordPolicy::required()` : au moins 12 caracteres dont un
 * chiffre, coherent avec l'indicateur de force du frontend ; #7995 —
 * politique unique centralisee.
 */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Le porteur du jeton est le seul autorise ; la verification du
        // jeton et de son expiration reste dans le controleur.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:64'],
            // Issue #5620 : min 8 caracteres + au moins 1 chiffre.
            'password' => PasswordPolicy::required(), // #7995 — politique unique
        ];
    }
}
