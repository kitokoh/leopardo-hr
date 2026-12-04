<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Bon de commande fournisseur du module Retail (BC-17 RETAIL, #10161).
 *
 * Cycle : `draft` -> `ordered` -> (`partially_received` ->) `received`, ou
 * `cancelled`. La reference est generee (`PO-…`) si absente a la creation ;
 * elle est unique par tenant (contrainte SQL), ce qui rend la creation
 * idempotente en cas de rejeu.
 *
 * @property int $id
 * @property string $company_id
 * @property int $location_id
 * @property int $supplier_id
 * @property string $reference
 * @property string $status
 * @property Carbon|null $expected_at
 * @property Carbon|null $received_at
 * @property int|null $total_minor
 * @property string $currency
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailPurchaseOrder extends Model
{
    use BelongsToCompany;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ORDERED = 'ordered';

    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'retail_purchase_orders';

    protected $fillable = [
        'company_id',
        'location_id',
        'supplier_id',
        'reference',
        'status',
        'expected_at',
        'received_at',
        'total_minor',
        'currency',
        'note',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_at' => 'datetime',
            'received_at' => 'datetime',
            'total_minor' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (empty($order->reference)) {
                $order->reference = self::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        return 'PO-'.strtoupper(Str::random(10));
    }

    /**
     * @return BelongsTo<RetailLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(RetailLocation::class, 'location_id');
    }

    /**
     * @return BelongsTo<RetailSupplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(RetailSupplier::class, 'supplier_id');
    }

    /**
     * @return HasMany<RetailPurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RetailPurchaseOrderItem::class, 'purchase_order_id');
    }

    /**
     * @return HasMany<RetailReceiving, $this>
     */
    public function receivings(): HasMany
    {
        return $this->hasMany(RetailReceiving::class, 'purchase_order_id');
    }

    /**
     * Une commande peut-elle encore recevoir de la marchandise ?
     */
    public function isReceivable(): bool
    {
        return in_array($this->status, [
            self::STATUS_ORDERED,
            self::STATUS_PARTIALLY_RECEIVED,
        ], true);
    }
}
