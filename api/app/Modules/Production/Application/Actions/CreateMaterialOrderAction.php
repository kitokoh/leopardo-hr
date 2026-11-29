<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\MaterialOrderStatus;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionMaterialOrder;
use App\Modules\Production\Domain\Models\ProductionMaterialOrderLine;
use App\Modules\Production\Domain\Models\ProductionMaterialRequirement;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Support\ProductionReference;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Emet un bon de commande matiere (BC-42, issue #10055).
 *
 * ## Ce que le bon couvre
 *
 * Un bon couvre les besoins NON SATISFAITS d'un ordre. On ne commande pas
 * ce qu'on a deja : la quantite commandee est la penurie, pas le besoin
 * total. Commander le total ferait arriver de la matiere en double.
 *
 * ## Le lien ligne -> besoin
 *
 * Chaque ligne porte `material_requirement_id`. C'est ce lien qui permet,
 * a la reception, de couvrir LE bon besoin et pas un autre. Sans lui, une
 * reception de tissu couvrirait du fil.
 */
final class CreateMaterialOrderAction
{

    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}
    public function execute(
        ProductionWorkOrder $workOrder,
        ?int $supplierId = null,
        ?string $expectedAt = null,
        ?string $idempotencyKey = null,
        ?int $createdBy = null,
    ): ProductionMaterialOrder {
        return $this->transactions->run(function () use ($workOrder, $supplierId, $expectedAt, $idempotencyKey, $createdBy): ProductionMaterialOrder {
            $key = $idempotencyKey !== null && $idempotencyKey !== ''
                ? $idempotencyKey
                : 'auto-'.bin2hex(random_bytes(16));

            $existing = ProductionMaterialOrder::query()
                ->where('idempotency_key', $key)
                ->first();

            if ($existing instanceof ProductionMaterialOrder) {
                return $existing;
            }

            $shortages = $workOrder->materialRequirements()
                ->where('status', '!=', 'covered')
                ->get();

            if ($shortages->isEmpty()) {
                throw ProductionException::materialsNotCovered(0);
            }

            $order = new ProductionMaterialOrder([
                'reference' => ProductionReference::make(ProductionReference::PREFIX_MATERIAL_ORDER),
                'work_order_id' => $workOrder->id,
                'supplier_id' => $supplierId,
                'status' => MaterialOrderStatus::DRAFT,
                'expected_at' => $expectedAt,
                'idempotency_key' => $key,
                'created_by' => $createdBy,
            ]);

            $order->save();

            /** @var ProductionMaterialRequirement $requirement */
            foreach ($shortages as $requirement) {
                $line = new ProductionMaterialOrderLine([
                    'company_id' => $workOrder->company_id,
                    'material_order_id' => $order->id,
                    'material_requirement_id' => $requirement->id,
                    'material_label' => $requirement->material_label,
                    'quantity' => $requirement->shortfall(),
                    'unit' => $requirement->unit,
                ]);

                $line->save();

                $requirement->material_order_id = $order->id;
                $requirement->refreshStatus()->save();
            }

            return $order;
        });
    }
}
