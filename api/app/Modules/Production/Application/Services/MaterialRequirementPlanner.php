<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Services;

use App\Modules\Production\Domain\Models\ProductionMaterialRequirement;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;

/**
 * Calcule les besoins matiere d'un ordre de production (BC-42, #10052/#10055).
 *
 * ## D'ou viennent les besoins ?
 *
 * D'une NOMENCLATURE (bill of materials) : la liste des matieres qu'il faut
 * pour fabriquer une unite d'un produit. Le depot n'a pas encore de
 * referentiel de nomenclature par produit — c'est un choix assume de ce
 * lot : la nomenclature est FOURNIE a la creation de l'ordre (par le
 * collaborateur qui decoupe, qui sait ce qu'il faut), et non deduite d'un
 * catalogue qui n'existe pas.
 *
 * Inventer un referentiel de nomenclature vide aurait produit un ecran qui
 * affiche « 0 matiere » pour tout, c'est-a-dire un mensonge. Fournir la
 * nomenclature explicitement est honnete : l'atelier declare ce qu'il lui
 * faut, le module en assure le suivi et la couverture.
 *
 * ## Le calcul
 *
 * `quantity_required = quantite par unite x quantite commandee`.
 * `quantity_available` est ce que le stock couvrait au moment du calcul —
 * on le fige pour pouvoir expliquer plus tard pourquoi l'ordre a ete
 * bloque, meme si le stock a change depuis.
 */
final class MaterialRequirementPlanner
{
    /**
     * @param  list<array{label: string, sku?: string|null, quantity_per_unit: float, unit?: string, available?: float}>  $billOfMaterials
     * @return list<ProductionMaterialRequirement>
     */
    public function plan(ProductionWorkOrder $workOrder, array $billOfMaterials): array
    {
        $orderQuantity = (float) $workOrder->quantity;
        $requirements = [];

        foreach ($billOfMaterials as $line) {
            $perUnit = (float) ($line['quantity_per_unit'] ?? 0);
            $required = round($perUnit * $orderQuantity, 3);

            if ($required <= 0) {
                // Une ligne a quantite nulle n'est pas un besoin : la garder
                // ferait echouer `materialsCovered()` sur une ligne fantome.
                continue;
            }

            $available = round((float) ($line['available'] ?? 0), 3);
            $covered = min($available, $required);

            $requirement = new ProductionMaterialRequirement([
                'company_id' => $workOrder->company_id,
                'work_order_id' => $workOrder->id,
                'material_label' => (string) $line['label'],
                'material_sku' => $line['sku'] ?? null,
                'quantity_required' => $required,
                'quantity_available' => $available,
                'quantity_covered' => $covered,
                'unit' => (string) ($line['unit'] ?? 'unit'),
            ]);

            $requirement->refreshStatus();
            $requirements[] = $requirement;
        }

        return $requirements;
    }

    /**
     * Penuries d'une liste de besoins, au format attendu par le verdict de
     * disponibilite.
     *
     * @param  iterable<ProductionMaterialRequirement>  $requirements
     * @return list<array{material: string, required: float, available: float, shortfall: float, unit: string}>
     */
    public function shortages(iterable $requirements): array
    {
        $shortages = [];

        foreach ($requirements as $requirement) {
            $shortfall = $requirement->shortfall();

            if ($shortfall <= 0) {
                continue;
            }

            $shortages[] = [
                'material' => $requirement->material_label,
                'required' => (float) $requirement->quantity_required,
                'available' => (float) $requirement->quantity_covered,
                'shortfall' => $shortfall,
                'unit' => $requirement->unit,
            ];
        }

        return $shortages;
    }
}
