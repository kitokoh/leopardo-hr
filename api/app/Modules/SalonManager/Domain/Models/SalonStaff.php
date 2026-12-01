<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Collaborateur du salon (coiffeur, esthéticienne, assistant) — SALON-001.
 *
 * `employee_id` est FACULTATIF : un salon peut planifier un prestataire qui
 * n'a pas de compte dans l'application. Le lien, quand il existe, sert au
 * RBAC (`SalonAccess::isPractitioner`) : un collaborateur ne voit que SON
 * agenda.
 *
 * @property int $id
 * @property string $company_id
 * @property int|null $employee_id
 * @property string $display_name
 * @property string $role
 * @property string|null $color
 * @property string|null $phone
 * @property bool $active
 *
 * @mixin Builder<static>
 */
class SalonStaff extends Model
{
    use BelongsToCompany;

    public const ROLE_MANAGER = 'manager';

    public const ROLE_STYLIST = 'stylist';

    public const ROLE_ESTHETICIAN = 'esthetician';

    public const ROLE_ASSISTANT = 'assistant';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_MANAGER,
        self::ROLE_STYLIST,
        self::ROLE_ESTHETICIAN,
        self::ROLE_ASSISTANT,
    ];

    protected $table = 'salon_staff';

    protected $fillable = [
        'company_id',
        'employee_id',
        'display_name',
        'role',
        'color',
        'phone',
        'active',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'active' => 'boolean',
    ];
}
