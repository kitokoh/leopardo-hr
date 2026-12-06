<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Access;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Auth\Domain\Models\User;
use App\Modules\Salon\Domain\Models\SalonProfile;

/**
 * Résolution du rôle d'un acteur dans le tenant salon.
 *
 * Deux identités coexistent dans la plateforme :
 *   - `Employee` (guard `sanctum`) : l'équipe du salon — owner / staff.
 *     Son `company_id` EST le tenant.
 *   - `User` (guard `user_api`) : la clientèle — client. Un compte public
 *     n'appartient à aucun tenant : le salon est résolu par son slug, et
 *     c'est ce `companyId` qui est passé explicitement.
 *
 * Le rôle vit dans `salon_profiles`, discriminé par `user_type`. Un acteur
 * sans profil salon n'a AUCUN droit sur la verticale (deny-by-default).
 */
final class SalonAccess
{
    public static function profileFor(Employee|User $actor, ?string $companyId = null): ?SalonProfile
    {
        $type = $actor instanceof Employee
            ? SalonProfile::USER_TYPE_EMPLOYEE
            : SalonProfile::USER_TYPE_USER;

        $tenantId = $actor instanceof Employee ? $actor->company_id : $companyId;

        if ($tenantId === null || $tenantId === '') {
            return null;
        }

        /** @var SalonProfile|null $profile */
        $profile = SalonProfile::query()
            ->where('company_id', $tenantId)
            ->where('user_type', $type)
            ->where('user_id', $actor->id)
            ->first();

        return $profile;
    }

    public static function isOwner(Employee|User $actor, ?string $companyId = null): bool
    {
        return self::profileFor($actor, $companyId)?->isOwner() ?? false;
    }

    public static function isStaff(Employee|User $actor, ?string $companyId = null): bool
    {
        return self::profileFor($actor, $companyId)?->isStaff() ?? false;
    }

    public static function isClient(Employee|User $actor, ?string $companyId = null): bool
    {
        return self::profileFor($actor, $companyId)?->isClient() ?? false;
    }

    /** Membre du salon (owner ou staff) : accès à l'espace salon. */
    public static function managesSalon(Employee|User $actor, ?string $companyId = null): bool
    {
        return self::profileFor($actor, $companyId)?->canManageSalon() ?? false;
    }
}
