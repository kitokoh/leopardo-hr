<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('public.verinox_notification_preferences')
            || Schema::hasColumn('verinox_notification_preferences', 'support_whatsapp_enabled')) {
            return;
        }

        Schema::table('public.verinox_notification_preferences', function (Blueprint $table): void {
            // WhatsApp is an independent, explicit opt-in; existing customers stay opted out.
            $table->boolean('support_whatsapp_enabled')->default(false);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('public.verinox_notification_preferences')
            && Schema::hasColumn('verinox_notification_preferences', 'support_whatsapp_enabled')) {
            Schema::table('public.verinox_notification_preferences', function (Blueprint $table): void {
                $table->dropColumn('support_whatsapp_enabled');
            });
        }
    }
};
