<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Congé / indisponibilité.
 *
 * `staff_id` null = tout le salon fermé (jour férié, formation) ; renseigné =
 * seul ce coiffeur est indisponible. Les créneaux couverts ne sont jamais
 * proposés à la réservation.
 *
 * @property int $id
 * @property string $company_id
 * @property int|null $staff_id
 * @property Carbon $start_at
 * @property Carbon $end_at
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonTimeOff extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_time_off';

    protected $fillable = [
        'company_id',
        'staff_id',
        'start_at',
        'end_at',
        'reason',
    ];

    protected $casts = [
        'id' => 'integer',
        'staff_id' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];
}
