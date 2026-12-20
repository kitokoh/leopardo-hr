<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une même intention de don ne crée qu'une contribution par cagnotte.
 *
 * La clé est nullable pour conserver les contributions historiques; toutes
 * les nouvelles écritures publiques la rendent obligatoire dans la requête.
 */
return new class extends Migration
{
    private const TABLE = 'fundraising_contributions';

    private const INDEX = 'fundraising_contrib_company_fundraiser_idempotency_unique';

    public function up(): void
    {
        if (! schemaTableExists(self::TABLE)) {
            return;
        }

        if (! Schema::hasColumn(self::TABLE, 'idempotency_key')) {
            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->string('idempotency_key', 120)->nullable();
            });
        }

        if (! Schema::hasIndex(self::TABLE, self::INDEX)) {
            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->unique(
                    ['company_id', 'fundraiser_id', 'idempotency_key'],
                    self::INDEX,
                );
            });
        }
    }

    public function down(): void
    {
        if (! schemaTableExists(self::TABLE)) {
            return;
        }

        if (Schema::hasIndex(self::TABLE, self::INDEX)) {
            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->dropUnique(self::INDEX);
            });
        }

        if (Schema::hasColumn(self::TABLE, 'idempotency_key')) {
            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->dropColumn('idempotency_key');
            });
        }
    }
};
