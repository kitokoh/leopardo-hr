<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Resources;

use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation d'un ordre de production (BC-42).
 *
 * ## Ce que la ressource expose, et ce qu'elle cache
 *
 * Elle expose l'avancement CALCULE (`progress_percent`) et les actions
 * possibles (`allowed_transitions`) : le client mobile n'a pas a rejouer la
 * machine a etats pour savoir quel bouton afficher. Un bouton qui apparait
 * puis renvoie 409 est un bug d'interface, pas une securite.
 *
 * Elle n'expose PAS `company_id` : le client est deja dans son tenant, et
 * l'identifiant de tenant dans une charge utile est une invitation a le
 * renvoyer dans une requete suivante.
 *
 * @mixin ProductionWorkOrder
 */
class ProductionWorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ProductionWorkOrder $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'product_label' => $order->product_label,
            'product_id' => $order->product_id,
            'quantity' => (float) $order->quantity,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'workshop_id' => $order->workshop_id,
            'progress' => [
                'required_total' => $order->required_tasks_total,
                'required_done' => $order->required_tasks_done,
                'percent' => $order->progressPercent(),
            ],
            'materials_covered' => $order->materialsCovered(),
            'quality_passed' => $order->hasPassedQualityCheck(),
            'allowed_transitions' => (new \App\Modules\Production\Domain\ValueObjects\ProductionStateMachine)
                ->allowedFrom($order->status),
            'due_at' => $order->due_at?->toIso8601String(),
            'started_at' => $order->started_at?->toIso8601String(),
            'released_at' => $order->released_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'tasks' => ProductionTaskResource::collection($this->whenLoaded('tasks')),
            'material_requirements' => MaterialRequirementResource::collection($this->whenLoaded('materialRequirements')),
        ];
    }
}
