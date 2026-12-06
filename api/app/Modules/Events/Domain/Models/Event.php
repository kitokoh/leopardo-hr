<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketingMode;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Evenement d'un tenant (verticale EVENTS, #10284).
 *
 * ## Le slug n'existe qu'a la publication
 *
 * `slug` est nullable : un brouillon n'a pas d'adresse publique. Le slug est
 * genere a la publication (titre lisible + suffixe aleatoire) et conserve
 * ensuite — republier ne change pas l'URL deja partagee.
 *
 * ## Les compteurs ne sont pas stockes ici
 *
 * `sold_count` vit sur le TYPE de billet (c'est lui qui porte le quota), et
 * la recette se calcule depuis les commandes payees. Dupliquer un total sur
 * l'evenement creerait deux verites qui divergent au premier remboursement.
 *
 * @property int $id
 * @property string $company_id
 * @property string|null $slug
 * @property string $title
 * @property EventType $type
 * @property TicketingMode $ticketing_mode
 * @property string|null $description
 * @property string|null $program
 * @property string|null $venue_name
 * @property string|null $venue_address
 * @property string|null $city
 * @property string|null $country
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property string $timezone
 * @property int|null $capacity
 * @property string $currency
 * @property string|null $cover_image_path
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property EventStatus $status
 * @property bool $rsvp_public
 * @property Carbon|null $published_at
 * @property Carbon|null $archived_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class Event extends Model
{
    use BelongsToCompany;

    protected $table = 'events';

    protected $fillable = [
        'company_id',
        'slug',
        'title',
        'type',
        'ticketing_mode',
        'description',
        'program',
        'venue_name',
        'venue_address',
        'city',
        'country',
        'starts_at',
        'ends_at',
        'timezone',
        'capacity',
        'currency',
        'cover_image_path',
        'contact_email',
        'contact_phone',
        'status',
        'rsvp_public',
        'published_at',
        'archived_at',
        'created_by',
    ];

    /**
     * Defauts hydrates en memoire.
     *
     * Eloquent ne lit JAMAIS les `default()` SQL (lecon #8396) : sans ces
     * valeurs, `$event->status->value` sur un modele fraichement cree leve
     * « Attempt to read property on null » -> 500 a la creation.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'other',
        'ticketing_mode' => 'ticket',
        'status' => 'draft',
        'currency' => 'EUR',
        'timezone' => 'UTC',
        'rsvp_public' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'ticketing_mode' => TicketingMode::class,
            'status' => EventStatus::class,
            'capacity' => 'integer',
            'rsvp_public' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<EventTicketType, $this>
     */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(EventTicketType::class, 'event_id');
    }

    /**
     * @return HasMany<EventTicketOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(EventTicketOrder::class, 'event_id');
    }

    /**
     * @return HasMany<EventTicket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class, 'event_id');
    }

    /**
     * @return HasMany<EventGuest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(EventGuest::class, 'event_id');
    }

    /**
     * @return HasMany<EventTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class, 'event_id');
    }

    /**
     * @return HasMany<EventBudgetLine, $this>
     */
    public function budgetLines(): HasMany
    {
        return $this->hasMany(EventBudgetLine::class, 'event_id');
    }

    /**
     * @return HasMany<EventVendor, $this>
     */
    public function vendors(): HasMany
    {
        return $this->hasMany(EventVendor::class, 'event_id');
    }

    /**
     * @return HasMany<EventCheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(EventCheckIn::class, 'event_id');
    }

    /** L'evenement est-il dans le passe ? (fin ou, a defaut, debut) */
    public function isPast(?Carbon $at = null): bool
    {
        $at ??= now();
        $reference = $this->ends_at ?? $this->starts_at;

        return $reference !== null && $reference->lt($at);
    }

    /** Places restantes sur l'ensemble des types de billets (null = illimite). */
    public function remainingSeats(): ?int
    {
        $types = $this->ticketTypes()->where('is_active', true)->get();

        if ($types->isEmpty()) {
            return $this->capacity;
        }

        $remaining = 0;
        $unlimited = false;

        foreach ($types as $type) {
            if ($type->quota === null) {
                $unlimited = true;

                continue;
            }

            $remaining += max(0, $type->quota - $type->sold_count);
        }

        if ($unlimited) {
            return $this->capacity;
        }

        return $this->capacity !== null
            ? min($remaining, $this->capacity)
            : $remaining;
    }

    /** Recette encaissee (commandes payees), en centimes. */
    public function revenueMinor(): int
    {
        return (int) $this->orders()
            ->where('status', 'paid')
            ->sum('total_minor');
    }
}
