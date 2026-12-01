<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonOpeningHour;

/**
 * Policy des horaires — SALON-001.
 *
 * Lecture : tout membre du salon. Écriture : direction uniquement — les
 * horaires déterminent ce que le public peut réserver, c'est une décision de
 * gérance.
 */
class SalonOpeningHourPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor)
            || SalonAccess::isPractitioner($actor)
            || SalonAccess::isReception($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor);
    }

    public function update(Employee $actor, SalonOpeningHour $hour): bool
    {
        return $hour->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }

    public function delete(Employee $actor, SalonOpeningHour $hour): bool
    {
        return $hour->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }
}
