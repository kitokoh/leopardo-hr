<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\TaskPriority;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tache de la checklist de production (verticale EVENTS, #10289).
 *
 * ## `is_done` et `completed_at` disent la meme chose — volontairement
 *
 * `is_done` sert au filtre SQL (index partiel), `completed_at` porte QUAND.
 * Les deux sont ecrits dans la meme action : un `is_done` sans date rendrait
 * impossible le tri « terminees cette semaine », et une date sans booleen
 * obligerait a comparer des dates nulles dans chaque requete.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $title
 * @property string|null $description
 * @property TaskPriority $priority
 * @property Carbon|null $due_at
 * @property int|null $assigned_employee_id
 * @property bool $is_done
 * @property Carbon|null $completed_at
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventTask extends Model
{
    use BelongsToCompany;

    protected $table = 'event_tasks';

    protected $fillable = [
        'company_id',
        'event_id',
        'title',
        'description',
        'priority',
        'due_at',
        'assigned_employee_id',
        'is_done',
        'completed_at',
        'position',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'priority' => 'normal',
        'is_done' => false,
        'position' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'is_done' => 'boolean',
            'position' => 'integer',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /** La tache est-elle en retard (echeance passee, non terminee) ? */
    public function isOverdue(?Carbon $at = null): bool
    {
        $at ??= now();

        return ! $this->is_done && $this->due_at !== null && $this->due_at->lt($at);
    }
}
