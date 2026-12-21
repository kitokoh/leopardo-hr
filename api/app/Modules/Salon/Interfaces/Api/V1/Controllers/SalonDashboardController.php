<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Salon\Application\Actions\BookSalonAppointmentAction;
use App\Modules\Salon\Application\Actions\RescheduleSalonAppointmentAction;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\Salon;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonClientNote;
use App\Modules\Salon\Domain\Models\SalonProfile;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use App\Modules\Salon\Interfaces\Api\V1\Requests\RescheduleSalonAppointmentRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\SalonAgendaRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\StoreSalonAppointmentRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\StoreSalonClientNoteRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\TransitionSalonAppointmentRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\UpdateSalonSettingsRequest;
use App\Modules\Salon\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Espace SALON — issue #10242.
 *
 * Réservé aux membres de l'équipe (owner / staff). Toutes les requêtes sont
 * filtrées par `company_id` (scope tenant) : aucune donnée d'un autre salon
 * ne peut être lue ni écrite.
 *
 * RBAC :
 *   - owner : tout, y compris réglages, horaires, congés, équipe, invitations ;
 *   - staff : agenda, clients, prestations — pas les réglages ni l'équipe.
 */
class SalonDashboardController extends Controller
{
    use ChecksSalonSolution;

    public function __construct(
        private readonly SalonAppointmentService $appointments,
        private readonly BookSalonAppointmentAction $bookAppointment,
        private readonly RescheduleSalonAppointmentAction $rescheduleAppointment,
    ) {}

    /**
     * Tableau de bord : RDV du jour, CA prévisionnel, remplissage, prochains RDV.
     */
    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $companyId = (string) $actor->company_id;
        $salon = Salon::query()->where('company_id', $companyId)->first();
        $timezone = (string) ($salon?->timezone ?: config('app.timezone', 'UTC'));
        $now = Carbon::now($timezone);
        $today = $now->copy()->startOfDay();
        $tomorrow = $today->copy()->addDay();
        $weekEnd = $today->copy()->addDays(7);
        $todayUtc = $today->copy()->setTimezone('UTC');
        $tomorrowUtc = $tomorrow->copy()->setTimezone('UTC');
        $weekEndUtc = $weekEnd->copy()->setTimezone('UTC');
        $nowUtc = $now->copy()->setTimezone('UTC');

        $todayAppointments = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('start_at', '>=', $todayUtc)
            ->where('start_at', '<', $tomorrowUtc)
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->with(['service:id,name,duration_min', 'staff:id,name,color'])
            ->orderBy('start_at')
            ->get();

        $weekAppointments = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('start_at', '>=', $todayUtc)
            ->where('start_at', '<', $weekEndUtc)
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->get(['price_cents', 'start_at', 'end_at', 'status']);

        $revenueToday = (int) $todayAppointments
            ->whereIn('status', [SalonAppointment::STATUS_CONFIRMED, SalonAppointment::STATUS_COMPLETED])
            ->sum('price_cents');

        $revenueWeek = (int) $weekAppointments
            ->whereIn('status', [SalonAppointment::STATUS_CONFIRMED, SalonAppointment::STATUS_COMPLETED])
            ->sum('price_cents');

        // Remplissage : minutes réservées / minutes ouvrables du jour.
        $bookedMinutes = (int) $todayAppointments->sum(
            fn (SalonAppointment $appointment): int => (int) $appointment->start_at->diffInMinutes($appointment->end_at)
        );

        $openMinutes = $this->openMinutesFor($companyId, (int) $today->isoWeekday());
        $fillRate = $openMinutes > 0 ? min(1.0, round($bookedMinutes / $openMinutes, 3)) : 0.0;

        $newClients = SalonProfile::query()
            ->where('company_id', $companyId)
            ->where('role', SalonProfile::ROLE_CLIENT)
            ->where('created_at', '>=', $today->copy()->subDays(30)->setTimezone('UTC'))
            ->count();

        $upcoming = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('start_at', '>=', $nowUtc)
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->with(['service:id,name', 'staff:id,name,color'])
            ->orderBy('start_at')
            ->limit(6)
            ->get();

