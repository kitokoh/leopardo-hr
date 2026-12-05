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
 * Reception de marchandises du module Retail (BC-17 RETAIL, #10161).
 *
 * Une reception est le document qui justifie une ENTREE de stock : elle
 * porte le fournisseur, le bon de livraison (`document_ref`) et ses lignes.
 * Les mouvements `purchase` sont crees par `RetailReceivingService` dans la
 * MEME transaction, avec `reference_type = 'retail_receiving'` et
 * `reference_id = receivings.id` — la tracabilite remonte du journal de stock
 * jusqu'au bon de livraison.
 *
 * `reference` est unique par tenant : un rejeu de la meme reception est
 * refuse par la contrainte SQL, pas par une verification applicative sujette
 * a une course.
 *
 * @property int $id
 * @property string $company_id
 * @property int $location_id
 * @property int|null $purchase_order_id
 * @property int|null $supplier_id
 * @property string $reference
 * @property string|null $document_ref
 * @property Carbon|null $received_at
 * @property string|null $note
 * @property int|null $received_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailReceiving extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_receivings';

    protected $fillable = [
        'company_id',
        'location_id',
        'purchase_order_id',
        'supplier_id',
        'reference',
        'document_ref',
        'received_at',
        'note',
        'received_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $receiving): void {
            if (empty($receiving->reference)) {
                $receiving->reference = self::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        return 'RCV-'.strtoupper(Str::random(10));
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
     * @return BelongsTo<RetailPurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(RetailPurchaseOrder::class, 'purchase_order_id');
    }

    /**
     * @return HasMany<RetailReceivingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RetailReceivingItem::class, 'receiving_id');
    }
}
