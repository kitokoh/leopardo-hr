<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\MaterialOrderStatus;
use App\Modules\Production\Domain\Models\ProductionMaterialOrder;
use App\Modules\Production\Domain\Models\ProductionMaterialRequirement;
use App\Modules\Production\Domain\Support\TransactionRunner;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;

/**
 * Receptionne un bon de commande matiere (BC-42, issue #10055).
 *
 * ## Idempotence
 *
 * Un bon deja `received` ne se receptionne pas deux fois : sinon la matiere
 * double et l'atelier produit a perte. La garde est portee par le statut,
 * pas par une cle client — un bon n'a qu'une reception possible.
 *
 * ## Ce que la reception declenche
 *
 * Chaque ligne couvre son besoin (`quantity_covered += quantite recue`).
 * Quand TOUS les besoins de l'ordre sont couverts, l'ordre quitte
 * `awaiting_materials` pour `in_progress`. Une reception PARTIELLE ne
 * debloque rien : c'est le sens de « jusqu'a ce que la matiere soit la ».
 */
final class ReceiveMaterialOrderAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
        private readonly ProductionStateMachine $machine = new ProductionStateMachine) {}

    public function execute(ProductionMaterialOrder $order): ProductionMaterialOrder
    {
        if (! $order->status->canReceive()) {
            // Deja recu (ou annule) : on retourne tel quel, sans rien
            // reappliquer. C'est l'idempotence demandee.
            return $order;
        }

        return $this->transactions->run(function () use ($order): ProductionMaterialOrder {
            $order->loadMissing('lines');

            foreach ($order->lines as $line) {
                if ($line->material_requirement_id === null) {
                    continue;
                }

                $requirement = ProductionMaterialRequirement::query()
                    ->find($line->material_requirement_id);

                if (! $requirement instanceof ProductionMaterialRequirement) {
                    continue;
                }

                $covered = round(
                    (float) $requirement->quantity_covered + (float) $line->quantity,
                    3,
                );

                // `quantity_covered` est une colonne `numeric` : Eloquent la
                // rend en chaine. On la reecrit en chaine, jamais en float —
                // un float y perdrait la precision au-dela de 15 chiffres.
                $requirement->quantity_covered = number_format($covered, 3, '.', '');

                $requirement->refreshStatus()->save();
            }

            $order->status = MaterialOrderStatus::RECEIVED;
            $order->received_at = now();
            $order->save();

            $workOrder = $order->workOrder;

            if ($workOrder !== null && $workOrder->materialsCovered()) {
                $target = $this->machine->afterMaterialsCovered($workOrder->status);

                if ($target !== $workOrder->status) {
                    $workOrder->transitionTo($target, $this->machine);
                    $workOrder->save();
                }
            }

            return $order;
        });
    }
}
