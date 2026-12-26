<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\Contracts;

use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxCustomerWorkspaceSnapshot;

/** Read-only customer view composed from the owning service and billing BCs. */
interface VerinoxCustomerWorkspaceReader
{
    public function read(string $customerAccountId): VerinoxCustomerWorkspaceSnapshot;
}
