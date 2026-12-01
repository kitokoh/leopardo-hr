<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * SALON-001 — chevauchement d'agenda : deux rendez-vous actifs du même
 * collaborateur ne peuvent pas se recouvrir (409).
 */
class SalonAppointmentConflictException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            'Un autre rendez-vous de ce collaborateur chevauche ce créneau.',
            409,
            'SALON_APPOINTMENT_CONFLICT'
        );
    }
}
