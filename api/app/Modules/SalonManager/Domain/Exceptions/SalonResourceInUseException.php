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
            __('errors.SALON_RESOURCE_IN_USE'),
            422,
            'SALON_RESOURCE_IN_USE'
        );
    }
}
