<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('public.verinox_customer_account_invitations')) {
            Schema::create('public.verinox_customer_account_invitations', function (Blueprint $table): void {
                $table->id();
                $table->foreignUuid('customer_account_id')->constrained('public.verinox_customer_accounts')->cascadeOnDelete();
                $table->foreignId('invited_by_user_id')->constrained('public.users')->cascadeOnDelete();
                $table->string('email_hash', 64);
                $table->text('recipient_email');
                $table->string('code_hash', 255);
                $table->string('role', 32)->default('member');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->unsignedSmallInteger('send_count')->default(0);
                $table->timestampTz('send_window_started_at')->nullable();
                $table->timestampTz('resend_after')->nullable();
                $table->timestampTz('expires_at');
                $table->timestampTz('accepted_at')->nullable();
                $table->timestampTz('revoked_at')->nullable();
                $table->timestampsTz();
                $table->index(['customer_account_id', 'email_hash', 'accepted_at', 'revoked_at'], 'verinox_invite_account_email_index');
                $table->index(['email_hash', 'expires_at', 'accepted_at', 'revoked_at'], 'verinox_invite_recipient_index');
            });
        }
        if (! Schema::hasTable('public.verinox_account_invitation_sends')) {
            Schema::create('public.verinox_account_invitation_sends', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained('public.users')->cascadeOnDelete();
                $table->unsignedSmallInteger('send_count')->default(0);
                $table->timestampTz('send_window_started_at');
                $table->timestampsTz();
            });
        }
        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('public.verinox_customer_account_members')) {
            $names = collect(DB::select(
                "SELECT conname FROM pg_constraint WHERE conrelid = 'public.verinox_customer_account_members'::regclass AND contype = 'c'"
            ))->pluck('conname')->all();
            if (! in_array('verinox_members_role_check', $names, true)) {
                DB::statement("ALTER TABLE public.verinox_customer_account_members ADD CONSTRAINT verinox_members_role_check CHECK (role IN ('owner', 'member'))");
            }
            if (! in_array('verinox_members_status_check', $names, true)) {
                DB::statement("ALTER TABLE public.verinox_customer_account_members ADD CONSTRAINT verinox_members_status_check CHECK (status IN ('active', 'inactive'))");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('public.verinox_customer_account_members')) {
            DB::statement('ALTER TABLE public.verinox_customer_account_members DROP CONSTRAINT IF EXISTS verinox_members_role_check');
            DB::statement('ALTER TABLE public.verinox_customer_account_members DROP CONSTRAINT IF EXISTS verinox_members_status_check');
        }
        Schema::dropIfExists('public.verinox_account_invitation_sends');
        Schema::dropIfExists('public.verinox_customer_account_invitations');
    }
};
