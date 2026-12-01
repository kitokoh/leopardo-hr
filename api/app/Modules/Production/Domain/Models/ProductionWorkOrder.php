<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\ValueObjects\ProductionStateMachine;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ordre de production (BC-42 PRODUCTION, issue #10051).
 *
 * Agregat racine : il porte l'invariant « une seule production active par
 * commande » et le statut qui pilote tout le parcours.
 *
 * `progress_*` sont des COLONNES CALCULEES par `recalculateProgress()`, pas
 * des compteurs incrementes a la main. Un compteur incremente finit toujours
 * par mentir (une tache supprimee, un rejeu, une annulation) ; un recalcul
 * depuis les taches ne peut pas deriver. Le cout est negligeable : une
 * gamme fait quelques dizaines de lignes.
 *
 * @property int $id
 * @property string $company_id
 * @property string $reference
 * @property int|null $order_request_id
 * @property int|null $workshop_id
 * @property int|null $product_id
 * @property string $product_label
 * @property numeric-string $quantity
 * @property WorkOrderStatus $status
 * @property int $required_tasks_total
 * @property int $required_tasks_done
 * @property Carbon|null $due_at
 * @property Carbon|null $started_at
 * @property Carbon|null $released_at
 * @property Carbon|null $delivered_at
 * @property string|null $cancellation_reason
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionWorkOrder extends Model
{
    use BelongsToCompany;

    protected $table = 'production_work_orders';

    protected $fillable = [
        'company_id',
        'reference',
        'order_request_id',
        'workshop_id',
        'product_id',
        'product_label',
        'quantity',
        'status',
        'due_at',
        'started_at',
        'released_at',
        'delivered_at',
        'cancellation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkOrderStatus::class,
            'quantity' => 'decimal:3',
            'required_tasks_total' => 'integer',
            'required_tasks_done' => 'integer',
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'released_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** @return HasMany<ProductionTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProductionTask::class, 'work_order_id');
    }

    /** @return HasMany<ProductionMaterialRequirement, $this> */
    public function materialRequirements(): HasMany
    {
        return $this->hasMany(ProductionMaterialRequirement::class, 'work_order_id');
    }

    /** @return HasMany<ProductionQualityCheck, $this> */
    public function qualityChecks(): HasMany
    {
        return $this->hasMany(ProductionQualityCheck::class, 'work_order_id');
    }

    /** @return BelongsTo<ProductionOrderRequest, $this> */
    public function orderRequest(): BelongsTo
    {
        return $this->belongsTo(ProductionOrderRequest::class, 'order_request_id');
    }

    /**
     * Applique une transition d'etat, ou refuse.
     *
     * Le statut est ecrit en memoire ; l'appelant sauvegarde. On ne sauve
     * pas ici pour que l'appelant puisse faire transition + horodatage +
     * evenement dans UNE transaction.
     *
     * @throws ProductionException
     */
    public function transitionTo(WorkOrderStatus $to, ?ProductionStateMachine $machine = null): self
    {
        $machine ??= new ProductionStateMachine;
        $this->status = $machine->transition($this->status, $to);

        if ($to === WorkOrderStatus::IN_PROGRESS && $this->started_at === null) {
            $this->started_at = now();
        }

        if ($to === WorkOrderStatus::RELEASED) {
            $this->released_at = now();
        }

        if ($to === WorkOrderStatus::DELIVERED) {
            $this->delivered_at = now();
        }

        return $this;
    }

    /**
     * Recalcule l'avancement depuis les taches reelles.
     *
     * Seules les taches OBLIGATOIRES comptent : une tache optionnelle non
     * faite ne doit pas empecher une sortie de production, sinon l'atelier
     * finit par marquer « obligatoire » partout pour ne plus y penser.
     */
    public function recalculateProgress(): self
    {
        $required = $this->tasks()->where('is_required', true)->where('status', '!=', 'cancelled');

        $this->required_tasks_total = (clone $required)->count();
        $this->required_tasks_done = (clone $required)->where('status', 'done')->count();

        return $this;
    }

    /** Nombre de taches obligatoires encore ouvertes. */
    public function remainingRequiredTasks(): int
    {
        return max(0, $this->required_tasks_total - $this->required_tasks_done);
    }

    /** Toutes les taches obligatoires sont-elles terminees ? */
    public function requiredTasksComplete(): bool
    {
        return $this->remainingRequiredTasks() === 0;
    }

    /** Tous les besoins matiere sont-ils couverts ? */
    public function materialsCovered(): bool
    {
        return ! $this->materialRequirements()->where('status', '!=', 'covered')->exists();
    }

    /** Existe-t-il un controle qualite conforme ? */
    public function hasPassedQualityCheck(): bool
    {
        return $this->qualityChecks()->where('result', 'passed')->exists();
    }

    /** Avancement en pourcentage entier, pour l'affichage mobile. */
    public function progressPercent(): int
    {
        // `required_tasks_total` peut etre `null` sur une instance qui vient
        // d'etre creee et dont les colonnes calculees n'ont pas encore ete
        // rechargees : `null === 0` est faux, et la division levait une
        // DivisionByZeroError (500 sur la creation d'un ordre). On caste
        // avant de comparer.
        $total = (int) $this->required_tasks_total;

        if ($total === 0) {
            return 0;
        }

        return (int) floor(((int) $this->required_tasks_done / $total) * 100);
    }
}
