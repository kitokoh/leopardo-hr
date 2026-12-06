<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\CheckInResult;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Journal d'un scan a l'entree (verticale EVENTS, #10286).
 *
 * ## Append-only par usage
 *
 * Une ligne = un scan, y compris les REFUS. C'est ce qui permet de repondre
 * a la question qui compte le soir d'un concert : « combien de personnes se
 * sont presentees avec un billet deja utilise ? ». Un journal qui ne garde
 * que les succes ne dit rien des tentatives de fraude.
 *
 * Aucune action ne met a jour une ligne existante : on insere.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property int|null $ticket_id
 * @property string $scanned_code
 * @property CheckInResult $result
 * @property int|null $scanned_by
 * @property Carbon $scanned_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventCheckIn extends Model
{
    use BelongsToCompany;

    protected $table = 'event_check_ins';

    protected $fillable = [
        'company_id',
        'event_id',
        'ticket_id',
        'scanned_code',
        'result',
        'scanned_by',
        'scanned_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => CheckInResult::class,
            'scanned_at' => 'datetime',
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
     * @return BelongsTo<EventTicket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(EventTicket::class, 'ticket_id');
    }
}
