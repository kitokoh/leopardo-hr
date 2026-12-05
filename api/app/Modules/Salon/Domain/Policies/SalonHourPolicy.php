<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonHour;

/**
 * Policy des horaires d'ouverture — owner uniquement (réglages du salon).
 */
final class SalonHourPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor);
    }

    public function view(Employee $actor, SalonHour $hour): bool
    {
        return $hour->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isOwner($actor);
    }

    public function update(Employee $actor, SalonHour $hour): bool
    {
        return $hour->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }

    public function delete(Employee $actor, SalonHour $hour): bool
    {
        return $hour->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }
}
