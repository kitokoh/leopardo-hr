<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTicketType;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreTicketTypeRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateTicketTypeRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\TicketTypeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Boutique de billets : types de billets d'un evenement (#10285).
 *
 * RBAC : `EventPolicy@manageTickets` (principal/rh/manager).
 */
final class EventTicketTypeController extends Controller
{
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $types = $event->ticketTypes()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return TicketTypeResource::collection($types)->response();
    }

    public function store(StoreTicketTypeRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        if (! $event->status->isEditable()) {
            throw EventException::notEditable($event->status->value);
        }

        $data = $request->validated();

        $min = (int) ($data['min_per_order'] ?? 1);
        $max = (int) ($data['max_per_order'] ?? 10);

        if ($max < $min) {
            throw EventException::invalidQuantity('max_per_order inferieur a min_per_order');
        }

        $type = EventTicketType::query()->create([
            ...$data,
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'currency' => $data['currency'] ?? $event->currency,
            'min_per_order' => $min,
            'max_per_order' => $max,
        ]);

        return (new TicketTypeResource($type))->response()->setStatusCode(201);
    }

    public function update(UpdateTicketTypeRequest $request, Event $event, EventTicketType $ticketType): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $this->assertBelongsToEvent($event, $ticketType);

        if (! $event->status->isEditable()) {
            throw EventException::notEditable($event->status->value);
        }

        $data = $request->validated();

        // Un quota ne peut pas descendre sous les places deja occupees :
        // sinon l'evenement afficherait « -3 places restantes ».
        if (array_key_exists('quota', $data) && $data['quota'] !== null && (int) $data['quota'] < $ticketType->sold_count) {
            throw EventException::invalidQuantity('quota inferieur aux places deja vendues');
        }

        $ticketType->fill($data)->save();

        return (new TicketTypeResource($ticketType->refresh()))->response();
    }

    public function destroy(Request $request, Event $event, EventTicketType $ticketType): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $this->assertBelongsToEvent($event, $ticketType);

        // Un type deja vendu ne se supprime pas : les billets emis y font
        // reference. On le desactive (retire de la vente) a la place.
        if ($ticketType->sold_count > 0) {
            $ticketType->forceFill(['is_active' => false])->save();

            return response()->json([
                'deactivated' => true,
                'reason' => 'EVENT_TICKET_TYPE_HAS_SALES',
            ]);
        }

        $ticketType->delete();

        return response()->json(['deleted' => true]);
    }

    private function assertBelongsToEvent(Event $event, EventTicketType $ticketType): void
    {
        if ((int) $ticketType->event_id !== (int) $event->id
            || (string) $ticketType->company_id !== (string) $event->company_id) {
            throw EventException::ticketTypeNotFound();
        }
    }
}
