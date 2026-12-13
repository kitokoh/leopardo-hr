<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Enums;

/** Roles currently exposed to Verinox customer accounts. */
enum VerinoxCustomerAccountRole: string
{
    case Owner = 'owner';
    case Member = 'member';
}
