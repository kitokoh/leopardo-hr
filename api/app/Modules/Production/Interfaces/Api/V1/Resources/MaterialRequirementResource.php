<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Resources;

use App\Modules\Production\Domain\Models\ProductionMaterialRequirement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation d'un besoin matiere (BC-42).
 *
 * `shortfall` est expose explicitement : c'est LA valeur que l'atelier
 * cherche (« il me manque combien ? »). La laisser recalculer par le client
 * a partir de `required - covered` marcherait, mais chaque client le ferait
 * differemment et l'un d'eux oublierait le `max(0, ...)`.
 *
 * @mixin ProductionMaterialRequirement
 */
class MaterialRequirementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ProductionMaterialRequirement $requirement */
        $requirement = $this->resource;

        return [
            'id' => $requirement->id,
            'material_label' => $requirement->material_label,
            'material_sku' => $requirement->material_sku,
            'quantity_required' => (float) $requirement->quantity_required,
            'quantity_available' => (float) $requirement->quantity_available,
            'quantity_covered' => (float) $requirement->quantity_covered,
            'shortfall' => $requirement->shortfall(),
            'unit' => $requirement->unit,
            'status' => $requirement->status->value,
            'status_label' => $requirement->status->label(),
            'material_order_id' => $requirement->material_order_id,
        ];
    }
}
