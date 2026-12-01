<?php

declare(strict_types=1);

namespace App\Modules\Trade\Application\Actions;

use App\Modules\Trade\Domain\Enums\TradeShipmentStatus;
use App\Modules\Trade\Domain\Enums\TradeTransportMode;
use App\Modules\Trade\Domain\Exceptions\InvalidTradeStateTransitionException;
use App\Modules\Trade\Domain\Models\TradeOrder;
use App\Modules\Trade\Domain\Models\TradeShipment;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Carbon;

/**
 * Creation d'une expedition sur une commande — BC-36 TRADE, TRADE-004/#8479.
 *
 * ## Le trou que cette action ferme
 *
 * `trade_shipments` existait depuis #8479 avec son modele, sa factory, sa
 * ressource et sa machine a etats — mais **aucune action, aucun controleur,
 * aucune route**. `TradeOrderStatus::allowsShipment()` etait ecrit et jamais
 * appele. Concretement : une commande B2B pouvait passer `shipped` sans
 * qu'aucune expedition n'existe, et le client n'avait aucun numero de suivi.
 *
 * ## Regles portees ici
 *
 *  - une expedition ne se cree que sur une commande en execution
 *    (`confirmed`, `preparing`, `ready`, `shipped`) — pas sur un brouillon,
 *    pas sur une commande annulee ou cloturee ;
 *  - `tracking_reference` est SAISIE : aucun adaptateur de suivi externe
 *    n'etant souscrit, le systeme n'invente ni position ni ETA ;
 *  - une commande peut avoir PLUSIEURS expeditions (chargement partiel,
 *    multimodal) : c'est pourquoi on ne remplace pas l'existante.
 */
final class CreateShipmentAction
{
    public function __construct(
        private readonly DatabaseManager $db,
        private readonly RecordTradeEventAction $recordEvent,
    ) {}

    /**
     * @param  array{mode: string, carrier_name?: string|null, tracking_reference?: string|null, origin?: string|null, destination?: string|null, eta?: string|null, notes?: string|null}  $payload
     *
     * @throws InvalidTradeStateTransitionException
     */
    public function execute(TradeOrder $order, array $payload, ?int $employeeId = null): TradeShipment
    {
        return $this->db->transaction(function () use ($order, $payload, $employeeId): TradeShipment {
            /** @var TradeOrder $locked */
            $locked = TradeOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->allowsShipment()) {
                // Meme code d'erreur qu'une transition interdite : l'ecran
                // sait deja l'afficher, et la cause est la meme — cet etat de
                // commande n'accepte pas d'expedition.
                throw new InvalidTradeStateTransitionException(
                    'commande',
                    $locked->status->value,
                    'shipment',
                );
            }

            /** @var TradeShipment $shipment */
            $shipment = TradeShipment::query()->create([
                'trade_order_id' => $locked->id,
                'mode' => TradeTransportMode::from($payload['mode'])->value,
                'carrier_name' => $payload['carrier_name'] ?? null,
                'tracking_reference' => $payload['tracking_reference'] ?? null,
                'status' => TradeShipmentStatus::Pending->value,
                'origin' => $payload['origin'] ?? null,
                'destination' => $payload['destination'] ?? null,
                'eta' => isset($payload['eta']) ? Carbon::parse($payload['eta']) : null,
                'notes' => $payload['notes'] ?? null,
            ]);

            $this->recordEvent->execute(
                subjectType: 'trade_shipment',
                subjectId: (int) $shipment->id,
                type: 'shipment.created',
                payload: [
                    'trade_order_id' => $locked->id,
                    'mode' => $shipment->mode->value,
                    'carrier_name' => $shipment->carrier_name,
                ],
                employeeId: $employeeId,
            );

            return $shipment;
        });
    }
}
