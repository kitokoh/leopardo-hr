<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('public.verinox_customer_accounts')) {
            Schema::create('public.verinox_customer_accounts', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('display_name', 160);
                $table->string('legal_name', 200)->nullable();
                $table->string('status', 24)->default('active');
                $table->char('default_currency', 3)->default('TRY');
                $table->timestampsTz();
                $table->index(['status', 'display_name']);
            });
        }

        if (! Schema::hasTable('public.verinox_customer_account_members')) {
            Schema::create('public.verinox_customer_account_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignUuid('customer_account_id')
                    ->constrained('public.verinox_customer_accounts')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('public.users')->cascadeOnDelete();
                $table->string('role', 32);
                $table->string('status', 24)->default('active');
                $table->timestampTz('joined_at')->nullable();
                $table->timestampsTz();
                $table->unique(['customer_account_id', 'user_id'], 'verinox_customer_account_member_unique');
                $table->index(['user_id', 'status'], 'verinox_customer_account_user_status_index');
                $table->index(['customer_account_id', 'status'], 'verinox_customer_account_member_status_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public.verinox_customer_account_members');
        Schema::dropIfExists('public.verinox_customer_accounts');
    }
};
