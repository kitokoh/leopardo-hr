<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Exceptions;

use App\Exceptions\DomainException;

/**
 * SALON-001 — la solution SalonManager n'est pas active sur le tenant
 * (fail-closed : routes inaccessibles tant que le flag est désactivé).
 */
class SalonSolutionInactiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            'La solution SalonManager n\'est pas active pour ce tenant.',
            403,
            'SALON_SOLUTION_INACTIVE'
        );
    }
}
