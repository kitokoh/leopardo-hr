<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne de bon de commande du module Retail (BC-17 RETAIL, #10161).
 *
 * `received_quantity` est cumulee par les receptions successives : c'est elle
 * qui permet une reception PARTIELLE (10 commandes, 4 recus, la commande
 * reste `partially_received` et 6 restent attendus).
 *
 * @property int $id
 * @property string $company_id
 * @property int $purchase_order_id
 * @property int $product_id
 * @property numeric-string $quantity
 * @property numeric-string $received_quantity
 * @property int $unit_price_minor
 * @property int $line_total_minor
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailPurchaseOrderItem extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_purchase_order_items';

    protected $fillable = [
        'company_id',
        'purchase_order_id',
        'product_id',
        'quantity',
        'received_quantity',
        'unit_price_minor',
        'line_total_minor',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'received_quantity' => '0.000',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'unit_price_minor' => 'integer',
            'line_total_minor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RetailPurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(RetailPurchaseOrder::class, 'purchase_order_id');
    }

    /**
     * @return BelongsTo<RetailProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(RetailProduct::class, 'product_id');
    }

    /**
     * Quantite encore attendue sur cette ligne (jamais negative).
     */
    public function outstandingQuantity(): float
    {
        return max(0.0, round((float) $this->quantity - (float) $this->received_quantity, 3));
    }
}
