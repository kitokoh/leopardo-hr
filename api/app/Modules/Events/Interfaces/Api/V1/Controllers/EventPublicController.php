<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Enums\GuestRsvpStatus;
use App\Modules\Events\Domain\Enums\TicketOrderStatus;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventGuest;
use App\Modules\Events\Domain\Models\EventTicketOrder;
use App\Modules\Events\Domain\Models\EventTicketType;
use App\Modules\Events\Infrastructure\Services\EventPublicationService;
use App\Modules\Events\Infrastructure\Services\TicketIssuingService;
use App\Modules\Events\Interfaces\Api\V1\Resources\PublicEventResource;
use App\Modules\Events\Interfaces\Api\V1\Resources\PublicTicketTypeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Surface PUBLIQUE des evenements (#10287).
 *
 * Aucun compte, aucun middleware tenant : le tenant est resolu par le slug
 * via `EventPublicationService::withPublicEvent()` (BOS-050), qui applique
 * les gardes fail-closed et repond **404 uniforme** pour : slug inconnu,
 * societe suspendue/expiree, flag `events` coupe, evenement brouillon,
 * archive ou annule.
 *
 * ## Pourquoi 404 partout et jamais 403
 *
 * Un 403 sur un slug existant mais non publie revelerait qu'il existe. Un
 * 404 uniforme ne dit rien : c'est la seule reponse qui ne transforme pas
 * la surface publique en annuaire de tenants.
 *
 * ## Aucune donnee interne
 *
 * Les DTO publics (`PublicEventResource`, `PublicTicketTypeResource`) sont
 * construits champ par champ : ni `id`, ni `company_id`, ni e-mail
 * d'acheteur, ni statut brut.
 */
final class EventPublicController extends Controller
{
    public function __construct(
        private readonly EventPublicationService $publication,
        private readonly TicketIssuingService $issuing,
    ) {}

    /**
     * Vitrine grand public : annuaire des evenements publies.
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
        $type = $request->query('type');
        $city = $request->query('city');

        $entries = $this->publication->publicDirectory(
            is_string($search) ? $search : null,
            is_string($type) ? $type : null,
            is_string($city) ? $city : null,
            min(100, max(1, (int) $request->query('limit', 60))),
        );

        $data = array_map(fn (array $entry): array => [
            ...(new PublicEventResource($entry['event']))->resolve(),
            'organizer' => $entry['company']->name,
        ], $entries);

        return response()->json(['data' => $data]);
    }

    /**
     * Page publique d'un evenement : informations + billetterie.
     */
    public function show(string $slug): JsonResponse
    {
        return $this->publication->withPublicEvent($slug, function (Event $event): JsonResponse {
            $types = $event->ticketing_mode->hasTickets()
                ? $event->ticketTypes()
                    ->where('is_active', true)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get()
                : collect();

            return response()->json([
                'data' => [
                    ...(new PublicEventResource($event))->resolve(),
                    'ticket_types' => PublicTicketTypeResource::collection($types)->resolve(),
                ],
            ]);
        });
    }

    /**
     * Commande publique de billets.
     *
     * Le client public ne connait pas l'`id` interne du type de billet : il
     * envoie la `key` servie par `show()`. On la resout ICI, dans le
     * perimetre de l'evenement — jamais en acceptant un id arbitraire.
     */
    public function storeOrder(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'ticket_type_key' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'buyer_name' => ['required', 'string', 'max:190'],
            'buyer_email' => ['nullable', 'email', 'max:190'],
            'buyer_phone' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        return $this->publication->withPublicEvent($slug, function (Event $event) use ($validated): JsonResponse {
            if (! $event->ticketing_mode->hasTickets()) {
                throw EventException::salesClosed('billetterie non proposee');
            }

            /** @var EventTicketType|null $type */
            $type = EventTicketType::query()
                ->where('company_id', $event->company_id)
                ->where('event_id', $event->id)
                ->where('is_active', true)
                ->whereKey($validated['ticket_type_key'])
                ->first();

            if (! $type instanceof EventTicketType) {
                throw EventException::ticketTypeNotFound();
            }

            $order = $this->issuing->placeOrder($event, [
                'ticket_type_id' => $type->id,
                'quantity' => $validated['quantity'],
                'buyer_name' => $validated['buyer_name'],
                'buyer_email' => $validated['buyer_email'] ?? null,
                'buyer_phone' => $validated['buyer_phone'] ?? null,
                'payment_method' => $type->isFree() ? 'free' : 'manual',
                'idempotency_key' => $validated['idempotency_key'] ?? null,
            ]);

            return response()->json([
                'data' => [
                    'reference' => $order->reference,
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'total_minor' => $order->total_minor,
                    'total' => $order->total_minor / 100,
                    'currency' => $order->currency,
                    'tickets_count' => $order->tickets->count(),
                    'payment_instructions' => $order->status === TicketOrderStatus::PAID
                        ? null
                        : 'Le reglement se fait aupres de l\'organisateur. Votre commande est enregistree.',
                ],
            ], 201);
        });
    }

    /**
     * Suivi d'une commande par sa reference publique.
     *
     * La reference est aleatoire (6 caracteres sur 32) : elle sert de secret
     * de consultation. On ne renvoie ni e-mail ni telephone de l'acheteur.
     */
    public function showOrder(string $slug, string $reference): JsonResponse
    {
        return $this->publication->withPublicEvent($slug, function (Event $event) use ($reference): JsonResponse {
            /** @var EventTicketOrder|null $order */
            $order = EventTicketOrder::query()
                ->where('company_id', $event->company_id)
                ->where('event_id', $event->id)
                ->where('reference', $reference)
                ->with('tickets')
                ->first();

            if (! $order instanceof EventTicketOrder) {
                abort(404);
            }

            return response()->json([
                'data' => [
                    'reference' => $order->reference,
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'total_minor' => $order->total_minor,
                    'total' => $order->total_minor / 100,
                    'currency' => $order->currency,
                    'buyer_name' => $order->buyer_name,
                    'tickets' => $order->tickets->map(fn ($ticket): array => [
                        'code' => $ticket->code,
                        'qr_payload' => $ticket->qrPayload(),
                        'status' => $ticket->status,
                    ])->all(),
                ],
            ]);
        });
    }

    /**
     * Reponse d'un invite (jeton opaque).
     *
     * Un jeton inconnu repond 404 uniforme : la liste des invites n'est pas
     * enumerable.
     */
    public function rsvp(Request $request, string $slug, string $token): JsonResponse
    {
        $validated = $request->validate([
            'response' => ['required', 'string', 'in:accepted,declined,maybe'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return $this->publication->withPublicEvent($slug, function (Event $event) use ($validated, $token): JsonResponse {
            if (! $event->rsvp_public && ! $event->ticketing_mode->hasRsvp()) {
                abort(404);
            }

            /** @var EventGuest|null $guest */
            $guest = EventGuest::query()
                ->where('company_id', $event->company_id)
                ->where('event_id', $event->id)
                ->where('rsvp_token', $token)
                ->first();

            if (! $guest instanceof EventGuest) {
                abort(404);
            }

            $status = GuestRsvpStatus::from($validated['response']);

            $guest->forceFill([
                'rsvp_status' => $status,
                'seats' => $validated['seats'] ?? $guest->seats,
                'responded_at' => now(),
            ])->save();

            return response()->json([
                'data' => [
                    'name' => $guest->name,
                    'rsvp_status' => $status->value,
                    'rsvp_status_label' => $status->label(),
                    'seats' => $guest->seats,
                    'responded_at' => $guest->responded_at?->toIso8601String(),
                ],
            ]);
        });
    }
}
