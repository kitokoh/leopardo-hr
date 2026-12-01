<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\ProductionTaskKind;
use App\Modules\Production\Domain\Enums\ProductionTaskStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tache d'un ordre de production (BC-42, issue #10054).
 *
 * Une tache est confiee a UN employe du tenant. `assigned_employee_id` est
 * nullable : une tache peut exister avant d'etre affectee (le decoupage
 * precede l'affectation), mais elle ne peut pas etre TERMINEE sans
 * responsable — sinon personne n'est comptable du travail fait.
 *
 * `is_required` est le seul drapeau qui influence les invariants : une
 * tache obligatoire ouverte bloque le passage en controle qualite.
 *
 * @property int $id
 * @property string $company_id
 * @property int $work_order_id
 * @property string $label
 * @property ProductionTaskKind $kind
 * @property ProductionTaskStatus $status
 * @property bool $is_required
 * @property int|null $assigned_employee_id
 * @property numeric-string|null $estimated_hours
 * @property Carbon|null $due_at
 * @property Carbon|null $completed_at
 * @property int|null $completed_by
 * @property string|null $note
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionTask extends Model
{
    use BelongsToCompany;

    protected $table = 'production_tasks';

    protected $fillable = [
        'company_id',
        'work_order_id',
        'label',
        'kind',
        'status',
        'is_required',
        'assigned_employee_id',
        'estimated_hours',
        'due_at',
        'completed_at',
        'completed_by',
        'note',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'kind' => ProductionTaskKind::class,
            'status' => ProductionTaskStatus::class,
            'is_required' => 'boolean',
            'estimated_hours' => 'decimal:2',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductionWorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionWorkOrder::class, 'work_order_id');
    }

    public function isAssignedTo(int $employeeId): bool
    {
        return $this->assigned_employee_id === $employeeId;
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}
