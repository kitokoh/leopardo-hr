<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;

/**
 * Policy des rendez-vous — SALON-001.
 *
 * Deny-by-default : direction et accueil gèrent TOUS les rendez-vous ; un
 * collaborateur voit et fait avancer UNIQUEMENT les siens (staff_id = sa fiche
 * active) et ne peut PAS en créer (le créneau se prend au comptoir ou en
 * ligne). Cross-tenant → refus.
 */
class SalonAppointmentPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return $this->manages($actor) || SalonAccess::isPractitioner($actor);
    }

    public function view(Employee $actor, SalonAppointment $appointment): bool
    {
        if ($appointment->company_id !== $actor->company_id) {
            return false;
        }

        return $this->manages($actor) || $this->owns($actor, $appointment);
    }

    public function create(Employee $actor): bool
    {
        return $this->manages($actor);
    }

    public function update(Employee $actor, SalonAppointment $appointment): bool
    {
        if ($appointment->company_id !== $actor->company_id) {
            return false;
        }

        return $this->manages($actor) || $this->owns($actor, $appointment);
    }

    public function delete(Employee $actor, SalonAppointment $appointment): bool
    {
        return $appointment->company_id === $actor->company_id && $this->manages($actor);
    }

    private function manages(Employee $actor): bool
    {
        return SalonAccess::managesAgenda($actor);
    }

    private function owns(Employee $actor, SalonAppointment $appointment): bool
    {
        $staffId = SalonAccess::staffId($actor);

        return $staffId !== null && $appointment->staff_id === $staffId;
    }
}
