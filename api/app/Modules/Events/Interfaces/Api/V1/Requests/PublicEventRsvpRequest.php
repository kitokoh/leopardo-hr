<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reponse d'un invite a une invitation publique (#10290).
 *
 * Le jeton opaque identifie l'invite : un jeton inconnu repond 404 uniforme,
 * la liste des invites n'est jamais enumerable.
 */
final class PublicEventRsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // surface publique : jeton opaque + tenant resolu par le slug
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'response' => ['required', 'string', 'in:accepted,declined,maybe'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
