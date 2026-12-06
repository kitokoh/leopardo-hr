<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DTO PUBLIC d'un evenement (#10287).
 *
 * ## Ce qui n'est JAMAIS expose
 *
 * `id`, `company_id`, `created_by`, `contact_email` de l'organisateur,
 * `status` brut, `archived_at`, et toute donnee d'acheteur. Un visiteur n'a
 * pas besoin de l'identifiant interne : le slug suffit, et l'exposer
 * permettrait de deviner les evenements voisins d'un tenant.
 *
 * Le DTO est volontairement construit champ par champ (pas de
 * `$event->toArray()`) : une colonne ajoutee demain ne fuit pas par defaut.
 *
 * @mixin Event
 */
final class PublicEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            'slug' => $event->slug,
            'title' => $event->title,
            'type' => $event->type->value,
            'type_label' => $event->type->label(),
            'description' => $event->description,
            'program' => $event->program,
            'venue_name' => $event->venue_name,
            'venue_address' => $event->venue_address,
            'city' => $event->city,
            'country' => $event->country,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'timezone' => $event->timezone,
            'currency' => $event->currency,
            'cover_image_path' => $event->cover_image_path,
            'contact_phone' => $event->contact_phone,
            'ticketing_mode' => $event->ticketing_mode->value,
            'rsvp_enabled' => (bool) $event->rsvp_public,
            'is_sold_out' => $event->status->value === 'sold_out',
            'remaining_seats' => $event->remainingSeats(),
        ];
    }
}
