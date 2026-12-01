<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonClient;

/**
 * Policy des clients — SALON-001.
 *
 * Lecture : direction, accueil, et collaborateur (il doit connaître la fiche
 * du client qu'il reçoit). Écriture : direction + accueil — un coiffeur ne
 * modifie pas le registre clients du salon.
 *
 * Aucune suppression : `archive` est une écriture, donc réservée à la
 * direction (une fiche client est une donnée personnelle, pas une ligne de
 * table à jeter).
 */
class SalonClientPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor)
            || SalonAccess::isReception($actor)
            || SalonAccess::isPractitioner($actor);
    }

    public function view(Employee $actor, SalonClient $client): bool
    {
        return $client->company_id === $actor->company_id && $this->viewAny($actor);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::isAdmin($actor) || SalonAccess::isReception($actor);
    }

    public function update(Employee $actor, SalonClient $client): bool
    {
        return $client->company_id === $actor->company_id
            && (SalonAccess::isAdmin($actor) || SalonAccess::isReception($actor));
    }

    public function delete(Employee $actor, SalonClient $client): bool
    {
        return $client->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }
}
