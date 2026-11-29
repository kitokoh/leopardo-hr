<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Atelier de production (BC-42, issue #10057).
 *
 * L'atelier est l'unite de PERIMETRE : un producteur voit les ordres de ses
 * ateliers, pas ceux des autres. C'est ce qui repond a « gerer la production
 * de SES differentes commandes » sans lui donner la vue de toute l'usine.
 *
 * @property int $id
 * @property string $company_id
 * @property string $name
 * @property string|null $code
 * @property string|null $location
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionWorkshop extends Model
{
    use BelongsToCompany;

    protected $table = 'production_workshops';

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'location',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
