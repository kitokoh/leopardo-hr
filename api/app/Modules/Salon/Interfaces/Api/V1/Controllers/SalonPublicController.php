<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Controllers;

use App\Core\Tenant\Domain\Models\Company;
use App\Http\Controllers\Controller;
use App\Modules\Salon\Domain\Models\Salon;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonHour;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use App\Modules\Salon\Infrastructure\Services\SalonAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Surface PUBLIQUE du salon — issue #10240.
 *
 * Aucune authentification : la vitrine, les prestations, l'équipe, les
 * horaires et la prise de rendez-vous sont accessibles à un visiteur.
 *
 * Le tenant est résolu par le slug du salon (`salons.slug`), jamais par un
 * `company_id` fourni par le client. Les requêtes passent par
 * `forCompany()` — le scope tenant global est inactif hors surface tenant.
 *
 * Ce que la surface publique ne renvoie JAMAIS : notes internes, autres
 * rendez-vous, coordonnées d'autres clients, `company_id`.
 */
class SalonPublicController extends Controller
{
    public function __construct(
        private readonly SalonAvailabilityService $availability,
        private readonly SalonAppointmentService $appointments,
    ) {}

    /**
     * Vitrine : salon + prestations actives + équipe active + horaires.
     */
    public function show(string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);

        $services = SalonService::query()
            ->forCompany($salon->company_id)
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $staff = SalonStaffMember::query()
            ->forCompany($salon->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $hours = SalonHour::query()
            ->forCompany($salon->company_id)
            ->orderBy('weekday')
            ->get();

        return response()->json([
            'data' => [
                'salon' => [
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
                'services' => $services->map(fn (SalonService $service): array => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'description' => $service->description,
                    'duration_min' => $service->duration_min,
                    'price_cents' => $service->price_cents,
                ])->values(),
                'staff' => $staff->map(fn (SalonStaffMember $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'title' => $member->title,
                    'bio' => $member->bio,
                    'color' => $member->color,
                ])->values(),
                'hours' => $hours->map(fn (SalonHour $hour): array => [
                    'weekday' => $hour->weekday,
                    'open_min' => $hour->open_min,
                    'close_min' => $hour->close_min,
                    'closed' => $hour->closed,
                ])->values(),
            ],
        ]);
    }

    /**
     * Créneaux libres pour une prestation, une date et (optionnellement) un
     * coiffeur. Sans `staff_id`, les créneaux de tous les coiffeurs actifs
     * sont fusionnés.
     */
    public function availability(Request $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'staff_id' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        /** @var SalonService|null $service */
        $service = SalonService::query()
            ->forCompany($salon->company_id)
            ->where('active', true)
            ->find((int) $validated['service_id']);

        if ($service === null) {
            abort(404);
        }

        $date = Carbon::createFromFormat('Y-m-d', (string) $validated['date'], $salon->timezone)->startOfDay();

        if (isset($validated['staff_id'])) {
            /** @var SalonStaffMember|null $staff */
            $staff = SalonStaffMember::query()
                ->forCompany($salon->company_id)
                ->where('active', true)
                ->find((int) $validated['staff_id']);

            if ($staff === null) {
                abort(404);
            }

            $slots = $this->availability->slotsFor((string) $salon->company_id, $service, $staff, $date);
        } else {
            $members = SalonStaffMember::query()
                ->forCompany($salon->company_id)
                ->where('active', true)
                ->get();

            $slots = $this->availability->slotsForAnyStaff((string) $salon->company_id, $service, $members, $date);
        }

        return response()->json([
            'data' => [
                'date' => $date->toDateString(),
                'service_id' => $service->id,
                'duration_min' => $service->duration_min,
                'slots' => $slots,
            ],
        ]);
    }

    /**
     * Prise de rendez-vous publique (statut `pending`).
     *
     * Si un client est connecté (guard `user_api`), son identité est
     * rattachée au rendez-vous ; sinon les coordonnées saisies font foi.
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $salon = $this->resolveSalon($slug);

        $validated = $request->validate([
            'service_id' => ['required', 'integer'],
            'staff_id' => ['required', 'integer'],
            'start_at' => ['required', 'date'],
            'client_name' => ['required', 'string', 'max:160'],
            'client_phone' => ['nullable', 'string', 'max:40'],
            'client_email' => ['nullable', 'email', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var SalonService|null $service */
        $service = SalonService::query()
            ->forCompany($salon->company_id)
            ->where('active', true)
            ->find((int) $validated['service_id']);

        /** @var SalonStaffMember|null $staff */
        $staff = SalonStaffMember::query()
            ->forCompany($salon->company_id)
            ->where('active', true)
            ->find((int) $validated['staff_id']);

        if ($service === null || $staff === null) {
            abort(404);
        }

        $start = Carbon::parse((string) $validated['start_at'], $salon->timezone);
        $end = $start->copy()->addMinutes((int) $service->duration_min);

        $appointment = $this->appointments->create((string) $salon->company_id, [
            'client_user_id' => $this->optionalClientId($request),
            'client_name' => $validated['client_name'],
            'client_phone' => $validated['client_phone'] ?? null,
            'client_email' => $validated['client_email'] ?? null,
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'start_at' => $start,
            'end_at' => $end,
            'status' => SalonAppointment::STATUS_PENDING,
            'price_cents' => $service->price_cents,
            'notes' => $validated['notes'] ?? null,
            'created_by' => SalonAppointment::CREATED_BY_CLIENT,
        ]);

        return response()->json([
            'data' => [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'start_at' => $appointment->start_at->toIso8601String(),
                'end_at' => $appointment->end_at->toIso8601String(),
                'service' => ['id' => $service->id, 'name' => $service->name],
                'staff' => ['id' => $staff->id, 'name' => $staff->name],
                'price_cents' => $appointment->price_cents,
            ],
        ], 201);
    }

    private function resolveSalon(string $slug): Salon
    {
        /** @var Salon|null $salon */
        $salon = Salon::query()
            ->withoutGlobalScope('company')
            ->where('slug', $slug)
            ->first();

        if ($salon === null) {
            abort(404);
        }

        return $salon;
    }

    /**
     * Identifiant du client connecté, s'il y en a un — sans jamais exiger
     * d'authentification sur cette route publique.
     */
    private function optionalClientId(Request $request): ?int
    {
        $user = $request->user('user_api');

        return $user !== null ? (int) $user->getAuthIdentifier() : null;
    }
}
