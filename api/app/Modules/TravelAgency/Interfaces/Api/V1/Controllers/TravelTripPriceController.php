<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelTripPriceRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelTripPriceRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Resources\TravelTripPriceResource;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TRAVEL-309 (#6039) — Tarifs par classe d'un trajet (sous-ressource).
 *
 * Meme schema cross-tenant : 404 sur sur le trajet ET sur le tarif ; les
 * montants restent en unites mineures entieres.
 */
class TravelTripPriceController extends Controller
{
    public function index(Request $request, TravelTrip $travelTrip): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTrip->company_id) {
            abort(404);
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));
        $prices = $travelTrip->prices()
            ->orderBy('class_id')
            ->orderBy('id')
            ->paginate($perPage);

        return TravelTripPriceResource::collection($prices)->response();
    }

    public function store(StoreTravelTripPriceRequest $request, TravelTrip $travelTrip): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTrip->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelTrip)) {
            abort(403);
        }

        try {
            $price = DB::transaction(function () use ($travelTrip, $request): TravelTripPrice {
                $lockedTrip = $this->lockEditableTrip($travelTrip->id);

                return $lockedTrip->prices()->create($request->validated())->refresh();
            });
        } catch (QueryException $e) {
            // Unicite (trip, classe) violee → 409 propre, pas de 500.
            if (str_contains($e->getMessage(), 'travel_trip_prices_company_trip_class_unique')) {
                abort(409, 'Un tarif existe deja pour cette classe sur ce trajet.');
            }

            throw $e;
        }

        return (new TravelTripPriceResource($price))->response()->setStatusCode(201);
    }

    public function show(Request $request, TravelTrip $travelTrip, TravelTripPrice $travelTripPrice): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTrip->company_id) {
            abort(404);
        }

        if ($travelTripPrice->company_id !== $travelTrip->company_id
            || (int) $travelTripPrice->trip_id !== $travelTrip->id) {
            abort(404);
        }

        return (new TravelTripPriceResource($travelTripPrice))->response();
    }

    public function update(
        UpdateTravelTripPriceRequest $request,
        TravelTrip $travelTrip,
        TravelTripPrice $travelTripPrice
    ): JsonResponse {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTrip->company_id) {
            abort(404);
        }

        if ($travelTripPrice->company_id !== $travelTrip->company_id
            || (int) $travelTripPrice->trip_id !== $travelTrip->id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelTrip)) {
            abort(403);
        }

        try {
            DB::transaction(function () use ($travelTrip, $travelTripPrice, $request): void {
                $lockedTrip = $this->lockEditableTrip($travelTrip->id);
                /** @var TravelTripPrice $lockedPrice */
                $lockedPrice = TravelTripPrice::query()
                    ->whereKey($travelTripPrice->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPrice->company_id !== $lockedTrip->company_id
                    || (int) $lockedPrice->trip_id !== $lockedTrip->id) {
                    abort(404);
                }

                $lockedPrice->update($request->validated());
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'travel_trip_prices_company_trip_class_unique')) {
                abort(409, 'Un tarif existe deja pour cette classe sur ce trajet.');
            }

            throw $e;
        }

        return (new TravelTripPriceResource($travelTripPrice->refresh()))->response();
    }

    public function destroy(
        Request $request,
        TravelTrip $travelTrip,
        TravelTripPrice $travelTripPrice
    ): JsonResponse {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTrip->company_id) {
            abort(404);
        }

        if ($travelTripPrice->company_id !== $travelTrip->company_id
            || (int) $travelTripPrice->trip_id !== $travelTrip->id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelTrip)) {
            abort(403);
        }

        DB::transaction(function () use ($travelTrip, $travelTripPrice): void {
            $lockedTrip = $this->lockEditableTrip($travelTrip->id);
            /** @var TravelTripPrice $lockedPrice */
            $lockedPrice = TravelTripPrice::query()
                ->whereKey($travelTripPrice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPrice->company_id !== $lockedTrip->company_id
                || (int) $lockedPrice->trip_id !== $lockedTrip->id) {
                abort(404);
            }

            $lockedPrice->delete();
        });

        return new JsonResponse(null, 204);
    }

    /**
     * Lock the trip before mutating its fare rows so publication, booking and
     * price edits serialize on the same parent row.
     */
    private function lockEditableTrip(int $tripId): TravelTrip
    {
        /** @var TravelTrip $lockedTrip */
        $lockedTrip = TravelTrip::query()
            ->whereKey($tripId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedTrip->status->value === 'published') {
            abort(422, 'Un trajet publie ne peut plus voir ses tarifs modifies.');
        }

        return $lockedTrip;
    }
}
