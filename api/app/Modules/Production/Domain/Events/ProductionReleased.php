<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Events;

use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fait metier : une production est validee et peut partir en livraison
 * (BC-42, issue #10056).
 *
 * ## Pourquoi un evenement et pas un appel direct a Delivery
 *
 * Production ne doit pas dependre de Delivery : si demain la livraison est
 * assuree par un transporteur externe, ou pas du tout (retrait sur place),
 * le module Production ne doit pas changer. Il publie un FAIT ; qui s'y
 * interesse s'y abonne.
 *
 * L'evenement porte l'identifiant de l'ordre et les informations dont un
 * abonne a besoin pour agir (produit, quantite, tenant). Il ne porte PAS le
 * modele Eloquent : un abonne qui recevrait le modele pourrait le modifier,
 * et l'evenement deviendrait un chemin d'ecriture cache.
 */
final class ProductionReleased
{
    use Dispatchable;

    public function __construct(public readonly ProductionWorkOrder $workOrder) {}

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'work_order_id' => $this->workOrder->id,
            'reference' => $this->workOrder->reference,
            'company_id' => $this->workOrder->company_id,
            'product_id' => $this->workOrder->product_id,
            'product_label' => $this->workOrder->product_label,
            'quantity' => (float) $this->workOrder->quantity,
            'released_at' => $this->workOrder->released_at?->toIso8601String(),
        ];
    }
}
