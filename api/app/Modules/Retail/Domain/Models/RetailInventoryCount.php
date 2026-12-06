<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Session de comptage d'inventaire du module Retail (BC-17 RETAIL, #10161).
 *
 * Cycle `draft` -> `submitted` -> `approved`. L'approbation applique les
 * ecarts au stock (mouvements `adjustment` via `RetailStockService`) et exige
 * une justification pour chaque ecart non nul — meme invariant que
 * `RestaurantInventoryCountService` (#6203).
 *
 * @property int $id
 * @property string $company_id
 * @property int $location_id
 * @property Carbon|null $counted_at
 * @property string $status
 * @property int|null $counted_by_user_id
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailInventoryCount extends Model
{
    use BelongsToCompany;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    protected $table = 'retail_inventory_counts';

    protected $fillable = [
        'company_id',
        'location_id',
        'counted_at',
        'status',
        'counted_by_user_id',
        'approved_by',
        'approved_at',
        'note',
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
            'counted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<RetailLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(RetailLocation::class, 'location_id');
    }

    /**
     * @return HasMany<RetailInventoryCountItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RetailInventoryCountItem::class, 'count_id');
    }
}
