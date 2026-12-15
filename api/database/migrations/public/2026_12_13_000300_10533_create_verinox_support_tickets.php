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
        if (! Schema::hasTable('public.verinox_support_tickets')) {
            Schema::create('public.verinox_support_tickets', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('customer_account_id')->constrained('public.verinox_customer_accounts')->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->constrained('public.users')->cascadeOnDelete();
                $table->unsignedInteger('assigned_super_admin_id')->nullable();
                $table->foreign('assigned_super_admin_id')->references('id')->on('public.super_admins')->nullOnDelete();
                $table->text('subject');
                $table->string('category', 32)->default('general');
                $table->string('status', 24)->default('open');
                $table->string('priority', 24)->default('normal');
                $table->timestampTz('last_message_at')->nullable();
                $table->timestampTz('resolved_at')->nullable();
                $table->timestampsTz();
                $table->index(['customer_account_id', 'status', 'updated_at'], 'verinox_support_account_status_index');
                $table->index(['status', 'priority', 'updated_at'], 'verinox_support_queue_index');
            });
        }

        if (! Schema::hasTable('public.verinox_support_messages')) {
            Schema::create('public.verinox_support_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignUuid('ticket_id')->constrained('public.verinox_support_tickets')->cascadeOnDelete();
                $table->string('sender_type', 16);
                $table->string('sender_id', 64);
                $table->text('body');
                $table->timestampTz('created_at')->useCurrent();
                $table->index(['ticket_id', 'id'], 'verinox_support_messages_ticket_index');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            $constraints = collect(DB::select(
                'SELECT con.conname AS constraint_name FROM pg_constraint con '
                .'JOIN pg_class rel ON rel.oid = con.conrelid '
                .'JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace '
                ."WHERE nsp.nspname = 'public' AND rel.relname IN ('verinox_support_tickets', 'verinox_support_messages') AND con.contype = 'c'"
            ))->map(static fn (object $row): string => (string) $row->constraint_name)->all();

            if (! in_array('verinox_support_tickets_category_check', $constraints, true)) {
                DB::statement("ALTER TABLE public.verinox_support_tickets ADD CONSTRAINT verinox_support_tickets_category_check CHECK (category IN ('general', 'billing', 'domain', 'hosting', 'technical', 'account', 'other'))");
            }
            if (! in_array('verinox_support_tickets_status_check', $constraints, true)) {
                DB::statement("ALTER TABLE public.verinox_support_tickets ADD CONSTRAINT verinox_support_tickets_status_check CHECK (status IN ('open', 'pending', 'resolved', 'closed'))");
            }
            if (! in_array('verinox_support_tickets_priority_check', $constraints, true)) {
                DB::statement("ALTER TABLE public.verinox_support_tickets ADD CONSTRAINT verinox_support_tickets_priority_check CHECK (priority IN ('low', 'normal', 'high', 'urgent'))");
            }
            if (! in_array('verinox_support_messages_sender_check', $constraints, true)) {
                DB::statement("ALTER TABLE public.verinox_support_messages ADD CONSTRAINT verinox_support_messages_sender_check CHECK (sender_type IN ('customer', 'platform'))");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public.verinox_support_messages');
        Schema::dropIfExists('public.verinox_support_tickets');
    }
};
