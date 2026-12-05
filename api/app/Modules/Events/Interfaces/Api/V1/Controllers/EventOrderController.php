<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Domain\Models\EventTicketOrder;
use App\Modules\Events\Infrastructure\Services\TicketIssuingService;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreOrderRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\OrderResource;
use App\Modules\Events\Interfaces\Api\V1\Resources\TicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Commandes et emission de billets cote organisateur (#10285).
 *
 * RBAC : `EventPolicy@manageTickets`.
 *
 * L'organisateur peut vendre sur place (especes), emettre une invitation
 * gratuite, ou constater un virement. Le service d'emission porte les
 * invariants (stock, quota, idempotence) — le controleur ne fait que
 * traduire.
 */
final class EventOrderController extends Controller
{
    public function __construct(private readonly TicketIssuingService $issuing) {}

    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $query = EventTicketOrder::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->withCount('tickets')
            ->latest('id');

        $status = $request->query('status');
        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        return OrderResource::collection(
            $query->paginate(min(50, max(1, (int) $request->query('per_page', 20))))
        )->response();
    }

    public function store(StoreOrderRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $order = $this->issuing->placeOrder($event, $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function markPaid(Request $request, Event $event, EventTicketOrder $order): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $this->assertBelongsToEvent($event, $order);

        $paid = $this->issuing->markPaid($event, $order);

        return (new OrderResource($paid->load('tickets')))->response();
    }

    public function cancel(Request $request, Event $event, EventTicketOrder $order): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $this->assertBelongsToEvent($event, $order);

        $cancelled = $this->issuing->cancel($event, $order);

        return (new OrderResource($cancelled->load('tickets')))->response();
    }

    /**
     * Billets emis, avec leur charge QR (impression / renvoi).
     */
    public function tickets(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageTickets', $event);

        $query = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->latest('id');

        $status = $request->query('status');
        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        return TicketResource::collection(
            $query->paginate(min(100, max(1, (int) $request->query('per_page', 50))))
        )->response();
    }

    private function assertBelongsToEvent(Event $event, EventTicketOrder $order): void
    {
        if ((int) $order->event_id !== (int) $event->id
            || (string) $order->company_id !== (string) $event->company_id) {
            throw EventException::orderNotFound();
        }
    }
}
