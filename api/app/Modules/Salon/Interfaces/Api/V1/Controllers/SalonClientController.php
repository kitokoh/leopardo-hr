<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\Salon\Application\Actions\RescheduleSalonAppointmentAction;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\Salon;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonProfile;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use App\Modules\Salon\Infrastructure\Services\SalonAvailabilityService;
use App\Modules\Salon\Interfaces\Api\V1\Requests\RescheduleSalonAppointmentRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\SalonRescheduleSlotsRequest;
use App\Modules\Salon\Interfaces\Api\V1\Requests\UpdateSalonClientProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Espace CLIENT — issue #10241.
 *
 * Un client (guard `user_api`) ne voit et ne modifie QUE ses propres
 * rendez-vous. Le salon est résolu par son slug ; le profil salon du client
 * porte son `company_id` et son rôle.
 *
 * Aucune réponse ne contient de note interne, ni le rendez-vous d'un autre
 * client : le filtre `client_user_id = acteur` est appliqué à la source.
 */
class SalonClientController extends Controller
{
    public function __construct(
        private readonly SalonAppointmentService $appointments,
        private readonly SalonAvailabilityService $availability,
        private readonly RescheduleSalonAppointmentAction $rescheduleAppointment,
    ) {}

    /**
     * Salons auxquels le client connecté est rattaché.
     *
     * Permet à l'espace client (`/mes-rendez-vous`) de fonctionner sans
     * connaître le slug dans l'URL : le premier salon rattaché est le salon
     * courant. Un compte sans rattachement reçoit une liste vide.
     */
    public function salons(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user('user_api');

        $profiles = SalonProfile::query()
            ->where('user_type', SalonProfile::USER_TYPE_USER)
            ->where('user_id', $actor->id)
            ->get();

        // #10406 — resolution par slug : le salon n'appartient a aucun tenant
        // courant (surface publique / client). Wrapper explicite #7960.
        $salons = Salon::query()
            ->crossTenantForPublicSurface('Client storefront - salons of the user profiles, #10377')
            ->whereIn('company_id', $profiles->pluck('company_id')->all())
            ->get()
            ->keyBy('company_id');

        return response()->json([
            'data' => $profiles
                ->map(function (SalonProfile $profile) use ($salons): ?array {
                    $salon = $salons->get($profile->company_id);

                    if ($salon === null) {
                        return null;
                    }

                    return [
                        'slug' => $salon->slug,
                        'name' => $salon->name,
                        'role' => $profile->role,
                        'timezone' => $salon->timezone,
                        'currency' => $salon->currency,
                    ];
                })
                ->filter()
                ->values(),
        ]);
    }

    /**
     * Contexte du client : salon, rôle, profil.
     */
    public function context(Request $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $profile = SalonAccess::profileFor($actor, (string) $salon->company_id);

        return response()->json([
            'data' => [
                'salon' => [
                    'slug' => $salon->slug,
                    'name' => $salon->name,
                    'timezone' => $salon->timezone,
                    'currency' => $salon->currency,
                ],
                'role' => $profile?->role,
                'profile' => $profile === null ? null : [
                    'full_name' => $profile->full_name,
                    'phone' => $profile->phone,
                ],
            ],
        ]);
    }

    /**
     * Mes rendez-vous — à venir et passés.
     */
    public function appointments(Request $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');
        $now = Carbon::now((string) $salon->timezone);

        $query = SalonAppointment::query()
            ->forCompany($salon->company_id)
            ->where('client_user_id', $actor->id)
            ->with(['service:id,name,duration_min', 'staff:id,name,color'])
            ->orderBy('start_at');

        if ($request->input('scope') === 'past') {
            $query->where('start_at', '<', $now);
        } elseif ($request->input('scope') === 'upcoming') {
            $query->where('start_at', '>=', $now)
                ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES);
        }

        $items = $query->get();

