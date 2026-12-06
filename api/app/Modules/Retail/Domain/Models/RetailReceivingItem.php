<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne de reception du module Retail (BC-17 RETAIL, #10161).
 *
 * `movement_id` pointe le mouvement de stock genere : c'est le lien entre le
 * document de reception et le journal append-only. Il est nullable parce
 * qu'une ligne peut etre enregistree sans mouvement si le produit est
 * introuvable — mais le service refuse ce cas, donc en pratique il est
 * toujours renseigne.
 *
 * @property int $id
 * @property string $company_id
 * @property int $receiving_id
 * @property int $product_id
 * @property numeric-string $quantity
 * @property int|null $unit_cost_minor
 * @property int|null $movement_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailReceivingItem extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_receiving_items';

    protected $fillable = [
        'company_id',
        'receiving_id',
        'product_id',
        'quantity',
        'unit_cost_minor',
        'movement_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost_minor' => 'integer',
            'movement_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RetailReceiving, $this>
     */
    public function receiving(): BelongsTo
    {
        return $this->belongsTo(RetailReceiving::class, 'receiving_id');
    }

    /**
     * @return BelongsTo<RetailProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(RetailProduct::class, 'product_id');
    }
}
