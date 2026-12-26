<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Application\Actions\CreateBookingAction;
use App\Modules\TravelAgency\Domain\Enums\BookingSource;
use App\Modules\TravelAgency\Domain\Enums\PaymentStatus;
use App\Modules\TravelAgency\Domain\Enums\SeatStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCustomerAccount;
use App\Modules\TravelAgency\Domain\Models\TravelPayment;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Domain\Models\TravelTripSeat;
use App\Modules\TravelAgency\Domain\Models\TravelVehicle;
use App\Modules\TravelAgency\Infrastructure\Services\Payment\PaymentGatewayRegistry;
use App\Modules\TravelAgency\Infrastructure\Services\TravelMarketplaceService;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelMarketplaceBookingRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Resources\TravelBookingResource;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Issue #7737 — API publique MARKETPLACE inter-agences (épic #7736).
 *
 * Étend la boutique mono-tenant (TRAVEL-1001/#6114, `X-Travel-Shop-Token`)
 * en place de marché : le grand public cherche parmi les trajets PUBLIÉS de
 * toutes les agences opt-in (jeton boutique actif + feature `travelagency`)
 * SANS jeton d'agence — throttling `shop-public` uniquement.
 *
 * Le tenant est résolu PAR TRAJET (détail, réservation) ou PAR RÉFÉRENCE de
 * réservation (paiement), puis posé via `TenantManager::withinTenant()` +
 * marqueur `tenant_scope_required` (fail-closed, pattern
 * `EnsurePublicShopAccess`) : toute écriture atterrit chez la BONNE agence,
 * le scope `BelongsToCompany` interdit la fuite cross-tenant. Suivi,
 * annulation et e-billet réutilisent la surface passager existante (#7395 :
 * référence + code de validation), aliasée sous `/public/travel/marketplace`.
 *
 * Aucune donnée sensible d'agence n'est exposée : uniquement le nom public.
 */
class TravelMarketplaceController extends Controller
{
    public function __construct(
        private readonly TravelMarketplaceService $marketplace,
        private readonly TenantManager $tenants,
    ) {}

    /**
     * Villes desservies par les agences opt-in (autocomplete).
     */
    public function cities(): JsonResponse
    {
        return response()->json(['data' => $this->marketplace->cities()]);
    }

    /**
     * Recherche agrégée cross-tenant des trajets publiés.
     */
    public function search(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'origin_city_id' => ['nullable', 'integer'],
            'destination_city_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $trips = $this->marketplace->searchTrips(
            originCityId: isset($filters['origin_city_id']) ? (int) $filters['origin_city_id'] : null,
            destinationCityId: isset($filters['destination_city_id']) ? (int) $filters['destination_city_id'] : null,
            date: isset($filters['date']) ? (string) $filters['date'] : null,
            page: isset($filters['page']) ? (int) $filters['page'] : 1,
            perPage: isset($filters['per_page']) ? (int) $filters['per_page'] : 20,
        );

        /** @var list<TravelTrip> $items */
        $items = $trips->items();

        /** @var array<string, Company> $agencies */
        $agencies = Company::query()
            ->whereIn('id', collect($items)->map(fn (TravelTrip $trip): string => (string) $trip->company_id)->unique()->values())
            ->get()
            ->keyBy(fn (Company $company): string => (string) $company->id)
            ->all();

        return response()->json([
            'data' => collect($items)
                ->map(fn (TravelTrip $trip): array => $this->tripPayload($trip, $agencies[(string) $trip->company_id] ?? null))
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $trips->currentPage(),
                'per_page' => $trips->perPage(),
                'total' => $trips->total(),
                'last_page' => $trips->lastPage(),
            ],
        ]);
    }

    /**
     * Détail d'un trajet + plan de sièges libres (tenant résolu par trajet).
     */
    public function show(string $trip): JsonResponse
    {
        $model = ctype_digit($trip) ? $this->marketplace->findEligibleTrip((int) $trip) : null;

        if (! $model instanceof TravelTrip) {
            abort(404);
        }

        $model->load(['prices', 'route.originCity', 'route.destinationCity', 'vehicle']);

        // #8619 — Le plan de si\u00e8ges public doit repr\u00e9senter la disposition R\u00c9ELLE
        // du v\u00e9hicule : on expose donc l'INVENTAIRE COMPLET du trajet (libres,
        // r\u00e9serv\u00e9s, vendus, bloqu\u00e9s, indisponibles), pas seulement les places
        // libres. Une liste de places libres n'est pas un plan de si\u00e8ges : le
        // client ne peut pas s'y rep\u00e9rer dans le bus.
        //
        // Strictement born\u00e9 : `where('trip_id', …)` sur un trajet d\u00e9j\u00e0 valid\u00e9
        // \u00e9ligible (tenant r\u00e9solu par trajet, fail-closed 404 en amont). Aucune
        // jointure vers `travel_bookings`/`travel_passengers` : la charge utile
        // ne peut donc contenir ni PII ni r\u00e9f\u00e9rence de r\u00e9servation.
        $seats = TravelTripSeat::query()
            ->withoutGlobalScope('company')
            ->where('trip_id', $model->id)
            ->orderBy('seat_number')
            ->get(['seat_number', 'status']);

        $model->setAttribute('available_seats', $seats
            ->filter(fn (TravelTripSeat $seat): bool => $seat->status === SeatStatus::FREE)
            ->count());

        $payload = $this->tripPayload($model, $this->marketplace->companyFor($model));
        $payload['seats'] = $seats
            ->map(fn (TravelTripSeat $seat): array => [
                'seat_number' => $seat->seat_number,
                // \u00c9tat PERSIST\u00c9 uniquement (`free`/`reserved`/`sold`/`blocked`/
                // `unavailable`). Les \u00e9tats de pr\u00e9sentation (`selected`, `held`,
                // `pending_payment`) ne sont jamais \u00e9crits en base et n'ont donc
                // rien \u00e0 faire ici.
                'status' => $seat->status->value,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $payload]);
    }

    /**
     * Réservation marketplace : tenant résolu depuis `trip_id`, puis
     * délégation au flux TRAVEL-1001 existant (`CreateBookingAction`,
     * idempotent) avec `booking_source=marketplace`.
     */
    public function storeBooking(StoreTravelMarketplaceBookingRequest $request): JsonResponse
    {
        $trip = $this->marketplace->findEligibleTrip((int) $request->validated('trip_id'));

        if (! $trip instanceof TravelTrip) {
            // Trajet inconnu, non publié ou agence non opt-in : fail-closed.
            abort(404);
        }

        $company = $this->marketplace->companyFor($trip);

        if (! $company instanceof Company) {
            abort(404);
        }

        /** @var list<array{full_name: string, birth_date?: string|null, document_type?: string|null, document_number?: string|null, age_category: string, class_id: int, seat_number?: int|null}> $passengers */
        $passengers = $request->validated('passengers');

        // #7739 — rattachement « à la création » : si un client marketplace
        // est connecté (guard Sanctum DÉDIÉ `travel_customer`, jamais le
        // guard employés), la réservation lui est rattachée — le checkout
        // invité reste possible (compte optionnel).
        $customer = $request->user('travel_customer');
        $customerAccountId = $customer instanceof TravelCustomerAccount ? $customer->id : null;

        $booking = $this->withinTenantScoped($company, function () use ($request, $trip, $passengers, $customerAccountId): TravelBooking {
            $booking = app(CreateBookingAction::class)->execute(
                trip: $trip,
                passengers: $passengers,
                source: BookingSource::MARKETPLACE,
                actor: null,
                idempotencyKey: (string) $request->validated('idempotency_key'),
                contactEmail: $request->validated('contact_email'),
                contactPhone: $request->validated('contact_phone'),
                notifyConsent: (bool) $request->validated('notify_consent', false),
            );

            // getAttribute() : la colonne n'est pas annotée @property sur le
            // modèle (accès magique) — évite property.notFound en strict.
            if ($customerAccountId !== null && $booking->getAttribute('customer_account_id') === null) {
                $booking->forceFill(['customer_account_id' => $customerAccountId])->save();
            }

            return $booking;
        });

        return (new TravelBookingResource($booking))
            ->additional(['agency' => ['name' => $company->name]])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Initiation de paiement d'une réservation MARKETPLACE : le tenant est
     * résolu par la référence (unique par tenant — une référence ambiguë
     * cross-tenant est un 404 fail-closed, pattern `EnsurePublicShopAccess`),
     * puis même contrat idempotent que la boutique (TRAVEL-1002/#6115).
     */
    public function initiatePayment(Request $request, PaymentGatewayRegistry $gateways): JsonResponse
    {
        $data = $request->validate([
            'booking_reference' => ['required', 'string', 'max:40'],
            'provider_code' => ['required', 'string', 'in:cash,pvit,momo,card'],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ]);

        $eligible = $this->marketplace->eligibleCompanyIds();

        $matches = $eligible === [] ? collect() : TravelBooking::query()
            ->withoutGlobalScope('company')
            ->whereIn('company_id', $eligible)
            ->where('reference', $data['booking_reference'])
            ->where('booking_source', BookingSource::MARKETPLACE)
            ->limit(2)
            ->get();

        /** @var TravelBooking|null $booking */
        $booking = $matches->count() === 1 ? $matches->first() : null;

        if (! $booking instanceof TravelBooking) {
            abort(404, __('travel.marketplace.booking_not_found'));
        }

        $company = Company::query()->find($booking->company_id);

        if (! $company instanceof Company) {
            abort(404);
        }

        return $this->withinTenantScoped($company, function () use ($booking, $data, $gateways): JsonResponse {
            $existing = TravelPayment::query()
                ->where('booking_id', $booking->id)
                ->where('provider_code', $data['provider_code'])
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();

            if ($existing instanceof TravelPayment) {
                return response()->json([
                    'data' => [
                        'reference' => $existing->reference,
                        'provider_reference' => $existing->provider_reference,
                        'status' => $existing->status->value,
                    ],
                ]);
            }

            $gateway = $gateways->get($data['provider_code']);

            $result = $gateway->initiate([
                'booking_reference' => $booking->reference,
                'amount_minor' => $booking->total_amount_minor,
                'currency' => $booking->currency,
                'idempotency_key' => $data['idempotency_key'],
            ]);

            $payment = DB::transaction(fn (): TravelPayment => TravelPayment::query()->create([
                'booking_id' => $booking->id,
                'provider_code' => $data['provider_code'],
                'amount_minor' => $booking->total_amount_minor,
                'currency' => $booking->currency,
                'status' => PaymentStatus::PENDING,
                'provider_reference' => $result['provider_reference'],
                'idempotency_key' => $data['idempotency_key'],
            ]));

            return response()->json([
                'data' => [
                    'reference' => $payment->reference,
                    'provider_reference' => $payment->provider_reference,
                    'status' => $payment->status->value,
                ],
            ])->setStatusCode(201);
        });
    }

    /**
     * Exécute `$callback` dans le contexte du tenant AVEC le marqueur
     * fail-closed `tenant_scope_required` (même sémantique que le middleware
     * `EnsurePublicShopAccess`) : le scope `BelongsToCompany` s'applique à
     * toutes les lectures/écritures — aucune fuite cross-tenant possible.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    private function withinTenantScoped(Company $company, Closure $callback)
    {
        app()->instance('tenant_scope_required', true);

        try {
            return $this->tenants->withinTenant($company, $callback);
        } finally {
            app()->forgetInstance('tenant_scope_required');
        }
    }

    /**
     * Charge utile publique d'un trajet — prix, sièges disponibles, villes et
     * NOM PUBLIC de l'agence uniquement (jamais d'identifiant tenant ni de
     * donnée interne).
     *
     * @return array<string, mixed>
     */
    private function tripPayload(TravelTrip $trip, ?Company $agency): array
    {
        $route = $trip->route;
        $prices = $trip->prices;

        // A scalar minimum is meaningful only when every eligible adult fare
        // uses the same currency. Comparing 25 EUR with 2500 XAF would invent
        // a winner based on the storage exponent, not on a conversion.
        $adultPrices = $prices
            ->filter(fn (TravelTripPrice $price): bool => (int) $price->adult_price_minor > 0)
            ->values();
        $currencies = $adultPrices
            ->map(fn (TravelTripPrice $price): string => strtoupper((string) $price->currency))
            ->unique()
            ->values();
        $singleCurrency = $currencies->count() === 1 ? $currencies->first() : null;

        return [
            'id' => $trip->id,
            'code' => $trip->code,
            'departure_date' => $trip->departure_date->toDateString(),
            'departure_time' => $trip->departure_time,
            'arrival_date' => $trip->arrival_date->toDateString(),
            'arrival_time' => $trip->arrival_time,
            'means_of_transport' => $trip->means_of_transport,
            'total_seats' => $trip->total_seats,
            'available_seats' => (int) ($trip->getAttribute('available_seats') ?? 0),
            'origin_city' => $this->cityPayload($route?->originCity?->name, $route?->originCity?->country_iso2),
            'destination_city' => $this->cityPayload($route?->destinationCity?->name, $route?->destinationCity?->country_iso2),
            'prices' => $prices->map(fn (TravelTripPrice $price): array => [
                'class_id' => $price->class_id,
                'adult_price_minor' => $price->adult_price_minor,
                'child_price_minor' => $price->child_price_minor,
                'currency' => $price->currency,
            ])->values()->all(),
            'price_from_minor' => $singleCurrency === null
                ? null
                : $adultPrices->min(fn (TravelTripPrice $price): int => (int) $price->adult_price_minor),
            'currency' => $singleCurrency,
            // #8645 — disposition des sièges du véhicule affecté. Le plan public
            // ne doit pas déduire 2+2/2+1 de la capacité. Purement géométrique
            // (entiers) : aucune donnée personnelle, aucun identifiant interne.
            'seat_layout' => $trip->vehicle !== null
                ? $trip->vehicle->effectiveSeatLayout()
                : TravelVehicle::fallbackSeatLayout((int) $trip->total_seats),
            'agency' => ['name' => $agency?->name],
        ];
    }

    /**
     * @return array{name: string, country_iso2: string}|null
     */
    private function cityPayload(?string $name, ?string $iso2): ?array
    {
        if ($name === null) {
            return null;
        }

        return ['name' => $name, 'country_iso2' => (string) $iso2];
    }
}
