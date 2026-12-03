<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Exceptions\SalonSlotUnavailableException;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Infrastructure\Services\SalonAppointmentService;
use App\Modules\SalonManager\Infrastructure\Services\SalonAvailabilityService;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\StoreSalonAppointmentRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\TransitionSalonAppointmentRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Agenda & rendez-vous — SALON-001.
 *
 * RBAC (SalonAppointmentPolicy) : direction + accueil gèrent TOUS les
 * rendez-vous ; un collaborateur voit et fait avancer UNIQUEMENT les siens et
 * ne peut pas en créer.
 *
 * Invariants (SalonAppointmentService) : chevauchement collaborateur → 409
 * SALON_APPOINTMENT_CONFLICT ; transition hors machine à états → 422
 * SALON_INVALID_TRANSITION ; créneau hors horaires → 422
 * SALON_SLOT_UNAVAILABLE.
 */
class SalonAppointmentController extends Controller
{
    use ChecksSalonSolution;

    public function __construct(
        private readonly SalonAppointmentService $appointments,
        private readonly SalonAvailabilityService $availability,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->authorize('viewAny', SalonAppointment::class);

        $query = SalonAppointment::query()->where('company_id', $companyId);

        // Collaborateur non gestionnaire : périmètre restreint à SON agenda,
        // quel que soit le filtre staff_id demandé.
        $ownStaffId = SalonAccess::managesAgenda($actor) ? null : SalonAccess::staffId($actor);

        if ($ownStaffId !== null) {
            $query->where('staff_id', $ownStaffId);
        } elseif ($request->filled('staff_id')) {
            $query->where('staff_id', (int) $request->input('staff_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('starts_at', (string) $request->input('date'));
        }

        if ($request->filled('from')) {
            $query->where('starts_at', '>=', Carbon::parse((string) $request->input('from')));
        }

        if ($request->filled('to')) {
            $query->where('starts_at', '<=', Carbon::parse((string) $request->input('to')));
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->input('client_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $appointments = $query->orderBy('starts_at')->paginate((int) ($request->input('per_page') ?? 25));

        return response()->json([
            'data' => collect($appointments->items())->map(fn (SalonAppointment $a): array => $this->payload($a))->all(),
            'meta' => [
                'current_page' => $appointments->currentPage(),
                'per_page' => $appointments->perPage(),
                'total' => $appointments->total(),
            ],
        ]);
    }

    public function store(StoreSalonAppointmentRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->authorize('create', SalonAppointment::class);

        /** @var SalonService $service */
        $service = SalonService::query()
            ->where('company_id', $companyId)
            ->findOrFail((int) $request->input('service_id'));

        $startsAt = Carbon::parse((string) $request->input('starts_at'));
        $endsAt = $startsAt->copy()->addMinutes($service->blockedMinutes());
        $staffId = (int) $request->input('staff_id');

        // Au comptoir, le gérant peut poser un rendez-vous hors des créneaux
        // proposés au public — mais jamais hors des horaires d'ouverture.
        if (! $this->availability->isWithinOpeningHours($companyId, $startsAt, $endsAt, $staffId)) {
            throw new SalonSlotUnavailableException('Ce créneau est en dehors des horaires d\'ouverture.');
        }

        $this->appointments->assertNoConflict($companyId, $staffId, $startsAt, $endsAt);

        /** @var SalonAppointment $appointment */
        $appointment = SalonAppointment::query()->create([
            'company_id' => $companyId,
            'client_id' => (int) $request->input('client_id'),
            'staff_id' => $staffId,
            'service_id' => $service->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => SalonAppointment::STATUS_CONFIRMED,
            'source' => SalonAppointment::SOURCE_STAFF,
            'price' => $service->price,
            'currency' => $service->currency,
            'notes' => $request->input('notes'),
        ]);

        return response()->json(['data' => $this->payload($appointment)], 201);
    }

    public function show(Request $request, SalonAppointment $appointment): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->assertSameTenant($appointment, $companyId);
        $this->authorize('view', $appointment);

        return response()->json(['data' => $this->payload($appointment)]);
    }

    /**
     * Transition de statut (confirmer, arriver, terminer, annuler, absent).
     */
    public function transition(TransitionSalonAppointmentRequest $request, SalonAppointment $appointment): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->assertSameTenant($appointment, $companyId);
        $this->authorize('update', $appointment);

        $target = (string) $request->input('status');

        $this->appointments->assertValidTransition($appointment->status, $target);

        $appointment->status = $target;

        if ($target === SalonAppointment::STATUS_CANCELLED) {
            $appointment->cancellation_reason = $request->input('cancellation_reason');
        }

        $appointment->save();

        return response()->json(['data' => $this->payload($appointment->refresh())]);
    }

    /**
     * Créneaux disponibles pour une prestation (agenda interne).
     */
    public function availability(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->authorize('viewAny', SalonAppointment::class);

        $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'staff_id' => ['nullable', 'integer'],
        ]);

        /** @var SalonService $service */
        $service = SalonService::query()
            ->where('company_id', $companyId)
            ->findOrFail((int) $request->input('service_id'));

        $slots = $this->availability->slotsForDay(
            $companyId,
            Carbon::parse((string) $request->input('date'))->startOfDay(),
            $service,
            $request->filled('staff_id') ? (int) $request->input('staff_id') : null,
        );

        return response()->json(['data' => $slots]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonAppointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'client_id' => $appointment->client_id,
            'staff_id' => $appointment->staff_id,
            'service_id' => $appointment->service_id,
            'starts_at' => $appointment->starts_at->toIso8601String(),
            'ends_at' => $appointment->ends_at->toIso8601String(),
            'status' => $appointment->status,
            'source' => $appointment->source,
            'price' => $appointment->price,
            'currency' => $appointment->currency,
            'notes' => $appointment->notes,
            'cancellation_reason' => $appointment->cancellation_reason,
            'allowed_transitions' => SalonAppointmentService::transitionsFrom($appointment->status),
        ];
    }
}