        return response()->json([
            'data' => [
                'today' => [
                    'date' => $today->toDateString(),
                    'appointments_count' => $todayAppointments->count(),
                    'revenue_cents' => $revenueToday,
                    'fill_rate' => $fillRate,
                    'booked_minutes' => $bookedMinutes,
                    'open_minutes' => $openMinutes,
                ],
                'week' => [
                    'appointments_count' => $weekAppointments->count(),
                    'revenue_cents' => $revenueWeek,
                ],
                'new_clients_30d' => $newClients,
                'timezone' => $timezone,
                'currency' => $salon?->currency ?: 'EUR',
                'today_appointments' => $todayAppointments->map(fn (SalonAppointment $appointment): array => $this->appointmentPayload($appointment))->values(),
                'upcoming' => $upcoming->map(fn (SalonAppointment $appointment): array => $this->appointmentPayload($appointment))->values(),
            ],
        ]);
    }

    /**
     * Agenda sur une fenêtre [from, to], filtrable par coiffeur.
     */
    public function agenda(SalonAgendaRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $validated = $request->validated();
        $salon = Salon::query()->where('company_id', $actor->company_id)->first();
        $timezone = (string) ($salon?->timezone ?: config('app.timezone', 'UTC'));
        $today = Carbon::now($timezone)->startOfDay();

        $from = isset($validated['from'])
            ? Carbon::parse((string) $validated['from'], $timezone)->startOfDay()
            : $today;
        $to = isset($validated['to'])
            ? Carbon::parse((string) $validated['to'], $timezone)->endOfDay()
            : $from->copy()->addDays(7)->endOfDay();
        $fromUtc = $from->copy()->setTimezone('UTC');
        $toUtc = $to->copy()->setTimezone('UTC');

        $query = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->where('start_at', '>=', $fromUtc)
            ->where('start_at', '<=', $toUtc)
            ->with(['service:id,name,duration_min', 'staff:id,name,color'])
            ->orderBy('start_at');

        if (isset($validated['staff_id'])) {
            $query->where('staff_id', (int) $validated['staff_id']);
        }

        return response()->json([
            'data' => $query->get()->map(fn (SalonAppointment $appointment): array => $this->appointmentPayload($appointment))->values(),
            'meta' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'timezone' => $timezone,
            ],
        ]);
    }

    /**
     * Créer un rendez-vous depuis le salon (statut `confirmed`).
     */
    public function storeAppointment(StoreSalonAppointmentRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        /** @var array{service_id: int|string, staff_id: int|string, start_at: string, client_name: string, client_phone?: string|null, client_email?: string|null, client_user_id?: int|null, notes?: string|null} $validated */
        $validated = $request->validated();

        $timezone = (string) (Salon::query()
            ->where('company_id', $actor->company_id)
            ->value('timezone') ?: config('app.timezone', 'UTC'));

        $appointment = $this->bookAppointment->execute(
            (string) $actor->company_id,
            $validated,
            SalonAppointment::STATUS_CONFIRMED,
            SalonAppointment::CREATED_BY_SALON,
            $timezone,
        );

        return response()->json(['data' => $this->appointmentPayload($appointment->load(['service', 'staff']))], 201);
    }

    /**
     * Changer le statut d'un rendez-vous (confirmer, terminer, annuler, absent).
     */
    public function transitionAppointment(TransitionSalonAppointmentRequest $request, int $appointment): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $validated = $request->validated();

        /** @var SalonAppointment $model */
        $model = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->with(['service', 'staff'])
            ->findOrFail($appointment);

        $updated = $this->appointments->transition($model, (string) $validated['status']);

        return response()->json(['data' => $this->appointmentPayload($updated->load(['service', 'staff']))]);
    }

    /** Déplacer un rendez-vous depuis l'agenda de l'équipe. */
    public function rescheduleAppointment(RescheduleSalonAppointmentRequest $request, int $appointment): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        /** @var SalonAppointment $model */
        $model = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->with(['service', 'staff'])
            ->findOrFail($appointment);

        if ($model->start_at->isPast() || ! in_array($model->status, [
            SalonAppointment::STATUS_PENDING,
            SalonAppointment::STATUS_CONFIRMED,
        ], true)) {
            return response()->json([
                'error' => __('salon.appointment.not_reschedulable'),
                'code' => 'SALON_APPOINTMENT_NOT_RESCHEDULABLE',
            ], 422);
        }

        /** @var array{start_at: string, staff_id?: int|null} $validated */
        $validated = $request->validated();
        $timezone = (string) (Salon::query()
            ->where('company_id', $actor->company_id)
            ->value('timezone') ?: config('app.timezone', 'UTC'));

        $updated = $this->rescheduleAppointment->execute($model, $validated, $timezone);

        return response()->json([
            'data' => $this->appointmentPayload($updated->load(['service', 'staff'])),
        ]);
    }

    /**
     * Liste des clients du salon (recherche par nom / téléphone / e-mail).
     */
    public function clients(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $search = trim((string) $request->input('q', ''));

        $query = SalonProfile::query()
            ->where('company_id', $actor->company_id)
            ->where('role', SalonProfile::ROLE_CLIENT);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('full_name', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%");
            });
        }

        $profiles = $query->orderBy('full_name')->limit(200)->get();

        // Agrégats par client (nombre de RDV, dernier RDV, CA).
        $stats = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->whereIn('client_user_id', $profiles->pluck('user_id')->all())
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->selectRaw('client_user_id, COUNT(*) as visits, MAX(start_at) as last_visit, SUM(price_cents) as revenue')
            ->groupBy('client_user_id')
            ->get()
            ->keyBy('client_user_id');

        return response()->json([
            'data' => $profiles->map(function (SalonProfile $profile) use ($stats): array {
                $row = $stats->get($profile->user_id);

                return [
                    'user_id' => $profile->user_id,
                    'full_name' => $profile->full_name,
                    'phone' => $profile->phone,
                    'visits' => (int) ($row->visits ?? 0),
                    'last_visit' => $row->last_visit ?? null,
                    'revenue_cents' => (int) ($row->revenue ?? 0),
                ];
            })->values(),
        ]);
    }

    /**
     * Fiche client : historique + notes privées.
     */
    public function clientDetail(Request $request, int $client): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        /** @var SalonProfile $profile */
        $profile = SalonProfile::query()
            ->where('company_id', $actor->company_id)
            ->where('role', SalonProfile::ROLE_CLIENT)
            ->where('user_id', $client)
            ->firstOrFail();

        $appointments = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->where('client_user_id', $client)
            ->with(['service:id,name', 'staff:id,name,color'])
            ->orderByDesc('start_at')
            ->limit(50)
            ->get();

        $notes = SalonClientNote::query()
            ->where('company_id', $actor->company_id)
            ->where('client_user_id', $client)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => [
                'user_id' => $profile->user_id,
                'full_name' => $profile->full_name,
                'phone' => $profile->phone,
                'visits' => $appointments->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)->count(),
                'revenue_cents' => (int) $appointments
                    ->whereIn('status', [SalonAppointment::STATUS_CONFIRMED, SalonAppointment::STATUS_COMPLETED])
                    ->sum('price_cents'),
                'appointments' => $appointments->map(fn (SalonAppointment $appointment): array => $this->appointmentPayload($appointment))->values(),
                'notes' => $notes->map(fn (SalonClientNote $note): array => [
                    'id' => $note->id,
                    'body' => $note->body,
                    'created_at' => $note->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    /**
     * Ajouter une note interne (jamais visible du client).
     */
    public function storeClientNote(StoreSalonClientNoteRequest $request, int $client): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $validated = $request->validated();

        SalonProfile::query()
            ->where('company_id', $actor->company_id)
            ->where('role', SalonProfile::ROLE_CLIENT)
            ->where('user_id', $client)
            ->firstOrFail();

        /** @var SalonClientNote $note */
        $note = SalonClientNote::query()->create([
            'company_id' => $actor->company_id,
            'client_user_id' => $client,
            'author_user_id' => $actor->id,
            'body' => $validated['body'],
        ]);

        return response()->json([
            'data' => [
                'id' => $note->id,
                'body' => $note->body,
                'created_at' => $note->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Réglages du salon (owner uniquement).
     */
    public function settings(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        /** @var Salon $salon */
        $salon = Salon::query()->where('company_id', $actor->company_id)->firstOrFail();

        return response()->json([
            'data' => [
                'slug' => $salon->slug,
                'name' => $salon->name,
                'address' => $salon->address,
                'phone' => $salon->phone,
                'email' => $salon->email,
                'description' => $salon->description,
                'timezone' => $salon->timezone,
                'currency' => $salon->currency,
                'cover_image_url' => $salon->cover_image_url,
            ],
        ]);
    }

    /**
     * Mettre à jour les réglages du salon (owner uniquement).
     */
    public function updateSettings(UpdateSalonSettingsRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validated();

        /** @var Salon $salon */
        $salon = Salon::query()->where('company_id', $actor->company_id)->firstOrFail();
        $salon->update($validated);

        return response()->json(['data' => ['name' => $salon->name, 'slug' => $salon->slug]]);
    }

    private function assertTeamMember(Employee $actor): void
    {
        if (! SalonAccess::managesSalon($actor)) {
            abort(403);
        }
    }

    private function assertOwner(Employee $actor): void
    {
        if (! SalonAccess::isOwner($actor)) {
            abort(403);
        }
    }

    private function openMinutesFor(string $companyId, int $weekday): int
    {
        $hour = DB::table('salon_hours')
            ->where('company_id', $companyId)
            ->where('weekday', $weekday)
            ->first();

        if ($hour === null || (bool) $hour->closed) {
            return 0;
        }

        return max(0, (int) $hour->close_min - (int) $hour->open_min);
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentPayload(SalonAppointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'start_at' => $appointment->start_at->toIso8601String(),
            'end_at' => $appointment->end_at->toIso8601String(),
            'client_name' => $appointment->client_name,
            'client_phone' => $appointment->client_phone,
            'client_user_id' => $appointment->client_user_id,
            'price_cents' => $appointment->price_cents,
            'notes' => $appointment->notes,
            'created_by' => $appointment->created_by,
            'service' => $appointment->service === null ? null : [
                'id' => $appointment->service->id,
                'name' => $appointment->service->name,
                'duration_min' => $appointment->service->duration_min,
            ],
            'staff' => $appointment->staff === null ? null : [
                'id' => $appointment->staff->id,
                'name' => $appointment->staff->name,
                'color' => $appointment->staff->color,
            ],
        ];
    }
}
