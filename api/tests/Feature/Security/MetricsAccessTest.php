<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * GET /api/v1/metrics exposes platform-wide internals (PHP/Laravel versions,
 * cache/queue/db drivers, tenant and employee counts) — it must not be
 * served anonymously. See issue #1466.
 */
class MetricsAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ensure the platform-wide super_admins table exists without running
        // migrate:fresh (which would wipe the shared test database mid-suite).
        if (! Schema::hasTable('super_admins')) {
            Schema::create('super_admins', function ($table) {
                $table->increments('id');
                $table->string('name', 100);
                $table->string('email', 150)->unique();
                $table->string('password_hash', 255);
                $table->string('status', 20)->default('active');
                $table->string('platform_role', 32)->default('super_admin');
                $table->string('two_fa_secret', 32)->nullable();
                $table->timestampTz('last_login_at')->nullable();
                $table->timestampTz('created_at')->nullable();
            });
        }
    }

    /** @test */
    public function metrics_requires_authentication(): void
    {
        $this->getJson('/api/v1/metrics')->assertUnauthorized();
    }

    /** @test */
    public function metrics_requires_super_admin(): void
    {
        $superAdmin = new SuperAdmin([
            'name' => 'Platform Admin',
            'email' => fake()->unique()->safeEmail(),
        ]);
        $superAdmin->forceFill(['password_hash' => Hash::make('password123')])->save();

        Sanctum::actingAs($superAdmin, ['*'], 'super_admin_api');

        $this->getJson('/api/v1/metrics')->assertOk();
    }

    /** @test */
    public function health_remains_public_for_render_healthchecks(): void
    {
        // Render deploy hooks consume /api/v1/health — never protect it.
        $this->getJson('/api/v1/health')->assertOk();
    }

    /** @test */
    public function metrics_is_rate_limited_per_super_admin(): void
    {
        // #4694 : même authentifié, GET /metrics est borné (anti-scraping /
        // anti-fingerprinting des versions internes).
        config(['security.rate_limits.metrics_per_minute' => 2]);

        $superAdmin = new SuperAdmin([
            'name' => 'Platform Admin 2',
            'email' => fake()->unique()->safeEmail(),
        ]);
        $superAdmin->forceFill(['password_hash' => Hash::make('password123')])->save();

        Sanctum::actingAs($superAdmin, ['*'], 'super_admin_api');

        $this->getJson('/api/v1/metrics')->assertOk();
        $this->getJson('/api/v1/metrics')->assertOk();
        $this->getJson('/api/v1/metrics')->assertStatus(429);
    }
}
