<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Horaire d'ouverture — SALON-001.
 *
 * `staff_id = null` : horaires du SALON (le défaut). Une ligne avec `staff_id`
 * est une DÉROGATION pour ce collaborateur (temps partiel, jour de repos) et
 * prime sur l'horaire du salon pour le calcul des créneaux.
 *
 * @property int $id
 * @property string $company_id
 * @property int $weekday
 * @property string|null $opens_at
 * @property string|null $closes_at
 * @property bool $is_closed
 * @property int|null $staff_id
 *
 * @mixin Builder<static>
 */
class SalonOpeningHour extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_opening_hours';

    protected $fillable = [
        'company_id',
        'weekday',
        'opens_at',
        'closes_at',
        'is_closed',
        'staff_id',
    ];

    protected $casts = [
        'weekday' => 'integer',
        'is_closed' => 'boolean',
        'staff_id' => 'integer',
    ];
}
