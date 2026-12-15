<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public.verinox_email_change_requests')) {
            return;
        }

        Schema::create('public.verinox_email_change_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->unique()->constrained('public.users')->cascadeOnDelete();
            // Keyed HMAC only: the proposed address is supplied again at verification.
            $table->char('new_email_hash', 64)->unique();
            $table->string('verification_code_hash', 255);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->timestampTz('send_window_started_at');
            $table->timestampTz('resend_after');
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public.verinox_email_change_requests');
    }
};
