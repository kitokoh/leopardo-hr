<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #10663 — the shared idempotency table must hold Verinox scopes containing
 * account and ticket UUIDs. Keep the change additive and refuse a lossy down.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $length = $this->scopeLength();

        if ($length === null || $length >= 160) {
            return;
        }

        DB::statement('ALTER TABLE public.idempotency_keys ALTER COLUMN scope TYPE varchar(160)');
    }

    public function down(): void
    {
        if ($this->scopeLength() !== 160) {
            return;
        }

        $containsLongScope = DB::table('public.idempotency_keys')
            ->whereRaw('char_length(scope) > 60')
            ->exists();

        if ($containsLongScope) {
            throw new RuntimeException('Cannot shrink idempotency_keys.scope while scopes longer than 60 characters exist.');
        }

        DB::statement('ALTER TABLE public.idempotency_keys ALTER COLUMN scope TYPE varchar(60)');
    }

    private function scopeLength(): ?int
    {
        $column = DB::selectOne(
            "SELECT character_maximum_length
               FROM information_schema.columns
              WHERE table_schema = 'public'
                AND table_name = 'idempotency_keys'
                AND column_name = 'scope'"
        );

        if ($column === null || $column->character_maximum_length === null) {
            return null;
        }

        return (int) $column->character_maximum_length;
    }
};
