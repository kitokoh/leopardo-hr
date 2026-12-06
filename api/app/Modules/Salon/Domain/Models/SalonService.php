<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Prestation du salon (coupe, couleur, brushing…) — durée et prix.
 *
 * `duration_min` pilote la génération des créneaux : un rendez-vous occupe
 * exactement la durée de sa prestation.
 *
 * @property int $id
 * @property string $company_id
 * @property string $name
 * @property string|null $description
 * @property int $duration_min
 * @property int $price_cents
 * @property bool $active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonService extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_services';

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'duration_min',
        'price_cents',
        'active',
        'sort_order',
    ];

    protected $casts = [
        'id' => 'integer',
        'duration_min' => 'integer',
        'price_cents' => 'integer',
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
