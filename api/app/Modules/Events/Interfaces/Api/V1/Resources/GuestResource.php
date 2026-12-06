<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventGuest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'un invite (#10290).
 *
 * `rsvp_token` n'est PAS expose ici : il sert au lien de reponse envoye a
 * l'invite, pas a la liste de gestion. L'exposer dans la liste rendrait le
 * jeton lisible par tout collaborateur ayant acces a l'ecran.
 *
 * @mixin EventGuest
 */
final class GuestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventGuest $guest */
        $guest = $this->resource;

        return [
            'id' => $guest->id,
            'name' => $guest->name,
            'email' => $guest->email,
            'phone' => $guest->phone,
            'group_label' => $guest->group_label,
            'seats' => $guest->seats,
            'rsvp_status' => $guest->rsvp_status->value,
            'rsvp_status_label' => $guest->rsvp_status->label(),
            'notes' => $guest->notes,
            'responded_at' => $guest->responded_at?->toIso8601String(),
            'created_at' => $guest->created_at?->toIso8601String(),
        ];
    }
}
