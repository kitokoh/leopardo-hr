<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * #10663 — portées d'idempotence Verinox.
 *
 * `public.idempotency_keys.scope` (migration #8626) est `varchar(60)`, alors
 * que plusieurs portées Verinox concatènent l'identifiant utilisateur, le
 * compte et/ou le ticket (UUID de 36 caractères) :
 * `verinox.support.reply:<user>:<account>:<ticket>` (97+),
 * `verinox.support.operator:reply:<actor>:<ticket>` (68+),
 * `verinox.account_invitation.create:<actor>:<account>` (72+),
 * `verinox.support.create:<user>:<account>` (62+).
 *
 * PostgreSQL refuse ces insertions (`SQLSTATE 22001`), donc l'endpoint
 * répondait 500/503 dès qu'un client envoyait `Idempotency-Key`.
 *
 * Élargissement additif à 160 caractères (marge sur les portées les plus
 * longues : 118 caractères pour une réponse client avec un identifiant
 * bigint maximal).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('public.idempotency_keys')) {
            return;
        }

        Schema::table('public.idempotency_keys', static function (Blueprint $table): void {
            $table->string('scope', 160)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('public.idempotency_keys')) {
            return;
        }

        // Rollback LOSSY : refuser plutôt que tronquer une portée plus longue.
        if (DB::table('public.idempotency_keys')->whereRaw('char_length(scope) > ?', [60])->exists()) {
            throw new RuntimeException('Cannot shrink idempotency scopes while longer keys are retained.');
        }

        Schema::table('public.idempotency_keys', static function (Blueprint $table): void {
            $table->string('scope', 60)->change();
        });
    }
};
