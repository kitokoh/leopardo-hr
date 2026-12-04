<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Demande de reinitialisation de mot de passe (endpoint public `forgot`).
 *
 * #10138 — la validation en ligne vivait dans `PasswordResetController`
 * (`$request->validate([...])`), ce que la garde « FormRequest partout »
 * (#9699/#9706) refuse pour toute validation nouvelle. Les regles sont
 * identiques a l'ancienne validation en ligne : aucun changement de
 * comportement, seulement le deplacement de la regle dans une classe nommee.
 */
class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Endpoint public : l'anti-enumeration est assuree par la reponse
        // identique que l'e-mail existe ou non, pas par une permission.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
        ];
    }
}
