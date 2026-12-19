<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Persistence;

use App\Modules\Platform\Application\Contracts\VerinoxNotificationPreferenceReader;
use Illuminate\Support\Facades\DB;

final class DatabaseVerinoxNotificationPreferenceReader implements VerinoxNotificationPreferenceReader
{
    public function supportEmailEnabled(int $userId): bool
    {
        $enabled = DB::table('verinox_notification_preferences')
            ->where('user_id', $userId)->value('support_email_enabled');

        return $enabled === null ? true : filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
    }

    public function supportWhatsAppEnabled(int $userId): bool
    {
        $enabled = DB::table('verinox_notification_preferences')
            ->where('user_id', $userId)->value('support_whatsapp_enabled');

        return $enabled !== null && filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
    }
}
