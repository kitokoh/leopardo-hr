<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne de budget d'un evenement (verticale EVENTS, #10289).
 *
 * ## `planned` et `actual` sont deux colonnes, pas une
 *
 * Un budget se pilote par l'ECART : ce qui etait prevu contre ce qui est
 * reellement engage. Une seule colonne « montant » obligerait a ecraser la
 * prevision des qu'une facture arrive, et l'organisateur perdrait la seule
 * information qui lui permet de decider.
 *
 * Les deux montants sont des entiers de centimes, jamais des flottants.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $label
 * @property BudgetCategory $category
 * @property int $planned_minor
 * @property int $actual_minor
 * @property string $currency
 * @property int|null $vendor_id
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventBudgetLine extends Model
{
    use BelongsToCompany;

    protected $table = 'event_budget_lines';

    protected $fillable = [
        'company_id',
        'event_id',
        'label',
        'category',
        'planned_minor',
        'actual_minor',
        'currency',
        'vendor_id',
        'notes',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'category' => 'other',
        'planned_minor' => 0,
        'actual_minor' => 0,
        'currency' => 'EUR',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => BudgetCategory::class,
            'planned_minor' => 'integer',
            'actual_minor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /** Ecart prevu - reel (positif = sous le budget). */
    public function varianceMinor(): int
    {
        return $this->planned_minor - $this->actual_minor;
    }
}
