<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rendez-vous — cœur de la verticale.
 *
 * Invariants (portés par `SalonAppointmentService`) :
 *   - un coiffeur ne peut pas avoir deux rendez-vous ACTIFS qui se
 *     chevauchent (statuts `cancelled` et `no_show` ne bloquent pas) ;
 *   - transitions bornées : pending→confirmed|cancelled ;
 *     confirmed→completed|cancelled|no_show ; terminaux : completed,
 *     cancelled, no_show.
 *
 * `client_user_id` est nullable : une réservation publique peut être prise
 * sans compte (coordonnées saisies). Dès qu'un client connecté réserve, son
 * `user_id` est rattaché et le rendez-vous apparaît dans son espace.
 *
 * @property int $id
 * @property string $company_id
 * @property int|null $client_user_id
 * @property string $client_name
 * @property string|null $client_phone
 * @property string|null $client_email
 * @property int $service_id
 * @property int $staff_id
 * @property Carbon $start_at
 * @property Carbon $end_at
 * @property string $status
 * @property int $price_cents
 * @property string|null $notes
 * @property string $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonAppointment extends Model
{
    use BelongsToCompany;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    /** Statuts qui n'occupent plus le créneau du coiffeur. */
    public const NON_BLOCKING_STATUSES = [
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    public const CREATED_BY_CLIENT = 'client';

    public const CREATED_BY_SALON = 'salon';

    protected $table = 'salon_appointments';

    protected $fillable = [
        'company_id',
        'client_user_id',
        'client_name',
        'client_phone',
        'client_email',
        'service_id',
        'staff_id',
        'start_at',
        'end_at',
        'status',
        'price_cents',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'client_user_id' => 'integer',
        'service_id' => 'integer',
        'staff_id' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'price_cents' => 'integer',
    ];

    /** @return BelongsTo<SalonService, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(SalonService::class, 'service_id');
    }

    /** @return BelongsTo<SalonStaffMember, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(SalonStaffMember::class, 'staff_id');
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, self::NON_BLOCKING_STATUSES, true);
    }
}
