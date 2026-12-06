<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne de comptage d'inventaire du module Retail (BC-17 RETAIL, #10161).
 *
 * `expected_qty` est figee a la creation de la session (snapshot du stock au
 * moment du comptage) : c'est ce qui rend l'ecart calculable meme si des
 * ventes ont lieu pendant le comptage. `variance_qty = counted - expected`.
 *
 * @property int $id
 * @property string $company_id
 * @property int $count_id
 * @property int $product_id
 * @property numeric-string|null $expected_qty
 * @property numeric-string|null $counted_qty
 * @property numeric-string|null $variance_qty
 * @property string|null $reason_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailInventoryCountItem extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_inventory_count_items';

    protected $fillable = [
        'company_id',
        'count_id',
        'product_id',
        'expected_qty',
        'counted_qty',
        'variance_qty',
        'reason_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_qty' => 'decimal:3',
            'counted_qty' => 'decimal:3',
            'variance_qty' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<RetailInventoryCount, $this>
     */
    public function count(): BelongsTo
    {
        return $this->belongsTo(RetailInventoryCount::class, 'count_id');
    }

    /**
     * @return BelongsTo<RetailProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(RetailProduct::class, 'product_id');
    }

    /**
     * L'ecart est-il non nul (a 3 decimales) ?
     */
    public function hasVariance(): bool
    {
        return $this->variance_qty !== null
            && abs((float) $this->variance_qty) >= 0.0005;
    }
}
