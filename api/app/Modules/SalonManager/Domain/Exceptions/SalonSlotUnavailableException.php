<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * SALON-001 — le créneau demandé est hors des horaires d'ouverture du salon
 * ou du collaborateur (422). Distinct d'un conflit d'agenda (409) : ici le
 * salon est fermé, il n'y a pas de rendez-vous à déplacer.
 */
class SalonSlotUnavailableException extends DomainException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? __('errors.SALON_SLOT_UNAVAILABLE'), 422, 'SALON_SLOT_UNAVAILABLE');
    }
}
