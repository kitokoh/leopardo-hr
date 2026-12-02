<?php

namespace Tests;

use App\AI\Support\AIToolDefinitionRegistry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // La configuration de la connexion doit être appliquée AVANT que les
        // traits ne s'exécutent (RefreshDatabase → migrate:fresh +
        // beginDatabaseTransaction). L'ordre d'origine (`parent::setUp()` en
        // premier) laissait `configureTestingDatabaseConnection()` purger et
        // RECONNECTER la connexion APRÈS l'ouverture de la transaction du
        // trait : la transaction était silencieusement perdue (nouveau PDO
        // sans BEGIN) → chaque test re-migrait la base (~87 fichiers × ~1 min)
        // et les écritures fuyaient d'un test à l'autre (violations
        // d'unicité en cascade, ex. employees_email_unique — observé
        // 2026-08-17 sur main).
        // $this->app est typé non-nullable par Larastan — la garde reste utile à
        // l'exécution (premier setUp avant tout refresh), on neutralise le faux positif.
        // @phpstan-ignore-next-line booleanNot.alwaysFalse
        if (! $this->app) {
            $this->refreshApplication();
            ParallelTesting::callSetUpTestCaseCallbacks($this);
        }

        $this->configureTestingDatabaseConnection();

        parent::setUp();
        $this->resetTestSearchPath();
    }

    protected function tearDown(): void
    {
        $this->resetTestSearchPathQuietly();
        app()->forgetInstance('current_company');
        // Registre statique des AIToolDefinition (collecteur #6850) : chaque
        // test boote une app fraiche dont les providers re-enregistrent les
        // definitions (ex. HRServiceProvider) — sans reset, le 2e test du
        // process echoue en « AIToolDefinition dupliquee » et toute la suite
        // Feature est cassee (constat 2026-09-06).
        AIToolDefinitionRegistry::reset();

        parent::tearDown();
    }

    /**
     * Exécute `$assertions` avec des variables d'environnement forcées, puis
     * restaure l'état initial — même en cas d'échec d'assertion.
     *
     * #10077 / #10082 — `putenv()` NE SUFFIT PAS. Le helper `env()` de Laravel
     * lit `$_ENV` / `$_SERVER`, que Dotenv a remplis au boot : un `putenv()`
     * posé après le boot est invisible pour `env()`. Un test qui n'utilise que
     * `putenv()` mesure donc le `.env` de la machine au lieu du code — vert en
     * CI (pas de `.env`), rouge en local (`.env` présent). C'est exactement le
     * défaut corrigé pour `API_DOCS_PUBLIC` (#9957).
     *
     * On écrit dans les DEUX sources lues par `env()`. `null` = variable
     * absente (elle doit le redevenir après le test).
     *
     * @param  array<string, string|null>  $values
     */
    protected function withEnv(array $values, callable $assertions): void
    {
        $previous = [];

        foreach ($values as $key => $value) {
            $previous[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'has_env' => array_key_exists($key, $_ENV),
                'has_server' => array_key_exists($key, $_SERVER),
            ];

            if ($value === null) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                putenv("{$key}={$value}");
            }
        }

        try {
            $assertions();
        } finally {
            foreach ($previous as $key => $state) {
                if ($state['has_env']) {
                    $_ENV[$key] = $state['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($state['has_server']) {
                    $_SERVER[$key] = $state['server'];
                } else {
                    unset($_SERVER[$key]);
                }

                if ($state['env'] === null) {
                    putenv($key);
                } else {
                    putenv("{$key}={$state['env']}");
                }
            }
        }
    }

    private function resetTestSearchPath(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('SET search_path TO shared_tenants,public');
        }
    }

    /**
     * Variante de `resetTestSearchPath()` réservée à `tearDown()` : elle ne
     * doit JAMAIS lever, sous peine de masquer l'échec réel du test.
     *
     * `tearDown()` s'exécute AVANT `parent::tearDown()`, donc avant le rollback
     * de la transaction ouverte par `RefreshDatabase`/`DatabaseTransactions`.
     * Si le corps du test a déjà avorté cette transaction (n'importe quelle
     * QueryException), le `SET search_path` échoue à son tour en 25P02 — et
     * cette exception REMPLACE la cause d'origine : le rapport affiche
     * `25P02 ... SET search_path` à `TestCase.php:59` au lieu de la vraie
     * erreur. Observé 2026-11-10 : `TravelNotificationConsumerTest` rapporté en
     * 25P02 alors que l'échec réel était « mailable was not sent ».
     *
     * On n'avale donc QUE l'état « transaction avortée » : le rollback de
     * `parent::tearDown()` restaure de toute façon l'état de la session (`SET`
     * est transactionnel en PostgreSQL) et le `setUp()` suivant repositionne le
     * search_path. Toute autre erreur reste remontée.
     */
    private function resetTestSearchPathQuietly(): void
    {
        try {
            $this->resetTestSearchPath();
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '25P02' && ! str_contains($exception->getMessage(), '25P02')) {
                throw $exception;
            }
        }
    }

    private function configureTestingDatabaseConnection(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        $defaultConnection = config('database.default', 'pgsql');
        $connection = is_string($defaultConnection) && $defaultConnection !== ''
            ? $defaultConnection
            : 'pgsql';
        $driver = config("database.connections.{$connection}.driver");

        if ($driver !== 'pgsql') {
            return;
        }

        $host = $this->envValueForTesting(
            'DB_HOST',
            $this->configString("database.connections.{$connection}.host", '127.0.0.1')
        );

        $database = $this->envValueForTesting(
            'DB_DATABASE',
            $this->configString("database.connections.{$connection}.database", 'leopardo_test')
        );

        if (ParallelTesting::token() !== false) {
            // CI (tests.yml, issue #4695) : en `--parallel`, chaque worker
            // paratest utilise SA propre base `{db}_test_{token}`. Laravel ne
            // bascule que pour les tests avec traits DB (RefreshDatabase & co) ;
            // les tests CreatesMvpSchema (schéma créé/détruit à chaque test)
            // resteraient sinon sur la base commune → collisions inter-processus
            // (relation already exists / does not exist). On bascule donc ici
            // pour TOUS les tests, en créant la base du worker si absente.
            $database = $database.'_test_'.ParallelTesting::token();
            $this->ensureParallelDatabaseExists($database);
        }

        if ($this->isRunningInsideDocker() && in_array($host, ['127.0.0.1', 'localhost'], true)) {
            // #9855 — l'ancienne version substituait `pgsql` (nom de service
            // Docker Compose) dès qu'elle voyait `/.dockerenv`, SAUF si
            // `CI=true`. Conséquence : dans n'importe quel conteneur qui n'est
            // pas le docker-compose de l'auteur (devcontainer, image de CI
            // tierce, sandbox), TOUTE la suite échouait en
            // `could not translate host name "pgsql"` — un rouge sans rapport
            // avec le code testé, et un `CI=true` magique à deviner.
            //
            // On ne devine plus : on SONDE. Si l'hôte configuré répond, on le
            // garde (c'est le cas d'un PostgreSQL local ou d'un service
            // joignable). On ne bascule sur `pgsql` que si l'hôte configuré est
            // injoignable ET que le nom `pgsql` résout — c'est-à-dire qu'on est
            // bien dans le compose du dépôt. Sinon on laisse la valeur
            // configurée : l'erreur de connexion qui suit nomme alors l'hôte
            // réellement tenté, au lieu d'un `pgsql` fantôme.
            if (! $this->hostIsReachable($host, (int) $this->envValueForTesting('DB_PORT', '5432'))) {
                if ($this->hostResolves('pgsql')) {
                    $host = 'pgsql';
                }
            }
        }

        config([
            "database.connections.{$connection}.host" => $host,
            "database.connections.{$connection}.port" => $this->envValueForTesting('DB_PORT', $this->configString("database.connections.{$connection}.port", '5432')),
            "database.connections.{$connection}.database" => $database,
            "database.connections.{$connection}.username" => $this->envValueForTesting('DB_USERNAME', $this->configString("database.connections.{$connection}.username", 'leopardo_user')),
            "database.connections.{$connection}.password" => $this->envValueForTesting('DB_PASSWORD', $this->configString("database.connections.{$connection}.password", 'leopardo_pass_test')),
            "database.connections.{$connection}.search_path" => $this->envValueForTesting('DB_SEARCH_PATH', $this->configString("database.connections.{$connection}.search_path", 'shared_tenants,public')),
        ]);

        DB::purge($connection);
        DB::reconnect($connection);
    }

    /**
     * Crée la base du worker parallèle si elle n'existe pas encore.
     *
     * `CREATE DATABASE` ne peut pas s'exécuter dans une transaction ; à ce
     * stade du setUp, seuls les tests RefreshDatabase ont ouvert une
     * transaction (et pour eux Laravel a DÉJÀ créé la base via le hook
     * TestDatabases avant le beginDatabaseTransaction) → on ne crée que si
     * aucune transaction n'est active.
     */
    /** @var array<string, true> */
    private static array $parallelPublicMigrated = [];

    /**
     * Bases de workers déjà créées lors de CE processus (issue #8004).
     *
     * Sans mémoïsation, `CREATE DATABASE` était retenté à CHAQUE setUp : en
     * `--parallel`, ~6 700 CREATE échouaient en 42P04 avant d'être avalés,
     * saturant le journal PostgreSQL et verrouillant la table des locks
     * (`SQLSTATE[53200] out of shared memory`). Un `CREATE DATABASE` réussi est
     * définitif pour la durée du worker : on le mémorise comme le fait déjà
     * `ensureWorkerPublicSchema()` juste en dessous.
     *
     * @var array<string, true>
     */
    private static array $parallelDatabaseCreated = [];

    private function ensureParallelDatabaseExists(string $database): void
    {
        if (isset(self::$parallelDatabaseCreated[$database])) {
            $this->ensureWorkerPublicSchema($database);

            return;
        }

        if (DB::transactionLevel() > 0) {
            return;
        }

        try {
            Schema::createDatabase($database);
        } catch (QueryException $exception) {
            // 42P04 duplicate_database → base déjà créée par un test précédent
            // (ou par un setUp antérieur de ce même worker avant la
            // mémoïsation) : ce n'est pas une erreur, la base est utilisable.
            if ($exception->getCode() !== '42P04' && ! str_contains($exception->getMessage(), '42P04')) {
                throw $exception;
            }
        }

        // Mémorisé même après un 42P04 : dans les deux cas la base existe.
        self::$parallelDatabaseCreated[$database] = true;

        $this->ensureWorkerPublicSchema($database);
    }

    /**
     * Les bases de workers parallèles (`{db}_test_{token}`) sont créées vides
     * par l'infra de test : aucun test n'a le schéma `public` migré tant que le
     * premier test du worker n'est pas un RefreshTenantDatabase. Depuis que
     * `Company` est qualifié `public.companies` (fix prod #5198), tout test
     * touchant le modèle Company échoue en `relation "public.companies" does
     * not exist` si le worker n'a pas migré — échecs en cascade sur ~38 classes
     * (Payment, Onboarding, SSO, Payroll...).
     *
     * On bootstrap donc les migrations publiques UNE SEULE FOIS par base de
     * worker (même contrat que `.github/actions/setup-backend-db` : migrations
     * `public` + schéma `shared_tenants`), puis on restaure la connexion.
     */
    private function ensureWorkerPublicSchema(string $database): void
    {
        if (isset(self::$parallelPublicMigrated[$database])) {
            return;
        }

        $connection = DB::getDefaultConnection();
        $originalSearchPath = config("database.connections.{$connection}.search_path");
        $originalDatabase = config("database.connections.{$connection}.database");

        // Issue #9399 (cause profonde) : cette méthode est appelée DEPUIS
        // `configureTestingDatabaseConnection()`, AVANT que la config ne
        // pointe sur la base du worker. Sans ce forçage, `migrate` s'exécutait
        // sur la base COMMUNE (`leopardo_test`) et la base du worker restait
        // vide → `relation "public.companies" does not exist` (42P01) sur
        // tous les tests Company du worker. On cible donc explicitement la
        // base demandée, et on restaure la config d'origine en sortie.
        config([
            "database.connections.{$connection}.database" => $database,
            "database.connections.{$connection}.search_path" => 'public',
        ]);
        DB::purge($connection);
        DB::reconnect($connection);

        // Issue #9399 : le garde `self::$parallelPublicMigrated` est STATIQUE
        // PAR PROCESSUS. En `--parallel`, chaque worker paratest est un
        // processus distinct : le garde ne protège rien entre workers, il ne
        // fait que mémoïser en intra-processus. Deux workers pouvaient donc
        // migrer la MÊME base de worker en même temps ; celui qui terminait
        // en premier marquait la base comme prête alors que la migration de
        // l'autre n'était pas finie → base partiellement migrée, et
        // `relation "public.companies" does not exist` (42P01) sur les tests
        // suivants. Le verrou doit donc être INTER-PROCESSUS.
        //
        // On prend un verrou consultatif PostgreSQL (session-scoped, sans
        // dépendance ni migration dédiée) et on RE-VÉRIFIE l'état canonique
        // SOUS le verrou : le worker qui arrive second doit constater que la
        // migration est déjà faite, pas la refaire.
        $lockKey = 'worker_public_schema:'.$database;
        $locked = false;

        try {
            DB::selectOne('SELECT pg_advisory_lock(hashtext(?))', [$lockKey]);
            $locked = true;

            if (! $this->workerPublicSchemaReady()) {
                DB::statement('CREATE SCHEMA IF NOT EXISTS shared_tenants');

                $this->artisan('migrate', [
                    '--path' => 'database/migrations/public',
                    '--force' => true,
                ]);
            }
        } finally {
            if ($locked) {
                // Libération AVANT la purge : le verrou est attaché à la
                // session PostgreSQL, une reconnexion le relâcherait
                // implicitement sans jamais rendre le jeton.
                try {
                    DB::selectOne('SELECT pg_advisory_unlock(hashtext(?))', [$lockKey]);
                } catch (\Throwable) {
                    // La session est peut-être déjà perdue : PostgreSQL libère
                    // alors le verrou de lui-même à la fermeture.
                }
            }

            config([
                "database.connections.{$connection}.database" => $originalDatabase,
                "database.connections.{$connection}.search_path" => $originalSearchPath,
            ]);
            DB::purge($connection);
            DB::reconnect($connection);
        }

        self::$parallelPublicMigrated[$database] = true;
    }

    /**
     * État canonique du schéma `public` d'une base de worker (issue #9399).
     *
     * Vérification explicite par `to_regclass` : `Schema::hasTable()` suit le
     * `search_path` de session, qui peut pointer sur un tenant et faire
     * paraître absente une base saine (même piège que `canonicalSchemaReady()`
     * dans RefreshTenantDatabase).
     *
     * On exige `public.companies` (la table du 42P01 observé) ET le dépôt de
     * migrations `shared_tenants.migrations` : une base dont la migration a
     * été interrompue peut avoir `companies` mais pas le dépôt, ou l'inverse.
     */
    private function workerPublicSchemaReady(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }

        $row = DB::selectOne(
            "SELECT to_regclass('public.companies') AS companies,
                    to_regclass('shared_tenants.migrations') AS migrations_repo"
        );

        return $row !== null
            && $row->companies !== null
            && $row->migrations_repo !== null;
    }

    private function envValueForTesting(string $key, string $fallback): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if (! is_string($value) || $value === '') {
            return $fallback;
        }

        return $value;
    }

    private function configString(string $key, string $fallback): string
    {
        $value = config($key, $fallback);

        return is_string($value) && $value !== ''
            ? $value
            : $fallback;
    }

    private function isRunningInsideDocker(): bool
    {
        if (getenv('GITHUB_ACTIONS') === 'true' || getenv('CI') === 'true') {
            return false;
        }

        return file_exists('/.dockerenv');
    }

    /**
     * L'hôte:port accepte-t-il une connexion TCP ? (#9855)
     *
     * Sonde courte (200 ms) : on ne veut pas payer un timeout complet par
     * setUp. Un refus immédiat (ECONNREFUSED) et un timeout sont traités
     * pareil — « pas joignable » — car dans les deux cas la valeur configurée
     * ne peut pas servir.
     */
    private function hostIsReachable(string $host, int $port): bool
    {
        $socket = @fsockopen($host, $port, $errno, $errstr, 0.2);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }

    /**
     * Le nom d'hôte résout-il en DNS ? (#9855)
     *
     * Sert uniquement à décider si `pgsql` (le service du docker-compose du
     * dépôt) existe dans CET environnement. Un nom qui ne résout pas ne doit
     * jamais être substitué à la valeur configurée.
     */
    private function hostResolves(string $host): bool
    {
        return gethostbyname($host) !== $host;
    }
}
