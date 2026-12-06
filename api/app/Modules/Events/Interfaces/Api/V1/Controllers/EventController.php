<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Domain\Models\EventTicketOrder;
use App\Modules\Events\Infrastructure\Services\EventPublicationService;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreEventRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateEventRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\EventResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gestion des evenements du tenant (#10284).
 *
 * RBAC : `EventPolicy` (gestion = principal/rh ; lecture = tout membre du
 * tenant). Feature flag : middleware `module.events` sur le groupe de
 * routes (fail-closed).
 *
 * ## La suppression est volontairement restrictive
 *
 * `DELETE` n'efface que si AUCUNE commande payee n'existe. Un evenement qui
 * a encaisse de l'argent s'archive : la comptabilite doit rester
 * verifiable. C'est la difference entre « je me suis trompe de date » et
 * « je veux effacer la recette ».
 */
final class EventController extends Controller
{
    public function __construct(private readonly EventPublicationService $publication) {}

    public function index(Request $request): JsonResponse
    {
        $query = Event::query()->latest('id');

        $status = $request->query('status');
        if (is_string($status) && $status !== '' && EventStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $type = $request->query('type');
        if (is_string($type) && $type !== '' && EventType::tryFrom($type) !== null) {
            $query->where('type', $type);
        }

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(city, \'\')) LIKE ?', [$term]);
            });
        }

        $upcoming = $request->query('upcoming');
        if ($upcoming === '1' || $upcoming === 'true') {
            $query->where('starts_at', '>=', now());
        }

        return EventResource::collection(
            $query->paginate(min(50, max(1, (int) $request->query('per_page', 15))))
        )->response();
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', Event::class)) {
            abort(403);
        }

        $data = $request->validated();
        $type = isset($data['type']) ? EventType::from($data['type']) : EventType::OTHER;

        $event = Event::query()->create([
            ...$data,
            'company_id' => $actor->company_id,
            'type' => $type,
            'ticketing_mode' => $data['ticketing_mode'] ?? $type->defaultTicketingMode()->value,
            'status' => EventStatus::DRAFT,
            'created_by' => is_numeric($actor->id ?? null) ? (int) $actor->id : null,
        ]);

        return (new EventResource($event))->response()->setStatusCode(201);
    }

    public function show(Request $request, Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        return (new EventResource($event))->response();
    }

    public function update(UpdateEventRequest $request, Event $event): JsonResponse
    {
        $this->authorize('update', $event);

        if (! $event->status->isEditable()) {
            throw EventException::notEditable($event->status->value);
        }

        $event->fill($request->validated())->save();

        return (new EventResource($event->refresh()))->response();
    }

    /**
     * Suppression reelle — refusee des qu'une commande payee existe.
     */
    public function destroy(Request $request, Event $event): JsonResponse
    {
        $this->authorize('delete', $event);

        $paidOrders = EventTicketOrder::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->where('status', 'paid')
            ->count();

        if ($paidOrders > 0) {
            throw EventException::notDeletable($paidOrders);
        }

        // Retire l'entree publique avant de detruire l'evenement : sinon le
        // slug resterait resolvable vers un evenement disparu.
        $this->publication->unpublish($event);

        $event->delete();

        return response()->json(['deleted' => true]);
    }

    public function publish(Request $request, Event $event): JsonResponse
    {
        $this->authorize('publish', $event);

        $published = $this->publication->publish($event);

        return (new EventResource($published))->response();
    }

    public function unpublish(Request $request, Event $event): JsonResponse
    {
        $this->authorize('publish', $event);

        $unpublished = $this->publication->unpublish($event);

        return (new EventResource($unpublished))->response();
    }

    /**
     * Fin d'evenement : archive, retire la page publique, conserve les
     * donnees (billets, presence, budget, prestataires).
     */
    public function archive(Request $request, Event $event): JsonResponse
    {
        $this->authorize('publish', $event);

        $archived = $this->publication->archive($event);

        return (new EventResource($archived))->response();
    }

    /**
     * Tableau de bord de l'organisateur : remplissage, recette, presence.
     */
    public function stats(Request $request, Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        $ticketsIssued = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->whereIn('status', ['valid', 'used'])
            ->count();

        $checkedIn = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->whereNotNull('checked_in_at')
            ->count();

        $orders = EventTicketOrder::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id);

        $paidOrders = (clone $orders)->where('status', 'paid')->count();
        $pendingOrders = (clone $orders)->where('status', 'pending')->count();

        $guests = $event->guests()->get();
        $acceptedSeats = $guests->filter(fn ($g) => $g->rsvp_status->countsTowardsAttendance())->sum('seats');

        $budgetPlanned = (int) $event->budgetLines()->sum('planned_minor');
        $budgetActual = (int) $event->budgetLines()->sum('actual_minor');
        $revenue = $event->revenueMinor();

        $capacity = $event->capacity;
        $fillRate = $capacity !== null && $capacity > 0
            ? round(($ticketsIssued / $capacity) * 100, 1)
            : null;

        return response()->json([
            'data' => [
                'event_id' => $event->id,
                'status' => $event->status->value,
                'capacity' => $capacity,
                'tickets_issued' => $ticketsIssued,
                'checked_in' => $checkedIn,
                'attendance_rate' => $ticketsIssued > 0 ? round(($checkedIn / $ticketsIssued) * 100, 1) : null,
                'fill_rate' => $fillRate,
                'remaining_seats' => $event->remainingSeats(),
                'orders_paid' => $paidOrders,
                'orders_pending' => $pendingOrders,
                'revenue_minor' => $revenue,
                'currency' => $event->currency,
                'guests_total' => $guests->count(),
                'guests_accepted' => $guests->filter(fn ($g) => $g->rsvp_status->value === 'accepted')->count(),
                'guests_pending' => $guests->filter(fn ($g) => $g->rsvp_status->value === 'pending')->count(),
                'seats_confirmed' => (int) $acceptedSeats,
                'budget_planned_minor' => $budgetPlanned,
                'budget_actual_minor' => $budgetActual,
                'budget_variance_minor' => $budgetPlanned - $budgetActual,
                'margin_minor' => $revenue - $budgetActual,
                'tasks_total' => $event->tasks()->count(),
                'tasks_done' => $event->tasks()->where('is_done', true)->count(),
                'tasks_overdue' => $event->tasks()->where('is_done', false)->whereNotNull('due_at')->where('due_at', '<', now())->count(),
            ],
        ]);
    }
}
