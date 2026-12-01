<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Rendez-vous client ↔ collaborateur ↔ prestation — SALON-001.
 *
 * Invariants (portés par `SalonAppointmentService`) :
 *   - chevauchement interdit pour un même collaborateur (409) ;
 *   - transitions bornées : requested→confirmed|cancelled ;
 *     confirmed→checked_in|cancelled|no_show ; checked_in→completed ;
 *     terminaux : completed, cancelled, no_show.
 *
 * `source` distingue un rendez-vous pris au comptoir (`staff`) d'une
 * réservation en ligne (`online`) : le salon voit d'où vient son activité.
 *
 * @property int $id
 * @property string $company_id
 * @property int $client_id
 * @property int $staff_id
 * @property int $service_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string $status
 * @property string $source
 * @property string $price
 * @property string $currency
 * @property string|null $notes
 * @property string|null $cancellation_reason
 *
 * @mixin Builder<static>
 */
class SalonAppointment extends Model
{
    use BelongsToCompany;

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CHECKED_IN = 'checked_in';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_CONFIRMED,
        self::STATUS_CHECKED_IN,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
        self::STATUS_NO_SHOW,
    ];

    public const SOURCE_STAFF = 'staff';

    public const SOURCE_ONLINE = 'online';

    protected $table = 'salon_appointments';

    protected $fillable = [
        'company_id',
        'client_id',
        'staff_id',
        'service_id',
        'starts_at',
        'ends_at',
        'status',
        'source',
        'price',
        'currency',
        'notes',
        'cancellation_reason',
    ];

    protected $casts = [
        'client_id' => 'integer',
        'staff_id' => 'integer',
        'service_id' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'price' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<SalonClient, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(SalonClient::class, 'client_id');
    }

    /**
     * @return BelongsTo<SalonStaff, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(SalonStaff::class, 'staff_id');
    }

    /**
     * @return BelongsTo<SalonService, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(SalonService::class, 'service_id');
    }
}
