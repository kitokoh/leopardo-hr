<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\RestaurantManager\Domain\Enums\ReservationStatus;
use App\Modules\RestaurantManager\Domain\Enums\RestaurantRecordStatus;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantHour;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReservation;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTable;
use App\Modules\RestaurantManager\Infrastructure\Services\RestaurantPublicBranchResolver;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Requests\RestaurantPublicReservationAvailabilityRequest;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Requests\StoreRestaurantPublicReservationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * #10165 — Réservation de table PUBLIQUE depuis la page par slug.
 *
 * Routes publiques SANS auth (`throttle:shop-public`, groupe RESTO-901) :
 *   GET  /public/restaurants/{slug}/reservations/availability?date=&covers=
 *   POST /public/restaurants/{slug}/reservations
 *
 * Le client voit les créneaux libres et réserve une table sans compte. La
 * branche est résolue par `RestaurantPublicBranchResolver` (is_public + active
 * + société ni suspendue/expirée + flag verticale) → 404 uniforme sinon.
 *
 * Garde-fous :
 *  - aucune donnée interne (`company_id`, `branch_id`, IDs de table) dans les
 *    réponses publiques — la référence `RSV-…` est le seul identifiant exposé ;
 *  - le contact (nom, téléphone) est stocké côté serveur mais jamais renvoyé ;
 *  - capacité : la somme des couverts réservés sur la fenêtre ±2 h ne peut pas
 *    dépasser la capacité totale des tables actives de la branche → 409 ;
 *  - idempotence par `idempotency_key` (rejeu → même réservation, 200).
 */
class RestaurantPublicReservationController extends Controller
{
    /** Fenêtre de conflit autour d'un créneau (spec §4.3, identique au back-office). */
    private const CONFLICT_WINDOW_HOURS = 2;

    /** Pas des créneaux proposés au client (minutes). */
    private const SLOT_STEP_MINUTES = 30;

    public function __construct(
        private readonly RestaurantPublicBranchResolver $resolver,
    ) {}

    public function availability(RestaurantPublicReservationAvailabilityRequest $request, string $slug): JsonResponse
    {
        $validated = $request->validated();

        $covers = (int) ($validated['covers'] ?? 2);

        return $this->resolver->within($slug, function (RestaurantBranch $branch) use ($validated, $covers): JsonResponse {
            $timezone = (string) ($branch->timezone ?: 'UTC');

            // `createFromFormat()` est type `Carbon|null` : on tranche ici plutot
            // que de propager un null (PHPStan niveau 8, method.nonObject).
            $parsedDay = Carbon::createFromFormat('Y-m-d', (string) $validated['date'], $timezone);

            if (! $parsedDay instanceof Carbon) {
                abort(422, __('restaurant.public_reservation.invalid_date'));
            }

            $day = $parsedDay->startOfDay();

            $hour = RestaurantHour::query()
                ->where('branch_id', $branch->getAttribute('id'))
                ->where('day_of_week', $day->dayOfWeekIso - 1)
                ->first();

            $slots = [];

            if ($hour instanceof RestaurantHour && ! $hour->is_closed && $hour->opens_at && $hour->closes_at) {
                $capacity = $this->branchCapacity($branch, $covers);

                // `opens_at`/`closes_at` sont des colonnes `time` : la valeur
                // relue porte les secondes (`12:00:00`). Un format strict
                // `Y-m-d H:i` levait « Trailing data » ; `parse()` accepte les
                // deux formes (`H:i` et `H:i:s`).
                $opensAt = Carbon::parse($day->toDateString().' '.$hour->opens_at, $timezone);
                $closesAt = Carbon::parse($day->toDateString().' '.$hour->closes_at, $timezone);
                $now = Carbon::now($timezone);

                for ($slot = $opensAt->copy(); $slot->lt($closesAt); $slot->addMinutes(self::SLOT_STEP_MINUTES)) {
                    if ($slot->lt($now)) {
                        continue;
                    }

                    $reserved = $this->reservedCovers($branch, $slot);
                    $slots[] = [
                        'time' => $slot->format('H:i'),
                        'reserved_at' => $slot->toIso8601String(),
                        'available' => ($reserved + $covers) <= $capacity,
                    ];
                }
            }

            return response()->json([
                'data' => [
                    'date' => $day->toDateString(),
                    'covers' => $covers,
                    'timezone' => $timezone,
                    'slots' => $slots,
                ],
            ]);
        });
    }

