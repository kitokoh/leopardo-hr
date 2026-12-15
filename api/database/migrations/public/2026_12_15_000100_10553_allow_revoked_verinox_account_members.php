<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('public.verinox_customer_account_members')) {
            return;
        }

        DB::statement('ALTER TABLE public.verinox_customer_account_members DROP CONSTRAINT IF EXISTS verinox_members_status_check');
        DB::statement("ALTER TABLE public.verinox_customer_account_members ADD CONSTRAINT verinox_members_status_check CHECK (status IN ('active', 'inactive', 'revoked'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('public.verinox_customer_account_members')) {
            return;
        }

        if (DB::table('public.verinox_customer_account_members')->where('status', 'revoked')->exists()) {
            throw new RuntimeException('Cannot roll back revoked Verinox memberships while revoked rows exist.');
        }

        DB::statement('ALTER TABLE public.verinox_customer_account_members DROP CONSTRAINT IF EXISTS verinox_members_status_check');
        DB::statement("ALTER TABLE public.verinox_customer_account_members ADD CONSTRAINT verinox_members_status_check CHECK (status IN ('active', 'inactive'))");
    }
};
