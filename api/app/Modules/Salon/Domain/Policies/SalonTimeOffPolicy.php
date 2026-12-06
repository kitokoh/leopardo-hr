<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonTimeOff;

/**
 * Policy des congés / indisponibilités — owner uniquement.
 */
final class SalonTimeOffPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor);
    }

    public function view(Employee $actor, SalonTimeOff $timeOff): bool
    {
        return $timeOff->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isOwner($actor);
    }

    public function update(Employee $actor, SalonTimeOff $timeOff): bool
    {
        return $timeOff->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }

    public function delete(Employee $actor, SalonTimeOff $timeOff): bool
    {
        return $timeOff->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }
}
