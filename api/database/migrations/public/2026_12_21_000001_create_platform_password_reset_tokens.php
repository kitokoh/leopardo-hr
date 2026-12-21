<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('SET search_path TO public');
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.platform_password_reset_tokens (
    id bigserial PRIMARY KEY,
    super_admin_id integer NOT NULL REFERENCES public.super_admins(id) ON DELETE CASCADE,
    token_hash char(64) NOT NULL UNIQUE,
    expires_at timestamp(0) with time zone NOT NULL,
    used_at timestamp(0) with time zone NULL,
    created_at timestamp(0) with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS platform_password_reset_admin_expiry_index
    ON public.platform_password_reset_tokens (super_admin_id, expires_at);
SQL);
    }

    public function down(): void
    {
        DB::statement('SET search_path TO public');
        DB::unprepared('DROP TABLE IF EXISTS public.platform_password_reset_tokens');
    }
};
