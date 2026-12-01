<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne d'un bon de commande matiere (BC-42, issue #10055).
 *
 * `material_requirement_id` relie la ligne au besoin qu'elle sert : c'est
 * ce lien qui permet, a la reception, de couvrir LE bon besoin et pas un
 * autre. Sans lui, une reception de tissu couvrirait du fil.
 *
 * @property int $id
 * @property string $company_id
 * @property int $material_order_id
 * @property int|null $material_requirement_id
 * @property string $material_label
 * @property numeric-string $quantity
 * @property string $unit
 * @property int|null $unit_cost_minor
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionMaterialOrderLine extends Model
{
    use BelongsToCompany;

    protected $table = 'production_material_order_lines';

    protected $fillable = [
        'company_id',
        'material_order_id',
        'material_requirement_id',
        'material_label',
        'quantity',
        'unit',
        'unit_cost_minor',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductionMaterialOrder, $this> */
    public function materialOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionMaterialOrder::class, 'material_order_id');
    }
}
