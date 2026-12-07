<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Platform\Infrastructure\Services\HealthProbeService;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

/**
 * #10398 — `/health/ready` ne doit pas ouvrir une connexion SMTP sortante à
 * CHAQUE appel.
 *
 * ## Le défaut mesuré
 *
 * `GET /api/v1/health/ready` exécutait `checkMail()` à chaque requête, et
 * `checkMail()` fait un `tcp connect` vers l'hôte SMTP (ou une résolution DNS
 * du domaine expéditeur). Sous concurrence (100 requêtes / 10 concurrents),
 * 3 réponses étaient non-2xx alors que la base, la file et le scheduler
 * étaient sains : la sonde de readiness tombait à cause d'une dépendance
 * EXTERNE et non critique.
 *
 * ## Ce que ce test verrouille
 *
 * Le contrat observable, pas l'implémentation : sur N appels consécutifs de
 * `/ready`, la sonde mail n'est exécutée qu'UNE fois (mémorisée), et le
 * payload garde ses clés (`checks`, `failed_checks`, `degraded_checks`).
 *
 * Le test remplace `checkMail()` par un espion : si le cache est retiré un
 * jour, le compteur passe à N et le test échoue — c'est exactement la
 * régression qu'on veut empêcher.
 */
class HealthReadyMailCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_ready_probes_mail_once_across_repeated_calls(): void
    {
        $calls = 0;

        $spy = Mockery::mock(HealthProbeService::class)->makePartial();
        $spy->shouldReceive('checkMail')
            ->andReturnUsing(function () use (&$calls): array {
                $calls++;

                return ['ok' => true, 'status' => 'reachable', 'mailer' => 'smtp'];
            });

        $this->app->instance(HealthProbeService::class, $spy);

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/v1/health/ready')->assertOk();
        }

        $this->assertSame(
            1,
            $calls,
            'La sonde mail doit être mémorisée : 5 appels de /ready ne doivent '
            .'produire qu\'une connexion sortante (#10398).',
        );
    }

    public function test_ready_payload_keeps_its_contract(): void
    {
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

    public function test_a_failing_mail_probe_degrades_but_never_fails_readiness(): void
    {
        $spy = Mockery::mock(HealthProbeService::class)->makePartial();
        $spy->shouldReceive('checkMail')
            ->andReturn(['ok' => false, 'status' => 'unreachable', 'mailer' => 'smtp']);

        $this->app->instance(HealthProbeService::class, $spy);

        $response = $this->getJson('/api/v1/health/ready');

        // Le mail est NON critique : un mailer muet ne doit jamais faire
        // redémarrer une instance saine (#7385).
        $response->assertOk();
        $response->assertJson(['status' => 'degraded']);
        $response->assertJsonPath('degraded_checks', ['mail']);
        $response->assertJsonPath('failed_checks', []);
    }
}
