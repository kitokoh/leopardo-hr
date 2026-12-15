<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\DTOs;

/** Minimal customer-account access descriptor owned by the Verinox Commerce BC. */
final class VerinoxAccountAccess
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $role,
    ) {}
}
