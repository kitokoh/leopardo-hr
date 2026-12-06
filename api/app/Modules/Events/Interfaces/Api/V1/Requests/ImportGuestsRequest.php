<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de l'import en lot d'invites (#10290).
 *
 * L'organisateur colle une liste (un nom par ligne, ou `Nom;email;places`).
 * On accepte un tableau structure OU un texte brut : les deux usages
 * existent (copier depuis un tableur, ou taper une liste).
 */
final class ImportGuestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageGuests (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'guests' => ['required_without:raw', 'array', 'max:500'],
            'guests.*.name' => ['required', 'string', 'max:190'],
            'guests.*.email' => ['nullable', 'email', 'max:190'],
            'guests.*.phone' => ['nullable', 'string', 'max:40'],
            'guests.*.group_label' => ['nullable', 'string', 'max:120'],
            'guests.*.seats' => ['nullable', 'integer', 'min:1', 'max:50'],
            'raw' => ['required_without:guests', 'string', 'max:50000'],
        ];
    }
}
