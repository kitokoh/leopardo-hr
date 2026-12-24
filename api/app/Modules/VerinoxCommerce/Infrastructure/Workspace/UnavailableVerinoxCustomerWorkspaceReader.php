<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Infrastructure\Workspace;

use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxCustomerWorkspaceSnapshot;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceCollection;

/** Fail-closed production adapter until a real provider is configured. */
final class UnavailableVerinoxCustomerWorkspaceReader implements VerinoxCustomerWorkspaceReader
{
    public function read(string $customerAccountId): VerinoxCustomerWorkspaceSnapshot
    {
        return new VerinoxCustomerWorkspaceSnapshot(
            VerinoxWorkspaceCollection::unavailable('provider_not_configured'),
            VerinoxWorkspaceCollection::unavailable('provider_not_configured'),
            VerinoxWorkspaceCollection::unavailable('billing_not_configured'),
        );
    }
}
