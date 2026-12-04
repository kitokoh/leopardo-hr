<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * #10165 — Réservation de table PUBLIQUE depuis la page par slug.
 *
 * Route publique SANS auth (`POST /public/restaurants/{slug}/reservations`) :
 * l'existence/publicité de la branche est tranchée fail-closed par
 * `RestaurantPublicBranchResolver` (404). Aucun identifiant interne n'est
 * accepté du client (ni `branch_id`, ni `table_id`) : la branche vient du slug,
 * la table est affectée côté restaurant. Le contact (nom, téléphone) est
 * conservé côté serveur mais JAMAIS renvoyé dans la réponse publique.
 */
class StoreRestaurantPublicReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Route publique : garde-fous fail-closed dans le contrôleur.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:40'],
            'reserved_at' => ['required', 'date', 'after:now'],
            'covers' => ['required', 'integer', 'min:1', 'max:999'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'idempotency_key' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
