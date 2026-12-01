<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\MaterialOrderStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Bon de commande de matiere (BC-42, issue #10055).
 *
 * Un bon couvre UN OU PLUSIEURS besoins matiere d'un ordre de production.
 * La reception est idempotente : un bon deja `received` ne se receptionne
 * pas deux fois, sinon la matiere double et l'atelier produit a perte.
 *
 * @property int $id
 * @property string $company_id
 * @property string $reference
 * @property int $work_order_id
 * @property int|null $supplier_id
 * @property MaterialOrderStatus $status
 * @property Carbon|null $expected_at
 * @property Carbon|null $received_at
 * @property string|null $idempotency_key
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionMaterialOrder extends Model
{
    use BelongsToCompany;

    protected $table = 'production_material_orders';

    protected $fillable = [
        'company_id',
        'reference',
        'work_order_id',
        'supplier_id',
        'status',
        'expected_at',
        'received_at',
        'idempotency_key',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => MaterialOrderStatus::class,
            'expected_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /** @return HasMany<ProductionMaterialOrderLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(ProductionMaterialOrderLine::class, 'material_order_id');
    }

    /** @return BelongsTo<ProductionWorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionWorkOrder::class, 'work_order_id');
    }

    /** @return BelongsTo<ProductionSupplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ProductionSupplier::class, 'supplier_id');
    }
}
