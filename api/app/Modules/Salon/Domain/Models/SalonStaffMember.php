<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Coiffeur de l'équipe.
 *
 * `user_id` est nullable : un coiffeur peut exister dans l'agenda sans avoir
 * de compte (le salon saisit ses rendez-vous), et le rattachement se fait
 * quand la personne accepte son invitation d'équipe.
 *
 * @property int $id
 * @property string $company_id
 * @property int|null $user_id
 * @property string $name
 * @property string|null $title
 * @property string|null $bio
 * @property string $color
 * @property bool $active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonStaffMember extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_staff_members';

    protected $fillable = [
        'company_id',
        'user_id',
        'name',
        'title',
        'bio',
        'color',
        'active',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'active' => 'boolean',
    ];

    /** @return HasMany<SalonAppointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(SalonAppointment::class, 'staff_id');
    }
}
