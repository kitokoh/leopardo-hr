<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\Contracts;

use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceResult;

/** The result must identify the account in the source, independently of the requested ID. */
interface VerinoxWorkspaceSource
{
    public function read(string $customerAccountId): VerinoxWorkspaceResult;
}
