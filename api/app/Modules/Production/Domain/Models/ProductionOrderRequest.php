<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\OrderRequestSource;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Demande de commande sur mesure (BC-42 PRODUCTION, issue #10053).
 *
 * C'est le point d'entree du parcours : une demande arrive, on decide
 * ensuite si elle part du stock ou ouvre une production. La demande est
 * volontairement SEPAREE de l'ordre de production :
 *
 *  - une demande publique ne doit pas pouvoir ouvrir une fabrication
 *    (n'importe qui remplirait l'atelier) ;
 *  - une demande peut etre refusee sans laisser d'ordre orphelin ;
 *  - une demande peut etre servie depuis le stock, sans production du tout.
 *
 * `idempotency_key` est unique par tenant : un rejeu reseau (mobile en zone
 * blanche, double clic) ne cree pas deux demandes.
 *
 * @property int $id
 * @property string $company_id
 * @property string $reference
 * @property OrderRequestSource $source
 * @property int|null $product_id
 * @property string $product_label
 * @property numeric-string $quantity
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property string|null $customer_email
 * @property string|null $delivery_address
 * @property string|null $delivery_city
 * @property string $delivery_type
 * @property string|null $notes
 * @property string $status
 * @property string|null $idempotency_key
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionOrderRequest extends Model
{
    use BelongsToCompany;

    public const STATUS_RECEIVED = 'received';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_FULFILLED_FROM_STOCK = 'fulfilled_from_stock';

    protected $table = 'production_order_requests';

    protected $fillable = [
        'company_id',
        'reference',
        'source',
        'product_id',
        'product_label',
        'quantity',
        'customer_name',
        'customer_phone',
        'customer_email',
        'delivery_address',
        'delivery_city',
        'delivery_type',
        'notes',
        'status',
        'idempotency_key',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'source' => OrderRequestSource::class,
            'quantity' => 'decimal:3',
            'product_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /** @return HasMany<ProductionWorkOrder, $this> */
    public function workOrders(): HasMany
    {
        return $this->hasMany(ProductionWorkOrder::class, 'order_request_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_RECEIVED;
    }
}
