<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Invitation d'un membre de l'équipe.
 *
 * Aucun e-mail n'est envoyé (la plateforme n'a pas de capacité e-mail) :
 * l'invitation est un enregistrement en base. Quand une personne s'inscrit
 * avec cette adresse, son profil reçoit le rôle `staff` au lieu de `client`.
 *
 * @property int $id
 * @property string $company_id
 * @property string $email
 * @property string $name
 * @property string $role
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonStaffInvite extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_staff_invites';

    protected $fillable = [
        'company_id',
        'email',
        'name',
        'role',
        'accepted_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'accepted_at' => 'datetime',
    ];
}
