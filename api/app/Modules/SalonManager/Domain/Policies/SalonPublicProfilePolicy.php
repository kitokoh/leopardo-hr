<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;

/**
 * Policy de la vitrine publique — SALON-001.
 *
 * Lecture : tout membre du salon (le comptoir vérifie ce qui est publié).
 * Écriture : direction uniquement — publier le salon et ouvrir la réservation
 * en ligne engage l'entreprise.
 */
class SalonPublicProfilePolicy
{
    public function view(Employee $actor, SalonPublicProfile $profile): bool
    {
        return $profile->company_id === $actor->company_id
            && (SalonAccess::isAdmin($actor)
                || SalonAccess::isPractitioner($actor)
                || SalonAccess::isReception($actor));
    }

    public function update(Employee $actor, SalonPublicProfile $profile): bool
    {
        return $profile->company_id === $actor->company_id && SalonAccess::isAdmin($actor);
    }
}
