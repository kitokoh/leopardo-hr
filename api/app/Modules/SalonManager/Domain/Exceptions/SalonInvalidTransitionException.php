<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * SALON-001 — transition de statut hors machine à états (422).
 */
class SalonInvalidTransitionException extends DomainException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(
            __('errors.SALON_INVALID_TRANSITION')." ({$from} → {$to})",
            422,
            'SALON_INVALID_TRANSITION'
        );
    }
}
