<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\GuestRsvpStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Invite d'un evenement (verticale EVENTS, #10290).
 *
 * ## `rsvp_token` plutot que l'id dans le lien
 *
 * Un lien de reponse `/evenements/{slug}/rsvp/{id}` rendrait la liste des
 * invites enumerable : il suffirait d'incrementer l'id pour repondre a la
 * place de quelqu'un. Le jeton est opaque (32 octets aleatoires) et unique
 * par tenant ; un jeton inconnu repond 404 uniforme.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $group_label
 * @property int $seats
 * @property GuestRsvpStatus $rsvp_status
 * @property string|null $notes
 * @property string|null $rsvp_token
 * @property Carbon|null $responded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventGuest extends Model
{
    use BelongsToCompany;

    protected $table = 'event_guests';

    protected $fillable = [
        'company_id',
        'event_id',
        'name',
        'email',
        'phone',
        'group_label',
        'seats',
        'rsvp_status',
        'notes',
        'rsvp_token',
        'responded_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'seats' => 1,
        'rsvp_status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rsvp_status' => GuestRsvpStatus::class,
            'seats' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
