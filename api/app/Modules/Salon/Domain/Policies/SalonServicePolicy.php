<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonService;

/**
 * Policy des prestations.
 *
 * Lecture : tout membre du salon (owner/staff) et la clientèle (la vitrine
 * publique passe par un contrôleur dédié, sans policy). Écriture : owner et
 * staff — un coiffeur peut tenir le catalogue à jour.
 */
final class SalonServicePolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor);
    }

    public function view(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor);
    }

    public function update(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    public function delete(Employee $actor, SalonService $service): bool
    {
        return $service->company_id === $actor->company_id && SalonAccess::isOwner($actor);
    }
}
