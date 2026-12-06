<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * Transition de statut interdite (422).
 */
final class SalonInvalidTransitionException extends DomainException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct(
            "Transition de rendez-vous impossible : {$from} → {$to}.",
            422,
            'SALON_INVALID_TRANSITION'
        );
    }
}
