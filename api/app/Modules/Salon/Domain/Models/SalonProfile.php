<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Profil d'un utilisateur dans le tenant salon.
 *
 * `user_id` référence l'identité de la plateforme, `user_type` dit laquelle :
 *   - `employee` : un membre de l'équipe (guard `sanctum`, table `employees`) ;
 *   - `user`     : un client (guard `user_api`, table `users`).
 *
 * Le rôle détermine la surface accessible :
 *   - `owner`  : gérant, accès complet ;
 *   - `staff`  : coiffeur, agenda + clients + prestations ;
 *   - `client` : clientèle, ses rendez-vous et son profil uniquement.
 *
 * Le premier compte créé dans un salon devient `owner` ; une personne dont
 * l'e-mail figure dans `salon_staff_invites` devient `staff` ; tout autre
 * compte est `client`.
 *
 * @property int $id
 * @property string $company_id
 * @property int $user_id
 * @property string $user_type
 * @property string $role
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonProfile extends Model
{
    use BelongsToCompany;

    public const ROLE_OWNER = 'owner';

    public const ROLE_STAFF = 'staff';

    public const ROLE_CLIENT = 'client';

    /** @var list<string> */
    public const ROLES = [self::ROLE_OWNER, self::ROLE_STAFF, self::ROLE_CLIENT];

    public const USER_TYPE_EMPLOYEE = 'employee';

    public const USER_TYPE_USER = 'user';

    protected $table = 'salon_profiles';

    protected $fillable = [
        'company_id',
        'user_id',
        'user_type',
        'role',
        'full_name',
        'phone',
        'notes',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
    ];

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    /** Le salon (owner ou staff) peut-il ouvrir l'espace salon ? */
    public function canManageSalon(): bool
    {
        return $this->isOwner() || $this->isStaff();
    }
}
