<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Events\ProductionReleased;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Support\TransactionRunner;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;

/**
 * Valide la sortie de production (BC-42, issue #10056).
 *
 * ## La porte bloquante
 *
 * Deux conditions, dans cet ordre :
 *
 * 1. toutes les taches OBLIGATOIRES sont terminees ;
 * 2. un controle qualite `passed` existe.
 *
 * Les deux sont verifiees ici, et pas seulement dans la machine a etats :
 * la machine ne connait que la FORME du graphe, pas les invariants metier.
 * Confondre les deux fait croire a un bug de machine quand c'est une regle
 * produit qui refuse (lecon #9536).
 *
 * ## L'evenement
 *
 * Une fois valide, l'ordre emet `ProductionReleased` (evenement PARTAGE
 * `App\Events`, payload scalaire). Le module Delivery (BC-26) le consomme
 * pour creer sa livraison. Production n'ecrit JAMAIS dans les tables de
 * Delivery : il publie un fait, il ne pilote pas le livreur.
 *
 * L'evenement est emis APRES le commit de la transaction : un abonne qui
 * lirait la base avant commit ne verrait pas l'ordre `released` et
 * creerait une livraison pour une production non validee.
 */
final class ReleaseWorkOrderAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
        private readonly ProductionStateMachine $machine = new ProductionStateMachine) {}

    public function execute(ProductionWorkOrder $workOrder): ProductionWorkOrder
    {
        $released = $this->transactions->run(function () use ($workOrder): ProductionWorkOrder {
            $workOrder->recalculateProgress();

            if (! $workOrder->requiredTasksComplete()) {
                throw ProductionException::requiredTasksIncomplete($workOrder->remainingRequiredTasks());
            }

            if (! $workOrder->hasPassedQualityCheck()) {
                throw ProductionException::qualityNotPassed();
            }

            $workOrder->transitionTo(WorkOrderStatus::RELEASED, $this->machine);
            $workOrder->save();

            return $workOrder;
        });

        // Hors transaction : l'abonne lit l'ordre deja committe.
        $orderRequest = $released->orderRequest;

        event(new ProductionReleased(
            companyId: (string) $released->company_id,
            workOrderId: (int) $released->id,
            reference: (string) $released->reference,
            productId: $released->product_id !== null ? (int) $released->product_id : null,
            productLabel: (string) $released->product_label,
            quantity: (float) $released->quantity,
            customerName: $orderRequest?->customer_name,
            customerPhone: $orderRequest?->customer_phone,
            deliveryAddress: $orderRequest?->delivery_address,
            deliveryCity: $orderRequest?->delivery_city,
            deliveryType: $orderRequest !== null ? (string) $orderRequest->delivery_type : 'order',
            releasedAt: $released->released_at?->toIso8601String(),
        ));

        return $released;
    }
}