        return response()->json([
            'data' => $items->map(fn (SalonAppointment $appointment): array => $this->payload($appointment))->values(),
        ]);
    }

    /**
     * Annuler un de mes rendez-vous.
     */
    public function cancel(Request $request, string $slug, int $appointment): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $model = $this->findOwned($salon, $actor, $appointment);

        if ($model->start_at->lessThan(Carbon::now((string) $salon->timezone))) {
            return response()->json([
                'error' => 'Un rendez-vous passé ne peut plus être annulé.',
                'code' => 'SALON_APPOINTMENT_PAST',
            ], 422);
        }

        if (in_array($model->status, SalonAppointment::NON_BLOCKING_STATUSES, true)) {
            return response()->json(['data' => $this->payload($model)]);
        }

        $this->appointments->transition($model, SalonAppointment::STATUS_CANCELLED);

        return response()->json(['data' => $this->payload($model->refresh())]);
    }

    /**
     * Déplacer un de mes rendez-vous vers un créneau libre.
     */
    public function reschedule(RescheduleSalonAppointmentRequest $request, string $slug, int $appointment): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $model = $this->findOwned($salon, $actor, $appointment);

        if ($model->start_at->lessThan(Carbon::now((string) $salon->timezone))) {
            return response()->json([
                'error' => 'Un rendez-vous passé ne peut plus être déplacé.',
                'code' => 'SALON_APPOINTMENT_PAST',
            ], 422);
        }

        if (! in_array($model->status, [SalonAppointment::STATUS_PENDING, SalonAppointment::STATUS_CONFIRMED], true)) {
            return response()->json([
                'error' => 'Ce rendez-vous ne peut plus être déplacé.',
                'code' => 'SALON_APPOINTMENT_NOT_RESCHEDULABLE',
            ], 422);
        }

        /** @var array{start_at: string, staff_id?: int|null} $validated */
        $validated = $request->validated();

        $updated = $this->rescheduleAppointment->execute($model, $validated, (string) $salon->timezone);

        return response()->json(['data' => $this->payload($updated)]);
    }

    /**
     * Créneaux libres pour déplacer un rendez-vous existant.
     */
    public function rescheduleSlots(SalonRescheduleSlotsRequest $request, string $slug, int $appointment): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $model = $this->findOwned($salon, $actor, $appointment);

        $validated = $request->validated();

        /** @var SalonService $service */
        $service = SalonService::query()->forCompany($salon->company_id)->findOrFail((int) $model->service_id);
        /** @var SalonStaffMember $staff */
        $staff = SalonStaffMember::query()->forCompany($salon->company_id)->findOrFail((int) $model->staff_id);

        $date = Carbon::createFromFormat('Y-m-d', (string) $validated['date'], $salon->timezone);
        if ($date === null) {
            abort(422, 'Date invalide.');
        }
        $date = $date->startOfDay();

        $slots = $this->availability->slotsFor((string) $salon->company_id, $service, $staff, $date);

        // Le créneau actuel du rendez-vous reste proposé (il est « libre » pour
        // lui-même) : on l'ajoute s'il tombe ce jour-là.
        if ($model->start_at->toDateString() === $date->toDateString()) {
            $slots[] = [
                'start_at' => $model->start_at->toIso8601String(),
                'end_at' => $model->end_at->toIso8601String(),
                'staff_id' => (int) $model->staff_id,
            ];
        }

        usort($slots, static fn (array $a, array $b): int => strcmp($a['start_at'], $b['start_at']));

        return response()->json(['data' => ['date' => $date->toDateString(), 'slots' => $slots]]);
    }

    /**
     * Mon profil salon (nom, téléphone).
     */
    public function profile(Request $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $profile = SalonAccess::profileFor($actor, (string) $salon->company_id);

        return response()->json([
            'data' => [
                'full_name' => $profile->full_name ?? trim($actor->first_name.' '.$actor->last_name),
                'phone' => $profile->phone ?? $actor->phone,
                'email' => $actor->email,
            ],
        ]);
    }

    /**
     * Mettre à jour mon profil salon.
     */
    public function updateProfile(UpdateSalonClientProfileRequest $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);
        /** @var User $actor */
        $actor = $request->user('user_api');

        $validated = $request->validated();

        /** @var SalonProfile $profile */
        $profile = SalonProfile::query()->firstOrCreate(
            [
                'company_id' => $salon->company_id,
                'user_type' => SalonProfile::USER_TYPE_USER,
                'user_id' => $actor->id,
            ],
            [
                'role' => SalonProfile::ROLE_CLIENT,
                'full_name' => $validated['full_name'],
            ]
        );

        $profile->update([
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'] ?? null,
        ]);

        return response()->json([
            'data' => [
                'full_name' => $profile->full_name,
                'phone' => $profile->phone,
                'email' => $actor->email,
            ],
        ]);
    }

    private function resolveSalon(string $slug): Salon
    {
        /** @var Salon|null $salon */
        $salon = Salon::query()
            ->crossTenantForPublicSurface('Public salon storefront - resolve by slug, #10377')
            ->where('slug', $slug)
            ->first();

        if ($salon === null) {
            abort(404);
        }

        return $salon;
    }

    private function findOwned(Salon $salon, User $actor, int $appointmentId): SalonAppointment
    {
        /** @var SalonAppointment|null $model */
        $model = SalonAppointment::query()
            ->forCompany($salon->company_id)
            ->where('client_user_id', $actor->id)
            ->find($appointmentId);

        if ($model === null) {
            abort(404);
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonAppointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'start_at' => $appointment->start_at->toIso8601String(),
            'end_at' => $appointment->end_at->toIso8601String(),
            'price_cents' => $appointment->price_cents,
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
