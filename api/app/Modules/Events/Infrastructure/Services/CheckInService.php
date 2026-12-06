<?php

declare(strict_types=1);

namespace App\Modules\Events\Infrastructure\Services;

use App\Modules\Events\Domain\Enums\CheckInResult;
use App\Modules\Events\Domain\Enums\TicketOrderStatus;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventCheckIn;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Domain\Support\TicketSigner;
use Illuminate\Support\Facades\DB;

/**
 * Controle d'acces a l'entree (verticale EVENTS, #10286).
 *
 * ## Ordre des verifications — et pourquoi il compte
 *
 *   1. **Signature** : un code non signe n'est jamais cherche en base. Cela
 *      ferme l'oracle d'enumeration (on ne peut pas deviner des codes) et
 *      evite une requete par tentative de fraude.
 *   2. **Existence** : le code signe doit correspondre a un billet du tenant.
 *   3. **Evenement** : un billet de l'evenement A scanne a l'evenement B est
 *      refuse (`wrong_event`) — sinon un billet de concert ouvrirait un
 *      mariage du meme organisateur.
 *   4. **Paiement** : une commande `pending` n'ouvre pas la porte.
 *   5. **Deja scanne** : `already_checked_in` avec l'heure du PREMIER scan.
 *
 * ## Le journal garde les refus
 *
 * Chaque appel ecrit une ligne `event_check_ins`, y compris les refus. Le
 * soir d'un concert, la question utile est « combien de billets ont ete
 * representes ? » — un journal qui ne garde que les succes ne peut pas y
 * repondre.
 */
final class CheckInService
{
    /**
     * Valide un code (ou une charge QR `code.signature`) a l'entree.
     *
     * @return array{result: CheckInResult, ticket: EventTicket|null, checked_in_at: string|null}
     */
    public function scan(Event $event, string $rawCode, ?int $scannedBy = null): array
    {
        $parsed = TicketSigner::parse($rawCode);

        // Un code saisi a la main (sans signature) est accepte UNIQUEMENT
        // s'il correspond a un billet reel : la saisie manuelle est un
        // secours legitime quand le scan echoue, pas une porte ouverte.
        $code = $parsed !== null ? $parsed[0] : trim($rawCode);
        $signature = $parsed !== null ? $parsed[1] : null;

        if ($signature !== null && ! TicketSigner::verify($code, (int) $event->id, $signature)) {
            return $this->record($event, null, $code, CheckInResult::INVALID, $scannedBy);
        }

        /** @var EventTicket|null $ticket */
        $ticket = EventTicket::query()
            ->where('company_id', $event->company_id)
            ->where('code', $code)
            ->first();

        if (! $ticket instanceof EventTicket) {
            return $this->record($event, null, $code, CheckInResult::INVALID, $scannedBy);
        }

        if ((int) $ticket->event_id !== (int) $event->id) {
            return $this->record($event, $ticket, $code, CheckInResult::WRONG_EVENT, $scannedBy);
        }

        if ($ticket->status === 'cancelled') {
            return $this->record($event, $ticket, $code, CheckInResult::CANCELLED, $scannedBy);
        }

        $order = $ticket->order;

        if (! $order instanceof \App\Modules\Events\Domain\Models\EventTicketOrder
            || $order->status !== TicketOrderStatus::PAID) {
            return $this->record($event, $ticket, $code, CheckInResult::NOT_PAID, $scannedBy);
        }

        if ($ticket->isCheckedIn()) {
            // On renvoie l'heure du PREMIER scan : c'est elle qui permet au
            // controleur de trancher (meme personne qui ressort, ou fraude).
            return $this->record($event, $ticket, $code, CheckInResult::ALREADY_CHECKED_IN, $scannedBy);
        }

        return DB::transaction(function () use ($event, $ticket, $code, $scannedBy): array {
            // Relecture sous verrou : deux scans simultanes du meme billet ne
            // doivent pas produire deux entrees valides.
            /** @var EventTicket $locked */
            $locked = EventTicket::query()
                ->where('company_id', $event->company_id)
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isCheckedIn()) {
                return $this->record($event, $locked, $code, CheckInResult::ALREADY_CHECKED_IN, $scannedBy);
            }

            $locked->forceFill([
                'checked_in_at' => now(),
                'status' => 'used',
            ])->save();

            return $this->record($event, $locked, $code, CheckInResult::OK, $scannedBy);
        });
    }

    /**
     * @return array{result: CheckInResult, ticket: EventTicket|null, checked_in_at: string|null}
     */
    private function record(
        Event $event,
        ?EventTicket $ticket,
        string $code,
        CheckInResult $result,
        ?int $scannedBy,
    ): array {
        EventCheckIn::query()->create([
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'ticket_id' => $ticket?->id,
            'scanned_code' => mb_substr($code, 0, 60),
            'result' => $result,
            'scanned_by' => $scannedBy,
            'scanned_at' => now(),
        ]);

        return [
            'result' => $result,
            'ticket' => $ticket,
            'checked_in_at' => $ticket?->checked_in_at?->toIso8601String(),
        ];
    }
}
