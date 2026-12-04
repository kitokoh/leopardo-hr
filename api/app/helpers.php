<?php

use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Support\Str;

if (! function_exists('currentCompany')) {
    /**
     * Retrieve the current tenant company from the container.
     */
    function currentCompany(): Company
    {
        /** @var Company $company */
        $company = app('current_company');

        return $company;
    }
}

if (! function_exists('correlation_id')) {
    /**
     * Identifiant de corrélation de la requête/job en cours (issue #1874).
     *
     * Source : header `X-Correlation-ID` (ou `X-Request-Id` en repli,
     * RequestIdMiddleware), sinon UUID frais. Lié au conteneur pour la durée
     * de vie de la requête : logs structurés, réponses API et lignes
     * d'audit de calcul paie partagent le même identifiant.
     */
    function correlation_id(): string
    {
        if (app()->bound('correlation_id')) {
            return (string) app('correlation_id');
        }

        $req = app()->bound('request') ? app('request') : null;
        $header = $req instanceof \Illuminate\Http\Request
            ? ($req->header('X-Correlation-ID') ?: $req->header('X-Request-Id'))
            : null;
        $id = is_string($header) && $header !== '' ? $header : (string) Str::uuid();
        app()->instance('correlation_id', $id);

        return $id;
    }
}

if (! function_exists('resolveTableSchema')) {
    /**
     * Résout le schéma où `DB::table($table)` trouverait la table, en suivant
     * l'ORDRE du search_path de la session (convention issue #1613).
     *
     * Pourquoi : `Schema::hasTable('x')`/`Schema::table('x')` interrogent
     * UNIQUEMENT `current_schema()`, alors que `DB::table('x')` résout via le
     * search_path (public,shared_tenants selon le contexte CI/phpunit). Une
     * garde au nom nu peut donc répondre `false` à tort et faire sauter
     * silencieusement un backfill ou un ALTER (bug F-17, audit passe 5).
     *
     * @return string|null Nom du schéma contenant la table, ou null.
     */
    function resolveTableSchema(string $table): ?string
    {
        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT t.table_schema
               FROM information_schema.tables t
              WHERE t.table_name = ?
                AND t.table_schema = ANY (current_schemas(false))
              ORDER BY array_position(current_schemas(false), t.table_schema)
              LIMIT 1',
            [$table]
        );

        return $row ? (string) $row->table_schema : null;
    }
}

if (! function_exists('schemaTableExists')) {
    /**
     * Garde d'existence résolue via le search_path (issue #1613).
     */
    function schemaTableExists(string $table): bool
    {
        return resolveTableSchema($table) !== null;
    }
}

if (! function_exists('schemaHasColumn')) {
    /**
     * Garde de colonne résolue via le search_path (issue #1613).
     */
    function schemaHasColumn(string $table, string $column): bool
    {
        $schema = resolveTableSchema($table);
        if ($schema === null) {
            return false;
        }

        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT 1
               FROM information_schema.columns
              WHERE table_schema = ?
                AND table_name = ?
                AND column_name = ?',
            [$schema, $table, $column]
        );

        return $row !== null;
    }
}

if (! function_exists('createIndexIfNotExists')) {
    /**
     * Création d'index idempotente et compatible tests (issue #9671).
     *
     * `CREATE INDEX CONCURRENTLY` ne peut pas s'exécuter dans une transaction.
     * Sous `RefreshDatabase` (et plus généralement en environnement de test),
     * Laravel enveloppe les migrations dans une transaction : l'index
     * concurrent reste alors bloqué sur un verrou `virtualxid` et le run de
     * tests pend indéfiniment. En test on retombe donc sur un `CREATE INDEX`
     * classique ; en production on conserve `CONCURRENTLY` pour ne pas verrouiller
     * la table pendant la construction de l'index.
     *
     * @param  string  $name  Nom de l'index (identifiant SQL, non échappé)
     * @param  string  $table  Table cible (identifiant SQL, non échappé)
     * @param  string  $columns  Définition des colonnes, ex. "(company_id, status)"
     */
    function createIndexIfNotExists(string $name, string $table, string $columns): void
    {
        if (schemaHasIndex($table, $name)) {
            return;
        }

        $concurrently = app()->runningUnitTests() || app()->environment('testing')
            ? ''
            : 'CONCURRENTLY ';

        \Illuminate\Support\Facades\DB::statement(
            "CREATE INDEX {$concurrently}IF NOT EXISTS {$name} ON {$table} {$columns}"
        );
    }
}

if (! function_exists('schemaHasIndex')) {
    /**
     * Garde d'existence d'un index (résolue via le search_path, même convention
     * que `schemaTableExists`/`schemaHasColumn`). Introduite pour les migrations
     * additives du module Comptabilité (#9373) : ajouter un index de façon
     * idempotente sans dépendre de la version du schéma en place.
     */
    function schemaHasIndex(string $table, string $index): bool
    {
        $schema = resolveTableSchema($table);
        if ($schema === null) {
            return false;
        }

        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT 1 FROM pg_indexes WHERE schemaname = ? AND tablename = ? AND indexname = ?',
            [$schema, $table, $index]
        );

        return $row !== null;
    }
}

if (! function_exists('auditLogRetentionOverride')) {
    /**
     * Issue #10156 — la seule porte de sortie de l'append-only du journal.
     *
     * `audit_logs` porte un trigger qui refuse UPDATE/DELETE/TRUNCATE au niveau
     * moteur. La retention RGPD est pourtant une obligation legale :
     * `audit:purge` DOIT pouvoir supprimer les entrees hors retention.
     *
     * Ce helper est cette porte, et il n'y en a qu'une :
     *
     *   auditLogRetentionOverride(fn () => $query->delete());
     *
     * Le drapeau est pose via `set_config(..., false)` = **portee session**,
     * puis TOUJOURS restaure a `off` dans le `finally`. La portee transaction
     * (`true`) a ete ecartee apres verification sur PostgreSQL 15 : hors
     * transaction explicite, `set_config(..., true)` est annule a la fin de
     * l'instruction courante, donc le `DELETE` du callback ne voyait jamais le
     * drapeau et le trigger refusait la purge. `withinTenant()` n'ouvre pas de
     * transaction : la portee session + restauration explicite est la seule
     * forme qui fonctionne dans les deux cas (avec et sans transaction).
     *
     * Pourquoi un drapeau et pas un GRANT : un GRANT serait permanent et
     * vaudrait pour toute l'application. Le drapeau ne vaut que pour l'appel
     * qui l'a pose, et chaque usage reste visible en revue de code — c'est la
     * propriete qu'on veut d'une exception de conformite.
     *
     * @template T
     *
     * @param  callable():T  $callback
     * @return T
     */
    function auditLogRetentionOverride(callable $callback): mixed
    {
        $connection = \Illuminate\Support\Facades\DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return $callback();
        }

        $connection->statement("SELECT set_config('app.audit_purge', 'on', false)");

        try {
            return $callback();
        } finally {
            // Restauration explicite OBLIGATOIRE : la portee session survit a
            // l'appel, et PHP-FPM reutilise ses connexions — sans ce `off`, le
            // drapeau resterait actif pour la requete suivante du meme worker.
            $connection->statement("SELECT set_config('app.audit_purge', 'off', false)");
        }
    }
}
