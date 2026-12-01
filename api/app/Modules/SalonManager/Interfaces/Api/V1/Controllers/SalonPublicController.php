<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Tenant\Domain\Models\Company;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonOpeningHour;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Infrastructure\Services\SalonAvailabilityService;
use App\Modules\SalonManager\Infrastructure\Services\SalonBookingService;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\PublicSalonBookingRequest;
use App\Shared\Services\PublicCommerce\PublicTenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Surface PUBLIQUE du salon — SALON-001.
 *
 * Routes isolées, SANS authentification (`throttle:shop-public`, pattern
 * BC-27/BC-28/RESTO-901) :
 *
 *   GET  /public/salons/{slug}                 → fiche + prestations + horaires
 *   GET  /public/salons/{slug}/availability    → créneaux d'une journée
 *   POST /public/salons/{slug}/bookings        → demande de rendez-vous
 *
 * ## Garde-fous
 *
 * - **opt-in** : le profil doit être `enabled` ET complet (`isPubliclyVisible`),
 *   sinon 404 uniforme — jamais un 403 qui révélerait l'existence du salon ;
 * - **réservation** : `booking_enabled` exigé, en plus de la publication ;
 * - **contexte tenant** : `PublicTenantResolver::withinTenant()` pose le scope
 *   `BelongsToCompany` — aucune requête ne peut sortir du salon résolu ;
 * - **DTO public strict** : jamais d'`id` client, de `company_id`, de notes
 *   internes, ni de coordonnées d'un autre client. Seuls les identifiants
 *   nécessaires au parcours (prestation, collaborateur) sont exposés.
 */
class SalonPublicController extends Controller
{
    public function __construct(
        private readonly PublicTenantResolver $tenants,
        private readonly SalonAvailabilityService $availability,
        private readonly SalonBookingService $booking,
    ) {}

    /**
     * Fiche publique : identité, prestations actives, horaires du salon.
     */
    public function show(string $slug): JsonResponse
    {
        return $this->withSalon($slug, function (Company $company, SalonPublicProfile $profile): JsonResponse {
            $services = SalonService::query()
                ->where('company_id', $company->id)
                ->where('active', true)
                ->orderBy('category')
                ->orderBy('name')
                ->get();

            $hours = SalonOpeningHour::query()
                ->where('company_id', $company->id)
                ->whereNull('staff_id')
                ->orderBy('weekday')
                ->get();

            return response()->json([
                'data' => [
                    'slug' => $profile->public_slug,
                    'name' => $profile->public_name,
                    'city' => $profile->public_city,
                    'address' => $profile->public_address,
                    'phone' => $profile->public_phone,
                    'description' => $profile->public_description,
                    'booking_enabled' => $profile->booking_enabled,
                    'max_days_ahead' => $profile->max_days_ahead,
                    'services' => $services->map(static fn (SalonService $service): array => [
                        'id' => $service->id,
                        'name' => $service->name,
                        'category' => $service->category,
                        'duration_minutes' => $service->duration_minutes,
                        'price' => $service->price,
                        'currency' => $service->currency,
                        'description' => $service->description,
                    ])->all(),
                    'opening_hours' => $hours->map(static fn (SalonOpeningHour $hour): array => [
                        'weekday' => $hour->weekday,
                        'is_closed' => $hour->is_closed,
                        'opens_at' => $hour->opens_at,
                        'closes_at' => $hour->closes_at,
                    ])->all(),
                    'staff' => $this->booking->bookableStaff($company->id),
                ],
            ]);
        });
    }

    /**
     * Créneaux réservables d'une journée pour une prestation.
     */
    public function availability(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'staff_id' => ['nullable', 'integer'],
        ]);

        return $this->withSalon($slug, function (Company $company, SalonPublicProfile $profile) use ($request): JsonResponse {
            if (! $profile->booking_enabled) {
                abort(404);
            }

            $day = Carbon::parse((string) $request->input('date'))->startOfDay();

            // Borne de réservation : on n'ouvre pas l'agenda à six mois.
            if ($day->greaterThan(Carbon::today()->addDays($profile->max_days_ahead))) {
                return response()->json(['data' => []]);
            }

            /** @var SalonService $service */
            $service = SalonService::query()
                ->where('company_id', $company->id)
                ->where('active', true)
                ->findOrFail((int) $request->input('service_id'));

            $slots = $this->availability->slotsForDay(
                $company->id,
                $day,
                $service,
                $request->filled('staff_id') ? (int) $request->input('staff_id') : null,
                $profile->lead_time_minutes,
            );

            return response()->json(['data' => $slots]);
        });
    }

    /**
     * Demande de rendez-vous en ligne (sans compte).
     */
    public function book(PublicSalonBookingRequest $request, string $slug): JsonResponse
    {
        return $this->withSalon($slug, function (Company $company, SalonPublicProfile $profile) use ($request): JsonResponse {
            if (! $profile->booking_enabled) {
                abort(404);
            }

            $appointment = $this->booking->book($company->id, $profile, [
                'service_id' => (int) $request->input('service_id'),
                'staff_id' => $request->filled('staff_id') ? (int) $request->input('staff_id') : null,
                'starts_at' => (string) $request->input('starts_at'),
                'full_name' => (string) $request->input('full_name'),
                'phone' => $request->input('phone'),
                'email' => $request->input('email'),
                'notes' => $request->input('notes'),
            ]);

            // Réponse publique MINIMALE : le client n'a pas à recevoir d'ID
            // interne ni de référence de fiche. Il reçoit de quoi reconnaître
            // son rendez-vous et le salon le rappelle.
            return response()->json([
                'data' => [
                    'status' => $appointment->status,
                    'starts_at' => $appointment->starts_at->toIso8601String(),
                    'ends_at' => $appointment->ends_at->toIso8601String(),
                    'service_id' => $appointment->service_id,
                    'staff_id' => $appointment->staff_id,
                    'price' => $appointment->price,
                    'currency' => $appointment->currency,
                    'message' => 'Votre demande de rendez-vous a été enregistrée. Le salon vous confirme le créneau.',
                ],
            ], 201);
        });
    }

    /**
     * Résout le salon par son slug public, fail-closed, puis exécute le
     * callback DANS son contexte tenant.
     *
     * @param  \Closure(Company, SalonPublicProfile): JsonResponse  $callback
     */
    private function withSalon(string $slug, \Closure $callback): JsonResponse
    {
        // Lecture hors contexte tenant : le slug public est l'identifiant, et
        // le visiteur n'a aucun compte. `crossTenantForSystemTask` documente
        // l'intention (résolution d'une surface publique par slug).
        /** @var SalonPublicProfile|null $profile */
        $profile = SalonPublicProfile::query()
            ->crossTenantForSystemTask('SALON-001 résolution publique par slug')
            ->where('public_slug', $slug)
            ->where('enabled', true)
            ->first();

        if (! $profile instanceof SalonPublicProfile || ! $profile->isPubliclyVisible()) {
            abort(404);
        }

        /** @var Company|null $company */
        $company = Company::query()->find($profile->company_id);

        if (! $company instanceof Company) {
            abort(404);
        }

        // Gardes communes : société ni suspendue ni expirée, feature verticale
        // active. Échec uniforme 404 (anti-énumération).
        $this->tenants->assertAccessible($company, 'salonmanager');

        return $this->tenants->withinTenant(
            $company,
            fn (): JsonResponse => $callback($company, $profile)
        );
    }
}
