<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * La solution `salon` n'est pas activée pour ce tenant (403, fail-closed).
 */
final class SalonSolutionInactiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            'La solution Salon n’est pas activée pour cette entreprise.',
            403,
            'SALON_SOLUTION_INACTIVE'
        );
    }
}
