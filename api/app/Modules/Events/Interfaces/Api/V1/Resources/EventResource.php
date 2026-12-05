<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE (gestion tenant) d'un evenement (#10284).
 *
 * Inclut les champs de pilotage (statut, capacite, compteurs, recette) —
 * jamais exposee publiquement. La surface publique a son propre DTO
 * (`PublicEventResource`) qui ne partage aucun champ interne.
 *
 * @mixin Event
 */
final class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            'id' => $event->id,
            'slug' => $event->slug,
            'title' => $event->title,
            'type' => $event->type->value,
            'type_label' => $event->type->label(),
            'ticketing_mode' => $event->ticketing_mode->value,
            'ticketing_mode_label' => $event->ticketing_mode->label(),
            'description' => $event->description,
            'program' => $event->program,
            'venue_name' => $event->venue_name,
            'venue_address' => $event->venue_address,
            'city' => $event->city,
            'country' => $event->country,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'timezone' => $event->timezone,
            'capacity' => $event->capacity,
            'currency' => $event->currency,
            'cover_image_path' => $event->cover_image_path,
            'contact_email' => $event->contact_email,
            'contact_phone' => $event->contact_phone,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'rsvp_public' => (bool) $event->rsvp_public,
            'published_at' => $event->published_at?->toIso8601String(),
            'archived_at' => $event->archived_at?->toIso8601String(),
            'public_url' => $event->slug !== null ? '/evenements/'.$event->slug : null,
            'is_past' => $event->isPast(),
            'remaining_seats' => $event->remainingSeats(),
            'revenue_minor' => $event->revenueMinor(),
            'created_at' => $event->created_at?->toIso8601String(),
            'updated_at' => $event->updated_at?->toIso8601String(),
        ];
    }
}
