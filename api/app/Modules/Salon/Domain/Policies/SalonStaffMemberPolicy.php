<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonStaffMember;

/**
 * Policy de l'équipe (coiffeurs).
 *
 * Lecture : owner + staff. Écriture : owner uniquement — un coiffeur ne
 * modifie pas la composition de l'équipe.
 */
final class SalonStaffMemberPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor);
    }

    public function view(Employee $actor, SalonStaffMember $member): bool
    {
        return $member->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isOwner($actor);
    }

    public function update(Employee $actor, SalonStaffMember $member): bool
    {
        return $member->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }

    public function delete(Employee $actor, SalonStaffMember $member): bool
    {
        return $member->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }
}
