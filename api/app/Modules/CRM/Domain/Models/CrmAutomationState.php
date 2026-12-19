<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Interrupteur d'urgence des automatisations CRM par tenant (issue #5728).
 *
 * @property string $company_id
 * @property bool $enabled
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class CrmAutomationState extends Model
{
    use BelongsToCompany;

    protected $table = 'crm_automation_states';

    public $incrementing = false;

    protected $primaryKey = 'company_id';

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'enabled',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }
}
