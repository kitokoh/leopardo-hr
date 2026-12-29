<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Tenant\Domain\Enums\PlatformRole;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesMvpSchema;
use Tests\TestCase;

/**
 * @covers \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxCommercialSettingsController
 */
final class PlatformVerinoxCommercialSettingsTest extends TestCase
{
    use CreatesMvpSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMvpSchema();
        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.platform_settings (
    key varchar(120) PRIMARY KEY,
    value jsonb NOT NULL,
    description varchar(255) NULL,
    updated_by bigint NULL,
    created_at timestamp(0) with time zone NULL,
    updated_at timestamp(0) with time zone NULL
)
SQL);
        DB::table('platform_settings')->delete();
    }

    protected function tearDown(): void
    {
        DB::table('platform_settings')->delete();
        parent::tearDown();
    }

    private function actingAsSuperAdmin(PlatformRole $role = PlatformRole::SuperAdmin): SuperAdmin
    {
        $admin = new SuperAdmin(['name' => 'Verinox Admin', 'email' => 'verinox-admin@example.test']);
        $admin->forceFill([
            'password_hash' => Hash::make('Fictitious.Qa.Password#93'),
            'platform_role' => $role->value,
        ])->save();
        auth()->forgetGuards();
        Sanctum::actingAs($admin, ['*'], 'super_admin_api');

        return $admin;
    }

    public function test_super_admin_reads_the_informed_policy_and_closed_checkout_defaults(): void
    {
        $this->actingAsSuperAdmin();

        $this->getJson('/api/v1/admin/platform/verinox/commercial-settings')
            ->assertOk()
            ->assertJsonPath('data.settings_available', true)
            ->assertJsonPath('data.policy.free_months', 12)
            ->assertJsonPath('data.policy.renewal_interval_months', 12)
            ->assertJsonPath('data.policy.renewal_requires_customer_consent', true)
            ->assertJsonPath('data.policy.automatic_charge', false)
            ->assertJsonPath('data.policy.hosted_lifetime_available', false)
            ->assertJsonPath('data.policy.currency', 'TRY')
            ->assertJsonPath('data.offer.seller_country_code', 'TR')
            ->assertJsonPath('data.offer.selected_gateway', 'iyzico')
            ->assertJsonPath('data.offer.annual_price_minor', null)
            ->assertJsonPath('data.checkout_enabled', false)
            ->assertJsonPath('data.checkout_blocker', 'checkout_integration_not_delivered');
    }

    public function test_super_admin_can_save_commercial_details_without_opening_checkout(): void
    {
        $admin = $this->actingAsSuperAdmin();

        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', [
            'seller_legal_name' => 'Atacan Cengiz - Verinox Bilişim Hizmetleri',
            'seller_country_code' => 'TR',
            'annual_price_minor' => 120000,
            'tax_policy_confirmed' => true,
        ])->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.current.annual_price_minor', 120000);

        $this->getJson('/api/v1/admin/platform/verinox/commercial-settings')
            ->assertOk()
            ->assertJsonPath('data.commercial_setup_complete', true)
            ->assertJsonPath('data.checkout_enabled', false);

        $log = AuditLog::query()->where('action', 'verinox.commercial_settings.updated')->first();
        self::assertNotNull($log);
        self::assertNull($log->company_id);
        self::assertSame($admin->getKey(), $log->metadata['actor_super_admin_id'] ?? null);
        self::assertSame(120000, $log->new_values['annual_price_minor'] ?? null);
    }

    public function test_same_settings_are_idempotent_and_checkout_cannot_be_enabled_by_request(): void
    {
        $this->actingAsSuperAdmin();
        $payload = [
            'seller_legal_name' => 'Atacan Cengiz - Verinox Bilişim Hizmetleri',
            'seller_country_code' => 'TR',
            'annual_price_minor' => 120000,
            'tax_policy_confirmed' => true,
            'checkout_enabled' => true,
        ];

        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', $payload)
            ->assertOk()->assertJsonPath('data.changed', true);
        $auditCount = AuditLog::query()->where('action', 'verinox.commercial_settings.updated')->count();

        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', $payload)
            ->assertOk()->assertJsonPath('data.changed', false);
        self::assertSame($auditCount, AuditLog::query()->where('action', 'verinox.commercial_settings.updated')->count());
        $this->getJson('/api/v1/admin/platform/verinox/commercial-settings')
            ->assertOk()->assertJsonPath('data.checkout_enabled', false);
    }

    public function test_invalid_commercial_values_are_rejected_without_persistence(): void
    {
        $this->actingAsSuperAdmin();

        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', [
            'seller_legal_name' => 'Valid seller',
            'seller_country_code' => 'tur',
            'annual_price_minor' => 0,
            'tax_policy_confirmed' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['seller_country_code', 'annual_price_minor']);

        self::assertSame(0, DB::table('platform_settings')->count());
    }

    public function test_anonymous_caller_cannot_read_or_write_commercial_settings(): void
    {
        auth()->forgetGuards();
        $this->getJson('/api/v1/admin/platform/verinox/commercial-settings')->assertUnauthorized();
        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', [
            'seller_legal_name' => 'Valid seller',
            'seller_country_code' => 'TR',
            'annual_price_minor' => 120000,
            'tax_policy_confirmed' => true,
        ])->assertUnauthorized();
        self::assertSame(0, DB::table('platform_settings')->count());
    }

    public function test_platform_role_without_settings_manage_cannot_read_or_write_commercial_settings(): void
    {
        $this->actingAsSuperAdmin(PlatformRole::Support);

        $this->getJson('/api/v1/admin/platform/verinox/commercial-settings')->assertForbidden();
        $this->putJson('/api/v1/admin/platform/verinox/commercial-settings', [
            'seller_legal_name' => 'Valid seller',
            'seller_country_code' => 'TR',
            'annual_price_minor' => 120000,
            'tax_policy_confirmed' => true,
        ])->assertForbidden();

        self::assertSame(0, DB::table('platform_settings')->count());
    }
}
