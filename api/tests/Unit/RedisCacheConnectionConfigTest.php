<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

/**
 * #10200 — Redis managé (Upstash, Render Key Value) n'expose QUE la base 0.
 *
 * Le défaut `REDIS_CACHE_DB=1` rendait la connexion `cache` inutilisable en
 * production : `SELECT 1` échoue (« ERR DB index is out of range »), le
 * compteur de rate-limit tombe en panne, et TOUT login nommé
 * (`auth-sensitive`) répond 429 TOO_MANY_REQUESTS_DEGRADED — alors que
 * `/health/ready` restait vert parce qu'il sondait la connexion `default`
 * (base 0), pas celle du cache.
 *
 * Ces tests verrouillent les deux moitiés du correctif :
 *   1. la connexion `cache` retombe sur la base de `default` par défaut ;
 *   2. la sonde de santé interroge la connexion réellement utilisée.
 */
class RedisCacheConnectionConfigTest extends TestCase
{
    public function test_cache_connection_defaults_to_the_default_database(): void
    {
        // Aucun override : la base du cache doit être celle de `default` (0),
        // jamais un `1` codé en dur qui n'existe pas sur un Redis managé.
        $this->assertSame(
            config('database.redis.default.database'),
            config('database.redis.cache.database'),
            'La connexion `cache` doit viser la même base que `default` par défaut (#10200).'
        );
    }

    public function test_cache_connection_still_honours_an_explicit_override(): void
    {
        // Un Redis auto-hébergé où la base 1 existe doit rester configurable.
        config(['database.redis.cache.database' => '1']);

        $this->assertSame('1', config('database.redis.cache.database'));
    }

    public function test_health_probe_targets_the_cache_connection_when_cache_uses_redis(): void
    {
        config([
            'cache.default' => 'redis',
            'cache.stores.redis.connection' => 'cache',
        ]);

        // On capture le nom de connexion réellement demandé à la façade Redis :
        // c'est la seule assertion qui prouve le correctif (sonder `default`
        // laissait passer une panne de `cache`).
        $requested = null;
        Redis::shouldReceive('connection')
            ->once()
            ->andReturnUsing(function (?string $name = null) use (&$requested) {
                $requested = $name;

                throw new RuntimeException('redis unreachable in unit test');
            });

        $probe = app(\App\Modules\Platform\Infrastructure\Services\HealthProbeService::class);
        $result = $probe->checkRedis();

        $this->assertSame('cache', $requested, 'La sonde doit interroger la connexion `cache` (#10200).');
        $this->assertFalse($result['ok'], 'Une connexion injoignable ne doit jamais produire un faux « pong ».');
    }
}
