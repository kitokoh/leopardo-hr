<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Application\Actions\GenerateTripSeatsAction;
use App\Modules\TravelAgency\Domain\Enums\SeatStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCity;
use App\Modules\TravelAgency\Domain\Models\TravelClass;
use App\Modules\TravelAgency\Domain\Models\TravelPublicShopToken;
use App\Modules\TravelAgency\Domain\Models\TravelRoute;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Domain\Models\TravelTripSeat;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Issue #7737 — Marketplace publique inter-agences (épic #7736).
 *
 * Critères d'acceptation couverts :
 * - la recherche agrège les trajets publiés de ≥ 2 agences distinctes SANS
 *   jeton d'agence ;
 * - les agences sans jeton boutique actif ou sans feature `travelagency`
 *   sont exclues ;
 * - la réservation est créée chez la BONNE agence (company_id du trajet,
 *   booking_source=marketplace) et reste invisible ailleurs ;
 * - détail par trajet (résolution tenant par trajet) fail-closed 404 pour
 *   un trajet non éligible ;
 * - villes dédupliquées par identité géographique (nom + pays).
 */
class TravelMarketplaceApiTest extends TestCase
{
    use RefreshTenantDatabase;

    private function agency(string $name, bool $activeToken = true, bool $withFeature = true): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'name' => $name,
            'country' => 'CM',
            'currency' => 'XAF',
        ]);

        if ($withFeature) {
            $company->setFeature('travelagency', true);
            $company->save();
        }

        TravelPublicShopToken::query()->create([
            'company_id' => $company->id,
            'token_hash' => TravelPublicShopToken::hash('tshop_'.$name.'_'.random_int(1000, 9999)),
            'name' => $name,
            'active' => $activeToken,
        ]);

        return $company;
    }

    /**
     * Publie un trajet ville→ville chez l'agence, avec sièges et tarif.
     *
     * @return array{trip: TravelTrip, origin: TravelCity, destination: TravelCity, class: int}
     */
    private function publishedTrip(Company $company, string $originName, string $destinationName): array
    {
        return app(TenantManager::class)->withinTenant($company, function () use ($originName, $destinationName): array {
            $origin = TravelCity::factory()->create(['name' => $originName, 'country_iso2' => 'CM']);
            $destination = TravelCity::factory()->create(['name' => $destinationName, 'country_iso2' => 'CM']);

            $route = TravelRoute::factory()->create([
                'origin_city_id' => $origin->id,
                'destination_city_id' => $destination->id,
            ]);

            $trip = TravelTrip::factory()->create([
                'route_id' => $route->id,
                'status' => 'published',
                'total_seats' => 12,
            ]);
            app(GenerateTripSeatsAction::class)->execute($trip);

            $class = TravelClass::factory()->create();
            TravelTripPrice::factory()->create([
                'trip_id' => $trip->id,
                'class_id' => $class->id,
                'adult_price_minor' => 15000,
                'currency' => 'XAF',
            ]);

            return ['trip' => $trip, 'origin' => $origin, 'destination' => $destination, 'class' => $class->id];
        });
    }

    public function test_search_aggregates_published_trips_from_multiple_agencies_without_token(): void
    {
        $agencyA = $this->agency('Agence Alpha');
        $agencyB = $this->agency('Agence Beta');

        $fxA = $this->publishedTrip($agencyA, 'Douala', 'Yaoundé');
        $fxB = $this->publishedTrip($agencyB, 'Douala', 'Yaoundé');

        // Equal departure timestamps exercise the cross-agency tie-breaker;
        // factory-generated times are random and otherwise sort first.
        $departureDate = now()->addDays(2)->toDateString();
        foreach ([[$agencyA, $fxA], [$agencyB, $fxB]] as [$agency, $fixture]) {
            TravelTrip::query()
                ->withoutGlobalScope('company')
                ->where('company_id', $agency->id)
                ->whereKey($fixture['trip']->id)
                ->update(['departure_date' => $departureDate, 'departure_time' => '12:00:00']);
        }

        $response = $this->getJson(
            '/api/v1/public/travel/marketplace/trips'
            .'?origin_city_id='.$fxA['origin']->id
            .'&destination_city_id='.$fxA['destination']->id
        )->assertOk();

        $data = $response->json('data');

        $this->assertCount(2, $data);

        $agencies = array_unique(array_map(static fn (array $trip): string => $trip['agency']['name'], $data));
        $this->assertEqualsCanonicalizing(['Agence Alpha', 'Agence Beta'], $agencies);

        $secondAgencyPage = $this->getJson(
            '/api/v1/public/travel/marketplace/trips'
            .'?origin_city_id='.$fxA['origin']->id
            .'&destination_city_id='.$fxA['destination']->id
            .'&per_page=1&page=2'
        )->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->json('data');

        $this->assertCount(1, $secondAgencyPage);
        $expectedSecondAgencyName = strcmp((string) $agencyA->id, (string) $agencyB->id) < 0
            ? 'Agence Beta'
            : 'Agence Alpha';
        $this->assertSame($expectedSecondAgencyName, $secondAgencyPage[0]['agency']['name']);
        $this->assertArrayNotHasKey('company_id', $secondAgencyPage[0]);

        // Prix, sièges disponibles et villes exposés ; aucun identifiant tenant.
        $this->assertSame(15000, $data[0]['price_from_minor']);
        $this->assertSame('XAF', $data[0]['currency']);
        $this->assertSame(12, $data[0]['available_seats']);
        $this->assertSame('Douala', $data[0]['origin_city']['name']);
        $this->assertArrayNotHasKey('company_id', $data[0]);
    }

    public function test_search_paginates_same_route_results_in_a_stable_order(): void
    {
        $agency = $this->agency('Agence Pagination');
        $fx = $this->publishedTrip($agency, 'Douala', 'Yaoundé');
        $lastTripId = null;

        app(TenantManager::class)->withinTenant($agency, function () use ($fx, &$lastTripId): void {
            $class = TravelClass::factory()->create();
            $firstDate = now()->addDay();
            $fx['trip']->forceFill([
                'departure_date' => $firstDate->toDateString(),
                'departure_time' => '08:00:00',
            ])->save();

            for ($index = 1; $index <= 20; $index++) {
                $trip = TravelTrip::factory()->create([
                    'route_id' => $fx['trip']->route_id,
                    'status' => 'published',
                    'departure_date' => $firstDate->copy()->addDays($index)->toDateString(),
                    'departure_time' => '08:00:00',
                    'total_seats' => 12,
                ]);
                app(GenerateTripSeatsAction::class)->execute($trip);
                TravelTripPrice::factory()->create([
                    'trip_id' => $trip->id,
                    'class_id' => $class->id,
                    'adult_price_minor' => 15000,
                    'currency' => 'XAF',
                ]);
                $lastTripId = $trip->id;
            }
        });

        $filters = '?origin_city_id='.$fx['origin']->id.'&destination_city_id='.$fx['destination']->id;
        $firstPage = $this->getJson('/api/v1/public/travel/marketplace/trips'.$filters)
            ->assertOk()
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2)
            ->json('data');
        $secondPage = $this->getJson('/api/v1/public/travel/marketplace/trips'.$filters.'&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.last_page', 2)
            ->json('data');

        $this->assertCount(20, $firstPage);
        $this->assertCount(1, $secondPage);
        $firstIds = array_column($firstPage, 'id');
        $secondIds = array_column($secondPage, 'id');
        $this->assertSame([], array_values(array_intersect($firstIds, $secondIds)));
        $this->assertSame([$lastTripId], $secondIds);
    }

    public function test_search_omits_from_price_when_classes_use_different_currencies(): void
    {
        $agency = $this->agency('Agence Multi-devise');
        $fx = $this->publishedTrip($agency, 'Douala', 'Yaoundé');

        app(TenantManager::class)->withinTenant($agency, function () use ($fx): void {
            $businessClass = TravelClass::factory()->create();
            TravelTripPrice::factory()->create([
                'trip_id' => $fx['trip']->id,
                'class_id' => $businessClass->id,
                'adult_price_minor' => 2500,
                'currency' => 'EUR',
            ]);
        });

        $trip = $this->getJson(
            '/api/v1/public/travel/marketplace/trips'
            .'?origin_city_id='.$fx['origin']->id
            .'&destination_city_id='.$fx['destination']->id
        )->assertOk()->json('data.0');

        // Un tarif mixte ne doit pas fuiter dans la surface publique.
        $this->assertNull($trip['price_from_minor']);
        $this->assertNull($trip['currency']);
        $this->assertSame([], $trip['prices']);
    }

    public function test_search_hides_legacy_price_with_unknown_currency(): void
    {
        $agency = $this->agency('Agence Historique');
        $fx = $this->publishedTrip($agency, 'Douala', 'Yaoundé');

        app(TenantManager::class)->withinTenant($agency, function () use ($fx): void {
            TravelTripPrice::query()
                ->where('trip_id', $fx['trip']->id)
                ->update(['currency' => 'ZZZ']);
        });

        $trip = $this->getJson(
            '/api/v1/public/travel/marketplace/trips'
            .'?origin_city_id='.$fx['origin']->id
            .'&destination_city_id='.$fx['destination']->id
        )->assertOk()->json('data.0');

        $this->assertNull($trip['price_from_minor']);
        $this->assertNull($trip['currency']);
        $this->assertSame([], $trip['prices']);
    }

    public function test_marketplace_booking_rejects_mixed_currencies_before_reserving_seat(): void
    {
        $agency = $this->agency('Agence Mixte');
        $fx = $this->publishedTrip($agency, 'Douala', 'Yaoundé');

        app(TenantManager::class)->withinTenant($agency, function () use ($fx): void {
            TravelTripPrice::factory()->create([
                'trip_id' => $fx['trip']->id,
                'class_id' => TravelClass::factory()->create()->id,
                'adult_price_minor' => 2500,
                'currency' => 'EUR',
            ]);
        });

        $this->postJson('/api/v1/public/travel/marketplace/bookings', [
            'trip_id' => $fx['trip']->id,
            'idempotency_key' => 'marketplace-mixed-fare-1',
            'passengers' => [
                ['full_name' => 'Voyageur Test', 'age_category' => 'adult', 'class_id' => $fx['class']],
            ],
        ])->assertStatus(422);

        $this->assertSame(0, TravelBooking::query()->withoutGlobalScope('company')->count());
        $freeSeats = app(TenantManager::class)->withinTenant($agency, function () use ($fx): int {
            return TravelTripSeat::query()
                ->where('trip_id', $fx['trip']->id)
                ->where('status', SeatStatus::FREE->value)
                ->count();
        });
        $this->assertSame(12, $freeSeats);
    }

    public function test_agencies_without_active_token_or_feature_are_excluded(): void
    {
        $eligible = $this->agency('Agence Visible');
        $inactiveToken = $this->agency('Agence Jeton Inactif', activeToken: false);
        $noFeature = $this->agency('Agence Sans Feature', withFeature: false);

        $this->publishedTrip($eligible, 'Garoua', 'Maroua');
        $this->publishedTrip($inactiveToken, 'Garoua', 'Maroua');
        $this->publishedTrip($noFeature, 'Garoua', 'Maroua');

        $data = $this->getJson('/api/v1/public/travel/marketplace/trips')->assertOk()->json('data');

        $agencies = array_map(static fn (array $trip): string => $trip['agency']['name'], $data);

        $this->assertSame(['Agence Visible'], array_values(array_unique($agencies)));
    }

    public function test_cities_are_deduplicated_by_name_and_country(): void
    {
        $agencyA = $this->agency('Agence Alpha');
        $agencyB = $this->agency('Agence Beta');

        $this->publishedTrip($agencyA, 'Douala', 'Yaoundé');
        $this->publishedTrip($agencyB, 'Douala', 'Bafoussam');

        $data = $this->getJson('/api/v1/public/travel/marketplace/cities')->assertOk()->json('data');

        $names = array_map(static fn (array $city): string => $city['name'], $data);

        $this->assertEqualsCanonicalizing(['Bafoussam', 'Douala', 'Yaoundé'], $names);
        $this->assertCount(3, $names); // « Douala » n'apparaît qu'une fois.
    }

    public function test_trip_detail_resolves_tenant_by_trip_and_is_fail_closed(): void
    {
        $eligible = $this->agency('Agence Visible');
        $optOut = $this->agency('Agence Opt-out', activeToken: false);

        $fx = $this->publishedTrip($eligible, 'Kribi', 'Limbé');
        $hidden = $this->publishedTrip($optOut, 'Kribi', 'Limbé');

        $this->getJson('/api/v1/public/travel/marketplace/trips/'.$fx['trip']->id)
            ->assertOk()
            ->assertJsonPath('data.agency.name', 'Agence Visible')
            ->assertJsonPath('data.available_seats', 12)
            ->assertJsonCount(12, 'data.seats');

        // Trajet d'une agence non opt-in → 404 (aucune résolution de tenant).
        $this->getJson('/api/v1/public/travel/marketplace/trips/'.$hidden['trip']->id)
            ->assertStatus(404);
    }

    /**
     * #8619 — Le détail public expose l'INVENTAIRE COMPLET : un plan de sièges
     * n'est pas une liste de places libres. Les sièges occupés apparaissent
     * avec leur état persisté, et aucune donnée personnelle / référence de
     * réservation / identifiant de tenant ne fuit.
     */
    public function test_trip_detail_exposes_full_seat_inventory_without_pii_or_tenant_leak(): void
    {
        $agency = $this->agency('Agence Inventaire');
        $fx = $this->publishedTrip($agency, 'Bafoussam', 'Douala');

        app(TenantManager::class)->withinTenant($agency, function () use ($fx): void {
            TravelTripSeat::query()->where('trip_id', $fx['trip']->id)->where('seat_number', 2)->update(['status' => SeatStatus::RESERVED->value]);
            TravelTripSeat::query()->where('trip_id', $fx['trip']->id)->where('seat_number', 3)->update(['status' => SeatStatus::SOLD->value]);
            TravelTripSeat::query()->where('trip_id', $fx['trip']->id)->where('seat_number', 4)->update(['status' => SeatStatus::BLOCKED->value]);
            TravelTripSeat::query()->where('trip_id', $fx['trip']->id)->where('seat_number', 5)->update(['status' => SeatStatus::UNAVAILABLE->value]);
        });

        $response = $this->getJson('/api/v1/public/travel/marketplace/trips/'.$fx['trip']->id)
            ->assertOk();

        // L'inventaire complet est renvoyé : 12 lignes, pas 8.
        $response->assertJsonCount(12, 'data.seats');

        /** @var list<array{seat_number: int, status: string}> $seats */
        $seats = $response->json('data.seats');
        $byNumber = [];
        foreach ($seats as $seat) {
            $byNumber[$seat['seat_number']] = $seat['status'];
        }

        ksort($byNumber);

        $this->assertSame([
            1 => 'free',
            2 => 'reserved',
            3 => 'sold',
            4 => 'blocked',
            5 => 'unavailable',
        ], array_intersect_key($byNumber, array_flip([1, 2, 3, 4, 5])));

        // `available_seats` ne compte QUE les places libres (12 - 4 occupées).
        $response->assertJsonPath('data.available_seats', 8);

        // Aucune fuite : ni PII, ni référence de réservation, ni tenant.
        foreach ($seats as $seat) {
            $this->assertSame(['seat_number', 'status'], array_keys($seat));
        }

        $encoded = (string) $response->getContent();
        $this->assertStringNotContainsString('booking_reference', $encoded);
        $this->assertStringNotContainsString('company_id', $encoded);
        $this->assertStringNotContainsString('vehicle_id', $encoded);
    }

    public function test_marketplace_booking_is_created_in_the_right_tenant_and_invisible_elsewhere(): void
    {
        $agencyA = $this->agency('Agence Alpha');
        $agencyB = $this->agency('Agence Beta');

        $this->publishedTrip($agencyA, 'Douala', 'Yaoundé');
        $fxB = $this->publishedTrip($agencyB, 'Douala', 'Yaoundé');

        $payload = [
            'trip_id' => $fxB['trip']->id,
            'idempotency_key' => 'marketplace-7737-1',
            'contact_email' => 'voyageur@example.test',
            'notify_consent' => true,
            'passengers' => [
                ['full_name' => 'Voyageur Marketplace', 'age_category' => 'adult', 'class_id' => $fxB['class']],
            ],
        ];

        $booking = $this->postJson('/api/v1/public/travel/marketplace/bookings', $payload)
            ->assertStatus(201)
            ->json('data');

        $this->assertSame('pending', $booking['status']);
        $this->assertSame('marketplace', $booking['booking_source']);
        $this->assertSame(15000, $booking['total_amount_minor']);

        // Routée chez la BONNE agence (company_id du trajet)…
        /** @var TravelBooking $stored */
        $stored = TravelBooking::query()
            ->withoutGlobalScope('company')
            ->where('reference', $booking['reference'])
            ->firstOrFail();
        $this->assertSame((string) $agencyB->id, (string) $stored->company_id);

        // … et INVISIBLE chez l'autre agence (scope tenant).
        $countInA = app(TenantManager::class)->withinTenant(
            $agencyA,
            static fn (): int => TravelBooking::query()->count()
        );
        $this->assertSame(0, $countInA);

        // Idempotence : rejouer la même clé ne crée pas de doublon.
        $this->postJson('/api/v1/public/travel/marketplace/bookings', $payload)->assertStatus(201);
        $this->assertSame(1, TravelBooking::query()->withoutGlobalScope('company')->count());
    }

    public function test_marketplace_payment_initiation_resolves_tenant_by_reference(): void
    {
        $agency = $this->agency('Agence Alpha');
        $fx = $this->publishedTrip($agency, 'Douala', 'Yaoundé');

        $booking = $this->postJson('/api/v1/public/travel/marketplace/bookings', [
            'trip_id' => $fx['trip']->id,
            'idempotency_key' => 'marketplace-7737-pay',
            'passengers' => [
                ['full_name' => 'Voyageur Payeur', 'age_category' => 'adult', 'class_id' => $fx['class']],
            ],
        ])->assertStatus(201)->json('data');

        $payment = $this->postJson('/api/v1/public/travel/marketplace/payments/initiate', [
            'booking_reference' => $booking['reference'],
            'provider_code' => 'cash',
            'idempotency_key' => 'marketplace-7737-pay-1',
        ])->assertStatus(201)->json('data');

        $this->assertSame('pending', $payment['status']);

        // Rejeu idempotent : même paiement, pas de doublon (200).
        $this->postJson('/api/v1/public/travel/marketplace/payments/initiate', [
            'booking_reference' => $booking['reference'],
            'provider_code' => 'cash',
            'idempotency_key' => 'marketplace-7737-pay-1',
        ])->assertOk()->assertJsonPath('data.reference', $payment['reference']);

        // Référence inconnue → 404 fail-closed.
        $this->postJson('/api/v1/public/travel/marketplace/payments/initiate', [
            'booking_reference' => 'GV-INCONNUE',
            'provider_code' => 'cash',
            'idempotency_key' => 'marketplace-7737-pay-2',
        ])->assertStatus(404);
    }
}
