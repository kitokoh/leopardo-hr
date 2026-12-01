<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonService;

/**
 * Policy des prestations — SALON-001.
 *
 * Lecture : tout membre du salon (un collaborateur doit connaître les
 * prestations qu'il exécute). Écriture : direction uniquement — un tarif est
 * une décision de gérance, jamais une décision de comptoir.
 */
class SalonServicePolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor)
            || SalonAccess::isPractitioner($actor)
            || SalonAccess::isReception($actor);
    }

    public function view(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && $this->viewAny($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor);
    }

    public function update(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }

    public function delete(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }
}
