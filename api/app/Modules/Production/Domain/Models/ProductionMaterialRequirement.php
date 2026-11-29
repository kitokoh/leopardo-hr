<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\MaterialRequirementStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Besoin de matiere d'un ordre de production (BC-42, issues #10052/#10055).
 *
 * C'est la ligne qui relie la gamme au stock et au fournisseur. Elle porte
 * TROIS quantites, et c'est deliberé :
 *
 *  - `quantity_required` : ce que la gamme exige ;
 *  - `quantity_available` : ce que le stock couvrait au moment du calcul ;
 *  - `quantity_covered`   : ce qui est effectivement acquis (stock + receptions).
 *
 * Les confondre en un seul champ rend impossible de repondre a « pourquoi
 * cette production est-elle bloquee ? » apres une reception partielle.
 *
 * @property int $id
 * @property string $company_id
 * @property int $work_order_id
 * @property string $material_label
 * @property string|null $material_sku
 * @property numeric-string $quantity_required
 * @property numeric-string $quantity_available
 * @property numeric-string $quantity_covered
 * @property string $unit
 * @property MaterialRequirementStatus $status
 * @property int|null $material_order_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionMaterialRequirement extends Model
{
    use BelongsToCompany;

    protected $table = 'production_material_requirements';

    protected $fillable = [
        'company_id',
        'work_order_id',
        'material_label',
        'material_sku',
        'quantity_required',
        'quantity_available',
        'quantity_covered',
        'unit',
        'status',
        'material_order_id',
    ];

    protected function casts(): array
    {
        return [
            'quantity_required' => 'decimal:3',
            'quantity_available' => 'decimal:3',
            'quantity_covered' => 'decimal:3',
            'status' => MaterialRequirementStatus::class,
        ];
    }

    /** @return BelongsTo<ProductionWorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionWorkOrder::class, 'work_order_id');
    }

    /** Quantite encore manquante (jamais negative). */
    public function shortfall(): float
    {
        return max(0.0, (float) $this->quantity_required - (float) $this->quantity_covered);
    }

    /**
     * Recalcule le statut depuis les quantites.
     *
     * Regle : `covered` des que la quantite couverte atteint le besoin ;
     * `partially_covered` si quelque chose est arrive sans suffire ;
     * `ordered` si un bon existe mais rien n'est encore arrive ;
     * `missing` sinon.
     */
    public function refreshStatus(): self
    {
        $required = (float) $this->quantity_required;
        $covered = (float) $this->quantity_covered;

        $this->status = match (true) {
            $covered >= $required && $required > 0 => MaterialRequirementStatus::COVERED,
            $covered > 0 => MaterialRequirementStatus::PARTIALLY_COVERED,
            $this->material_order_id !== null => MaterialRequirementStatus::ORDERED,
            default => MaterialRequirementStatus::MISSING,
        };

        return $this;
    }
}
