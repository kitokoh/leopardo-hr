<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\VerinoxCommerce;

use App\Core\Tenant\Domain\Enums\PlatformPermission;
use App\Core\Tenant\Domain\Enums\PlatformRole;
use PHPUnit\Framework\TestCase;

final class VerinoxPlatformPermissionTest extends TestCase
{
    public function test_only_administrator_roles_receive_verinox_account_permissions_by_default(): void
    {
        self::assertTrue(PlatformRole::SuperAdmin->hasPermission(PlatformPermission::VerinoxAccountsView));
        self::assertTrue(PlatformRole::SuperAdmin->hasPermission(PlatformPermission::VerinoxAccountsManage));
        self::assertTrue(PlatformRole::Admin->hasPermission(PlatformPermission::VerinoxAccountsView));
        self::assertTrue(PlatformRole::Admin->hasPermission(PlatformPermission::VerinoxAccountsManage));

        foreach ([PlatformRole::Support, PlatformRole::Finance, PlatformRole::Ops, PlatformRole::Marketing] as $role) {
            self::assertFalse($role->hasPermission(PlatformPermission::VerinoxAccountsView), $role->value);
            self::assertFalse($role->hasPermission(PlatformPermission::VerinoxAccountsManage), $role->value);
        }
    }
}
