<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public.verinox_notification_preferences')) {
            return;
        }

        Schema::create('public.verinox_notification_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('public.users')->cascadeOnDelete();
            // Transactional support mail remains on by default; customers can opt out.
            $table->boolean('support_email_enabled')->default(true);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public.verinox_notification_preferences');
    }
};
