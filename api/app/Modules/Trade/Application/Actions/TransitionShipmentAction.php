<?php

declare(strict_types=1);

namespace App\Modules\Trade\Application\Actions;

use App\Modules\Trade\Domain\Enums\TradeShipmentStatus;
use App\Modules\Trade\Domain\Exceptions\InvalidTradeStateTransitionException;
use App\Modules\Trade\Domain\Models\TradeShipment;
use App\Modules\Trade\Domain\Support\TradeShipmentStateMachine;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;

/**
 * Transition de statut d'une expedition — BC-36 TRADE, TRADE-004/#8479.
 *
 * ## Pourquoi cette action existe
 *
 * `TradeShipmentStateMachine` implementait le cycle complet et etait teste en
 * unitaire — mais **aucun code applicatif ne l'appelait**. Le statut d'une
 * expedition ne pouvait donc jamais bouger : une expedition creee restait
 * `pending` pour toujours, et le suivi de livraison B2B n'existait pas.
 *
 * ## Horodatages honnetes
 *
 * Chaque date est posee pour ce qu'elle signifie, et une seule fois :
 * `shipped_at` au depart reel, `arrived_at` a l'arrivee, `delivered_at` a la
 * remise. Aucune n'est pre-remplie : un `delivered_at` pose d'avance ferait
 * croire a une livraison qui n'a pas eu lieu.
 *
 * ## Effet sur la commande
 *
 * Quand l'expedition est livree, la commande passe `shipped -> delivered` si
 * elle est encore `shipped` : c'est le fait logistique qui fait avancer la
 * commande, pas une saisie manuelle separee. Si la commande est deja
 * `delivered` (autre expedition livree avant), on ne la touche pas.
 */
final class TransitionShipmentAction
{
    public function __construct(
        private readonly TradeShipmentStateMachine $states,
        private readonly DatabaseManager $db,
        private readonly RecordTradeEventAction $recordEvent,
    ) {}

    /**
     * @throws InvalidTradeStateTransitionException
     */
    public function execute(TradeShipment $shipment, TradeShipmentStatus $target, ?int $employeeId = null): TradeShipment
    {
        return $this->db->transaction(function () use ($shipment, $target, $employeeId): TradeShipment {
            /** @var TradeShipment $locked */
            $locked = TradeShipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            $this->states->assertCanTransitionTo($locked->status, $target);

            $locked->status = $target;

            match ($target) {
                TradeShipmentStatus::InTransit => $locked->shipped_at ??= now(),
                TradeShipmentStatus::Arrived => $locked->arrived_at ??= now(),
                TradeShipmentStatus::Delivered => $locked->delivered_at ??= now(),
                default => null,
            };

            $locked->save();

            $this->recordEvent->execute(
                subjectType: 'trade_shipment',
                subjectId: (int) $locked->id,
                type: 'shipment.status_changed',
                payload: ['status' => $target->value],
                employeeId: $employeeId,
            );

            if ($target === TradeShipmentStatus::Delivered) {
                $this->advanceOrderToDelivered($locked, $employeeId);
            }

            return $locked->refresh();
        });
    }

    /**
     * Fait avancer la commande a `delivered` si elle est encore `shipped`.
     *
     * On ne force rien : si la commande est dans un autre etat, c'est qu'un
     * autre flux l'a deja fait avancer, et ecraser cet etat serait une
     * regression silencieuse.
     */
    private function advanceOrderToDelivered(TradeShipment $shipment, ?int $employeeId): void
    {
        $order = $shipment->order()->lockForUpdate()->first();

        if ($order === null || $order->status->value !== 'shipped') {
            return;
        }

        $order->status = \App\Modules\Trade\Domain\Enums\TradeOrderStatus::Delivered;
        $order->delivered_at = Carbon::now();
        $order->save();

        $this->recordEvent->execute(
            subjectType: 'trade_order',
            subjectId: (int) $order->id,
            type: 'order.delivered_by_shipment',
            payload: ['trade_shipment_id' => $shipment->id],
            employeeId: $employeeId,
        );
    }
}
