<?php

declare(strict_types=1);

namespace App\Modules\Events\Infrastructure\Services;

use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\TicketOrderStatus;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Domain\Models\EventTicketOrder;
use App\Modules\Events\Domain\Models\EventTicketType;
use App\Modules\Events\Domain\Support\EventReference;
use Illuminate\Support\Facades\DB;

/**
 * Emission de billets (verticale EVENTS, #10285).
 *
 * ## Le point critique : le stock
 *
 * Deux acheteurs qui cliquent en meme temps sur la derniere place ne doivent
 * pas l'obtenir tous les deux. La sequence est donc :
 *
 *   1. transaction ;
 *   2. `lockForUpdate()` sur le TYPE de billet (verrou de ligne PostgreSQL) ;
 *   3. relecture du quota SOUS verrou ;
 *   4. refus si insuffisant, sinon incrementation + creation des billets ;
 *   5. commit.
 *
 * Une verification applicative AVANT la transaction (ce que fait un
 * controleur naif) ne suffit pas : les deux requetes lisent le meme
 * `sold_count` avant que l'une ait ecrit. Seul le verrou de ligne serialise.
 *
 * ## Idempotence
 *
 * `idempotency_key` est unique par tenant en base. Un rejeu renvoie la
 * commande existante SANS re-decrementer le stock — c'est la seule facon
 * qu'un retry reseau ne coute pas une place.
 */
final class TicketIssuingService
{
    /**
     * Cree une commande et emet ses billets.
     *
     * @param  array{ticket_type_id: int, quantity: int, buyer_name: string, buyer_email?: string|null, buyer_phone?: string|null, payment_method?: string, idempotency_key?: string|null, notes?: string|null}  $payload
     *
     * @throws EventException
     */
    public function placeOrder(Event $event, array $payload): EventTicketOrder
    {
        $idempotencyKey = $payload['idempotency_key'] ?? null;

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $existing = EventTicketOrder::query()
                ->where('company_id', $event->company_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing instanceof EventTicketOrder) {
                return $existing->load('tickets');
            }
        }

