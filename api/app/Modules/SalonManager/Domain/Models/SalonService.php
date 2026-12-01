<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Prestation du salon (coupe, coloration, soin, manucure…) — SALON-001.
 *
 * Le prix et la durée sont portés par la prestation : c'est ce couple qui
 * alimente la prise de rendez-vous (fin = début + durée + battement) et la
 * tarification. Une prestation n'est jamais supprimée si elle a de
 * l'activité : elle est désactivée (`active = false`).
 *
 * @property int $id
 * @property string $company_id
 * @property string $code
 * @property string $name
 * @property string $category
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property string $price
 * @property string $currency
 * @property string|null $description
 * @property bool $active
 *
 * @mixin Builder<static>
 */
class SalonService extends Model
{
    use BelongsToCompany;

    public const CATEGORY_HAIR = 'hair';

    public const CATEGORY_BEAUTY = 'beauty';

    public const CATEGORY_CARE = 'care';

    public const CATEGORY_OTHER = 'other';

    /** @var list<string> */
    public const CATEGORIES = [
        self::CATEGORY_HAIR,
        self::CATEGORY_BEAUTY,
        self::CATEGORY_CARE,
        self::CATEGORY_OTHER,
    ];

    protected $table = 'salon_services';

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'category',
        'duration_minutes',
        'buffer_minutes',
        'price',
        'currency',
        'description',
        'active',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'buffer_minutes' => 'integer',
        'price' => 'decimal:2',
        'active' => 'boolean',
    ];

    /**
     * Durée réellement bloquée dans l'agenda (prestation + battement).
     */
    public function blockedMinutes(): int
    {
        return max(1, $this->duration_minutes + $this->buffer_minutes);
    }
}
