<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Application\Actions\GenerateTripSeatsAction;
use App\Modules\TravelAgency\Domain\Enums\BookingSource;
use App\Modules\TravelAgency\Domain\Enums\SeatStatus;
use App\Modules\TravelAgency\Domain\Enums\TripStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCity;
use App\Modules\TravelAgency\Domain\Models\TravelClass;
use App\Modules\TravelAgency\Domain\Models\TravelPublicShopToken;
use App\Modules\TravelAgency\Domain\Models\TravelRoute;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Domain\Models\TravelTripSeat;
use Illuminate\Console\Command;

/** Isolated, synthetic fixture used by the Gvoyage browser recipe (#10645). */
final class E2ETravelMarketplaceFixtureCommand extends Command
{
    protected $signature = 'e2e:travel-marketplace-fixture
        {action : seed or verify}
        {--reference= : Booking reference to verify after the browser run}
        {--trip-id= : Fixture trip id expected in the persisted booking}
        {--github-output : Print seed values as GitHub Actions outputs}';

    protected $description = 'Seed or verify the loopback-only Gvoyage E2E marketplace fixture.';

    private const COMPANY_SLUG = 'e2e-gvoyage-marketplace';

    private const TRIP_CODE = 'E2E-GVOYAGE-BOOKING';

    public function handle(): int
    {
        if (! app()->environment('local', 'development', 'testing') || config('deployment.tier') === 'prod') {
            $this->error('The Gvoyage E2E fixture is restricted to local, development or testing outside the production tier.');

            return self::FAILURE;
        }

        return match ((string) $this->argument('action')) {
            'seed' => $this->seedFixture(),
            'verify' => $this->verifyBooking(),
            default => $this->failWithError('Action must be seed or verify.'),
        };
    }

    private function seedFixture(): int
    {
        $company = Company::query()->where('slug', self::COMPANY_SLUG)->first();

        if (! $company instanceof Company) {
            $company = Company::factory()->withFeature('travelagency')->create([
                'name' => 'Gvoyage E2E isolé',
                'slug' => self::COMPANY_SLUG,
                'country' => 'CM',
                'city' => 'Douala',
                'currency' => 'XAF',
            ]);
        } else {
            $company->setFeature('travelagency', true);
            $company->save();
        }

        /** @var array{trip_id: int, trip_code: string} $fixture */
        $fixture = app(TenantManager::class)->withinTenant($company, function () use ($company): array {
            TravelPublicShopToken::query()->updateOrCreate(
                ['company_id' => (string) $company->id],
                [
                    'token_hash' => TravelPublicShopToken::hash('isolated-gvoyage-e2e-fixture-token'),
                    'name' => 'Gvoyage E2E loopback fixture',
                    'active' => true,
                ],
            );

            $origin = TravelCity::query()->firstOrCreate(
                ['name' => 'E2E Douala', 'country_iso2' => 'CM'],
                ['status' => 'active', 'region' => 'Littoral'],
            );
            $destination = TravelCity::query()->firstOrCreate(
                ['name' => 'E2E Yaounde', 'country_iso2' => 'CM'],
                ['status' => 'active', 'region' => 'Centre'],
            );
            $route = TravelRoute::query()->firstOrCreate(
                ['code' => 'E2E-GVOYAGE-ROUTE'],
                [
                    'origin_city_id' => $origin->id,
                    'destination_city_id' => $destination->id,
                    'status' => 'active',
                ],
            );
            $travelClass = TravelClass::query()->firstOrCreate(
                ['code' => 'E2E-ECO'],
                ['label' => 'Économique', 'priority' => 1, 'status' => 'active'],
            );
            $trip = TravelTrip::query()->firstOrCreate(
                ['code' => self::TRIP_CODE],
                [
                    'route_id' => $route->id,
                    'departure_date' => now()->addDays(7)->toDateString(),
                    'departure_time' => '08:00:00',
                    'arrival_date' => now()->addDays(7)->toDateString(),
                    'arrival_time' => '12:00:00',
                    'means_of_transport' => 'bus',
                    'total_seats' => 12,
                    'status' => TripStatus::PUBLISHED->value,
                    'published_at' => now(),
                ],
            );

            TravelTripPrice::query()->updateOrCreate(
                ['trip_id' => $trip->id, 'class_id' => $travelClass->id],
                [
                    'adult_price_minor' => 15000,
                    'child_price_minor' => 10000,
                    'currency' => 'XAF',
                ],
            );
            app(GenerateTripSeatsAction::class)->execute($trip);

            return ['trip_id' => (int) $trip->id, 'trip_code' => self::TRIP_CODE];
        });

        if ((bool) $this->option('github-output')) {
            $this->line('trip_id='.$fixture['trip_id']);
            $this->line('trip_code='.$fixture['trip_code']);
        } else {
            $this->info('Gvoyage E2E fixture ready: '.$fixture['trip_code'].' ('.$fixture['trip_id'].').');
        }

        return self::SUCCESS;
    }

    private function verifyBooking(): int
    {
        $reference = trim((string) $this->option('reference'));
        $tripId = filter_var($this->option('trip-id'), FILTER_VALIDATE_INT);

        if ($reference === '' || ! preg_match('/^[A-Z0-9-]{3,255}$/', $reference) || $tripId === false || $tripId < 1) {
            return $this->failWithError('A valid --reference and --trip-id are required to verify a booking.');
        }

        $company = Company::query()->where('slug', self::COMPANY_SLUG)->first();
        if (! $company instanceof Company) {
            return $this->failWithError('The isolated Gvoyage fixture company is missing.');
        }

        /** @var array{booking: TravelBooking, reserved_seats: int}|null $verification */
        $verification = app(TenantManager::class)->withinTenant($company, function () use ($company, $reference, $tripId): ?array {
            $booking = TravelBooking::query()
                ->where('company_id', (string) $company->id)
                ->where('trip_id', $tripId)
                ->where('reference', $reference)
                ->first();

            if (! $booking instanceof TravelBooking) {
                return null;
            }

            $reservedSeats = TravelTripSeat::query()
                ->where('company_id', (string) $company->id)
                ->where('trip_id', $tripId)
                ->where('booking_id', $booking->id)
                ->where('status', SeatStatus::RESERVED->value)
                ->count();

            return ['booking' => $booking, 'reserved_seats' => $reservedSeats];
        });

        if ($verification === null || $verification['booking']->booking_source !== BookingSource::MARKETPLACE) {
            return $this->failWithError('No persisted marketplace booking matches the browser reference and fixture trip.');
        }

        $reservedSeats = $verification['reserved_seats'];

        if ($reservedSeats !== (int) $verification['booking']->passenger_count) {
            return $this->failWithError('Persisted booking seat count does not match the passenger count.');
        }

        $this->info('Verified persisted Gvoyage marketplace booking '.$reference.' with '.$reservedSeats.' reserved seat(s).');

        return self::SUCCESS;
    }

    private function failWithError(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