    public function store(StoreRestaurantPublicReservationRequest $request, string $slug): JsonResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return $this->resolver->within($slug, function (RestaurantBranch $branch) use ($validated): JsonResponse {
            return DB::transaction(function () use ($branch, $validated): JsonResponse {
                // Serialize les demandes d'une même branche avant le contrôle
                // de capacité : deux réservations concurrentes ne peuvent pas
                // toutes deux consommer les mêmes places disponibles.
                $branch = RestaurantBranch::query()
                    ->whereKey($branch->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $idempotencyKey = isset($validated['idempotency_key']) && is_string($validated['idempotency_key']) && $validated['idempotency_key'] !== ''
                    ? $validated['idempotency_key']
                    : null;

                if ($idempotencyKey !== null) {
                    $existing = RestaurantReservation::query()
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();

                    if ($existing instanceof RestaurantReservation) {
                        return $this->publicPayload($existing, false);
                    }
                }

                $timezone = (string) ($branch->timezone ?: 'UTC');
                $reservedAt = Carbon::parse((string) $validated['reserved_at'])->setTimezone($timezone);
                $covers = (int) $validated['covers'];

                // Capacité : la somme des couverts déjà réservés sur la fenêtre ±2 h
                // ne peut pas dépasser la capacité totale des tables actives.
                if (($this->reservedCovers($branch, $reservedAt) + $covers) > $this->branchCapacity($branch, 1)) {
                    abort(409, __('restaurant.public_reservation.slot_full'));
                }

                $reservation = RestaurantReservation::query()->create([
                    'branch_id' => $branch->getAttribute('id'),
                    'contact_name' => (string) $validated['contact_name'],
                    'contact_phone' => (string) $validated['contact_phone'],
                    'reserved_at' => $reservedAt,
                    'covers' => $covers,
                    'status' => ReservationStatus::PENDING->value,
                    'notes_redacted' => isset($validated['note']) && is_string($validated['note']) && trim($validated['note']) !== ''
                        ? mb_substr(trim($validated['note']), 0, 500)
                        : null,
                    'idempotency_key' => $idempotencyKey,
                ]);

                return $this->publicPayload($reservation, true);
            }, 3);
        });
    }

    /**
     * Réponse publique d'une réservation : référence + créneau + couverts.
     * JAMAIS de contact, de `company_id`, de `branch_id` ni d'ID interne.
     */
    private function publicPayload(RestaurantReservation $reservation, bool $created): JsonResponse
    {
        return response()->json([
            'data' => [
                'reference' => $reservation->reference,
                'status' => $reservation->status->value,
                'reserved_at' => $reservation->reserved_at->toIso8601String(),
                'covers' => (int) $reservation->covers,
                'created' => $created,
            ],
        ], $created ? 201 : 200);
    }

    /**
     * Capacité totale des tables actives de la branche dont la capacité suffit
     * pour `$covers` (une table trop petite ne peut pas accueillir la demande).
     */
    private function branchCapacity(RestaurantBranch $branch, int $covers): int
    {
        return (int) RestaurantTable::query()
            ->where('branch_id', $branch->getAttribute('id'))
            ->where('status', RestaurantRecordStatus::ACTIVE->value)
            ->where('capacity', '>=', $covers)
            ->sum('capacity');
    }

    /**
     * Couverts déjà réservés sur la fenêtre ±2 h autour du créneau (statuts
     * actifs uniquement : pending, confirmed, seated).
     */
    private function reservedCovers(RestaurantBranch $branch, Carbon $slot): int
    {
        return (int) RestaurantReservation::query()
            ->where('branch_id', $branch->getAttribute('id'))
            ->whereIn('status', [
                ReservationStatus::PENDING->value,
                ReservationStatus::CONFIRMED->value,
                ReservationStatus::SEATED->value,
            ])
            ->whereBetween('reserved_at', [
                $slot->copy()->subHours(self::CONFLICT_WINDOW_HOURS),
                $slot->copy()->addHours(self::CONFLICT_WINDOW_HOURS),
            ])
            ->sum('covers');
    }
}
