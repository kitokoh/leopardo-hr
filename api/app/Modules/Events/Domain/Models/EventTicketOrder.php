<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\TicketOrderStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Commande de billets (verticale EVENTS, #10285).
 *
 * ## `idempotency_key` est unique PAR TENANT
 *
 * Un client qui rejoue sa requete (double clic, retry reseau) doit obtenir
 * la MEME commande, pas deux commandes et deux decrements de stock. La
 * contrainte est portee par la base (`unique(company_id, idempotency_key)`)
 * et non seulement par l'action : deux requetes concurrentes peuvent passer
 * la verification applicative en meme temps, seule la base tranche.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $reference
 * @property string $buyer_name
 * @property string|null $buyer_email
 * @property string|null $buyer_phone
 * @property int $total_minor
 * @property string $currency
 * @property TicketOrderStatus $status
 * @property string $payment_method
 * @property string|null $idempotency_key
 * @property string|null $notes
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventTicketOrder extends Model
{
    use BelongsToCompany;

    protected $table = 'event_ticket_orders';

    protected $fillable = [
        'company_id',
        'event_id',
        'reference',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'total_minor',
        'currency',
        'status',
        'payment_method',
        'idempotency_key',
        'notes',
        'paid_at',
        'cancelled_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_minor' => 0,
        'currency' => 'EUR',
        'status' => 'pending',
        'payment_method' => 'free',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketOrderStatus::class,
            'total_minor' => 'integer',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * @return HasMany<EventTicket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class, 'order_id');
    }

    public function isPaid(): bool
    {
        return $this->status === TicketOrderStatus::PAID;
    }
}
