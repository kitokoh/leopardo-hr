<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventCheckIn;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Infrastructure\Services\CheckInService;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreCheckInRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controle d'acces a l'entree (#10286).
 *
 * RBAC : `EventPolicy@checkIn` — tout collaborateur du tenant. Le jour J,
 * ce sont les agents a la porte qui tiennent le telephone ; exiger un role
 * manager rendrait le controle inutilisable.
 *
 * ## Le statut HTTP dit la verite
 *
 * Un scan refuse repond **422** avec `result` explicite, pas 200. Un client
 * qui afficherait « vert » sur un 200 laisserait entrer un billet deja
 * utilise. Seul `ok` est un succes.
 */
final class EventCheckInController extends Controller
{
    public function __construct(private readonly CheckInService $checkIns) {}

    public function store(StoreCheckInRequest $request, Event $event): JsonResponse
    {
        $this->authorize('checkIn', $event);

        /** @var Employee $actor */
        $actor = $request->user();

        $outcome = $this->checkIns->scan(
            $event,
            (string) $request->validated()['code'],
            is_numeric($actor->id ?? null) ? (int) $actor->id : null,
        );

        $result = $outcome['result'];
        $ticket = $outcome['ticket'];

        $payload = [
            'result' => $result->value,
            'result_label' => $result->label(),
            'admitted' => $result->admitsEntry(),
            'checked_in_at' => $outcome['checked_in_at'],
            'ticket' => $ticket !== null ? [
                'code' => $ticket->code,
                'holder_name' => $ticket->holder_name,
                'status' => $ticket->status,
            ] : null,
            'attendance' => $this->attendance($event),
        ];

        return response()->json(['data' => $payload], $result->admitsEntry() ? 200 : 422);
    }

    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('checkIn', $event);

        $scans = EventCheckIn::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->latest('id')
            ->limit(min(200, max(1, (int) $request->query('limit', 50))))
            ->get()
            ->map(fn (EventCheckIn $scan): array => [
                'id' => $scan->id,
                'ticket_id' => $scan->ticket_id,
                'scanned_code' => $scan->scanned_code,
                'result' => $scan->result->value,
                'result_label' => $scan->result->label(),
                'scanned_at' => $scan->scanned_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => $scans,
            'attendance' => $this->attendance($event),
        ]);
    }

    /**
     * @return array{issued: int, checked_in: int, remaining: int}
     */
    private function attendance(Event $event): array
    {
        $issued = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->whereIn('status', ['valid', 'used'])
            ->count();

        $checkedIn = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->whereNotNull('checked_in_at')
            ->count();

        return [
            'issued' => $issued,
            'checked_in' => $checkedIn,
            'remaining' => max(0, $issued - $checkedIn),
        ];
    }
}
