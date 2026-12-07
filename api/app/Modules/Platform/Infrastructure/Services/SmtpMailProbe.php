<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Sonde SMTP de `/health/ready` (#10398), extraite de `HealthProbeService`.
 *
 * ## Pourquoi une classe a part
 *
 * `HealthProbeService` portait huit sondes d'infrastructure et depassait le
 * budget de couplage (`context-coupling-report.py --check` : fichiers > 25 Ko).
 * La sonde SMTP est la seule qui ouvre une connexion SORTANTE et qui porte un
 * cache et un verrou : c'est une responsabilite autonome, testable seule.
 *
 * ## Ce qu'elle garantit
 *
 *  - le verdict reseau est mis en cache 60 s (cle = hote:port, donc un
 *    redeploiement ne sert pas un verdict perime) ;
 *  - un verrou court fait qu'un seul worker sonde, les autres recoivent
 *    `probing` sans attendre : la readiness n'est jamais ralentie par le mail ;
 *  - le mail reste un check NON critique : SMTP HS => `degraded`, jamais 503.
 */
class SmtpMailProbe
{
    /**
     * #7385 — delai maximal du `tcp connect` de la sonde mail. Court :
     * `/health/ready` est interroge par la supervision, il ne doit pas
     * transformer une panne SMTP en lenteur d'endpoint.
     */
    private const MAIL_CONNECT_TIMEOUT_SECONDS = 2;

    /**
     * #10398 — duree de mise en cache d'une sonde RESEAU (mail).
     *
     * 60 s est le bon compromis : une panne SMTP reelle est detectee en moins
     * d'une minute, et le nombre de connexions sortantes est borne a ~1/min
     * quel que soit le trafic de sondage.
     */
    private const NETWORK_PROBE_CACHE_SECONDS = 60;

    /**
     * #10398 — cle de cache de la sonde mail. Inclut la cible pour qu'un
     * changement de `MAIL_HOST`/`MAIL_PORT` (redeploiement) ne serve pas un
     * verdict perime.
     */
    private const MAIL_PROBE_CACHE_KEY = 'health:probe:mail';

    /**
     * Sonde SMTP : `tcp connect` court vers `MAIL_HOST:MAIL_PORT`.
     *
     * @return array{ok: bool, status: string, mailer: string, port?: int, latency_ms?: int, error?: string}
     */
    public function check(string $mailer): array
    {
        $host = $this->stringConfigValue(config('mail.mailers.smtp.host'));

        if ($host === '') {
            return ['ok' => false, 'status' => 'misconfigured', 'mailer' => $mailer, 'error' => 'MAIL_HOST_MISSING'];
        }

        $port = (int) config('mail.mailers.smtp.port', 587);

        $cacheKey = self::MAIL_PROBE_CACHE_KEY.':'.sha1($host.':'.$port);

        // Sonde d'INFRASTRUCTURE : la cle ne contient que hote:port SMTP, aucune
        // donnee tenant, et le verdict est identique pour tous les tenants.
        // tenant-cache:shared (#8058)
        /** @var array{ok: bool, status: string, mailer: string, port?: int, latency_ms?: int, error?: string}|null $cached */
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        // tenant-cache:shared — verrou global de la sonde, pas de donnee tenant (#8058).
        // Verrou court : sous concurrence, un seul worker sonde, les autres
        // recoivent un verdict `probing` NON bloquant plutot que d'attendre :
        // la readiness ne doit jamais etre ralentie par la sonde mail.
        $lock = Cache::lock($cacheKey.':lock', 5);

        if (! $lock->get()) {
            return [
                'ok' => true,
                'status' => 'probing',
                'mailer' => $mailer,
                'port' => $port,
            ];
        }

        try {
            // Re-verifier apres acquisition : un autre worker a pu remplir le
            // cache entre notre `get()` et le verrou.
            // tenant-cache:shared — relecture de la meme cle d'infrastructure (#8058).
            /** @var array{ok: bool, status: string, mailer: string, port?: int, latency_ms?: int, error?: string}|null $cached */
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                return $cached;
            }

            $result = $this->probe($mailer, $host, $port);

            // tenant-cache:shared — verdict reseau global, sans donnee tenant (#8058).
            Cache::put($cacheKey, $result, self::NETWORK_PROBE_CACHE_SECONDS);

            return $result;
        } finally {
            $lock->release();
        }
    }

    /**
     * #10398 — le `tcp connect` reel, isole pour etre mis en cache par `check()`.
     *
     * @return array{ok: bool, status: string, mailer: string, port?: int, latency_ms?: int, error?: string}
     */
    private function probe(string $mailer, string $host, int $port): array
    {
        $start = microtime(true);

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($host, $port, $errno, $errstr, self::MAIL_CONNECT_TIMEOUT_SECONDS);

        if ($socket === false) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'mailer' => $mailer,
                'port' => $port,
                'error' => $errno !== 0 ? (string) $errno : 'CONNECT_FAILED',
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
            ];
        }

        fclose($socket);

        return [
            'ok' => true,
            'status' => 'reachable',
            'mailer' => $mailer,
            'port' => $port,
            'latency_ms' => (int) round((microtime(true) - $start) * 1000),
        ];
    }

    private function stringConfigValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '';
    }
}
