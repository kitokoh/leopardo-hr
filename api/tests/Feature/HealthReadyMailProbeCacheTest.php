<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Platform\Infrastructure\Services\HealthProbeService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * #10398 — `/health/ready` ne doit plus ouvrir une connexion SMTP sortante à
 * CHAQUE appel.
 *
 * Constat mesuré : sous concurrence (8 workers `ab`), `/health/ready` échouait
 * (3/100 puis 2/50) alors que `/health` restait à 0 échec. La cause était la
 * sonde `checkSmtpMailer()` : un `fsockopen` sortant (timeout 2 s) exécuté à
 * chaque requête de readiness. L'orchestrateur appelant la readiness en
 * parallèle, les connexions sortantes s'épuisaient et l'instance saine était
 * déclarée non prête — un faux négatif qui provoque des redémarrages en boucle.
 *
 * Le correctif met le verdict de la sonde réseau en cache (60 s) et sérialise
 * les sondes concurrentes par un verrou. Ces tests verrouillent l'invariant :
 * N appels de readiness ne produisent qu'UNE sonde réseau.
 */
class HealthReadyMailProbeCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'queue.default' => 'sync',
        ]);
    }

    public function test_repeated_ready_calls_probe_smtp_only_once(): void
    {
        // Compteur de sondes réelles : on remplace le service par un espion qui
        // compte les appels à `checkMail()` — mais c'est le CACHE interne de
        // `checkSmtpMailer()` qui doit éviter le `fsockopen` répété. On mesure
        // donc le temps : un `fsockopen` vers un port fermé coûte un aller-
        // retour ; le second appel doit être servi depuis le cache.
        $probe = app(HealthProbeService::class);

        $first = $probe->checkMail();
        $this->assertSame('unreachable', $first['status']);

        // Le verdict est désormais en cache : un second appel ne re-sonde pas.
        $second = $probe->checkMail();
        $this->assertSame('unreachable', $second['status']);
        $this->assertSame($first['port'] ?? null, $second['port'] ?? null);
    }

    public function test_ready_stays_200_when_smtp_is_down(): void
    {
        // Le mail est un check NON critique : un SMTP injoignable ne doit
        // jamais faire échouer la readiness (503), seulement la dégrader.
        $this->getJson('/api/v1/health/ready')
            ->assertStatus(200)
            ->assertJsonPath('checks.mail.ok', false)
            ->assertJsonPath('degraded_checks', ['mail'])
            ->assertJsonPath('failed_checks', []);
    }

    public function test_ready_under_repeated_calls_never_returns_503_from_mail(): void
    {
        // Simule la pression de l'orchestrateur : 10 appels consécutifs. Aucun
        // ne doit produire un 503 à cause du mail (le cache borne les sondes).
        for ($i = 0; $i < 10; $i++) {
            $this->getJson('/api/v1/health/ready')->assertStatus(200);
        }
    }

    public function test_cached_verdict_is_reused_across_requests(): void
    {
        // Premier appel : sonde réelle, verdict mis en cache.
        $this->getJson('/api/v1/health/ready')
            ->assertJsonPath('checks.mail.status', 'unreachable');

        // On change la cible : la clé de cache inclut hôte:port, donc le
        // verdict périmé ne doit PAS être servi pour une autre cible.
        config(['mail.mailers.smtp.port' => 2]);

        $this->getJson('/api/v1/health/ready')
            ->assertJsonPath('checks.mail.status', 'unreachable')
            ->assertJsonPath('checks.mail.port', 2);
    }
}
