<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * Le salon est fermé sur la plage demandée (422).
 */
final class SalonClosedException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            'Le salon est fermé sur ce créneau. Choisissez un autre horaire.',
            422,
            'SALON_CLOSED'
        );
    }
}
