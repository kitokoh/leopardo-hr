<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * Le créneau demandé est déjà occupé (409).
 */
final class SalonAppointmentConflictException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ce créneau vient d’être réservé. Choisissez-en un autre.', 409, 'SALON_APPOINTMENT_CONFLICT');
    }
}
