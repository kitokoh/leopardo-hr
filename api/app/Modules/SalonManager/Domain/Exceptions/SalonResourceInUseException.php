<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * SALON-001 — suppression bloquée : la ressource est encore utilisée
 * (prestation avec rendez-vous, collaborateur avec agenda) → 422.
 */
class SalonResourceInUseException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            'Suppression impossible : cette ressource est encore utilisée.',
            422,
            'SALON_RESOURCE_IN_USE'
        );
    }
}
