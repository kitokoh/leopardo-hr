<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Issue #5034 — `export_history.employee_id` était typé `uuid` alors que
 * `employees.id` est un INTEGER (`increments`, migration 000101) : tout
 * INSERT historisant un export échouait en 22P02 (invalid input syntax for
 * type uuid) → l'historisation #2199 n'a jamais fonctionné en prod, et en
 * environnement de test l'erreur avalée laissait la transaction PG abortée
 * (25P02) → 500 sur GET /export/*.
 *
 * Corrige les bases ayant déjà exécuté 2026_08_15_000003 : ALTER du type de
 * colonne. La table étant vide (tous les inserts échouaient), la conversion
 * est sans risque.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! schemaTableExists('export_history')) {
            return;
        }

        $schema = resolveTableSchema('export_history');

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // #10133 — `USING NULL` efface toutes les valeurs. L'hypothese
            // « la table est vide » (l'historisation #2199 echouait) n'etait
            // verifiee nulle part : on l'asssert avant l'ALTER.
            $remaining = (int) (DB::selectOne("SELECT count(*) AS c FROM \"{$schema}\".\"export_history\"")?->c ?? 0);
            if ($remaining > 0) {
                throw new \RuntimeException(sprintf(
                    'Migration 2026_08_18_000002 interrompue : %s.export_history contient %d ligne(s). '
                    .'`ALTER COLUMN employee_id TYPE integer USING NULL` effacerait ces valeurs de '
                    .'facon irreversible. Traiter les lignes restantes avant de relancer.',
                    $schema,
                    $remaining,
                ));
            }

            // `uuid::integer` n'est pas un cast valide en PostgreSQL (42846) —
            // USING NULL : la table est vide (assertion ci-dessus), aucune
            // donnee n'est perdue.
            DB::statement(
                "ALTER TABLE \"{$schema}\".\"export_history\" ALTER COLUMN employee_id TYPE integer USING NULL"
            );
        }
        // SQLite/local : le schéma est recréé par les tests, pas de correctif.
    }

    public function down(): void
    {
        // Pas de retour arrière : le type `uuid` d'origine était un bug.
    }
};
