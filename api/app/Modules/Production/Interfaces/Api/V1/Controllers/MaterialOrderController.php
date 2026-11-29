<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Production\Application\Actions\CreateMaterialOrderAction;
use App\Modules\Production\Application\Actions\ReceiveMaterialOrderAction;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionMaterialOrder;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Interfaces\Api\V1\Requests\StoreMaterialOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Approvisionnement matiere (BC-42, issue #10055).
 *
 * ## Le parcours
 *
 * 1. `POST /production/work-orders/{id}/material-orders` : emet un bon
 *    couvrant les besoins NON satisfaits ;
 * 2. `POST /production/material-orders/{id}/receive` : receptionne ;
 * 3. la reception couvre les besoins et debloque l'ordre si tout est la.
 *
 * ## Pourquoi la reception est une route separee
 *
 * Emettre et recevoir sont deux actes separes par des jours et par des
 * personnes differentes (l'atelier commande, le magasinier receptionne).
 * Les fusionner obligerait a considerer la matiere arrivee des qu'on la
 * commande — et l'atelier demarrerait sur du vide.
 */
final class MaterialOrderController extends Controller
{
    public function __construct(
        private readonly CreateMaterialOrderAction $createOrder,
        private readonly ReceiveMaterialOrderAction $receiveOrder,
    ) {}

    /** Emet un bon de commande matiere pour un ordre de production. */
    public function store(StoreMaterialOrderRequest $request, int $workOrderId): JsonResponse
    {
        $workOrder = ProductionWorkOrder::query()->find($workOrderId);

        if (! $workOrder instanceof ProductionWorkOrder) {
            throw ProductionException::workOrderNotFound();
        }

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('purchase', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }

        $order = $this->createOrder->execute(
            $workOrder,
            $request->integer('supplier_id') ?: null,
            $request->input('expected_at'),
            $request->input('idempotency_key'),
            (int) $actor->id,
        );

        $order->load('lines');

        return new JsonResponse([
            'data' => [
                'id' => $order->id,
                'reference' => $order->reference,
                'status' => $order->status->value,
                'work_order_id' => $order->work_order_id,
                'lines' => $order->lines->map(static fn ($line): array => [
                    'material_label' => $line->material_label,
                    'quantity' => (float) $line->quantity,
                    'unit' => $line->unit,
                ])->all(),
            ],
        ], 201);
    }

    /**
     * Receptionne un bon de commande matiere.
     *
     * Idempotent : un bon deja recu est retourne tel quel, sans rien
     * reappliquer. Un rejeu reseau ne double pas la matiere.
     */
    public function receive(Request $request, int $materialOrderId): JsonResponse
    {
        $order = ProductionMaterialOrder::query()->find($materialOrderId);

        if (! $order instanceof ProductionMaterialOrder) {
            throw ProductionException::materialOrderNotFound();
        }

        $workOrder = $order->workOrder;

        if (! $workOrder instanceof ProductionWorkOrder) {
            throw ProductionException::workOrderNotFound();
        }

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('purchase', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }

        $order = $this->receiveOrder->execute($order);

        return new JsonResponse([
            'data' => [
                'id' => $order->id,
                'reference' => $order->reference,
                'status' => $order->status->value,
                'received_at' => $order->received_at?->toIso8601String(),
                'work_order_status' => $workOrder->fresh()?->status->value,
            ],
        ]);
    }
}
