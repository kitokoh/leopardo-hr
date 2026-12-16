<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** PostgreSQL CREATE INDEX CONCURRENTLY cannot run inside a transaction. */
    public $withinTransaction = false;

    private const INDEX_NAME = 'attendance_logs_company_id_created_at_index';

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! schemaTableExists('attendance_logs')) {
            return;
        }

        // #9671 : pas de CONCURRENTLY en environnement de test (transaction).
        createIndexIfNotExists(
            self::INDEX_NAME,
            'attendance_logs',
            '(company_id, created_at)'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // #9671 : DROP INDEX CONCURRENTLY est lui aussi interdit dans une
        // transaction — on l'évite en test pour ne pas bloquer le rollback.
        $concurrently = app()->runningUnitTests() || app()->environment('testing')
            ? ''
            : 'CONCURRENTLY ';

        $schema = resolveTableSchema('attendance_logs');
        if ($schema !== null) {
            DB::statement('DROP INDEX '.$concurrently.'IF EXISTS '.$schema.'.'.self::INDEX_NAME);
        }
    }
};
