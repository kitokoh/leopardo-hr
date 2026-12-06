<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Type de billet d'un evenement (verticale EVENTS, #10285).
 *
 * ## `sold_count` est un compteur de RESERVATION, pas de vente
 *
 * Le stock est decremente a la creation de la commande (statut `pending`
 * compris) : sans cela, deux acheteurs peuvent payer la meme derniere place.
 * Une commande annulee rend les places (`sold_count` decremente). Le nom
 * `sold_count` est conserve pour la lisibilite metier, mais il compte les
 * places OCCUPEES.
 *
 * ## `quota` null = illimite
 *
 * Un evenement gratuit en entree libre n'a pas de quota. `null` est donc une
 * valeur metier, pas une donnee manquante — d'ou le `?int` et non un `0`
 * qui signifierait « complet ».
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $name
 * @property string|null $description
 * @property int $price_minor
 * @property string $currency
 * @property int|null $quota
 * @property int $sold_count
 * @property int $max_per_order
 * @property int $min_per_order
 * @property Carbon|null $sales_start_at
 * @property Carbon|null $sales_end_at
 * @property bool $is_active
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventTicketType extends Model
{
    use BelongsToCompany;

    protected $table = 'event_ticket_types';

    protected $fillable = [
        'company_id',
        'event_id',
        'name',
        'description',
        'price_minor',
        'currency',
        'quota',
        'sold_count',
        'max_per_order',
        'min_per_order',
        'sales_start_at',
        'sales_end_at',
        'is_active',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'price_minor' => 0,
        'currency' => 'EUR',
        'sold_count' => 0,
        'max_per_order' => 10,
        'min_per_order' => 1,
        'is_active' => true,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'quota' => 'integer',
            'sold_count' => 'integer',
            'max_per_order' => 'integer',
            'min_per_order' => 'integer',
            'is_active' => 'boolean',
            'position' => 'integer',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /** Places restantes sur ce type (null = illimite). */
    public function remaining(): ?int
    {
        if ($this->quota === null) {
            return null;
        }

        return max(0, $this->quota - $this->sold_count);
    }

    public function isFree(): bool
    {
        return $this->price_minor <= 0;
    }

    /** La fenetre de vente est-elle ouverte a cet instant ? */
    public function isOnSale(?Carbon $at = null): bool
    {
        $at ??= now();

        if (! $this->is_active) {
            return false;
        }

        if ($this->sales_start_at !== null && $at->lt($this->sales_start_at)) {
            return false;
        }

        return $this->sales_end_at === null || $at->lte($this->sales_end_at);
    }
}
