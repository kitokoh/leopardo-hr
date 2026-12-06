<?php

namespace Tests\Feature;

use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10398 — `/health/ready` ne doit pas exécuter de sonde SMTP sortante à
 * chaque appel.
 *
 * Constat mesuré : sous concurrence, les connexions SMTP sortantes de
 * `/health/ready` échouaient et produisaient des réponses non-2xx alors que la
 * base, la file et le scheduler étaient sains. Une sonde de readiness est
 * appelée à intervalle court par l'orchestrateur : elle doit rester locale et
 * bon marché.
 *
 * Correctif : le verdict mail est mis en cache 30 s sur le chemin chaud ; la
 * sonde fraîche reste disponible sur `/health/diagnostics` (super admin).
 */
class HealthReadyMailCacheTest extends TestCase
{
    use RefreshTenantDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_ready_reuses_the_cached_mail_verdict(): void
    {
        // Un verdict « mail en panne » déjà en cache : `/ready` doit le lire
        // SANS re-sonder (aucune connexion sortante), et le rapporter dégradé.
        Cache::put('health:ready:mail', [
            'ok' => false,
            'status' => 'unreachable',
            'mailer' => 'smtp',
            'error' => 'MAIL_UNREACHABLE',
        ], 30);

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'queue.default' => 'sync',
        ]);

        $response = $this->getJson('/api/v1/health/ready');

        $response->assertStatus(200);
        $response->assertJsonPath('checks.mail.status', 'unreachable');
        $response->assertJsonPath('degraded_checks', ['mail']);
        $response->assertJsonPath('failed_checks', []);
    }

    public function test_ready_contract_keys_are_preserved(): void
    {
        config(['queue.default' => 'sync']);

        $response = $this->getJson('/api/v1/health/ready');

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'checks' => ['database', 'redis', 'queue', 'scheduler', 'mail'],
            'failed_checks',
            'degraded_checks',
            'timestamp',
        ]);
    }

    public function test_diagnostics_requires_a_super_admin(): void
    {
        $response = $this->getJson('/api/v1/health/diagnostics');

        $response->assertStatus(403);
    }

    public function test_diagnostics_runs_a_fresh_mail_probe_for_super_admin(): void
    {
        $superAdmin = new SuperAdmin([
            'name' => 'Platform Admin',
            'email' => 'admin-diag-'.Str::random(12).'@leopardo.test',
        ]);
        $superAdmin->forceFill(['password_hash' => Hash::make('password123')])->save();
        Sanctum::actingAs($superAdmin, ['*'], 'super_admin_api');

        config(['mail.default' => 'log', 'queue.default' => 'sync']);

        $response = $this->getJson('/api/v1/health/diagnostics');

        $response->assertOk();
        $response->assertJsonStructure(['status', 'checks' => ['mail'], 'timestamp']);
        $response->assertJsonPath('checks.mail.status', 'skipped');
    }
}
