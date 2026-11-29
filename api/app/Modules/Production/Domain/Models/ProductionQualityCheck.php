<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Modules\Production\Domain\Enums\QualityCheckResult;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Controle qualite d'un ordre de production (BC-42, issue #10056).
 *
 * Journal APPEND-ONLY : un controle ne se modifie pas, il se rejoue. Un
 * verdict qu'on peut reecrire apres coup ne prouve rien — c'est la meme
 * doctrine que le journal de stock Retail (#9293).
 *
 * `rejected_quantity` porte le rebut : un controle non conforme renvoie la
 * production en atelier, mais la quantite cassee doit etre connue, sinon on
 * livre un compte faux.
 *
 * @property int $id
 * @property string $company_id
 * @property int $work_order_id
 * @property QualityCheckResult $result
 * @property numeric-string $checked_quantity
 * @property numeric-string $rejected_quantity
 * @property string|null $defect_reason
 * @property int|null $checked_by
 * @property Carbon|null $checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionQualityCheck extends Model
{
    use BelongsToCompany;

    protected $table = 'production_quality_checks';

    protected $fillable = [
        'company_id',
        'work_order_id',
        'result',
        'checked_quantity',
        'rejected_quantity',
        'defect_reason',
        'checked_by',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => QualityCheckResult::class,
            'checked_quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProductionWorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionWorkOrder::class, 'work_order_id');
    }
}