        return DB::transaction(function () use ($event, $payload, $idempotencyKey): EventTicketOrder {
            /** @var EventTicketType|null $type */
            $type = EventTicketType::query()
                ->where('company_id', $event->company_id)
                ->where('event_id', $event->id)
                ->whereKey($payload['ticket_type_id'])
                ->lockForUpdate()
                ->first();

            if (! $type instanceof EventTicketType) {
                throw EventException::ticketTypeNotFound();
            }

            $this->assertEventAcceptsOrders($event);
            $this->assertTypeOnSale($type);

            $quantity = (int) $payload['quantity'];
            $this->assertQuantity($type, $quantity);
            $this->assertSeatsAvailable($event, $type, $quantity);

            $totalMinor = $type->price_minor * $quantity;
            $paymentMethod = $payload['payment_method'] ?? ($type->isFree() ? 'free' : 'manual');

            // Un billet gratuit est immediatement valide : il n'y a rien a
            // encaisser, donc rien a attendre. Un billet paye reste `pending`
            // tant que l'organisateur n'a pas constate le reglement.
            $status = $type->isFree() ? TicketOrderStatus::PAID : TicketOrderStatus::PENDING;

            $order = EventTicketOrder::query()->create([
                'company_id' => $event->company_id,
                'event_id' => $event->id,
                'reference' => EventReference::order(),
                'buyer_name' => $payload['buyer_name'],
                'buyer_email' => $payload['buyer_email'] ?? null,
                'buyer_phone' => $payload['buyer_phone'] ?? null,
                'total_minor' => $totalMinor,
                'currency' => $type->currency ?: $event->currency,
                'status' => $status,
                'payment_method' => $paymentMethod,
                'idempotency_key' => $idempotencyKey ?: EventReference::idempotencyKey(),
                'notes' => $payload['notes'] ?? null,
                'paid_at' => $status === TicketOrderStatus::PAID ? now() : null,
            ]);

            // Le stock est decremente a la RESERVATION, pas au paiement :
            // sinon deux acheteurs peuvent payer la meme derniere place.
            $type->increment('sold_count', $quantity);

            for ($i = 0; $i < $quantity; $i++) {
                EventTicket::query()->create([
                    'company_id' => $event->company_id,
                    'event_id' => $event->id,
                    'order_id' => $order->id,
                    'ticket_type_id' => $type->id,
                    'code' => EventReference::ticket(),
                    'holder_name' => $payload['buyer_name'],
                    'status' => 'valid',
                ]);
            }

            $this->refreshSoldOut($event);

            return $order->load('tickets');
        });
    }

    /**
     * Marque une commande payee (reglement constate par l'organisateur).
     *
     * Idempotent : une commande deja payee n'est pas re-datée.
     */
    public function markPaid(Event $event, EventTicketOrder $order): EventTicketOrder
    {
        if ($order->status === TicketOrderStatus::PAID) {
            return $order;
        }

        if ($order->status === TicketOrderStatus::CANCELLED) {
            throw EventException::salesClosed('commande annulee');
        }

        $order->forceFill([
            'status' => TicketOrderStatus::PAID,
            'paid_at' => now(),
        ])->save();

        return $order->refresh();
    }

    /**
     * Annule une commande et REND ses places.
     *
     * Rendre les places est le point qu'on oublie : sans lui, une commande
     * annulee laisse un trou dans le stock et l'evenement parait complet
     * alors qu'il ne l'est pas.
     */
    public function cancel(Event $event, EventTicketOrder $order): EventTicketOrder
    {
        if ($order->status === TicketOrderStatus::CANCELLED) {
            return $order;
        }

        return DB::transaction(function () use ($event, $order): EventTicketOrder {
            $tickets = EventTicket::query()
                ->where('company_id', $event->company_id)
                ->where('order_id', $order->id)
                ->get();

            $byType = $tickets->groupBy('ticket_type_id');

            foreach ($byType as $typeId => $group) {
                /** @var EventTicketType|null $type */
                $type = EventTicketType::query()
                    ->where('company_id', $event->company_id)
                    ->whereKey($typeId)
                    ->lockForUpdate()
                    ->first();

                if ($type instanceof EventTicketType) {
                    $type->sold_count = max(0, $type->sold_count - $group->count());
                    $type->save();
                }
            }

            EventTicket::query()
                ->where('company_id', $event->company_id)
                ->where('order_id', $order->id)
                ->update(['status' => 'cancelled']);

            $order->forceFill([
                'status' => TicketOrderStatus::CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            $this->refreshSoldOut($event);

            return $order->refresh();
        });
    }

    private function assertEventAcceptsOrders(Event $event): void
    {
        if (! $event->status->acceptsOrders()) {
            throw EventException::salesClosed('evenement '.$event->status->value);
        }

        if ($event->isPast()) {
            throw EventException::salesClosed('evenement termine');
        }
    }

    private function assertTypeOnSale(EventTicketType $type): void
    {
        if (! $type->isOnSale()) {
            throw EventException::salesClosed('fenetre de vente fermee');
        }
    }

    private function assertQuantity(EventTicketType $type, int $quantity): void
    {
        if ($quantity < 1) {
            throw EventException::invalidQuantity('minimum 1 place');
        }

        if ($quantity < $type->min_per_order) {
            throw EventException::invalidQuantity('minimum '.$type->min_per_order.' place(s)');
        }

        if ($quantity > $type->max_per_order) {
            throw EventException::invalidQuantity('maximum '.$type->max_per_order.' place(s) par commande');
        }
    }

    private function assertSeatsAvailable(Event $event, EventTicketType $type, int $quantity): void
    {
        $remaining = $type->remaining();

        if ($remaining !== null && $remaining < $quantity) {
            throw EventException::insufficientSeats($remaining);
        }

        if ($event->capacity !== null) {
            $alreadySold = (int) EventTicket::query()
                ->where('company_id', $event->company_id)
                ->where('event_id', $event->id)
                ->whereIn('status', ['valid', 'used'])
                ->count();

            if ($alreadySold + $quantity > $event->capacity) {
                throw EventException::capacityReached();
            }
        }
    }

    /**
     * Bascule `published <-> sold_out` selon le stock restant.
     *
     * Le statut `sold_out` est une INFORMATION pour l'organisateur (et pour
     * la vitrine), pas une porte : la billetterie reste ouverte si une
     * annulation rend des places, et `acceptsOrders()` couvre les deux.
     */
    private function refreshSoldOut(Event $event): void
    {
        $event->refresh();

        if (! in_array($event->status, [EventStatus::PUBLISHED, EventStatus::SOLD_OUT], true)) {
            return;
        }

        $remaining = $event->remainingSeats();

        if ($remaining === 0 && $event->status === EventStatus::PUBLISHED) {
            $event->forceFill(['status' => EventStatus::SOLD_OUT])->save();
        } elseif ($remaining !== 0 && $event->status === EventStatus::SOLD_OUT) {
            $event->forceFill(['status' => EventStatus::PUBLISHED])->save();
        }
    }
}
