<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Survente constatee a la confirmation d'une commande en ligne (#10165).
 *
 * Une ligne = un produit dont la quantite demandee depassait le stock
 * disponible. Le manque a ete comble par un mouvement `adjustment` automatique
 * (le stock ne peut pas etre negatif), mais la survente est desormais TRACEE
 * et consultable au lieu d'etre noyee dans le journal des mouvements.
 *
 * @property int $id
 * @property string $company_id
 * @property int|null $order_id
 * @property string|null $order_reference
 * @property int $location_id
 * @property int $product_id
 * @property string|null $product_name
 * @property string $requested_quantity
 * @property string $available_quantity
 * @property string $shortfall
 * @property string $status
 * @property string|null $note
 * @property int|null $resolved_by_user_id
 * @property \Illuminate\Support\Carbon|null $resolved_at
 */
class RetailStockOversell extends Model
{
    use BelongsToCompany;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    protected $table = 'retail_stock_oversells';

    protected $fillable = [
        'company_id',
        'order_id',
        'order_reference',
        'location_id',
        'product_id',
        'product_name',
        'requested_quantity',
        'available_quantity',
        'shortfall',
        'status',
        'note',
        'resolved_by_user_id',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'location_id' => 'integer',
            'product_id' => 'integer',
            'requested_quantity' => 'decimal:3',
            'available_quantity' => 'decimal:3',
            'shortfall' => 'decimal:3',
            'resolved_by_user_id' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
