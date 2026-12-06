<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Support\TicketSigner;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Billet emis (verticale EVENTS, #10285).
 *
 * ## Un billet par place
 *
 * Une commande de 3 places produit 3 lignes `event_tickets`, chacune avec
 * son propre code. C'est ce qui rend le controle d'entree possible : un
 * groupe de 3 peut arriver separe, et un billet perdu n'invalide pas les
 * deux autres.
 *
 * ## Le code est signe, pas seulement stocke
 *
 * `TicketSigner` produit la charge QR (`code.signature`). La signature est
 * verifiee AVANT toute lecture en base : un code fabrique n'atteint jamais
 * la requete. Voir `TicketSigner` pour la justification.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property int $order_id
 * @property int $ticket_type_id
 * @property string $code
 * @property string|null $holder_name
 * @property string $status
 * @property Carbon|null $checked_in_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventTicket extends Model
{
    use BelongsToCompany;

    protected $table = 'event_tickets';

    protected $fillable = [
        'company_id',
        'event_id',
        'order_id',
        'ticket_type_id',
        'code',
        'holder_name',
        'status',
        'checked_in_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'valid',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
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
     * @return BelongsTo<EventTicketOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(EventTicketOrder::class, 'order_id');
    }

    /**
     * @return BelongsTo<EventTicketType, $this>
     */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(EventTicketType::class, 'ticket_type_id');
    }

    /** Charge QR a imprimer / afficher (`code.signature`). */
    public function qrPayload(): string
    {
        return TicketSigner::payload($this->code, (int) $this->event_id);
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }
}
