<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonAppointment;

/**
 * Policy des rendez-vous — deny-by-default.
 *
 * - owner / staff : voient et gèrent TOUS les rendez-vous du salon ;
 * - client : voit et modifie UNIQUEMENT les siens (`client_user_id`) ;
 * - cross-tenant : refus systématique (fail-closed).
 */
final class SalonAppointmentPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor) || SalonAccess::isClient($actor);
    }

    public function view(Employee $actor, SalonAppointment $appointment): bool
    {
        if ($appointment->company_id !== $actor->company_id) {
            return false;
        }

        return SalonAccess::managesSalon($actor) || $this->owns($actor, $appointment);
    }

    public function create(Employee $actor): bool
    {
        return SalonAccess::managesSalon($actor) || SalonAccess::isClient($actor);
    }

    public function update(Employee $actor, SalonAppointment $appointment): bool
    {
        if ($appointment->company_id !== $actor->company_id) {
            return false;
        }

        return SalonAccess::managesSalon($actor) || $this->owns($actor, $appointment);
    }

    public function delete(Employee $actor, SalonAppointment $appointment): bool
    {
        return $appointment->company_id === $actor->company_id && SalonAccess::managesSalon($actor);
    }

    private function owns(Employee $actor, SalonAppointment $appointment): bool
    {
        return $appointment->client_user_id !== null
            && (int) $appointment->client_user_id === (int) $actor->id;
    }
}
