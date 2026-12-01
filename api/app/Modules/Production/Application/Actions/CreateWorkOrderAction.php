<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Application\Services\MaterialRequirementPlanner;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Support\ProductionReference;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Decoupe une demande en ordre de production (BC-42, issue #10054).
 *
 * ## Ce que fait l'action
 *
 * 1. verifie qu'aucune production ACTIVE n'existe deja pour cette demande
 *    (invariant « une seule production active par commande ») ;
 * 2. cree l'ordre en `planned` ;
 * 3. calcule les besoins matiere depuis la nomenclature fournie ;
 * 4. positionne l'ordre en `awaiting_materials` si la matiere manque, ou
 *    le laisse `planned` (pret a demarrer) sinon.
 *
 * ## Pourquoi l'ordre ne demarre pas tout seul
 *
 * Un ordre dont la matiere est disponible pourrait passer directement en
 * `in_progress`. On ne le fait PAS : le demarrage est un acte explicite de
 * l'atelier (`StartWorkOrderAction`), parce qu'un ordre qui demarre a la
 * creation rend impossible de decouper une gamme avant que le travail
 * commence. Le decoupage et le demarrage sont deux decisions distinctes.
 */
final class CreateWorkOrderAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
        private readonly MaterialRequirementPlanner $planner) {}

    /**
     * @param  list<array{label: string, sku?: string|null, quantity_per_unit: float, unit?: string, available?: float}>  $billOfMaterials
     */
    public function execute(
        ProductionOrderRequest $request,
        array $billOfMaterials = [],
        ?int $workshopId = null,
        ?string $dueAt = null,
        ?int $createdBy = null,
    ): ProductionWorkOrder {
        return $this->transactions->run(function () use ($request, $billOfMaterials, $workshopId, $dueAt, $createdBy): ProductionWorkOrder {
            $activeExists = ProductionWorkOrder::query()
                ->where('order_request_id', $request->id)
                ->whereNotIn('status', [WorkOrderStatus::DELIVERED->value, WorkOrderStatus::CANCELLED->value])
                ->exists();

            if ($activeExists) {
                throw ProductionException::workOrderAlreadyExists();
            }

            $workOrder = new ProductionWorkOrder([
                'reference' => ProductionReference::make(ProductionReference::PREFIX_WORK_ORDER),
                'order_request_id' => $request->id,
                'workshop_id' => $workshopId,
                'product_id' => $request->product_id,
                'product_label' => $request->product_label,
                'quantity' => $request->quantity,
                'status' => WorkOrderStatus::PLANNED,
                'due_at' => $dueAt,
                'created_by' => $createdBy,
            ]);

            $workOrder->save();

            $requirements = $this->planner->plan($workOrder, $billOfMaterials);

            foreach ($requirements as $requirement) {
                $requirement->save();
            }

            // La matiere manque-t-elle ? On le sait maintenant, et on le dit
            // dans le statut plutot que de laisser l'atelier le decouvrir au
            // demarrage.
            $hasShortage = collect($requirements)->contains(
                static fn ($r): bool => ! $r->status->isSatisfied(),
            );

            if ($hasShortage) {
                $workOrder->status = WorkOrderStatus::AWAITING_MATERIALS;
                $workOrder->save();
            }

            $request->status = ProductionOrderRequest::STATUS_ACCEPTED;
            $request->save();

            return $workOrder;
        });
    }
}
