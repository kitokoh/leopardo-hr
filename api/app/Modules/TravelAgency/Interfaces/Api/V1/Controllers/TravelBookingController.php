<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Application\Actions\CancelBookingAction;
use App\Modules\TravelAgency\Application\Actions\ConfirmBookingAction;
use App\Modules\TravelAgency\Application\Actions\CreateBookingAction;
use App\Modules\TravelAgency\Application\Actions\IssueTicketsAction;
use App\Modules\TravelAgency\Application\Actions\RefundBookingAction;
use App\Modules\TravelAgency\Application\Actions\RefundPassengerAction;
use App\Modules\TravelAgency\Domain\Enums\BookingSource;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use App\Modules\TravelAgency\Domain\Models\TravelPassenger;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Infrastructure\Services\CorporateBookingService;
use App\Modules\TravelAgency\Infrastructure\Services\TravelRefundPolicyResolver;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\CancelTravelBookingRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\RefundTravelBookingRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\RefundTravelPassengerRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelBookingRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Resources\TravelBookingResource;
use App\Modules\TravelAgency\Interfaces\Api\V1\Resources\TravelRefundResource;
use App\Modules\TravelAgency\Interfaces\Api\V1\Resources\TravelTicketResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * TRAVEL-312..316 (#6042..#6046) — Réservations & billetterie guichet.
 *
 * Création (verrouillage transactionnel des sièges), confirmation comptant,
 * annulation (motif), remboursement (manage), émission des billets. Toutes
 * les mutations passent par des Actions applicatives — jamais d'assignation
 * directe dans le contrôleur.
 */
class TravelBookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('viewAny', TravelBooking::class)) {
            abort(403);
        }

        $perPage = max(1, min(1000, (int) $request->query('per_page', 50)));

        $bookings = TravelBooking::query()
            ->with('passengers')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('trip_id'), fn ($q, $tripId) => $q->where('trip_id', $tripId))
            ->when($request->query('reference'), fn ($q, $ref) => $q->where('reference', $ref))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return TravelBookingResource::collection($bookings)->response();
    }

    public function store(StoreTravelBookingRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', TravelBooking::class)) {
            abort(403);
        }

        /** @var TravelTrip $trip */
        $trip = TravelTrip::query()->findOrFail($request->validated('trip_id'));

        if ($trip->company_id !== $actor->company_id) {
            abort(404);
        }

        // TRAVEL-803 (#6094) : réservation corporate (groupe, devis, plafond).
        if ($request->validated('corporate_account_id') !== null) {
            /** @var TravelCorporateAccount $account */
            $account = TravelCorporateAccount::query()
                ->where('company_id', $actor->company_id)
                ->findOrFail($request->validated('corporate_account_id'));

            $quote = $request->validated('quote_id') !== null
                ? \App\Modules\TravelAgency\Domain\Models\TravelQuote::query()
                    ->where('company_id', $actor->company_id)
                    ->findOrFail($request->validated('quote_id'))
                : null;

            $booking = app(CorporateBookingService::class)->createGroupBooking(
                trip: $trip,
                passengers: $request->validated('passengers'),
                source: BookingSource::from($request->validated('booking_source')),
                actor: $actor,
                idempotencyKey: $request->validated('idempotency_key'),
                account: $account,
                quote: $quote,
            );

            return (new TravelBookingResource($booking))->response()->setStatusCode(201);
        }

        $booking = app(CreateBookingAction::class)->execute(
            trip: $trip,
            passengers: $request->validated('passengers'),
            source: BookingSource::from($request->validated('booking_source')),
            actor: $actor,
            idempotencyKey: $request->validated('idempotency_key'),
            customerContactId: $request->validated('customer_contact_id'),
            // #7445 — ces quatre champs sont VALIDÉS par StoreTravelBookingRequest
            // mais n'étaient jamais transmis à l'action : une réservation prise au
            // guichet avec l'e-mail du passager était enregistrée avec
            // `contact_email = null` (donc aucune notification possible et, pour la
            // fidélité, aucune clé de contact : `TravelLoyaltyService::contactFor()`
            // lit `contact_email`/`contact_phone` de la réservation).
            billingDeferred: (bool) $request->validated('billing_deferred', false),
            contactEmail: $request->validated('contact_email'),
            contactPhone: $request->validated('contact_phone'),
            notifyConsent: (bool) $request->validated('notify_consent', false),
            // #8545 — agence de vente (guichet). NULL pour une vente en ligne.
            officeId: is_numeric($request->validated('office_id')) ? (int) $request->validated('office_id') : null,
        );

        return $this->respondWithRoundTrip($actor, $request, $booking);
    }

    /**
     * Finalise une réservation guichet, y compris sa jambe retour éventuelle.
     *
     * TRAVEL-802 (#6093) — `return_trip_id` / `return_passengers` étaient
     * **validés puis ignorés** : le client croyait avoir réservé un aller-retour,
     * recevait 201, et seul l'aller existait. Aucune des trois propriétés du
     * contrat (`round_trip_group_id`, `return_booking_id`, `leg`) n'était
     * renseignée et la remise combinée n'était jamais appliquée.
     *
     * Les deux jambes sont créées dans l'ordre aller → retour pour que la
     * seconde puisse porter le lien, et la réponse expose la jambe ALLER (celle
     * que le client vient de saisir) enrichie de `return_booking_id`.
     */
    private function respondWithRoundTrip(Employee $actor, StoreTravelBookingRequest $request, TravelBooking $outbound): JsonResponse
    {
        $returnTripId = $request->validated('return_trip_id');
        $returnPassengers = $request->validated('return_passengers');

        if ($returnTripId === null || ! is_array($returnPassengers) || $returnPassengers === []) {
            return (new TravelBookingResource($outbound))->response()->setStatusCode(201);
        }

        $returnTrip = TravelTrip::query()->findOrFail((int) $returnTripId);

        if ($returnTrip->company_id !== $actor->company_id) {
            abort(404);
        }

        // `validated()` renvoie une forme large ; l'action attend la forme
        // exacte de `PassengerInput` (déjà garantie par la validation).
        /** @var list<array{full_name: string, birth_date?: string|null, document_type?: string|null, document_number?: string|null, age_category: string, class_id: int, seat_number?: int|null}> $returnPassengers */
        $returnPassengers = array_values($returnPassengers);

        $groupId = (string) Str::uuid();
        $discount = (int) config('travel.pricing.round_trip_discount_percent', 0);

        $outbound->forceFill([
            'round_trip_group_id' => $groupId,
            'leg' => 'outbound',
        ])->save();

        $return = app(CreateBookingAction::class)->execute(
            trip: $returnTrip,
            passengers: $returnPassengers,
            source: BookingSource::from($request->validated('booking_source')),
            actor: $actor,
            // Clé distincte : deux réservations distinctes, l'idempotence du
            // rejeu client reste assurée par la clé d'origine côté aller.
            idempotencyKey: $request->validated('idempotency_key').'-return',
            customerContactId: $request->validated('customer_contact_id'),
            billingDeferred: (bool) $request->validated('billing_deferred', false),
            contactEmail: $request->validated('contact_email'),
            contactPhone: $request->validated('contact_phone'),
            notifyConsent: (bool) $request->validated('notify_consent', false),
            officeId: is_numeric($request->validated('office_id')) ? (int) $request->validated('office_id') : null,
            roundTripGroupId: $groupId,
            leg: 'return',
            // La remise récompense le retour : jamais appliquée deux fois.
            discountPercent: $discount > 0 ? $discount : null,
        );

        $return->forceFill(['round_trip_group_id' => $groupId, 'leg' => 'return'])->save();

        $outbound->forceFill(['return_booking_id' => $return->id])->save();
        $return->forceFill(['return_booking_id' => $outbound->id])->save();

        return (new TravelBookingResource($outbound->load('passengers')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        $travelBooking->load('passengers', 'tickets');

        return (new TravelBookingResource($travelBooking))->response();
    }

    public function confirm(Request $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelBooking)) {
            abort(403);
        }

        $booking = app(ConfirmBookingAction::class)->execute($travelBooking, $actor);

        return (new TravelBookingResource($booking))->response();
    }

    public function cancel(CancelTravelBookingRequest $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelBooking)) {
            abort(403);
        }

        $booking = app(CancelBookingAction::class)->execute(
            $travelBooking,
            $actor,
            $request->validated('reason'),
        );

        return (new TravelBookingResource($booking))->response();
    }

    /**
     * Remboursement d'une réservation — total, ou partiel par passager.
     *
     * TRAVEL-315 (#6045) + TRAVEL-808 (#6098). `passenger_ids` vide ⇒ total.
     *
     * #8396 — trois garanties manquaient sur le chemin partiel :
     *
     *  1. **Aucun contrôle d'appartenance du passager à la réservation.** Une
     *     requête pouvait rembourser `passenger_id = 42` sur la réservation 7 :
     *     les colonnes de la réservation 7 étaient écrites (sièges, statut,
     *     pistes d'audit), pour un passager d'une AUTRE réservation — ou d'un
     *     autre tenant. Désormais 404 si le passager n'est pas celui de cette
     *     réservation.
     *  2. **Politique non remboursable ignorée.** `penaltyPercent()` renvoie 100
     *     pour une politique `refundable = false` ; l'action calculait
     *     `montant = prix − 100 % = 0` et **validait** le remboursement : le
     *     passager était libéré, le siège remis en vente et la réservation
     *     clôturée sans qu'un centime ne soit rendu. Un refus explicite (422)
     *     est la seule réponse correcte.
     *  3. Le replay d'un même remboursement se faisait sur `refund_key` — clé
     *     fournie par le client, donc jamais stable sur deux appels. Un passager
     *     déjà remboursé est maintenant reconnu par son propre état.
     */
    public function refund(RefundTravelBookingRequest $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelBooking)) {
            abort(403);
        }

        $reason = (string) $request->validated('reason');
        $passengerIds = $request->validated('passenger_ids') ?? [];

        if (! is_array($passengerIds) || $passengerIds === []) {
            $booking = app(RefundBookingAction::class)->execute($travelBooking, $actor, $reason);

            return (new TravelBookingResource($booking))->response();
        }

        // Validate the entire selection before the first refund. Preserve request order.
        $passengerIds = array_unique(array_map('intval', $passengerIds));
        $passengers = TravelPassenger::query()
            ->where('company_id', $travelBooking->company_id)
            ->where('booking_id', $travelBooking->id)
            ->whereKey($passengerIds)
            ->get()
            ->keyBy('id');

        $selection = [];
        foreach ($passengerIds as $passengerId) {
            $passenger = $passengers->get($passengerId);
            if (! $passenger instanceof TravelPassenger) {
                abort(404);
            }

            $selection[] = $passenger;
        }

        foreach ($selection as $passenger) {
            if ($passenger->refunded_at !== null) {
                // Rejeu : déjà remboursé, on n'encaisse pas deux fois.
                continue;
            }

            $penalty = app(TravelRefundPolicyResolver::class)
                ->penaltyPercent($travelBooking, (int) $passenger->class_id);

            if ($penalty >= 100) {
                abort(422, 'Ce billet n\'est pas remboursable selon la politique d\'annulation.');
            }

            app(RefundPassengerAction::class)->execute(
                booking: $travelBooking,
                passenger: $passenger,
                actor: $actor,
                reason: $reason,
                // Clé déterministe : le rejeu réseau du même passager sur la
                // même réservation ne crée pas une seconde piste de remboursement.
                refundKey: 'booking-'.$travelBooking->id.'-passenger-'.$passenger->id,
            );
        }

        return (new TravelBookingResource($travelBooking->refresh()->load('passengers')))->response();
    }

    /**
     * TRAVEL-808 (#6098) — Remboursement partiel d'un passager.
     */
    public function refundPassenger(RefundTravelPassengerRequest $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelBooking)) {
            abort(403);
        }

        /** @var TravelPassenger $passenger */
        $passenger = TravelPassenger::query()->findOrFail((int) $request->validated('passenger_id'));

        $refund = app(RefundPassengerAction::class)->execute(
            booking: $travelBooking,
            passenger: $passenger,
            actor: $actor,
            reason: (string) $request->validated('reason'),
            refundKey: (string) $request->validated('refund_key'),
        );

        return (new TravelRefundResource($refund))->response()->setStatusCode(201);
    }

    public function issueTickets(Request $request, TravelBooking $travelBooking): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelBooking->company_id) {
            abort(404);
        }

        if ($actor->cannot('update', $travelBooking)) {
            abort(403);
        }

        $tickets = app(IssueTicketsAction::class)->execute($travelBooking, $actor);

        return TravelTicketResource::collection($tickets)->response();
    }
}
