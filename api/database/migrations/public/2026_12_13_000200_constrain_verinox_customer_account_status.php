<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('verinox_customer_accounts')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE public.verinox_customer_accounts "
                ."ADD CONSTRAINT verinox_customer_accounts_status_check "
                ."CHECK (status IN ('active', 'suspended'))"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('verinox_customer_accounts')) {
            DB::statement(
                'ALTER TABLE public.verinox_customer_accounts '
                .'DROP CONSTRAINT IF EXISTS verinox_customer_accounts_status_check'
            );
        }
    }
};
