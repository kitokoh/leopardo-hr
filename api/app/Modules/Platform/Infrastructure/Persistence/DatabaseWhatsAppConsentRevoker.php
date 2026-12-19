<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Persistence;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Shared\Contracts\Notification\WhatsAppConsentRevoker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Clears Verinox support WhatsApp consent when the verified destination changes. */
final class DatabaseWhatsAppConsentRevoker implements WhatsAppConsentRevoker
{
    public function revokeForPhoneChange(int $userId): void
    {
        if (! Schema::hasTable('public.verinox_notification_preferences')) {
            return;
        }

        DB::transaction(function () use ($userId): void {
            $preferences = DB::table('verinox_notification_preferences')
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($preferences === null || ! filter_var($preferences->support_whatsapp_enabled, FILTER_VALIDATE_BOOLEAN)) {
                return;
            }

            DB::table('verinox_notification_preferences')
                ->where('user_id', $userId)
                ->update(['support_whatsapp_enabled' => false, 'updated_at' => now()]);

            AuditLog::query()->create([
                'company_id' => null,
                'user_id' => $userId,
                'action' => 'verinox.notification_preferences.whatsapp_revoked_after_phone_change',
                'module' => 'verinox',
                'auditable_type' => null,
                'auditable_id' => null,
                'old_values' => ['support_whatsapp_enabled' => true],
                'new_values' => ['support_whatsapp_enabled' => false],
                'metadata' => ['preference_owner_user_id' => $userId, 'reason' => 'verified_phone_changed'],
                'created_at' => now(),
            ]);
        });
    }
}
