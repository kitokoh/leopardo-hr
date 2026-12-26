<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Application\Actions;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\TravelAgency\Domain\Enums\TripStatus;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Support\TravelCurrencyPolicy;
use App\Modules\TravelAgency\Infrastructure\Services\TravelOutboxPublisher;
use Illuminate\Support\Facades\DB;

/**
 * TRAVEL-310 (#6040) — Publication d'un trajet (draft|scheduled → published).
 *
 * Transactionnelle : transition d'état validée, `published_at` horodaté,
 * événement outbox `travel.trip.published.v1` publié APRÈS commit (jamais
 * dans la transaction). Un trajet déjà publié est idempotent (rejeu sûr).
 */
final class PublishTripAction
{
    public function __construct(private readonly TravelOutboxPublisher $outbox) {}

    public function execute(TravelTrip $trip, Employee $actor): TravelTrip
    {
        /** @var array{trip: TravelTrip, changed: bool} $result */
        $result = DB::transaction(function () use ($trip): array {
            /** @var TravelTrip $lockedTrip */
            $lockedTrip = TravelTrip::query()
                ->whereKey($trip->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTrip->status === TripStatus::PUBLISHED) {
                return ['trip' => $lockedTrip, 'changed' => false];
            }

            if (! in_array($lockedTrip->status, [TripStatus::DRAFT, TripStatus::SCHEDULED], true)) {
                abort(422, 'Impossible de publier un trajet '.$lockedTrip->status->value.'.');
            }

            $prices = $lockedTrip->prices()
                ->orderBy('class_id')
                ->lockForUpdate()
                ->get();

            if (TravelCurrencyPolicy::commonPriceCurrency($prices) === null) {
                abort(422, 'Les tarifs doivent être complets, positifs, pris en charge et dans une seule devise avant publication.');
            }

            $lockedTrip->forceFill([
                'status' => TripStatus::PUBLISHED,
                'published_at' => now(),
            ])->save();

            return ['trip' => $lockedTrip, 'changed' => true];
        });

        if ($result['changed']) {
            $publishedTrip = $result['trip'];
            $this->outbox->publish($publishedTrip->company_id, 'travel.trip.published.v1', [
                'trip_id' => $publishedTrip->id,
                'trip_code' => $publishedTrip->code,
                'published_by' => $actor->id,
                'published_at' => $publishedTrip->published_at?->toIso8601String(),
            ]);
        }

        return $result['trip'];
    }
}
