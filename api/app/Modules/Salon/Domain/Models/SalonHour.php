<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Horaires d'ouverture du salon — une ligne par jour de la semaine.
 *
 * `weekday` suit la convention ISO-8601 (1 = lundi … 7 = dimanche).
 * `open_min` / `close_min` sont des minutes depuis minuit (ex. 540 = 09:00),
 * ce qui rend les comparaisons de créneaux triviales et sans fuseau.
 *
 * @property int $id
 * @property string $company_id
 * @property int $weekday
 * @property int $open_min
 * @property int $close_min
 * @property bool $closed
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonHour extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_hours';

    protected $fillable = [
        'company_id',
        'weekday',
        'open_min',
        'close_min',
        'closed',
    ];

    protected $casts = [
        'id' => 'integer',
        'weekday' => 'integer',
        'open_min' => 'integer',
        'close_min' => 'integer',
        'closed' => 'boolean',
    ];
}
