<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Application\Actions;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\TravelAgency\Application\Services\TravelNotificationConsentRegistry;
use App\Modules\TravelAgency\Domain\Enums\AgeCategory;
use App\Modules\TravelAgency\Domain\Enums\BookingSource;
use App\Modules\TravelAgency\Domain\Enums\BookingStatus;
use App\Modules\TravelAgency\Domain\Enums\PaymentStatus;
use App\Modules\TravelAgency\Domain\Enums\SeatStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelNotificationConsent;
use App\Modules\TravelAgency\Domain\Models\TravelPassenger;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use App\Modules\TravelAgency\Domain\Models\TravelTripSeat;
use App\Modules\TravelAgency\Domain\Support\TravelCurrencyPolicy;
use App\Modules\TravelAgency\Infrastructure\Services\TravelOutboxPublisher;
use App\Shared\Services\PublicCommerce\IdempotentGuestWrite;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * TRAVEL-312 (#6042) — Creation d'une reservation guichet (multi-passagers).
 *
 * Invariant stock (spec §4-D4) : la transaction verrouille les sieges
 * choisis avec `SELECT … FOR UPDATE` (jamais de decrement non protege).
 * Si les sieges ne sont pas fournis, ils sont attribues automatiquement
 * parmi les places libres du trajet. Le montant total est calcule depuis
 * les tarifs du trajet (unite mineures, adulte/enfant), jamais accepte du
 * client. Idempotence : une `idempotency_key` deja utilisee renvoie la
 * reservation existante (pas de doublon).
 *
 * BOS-050 (#8208, tranche 6) : le rejeu est delegue au socle mutualise
 * {@see IdempotentGuestWrite} — contrat identique (relecture par cle AVANT
 * le controle « trajet publie », unique `(company_id, idempotency_key)`),
 * avec en sus la gestion de course : un 23505 entre la relecture et
 * l'insert relit la reservation du gagnant au lieu de remonter une erreur.
 * L'evenement outbox `travel.booking.pending.v1` reste publie UNIQUEMENT
 * en creation reelle (jamais en rejeu).
 *
 * @phpstan-type PassengerInput array{
 *     full_name: string,
 *     birth_date?: string|null,
 *     document_type?: string|null,
 *     document_number?: string|null,
 *     age_category: string,
 *     class_id: int,
 *     seat_number?: int|null
 * }
 */
final class CreateBookingAction
{
    public function __construct(
        private readonly TravelOutboxPublisher $outbox,
        private readonly IdempotentGuestWrite $idempotentGuestWrite,
        private readonly TravelNotificationConsentRegistry $consentRegistry,
        // Purete de couche (#6568) : aucune facade Laravel dans Application/ —
        // les transactions passent par la connexion injectee.
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * @param  list<PassengerInput>  $passengers
     */
    public function execute(
        TravelTrip $trip,
        array $passengers,
        BookingSource $source,
        ?Employee $actor = null,
        string $idempotencyKey = '',
        ?int $customerContactId = null,
        ?int $corporateAccountId = null,
        ?int $quoteId = null,
        bool $billingDeferred = false,
        ?string $contactEmail = null,
        ?string $contactPhone = null,
        bool $notifyConsent = false,
        ?string $connectionGroupId = null,
        ?int $officeId = null,
        // TRAVEL-802 (#6093) — jambe d'un aller-retour : groupe partagé,
        // qualification de la jambe et remise combinée appliquée au retour.
        ?string $roundTripGroupId = null,
        ?string $leg = null,
        ?int $discountPercent = null,
    ): TravelBooking {
        $contactEmail = is_string($contactEmail) && trim($contactEmail) !== ''
            ? strtolower(trim($contactEmail))
            : null;
        $contactPhone = is_string($contactPhone) && trim($contactPhone) !== ''
            ? trim($contactPhone)
            : null;

        $replay = $this->idempotentGuestWrite->replay(
            function () use ($trip, $idempotencyKey): ?TravelBooking {
                /** @var TravelBooking|null $existing */
                $existing = TravelBooking::query()
                    ->where('trip_id', $trip->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                return $existing?->load('passengers');
            },
            function () use ($trip, $passengers, $source, $actor, $idempotencyKey, $customerContactId, $corporateAccountId, $quoteId, $billingDeferred, $contactEmail, $contactPhone, $notifyConsent, $connectionGroupId, $officeId, $roundTripGroupId, $leg, $discountPercent): TravelBooking {
                if ($trip->status->value !== 'published') {
                    abort(409, 'Ce trajet n\'est pas ouvert a la reservation.');
                }

                /** @var TravelBooking $booking */
                $booking = $this->db->transaction(function () use ($trip, $passengers, $source, $actor, $idempotencyKey, $customerContactId, $corporateAccountId, $quoteId, $billingDeferred, $contactEmail, $contactPhone, $notifyConsent, $connectionGroupId, $officeId, $roundTripGroupId, $leg, $discountPercent): TravelBooking {
                    // Verrouille le trajet : empeche deux reservations concurrentes
                    // de lire le meme inventaire.
                    /** @var TravelTrip $lockedTrip */
                    $lockedTrip = TravelTrip::query()
                        ->whereKey($trip->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedTrip->status->value !== 'published') {
                        abort(409, 'Ce trajet n\'est pas ouvert a la reservation.');
                    }

                    // Les prix et leur devise sont lus ensemble sous verrou.
                    // Un ensemble vide, mixte ou historique non qualifiable
                    // échoue avant toute réservation de siège ou écriture.
                    $prices = $lockedTrip->prices()
                        ->orderBy('class_id')
                        ->lockForUpdate()
                        ->get();
                    $currency = TravelCurrencyPolicy::commonPriceCurrency($prices);
                    if ($currency === null) {
                        abort(422, 'Les tarifs de ce trajet ne permettent pas une réservation dans une devise unique prise en charge.');
                    }

                    $total = $this->computeTotal($prices, $passengers);

                    // Selection des sieges (explicites ou auto-attribues),
                    // uniquement après qualification du montant réservé.
                    $seats = $this->resolveSeats($lockedTrip, $passengers);

                    // TRAVEL-802 (#6093) — remise combinée aller-retour. Elle
                    // s'applique à la jambe RETOUR (la remise récompense le
                    // fait d'avoir pris l'aller chez nous), jamais aux deux,
                    // sinon le tarif promo serait compté deux fois.
                    if ($discountPercent !== null && $discountPercent > 0) {
                        $percent = min(100, $discountPercent);
                        $total = intdiv($total * (100 - $percent), 100);
                    }

                    $booking = TravelBooking::query()->create([
                        'trip_id' => $lockedTrip->id,
                        'status' => BookingStatus::PENDING,
                        'passenger_count' => count($passengers),
                        'total_amount_minor' => $total,
                        'currency' => $currency,
                        'booking_source' => $source,
                        'customer_contact_id' => $customerContactId,
                        'booked_by_user_id' => $actor?->id,
                        'payment_status' => PaymentStatus::PENDING,
                        'expires_at' => now()->addMinutes(15),
                        'idempotency_key' => $idempotencyKey,
                        'corporate_account_id' => $corporateAccountId,
                        'quote_id' => $quoteId,
                        'billing_deferred' => $billingDeferred,
                        'contact_email' => $contactEmail,
                        'contact_phone' => $contactPhone,
                        'notify_consent' => $notifyConsent,
                        'consent_recorded_at' => $notifyConsent ? now() : null,
                        'connection_group_id' => $connectionGroupId,
                        'round_trip_group_id' => $roundTripGroupId,
                        'leg' => $leg,
                        // #8545 — agence de vente : renseignée pour une vente
                        // guichet, NULL pour une vente en ligne.
                        'office_id' => $officeId,
                    ]);

                    // The booking checkbox covers email or SMS only. WhatsApp
                    // requires a separate, explicit opt-in.
                    if ($notifyConsent) {
                        foreach ([
                            [$contactEmail, TravelNotificationConsent::CHANNEL_MAIL],
                            [$contactPhone, TravelNotificationConsent::CHANNEL_SMS],
                        ] as [$identifier, $channel]) {
                            if (! is_string($identifier) || trim($identifier) === '') {
                                continue;
                            }

                            $this->consentRegistry->grant(
                                (string) $booking->company_id,
                                $identifier,
                                $channel,
                                'booking',
                            );
                        }
                    }

                    foreach ($passengers as $index => $passengerData) {
                        $seat = $seats[$index];

                        /** @var TravelPassenger $passenger */
                        $passenger = $booking->passengers()->create([
                            'full_name' => $passengerData['full_name'],
                            'birth_date' => $passengerData['birth_date'] ?? null,
                            'document_type' => $passengerData['document_type'] ?? null,
                            'age_category' => AgeCategory::from($passengerData['age_category']),
                            'class_id' => $passengerData['class_id'],
                            'seat_number' => $seat->seat_number,
                            // Le prix unitaire porte la même remise que le total,
                            // sinon la somme des lignes ne réconcilie pas le
                            // `total_amount_minor` du dossier (contrôle comptable).
                            'unit_price_minor' => $discountPercent !== null && $discountPercent > 0
                                ? intdiv($this->unitPriceFor($prices, $passengerData) * (100 - min(100, $discountPercent)), 100)
                                : $this->unitPriceFor($prices, $passengerData),
                        ]);

                        if (! empty($passengerData['document_number'])) {
                            $passenger->setDocumentNumber($passengerData['document_number']);
                            $passenger->save();
                        }

                        // Reserve le siege : statut reserved + rattachement.
                        $seat->forceFill([
                            'status' => SeatStatus::RESERVED,
                            'booking_id' => $booking->id,
                            'passenger_id' => $passenger->id,
                            'reserved_until' => now()->addMinutes(15),
                        ])->save();
                    }

                    return $booking;
                });

                $this->outbox->publish($booking->company_id, 'travel.booking.pending.v1', [
                    'booking_reference' => $booking->reference,
                    'trip_id' => $booking->trip_id,
                    'passenger_count' => $booking->passenger_count,
                    'total_amount_minor' => $booking->total_amount_minor,
                    'currency' => $booking->currency,
                    'booking_source' => $source->value,
                    'expires_at' => $booking->expires_at?->toIso8601String(),
                ]);

                return $booking->load('passengers');
            },
        );

        return $replay['result'];
    }

    /**
     * Verrouille (FOR UPDATE) et attribue les sieges demandes, ou les N
     * premiers libres. Echoue en 409 si un siege demande est indisponible.
     *
     * @param  list<PassengerInput>  $passengers
     * @return array<int, TravelTripSeat>
     */
    private function resolveSeats(TravelTrip $trip, array $passengers): array
    {
        $explicitSeats = [];
        foreach ($passengers as $passengerData) {
            if (! empty($passengerData['seat_number'])) {
                $explicitSeats[] = $passengerData['seat_number'];
            }
        }

        // Verrouille TOUTES les lignes sieges du trajet : la selection
        // concurrente de sieges libres est serialisee (pas de course).
        /** @var Collection<int, TravelTripSeat> $allSeats */
        $allSeats = TravelTripSeat::query()
            ->where('trip_id', $trip->id)
            ->orderBy('seat_number')
            ->lockForUpdate()
            ->get();

        $available = $allSeats->filter(fn (TravelTripSeat $seat): bool => $seat->status === SeatStatus::FREE);

        if (count($explicitSeats) > 0) {
            $selected = [];
            foreach ($passengers as $passengerData) {
                $seatNumber = $passengerData['seat_number'] ?? null;

                if ($seatNumber === null) {
                    $selected[] = $available->shift();

                    continue;
                }

                $seat = $allSeats->first(fn (TravelTripSeat $s): bool => $s->seat_number === $seatNumber);
                if ($seat === null || $seat->status !== SeatStatus::FREE) {
                    abort(409, 'Siege '.$seatNumber.' indisponible.');
                }

                $selected[] = $seat;
            }

            if (in_array(null, $selected, true)) {
                abort(409, 'Plus assez de places libres sur ce trajet.');
            }

            /** @var list<TravelTripSeat> $selected */
            return $selected;
        }

        return $this->autoAssignSeats($available, count($passengers));
    }

    /**
     * Assignation automatique des sièges (TRAVEL-801, #6092).
     *
     * Algorithme déterministe de regroupement : les passagers sont placés sur
     * le plus petit bloc de sièges consécutifs libres qui les contient
     * (fenêtre avant = numéros les plus bas en cas d'égalité). Si aucun bloc
     * contigu ne les contient, repli sur les N premières places libres
     * (comportement historique TRAVEL-312). Le stock est déjà verrouillé
     * FOR UPDATE par l'appelant : l'assignation reste cohérente sous
     * contention.
     *
     * @param  Collection<int, TravelTripSeat>  $available  places libres triées par numéro
     * @return list<TravelTripSeat>
     */
    private function autoAssignSeats(Collection $available, int $count): array
    {
        if ($count <= 0) {
            abort(422, 'Aucun passager a placer.');
        }

        $free = $available->values();

        if ($free->count() < $count) {
            abort(409, 'Plus assez de places libres sur ce trajet.');
        }

        $bestStart = null;
        $bestSize = PHP_INT_MAX;
        $runStart = null;
        $previous = null;
        $runSize = 0;

        foreach ($free as $seat) {
            $number = (int) $seat->seat_number;

            if ($previous !== null && $number === $previous + 1) {
                $runSize++;
            } else {
                $runStart = $number;
                $runSize = 1;
            }
            $previous = $number;

            // Strictement plus petit : en cas d'égalité on conserve le premier
            // bloc trouvé (numéros les plus bas → fenêtre avant).
            if ($runSize >= $count && $runSize < $bestSize) {
                $bestSize = $runSize;
                $bestStart = $runStart;
            }
        }

        if ($bestStart === null) {
            return array_values($free->take($count)->all());
        }

        return array_values($free
            ->filter(fn (TravelTripSeat $seat): bool => (int) $seat->seat_number >= $bestStart
                && (int) $seat->seat_number < $bestStart + $count)
            ->values()
            ->all());
    }

    /**
     * Montant total en unites mineures = somme des tarifs unitaires.
     *
     * @param  Collection<int, TravelTripPrice>  $prices
     * @param  list<PassengerInput>  $passengers
     */
    private function computeTotal(Collection $prices, array $passengers): int
    {
        $total = 0;
        foreach ($passengers as $passengerData) {
            $total += $this->unitPriceFor($prices, $passengerData);
        }

        return $total;
    }

    /**
     * Tarif unitaire du passager (adulte/enfant) pour sa classe.
     *
     * @param  Collection<int, TravelTripPrice>  $prices
     * @param  PassengerInput  $passengerData
     */
    private function unitPriceFor(Collection $prices, array $passengerData): int
    {
        $price = $prices->firstWhere('class_id', $passengerData['class_id']);

        if (! $price instanceof TravelTripPrice) {
            abort(422, 'Aucun tarif defini pour cette classe sur ce trajet.');
        }

        $isChild = AgeCategory::from($passengerData['age_category']) !== AgeCategory::ADULT;

        return $isChild
            ? ($price->child_price_minor ?? $price->adult_price_minor)
            : $price->adult_price_minor;
    }
}
