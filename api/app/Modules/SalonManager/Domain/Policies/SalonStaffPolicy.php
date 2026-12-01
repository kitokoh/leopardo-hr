<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonStaff;

/**
 * Policy des collaborateurs — SALON-001.
 *
 * Lecture : tout membre du salon (savoir qui travaille quand est nécessaire
 * pour comprendre l'agenda). Écriture : direction uniquement.
 */
class SalonStaffPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor)
            || SalonAccess::isPractitioner($actor)
            || SalonAccess::isReception($actor);
    }

    public function view(Employee $actor, SalonStaff $staff): bool
    {
        return $staff->company_id === $actor->company_id && $this->viewAny($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor);
    }

    public function update(Employee $actor, SalonStaff $staff): bool
    {
        return $staff->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }

    public function delete(Employee $actor, SalonStaff $staff): bool
    {
        return $staff->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }
}
