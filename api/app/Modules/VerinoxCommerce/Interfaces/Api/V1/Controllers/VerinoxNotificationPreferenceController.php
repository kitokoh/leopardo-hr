<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdateVerinoxNotificationPreferenceRequest;
use App\Shared\Contracts\Notification\PlatformWhatsAppCredentialsProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class VerinoxNotificationPreferenceController extends Controller
{
    public function __construct(private readonly PlatformWhatsAppCredentialsProvider $whatsAppCredentials) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        DB::table('verinox_notification_preferences')->insertOrIgnore([
            'user_id' => $user->getKey(),
            'support_email_enabled' => true,
            'support_whatsapp_enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $preferences = DB::table('verinox_notification_preferences')->where('user_id', $user->getKey())->first();

        return new JsonResponse(['data' => [
            'support_email_enabled' => filter_var($preferences->support_email_enabled ?? true, FILTER_VALIDATE_BOOLEAN),
            'support_whatsapp_enabled' => filter_var($preferences->support_whatsapp_enabled ?? false, FILTER_VALIDATE_BOOLEAN),
            'whatsapp_available' => $this->whatsappAvailable($user),
            'whatsapp_phone_verified' => $user->phone_verified_at !== null && $this->validPhone($user->phone_e164),
        ]]);
    }

    public function update(UpdateVerinoxNotificationPreferenceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        $validated = $request->validated();

        $now = now();
        $updated = DB::transaction(function () use ($user, $validated, $now): ?array {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if (($validated['support_whatsapp_enabled'] ?? false) && ! $this->whatsappAvailable($lockedUser)) {
                return null;
            }

            DB::table('verinox_notification_preferences')->insertOrIgnore([
                'user_id' => $user->getKey(),
                'support_email_enabled' => true,
                'support_whatsapp_enabled' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $previousRow = DB::table('verinox_notification_preferences')
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();
            $updates = [];
            $oldValues = [];
            $newValues = [];

            foreach (['support_email_enabled', 'support_whatsapp_enabled'] as $key) {
                if (! array_key_exists($key, $validated)) {
                    continue;
                }

                $enabled = (bool) $validated[$key];
                $default = $key === 'support_email_enabled';
                $oldValues[$key] = filter_var($previousRow->{$key} ?? $default, FILTER_VALIDATE_BOOLEAN);
                $newValues[$key] = $enabled;
                $updates[$key] = $enabled;
            }

            DB::table('verinox_notification_preferences')->where('user_id', $user->getKey())
                ->update([...$updates, 'updated_at' => $now]);

            AuditLog::query()->create([
                'company_id' => null,
                'user_id' => $user->getKey(),
                'action' => 'verinox.notification_preferences.updated',
                'module' => 'verinox',
                'auditable_type' => null,
                'auditable_id' => null,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'metadata' => ['preference_owner_user_id' => $user->getKey()],
                'created_at' => $now,
            ]);

            return $newValues;
        });

        if ($updated === null) {
            return new JsonResponse(['error' => 'WhatsApp requires a verified phone number and an active Verinox WhatsApp connection.'], 422);
        }

        return new JsonResponse(['data' => [
            ...$updated,
            'whatsapp_available' => $this->whatsappAvailable($user),
            'whatsapp_phone_verified' => $user->phone_verified_at !== null && $this->validPhone($user->phone_e164),
        ]]);
    }

    private function whatsappAvailable(User $user): bool
    {
        return $user->status === 'active'
            && $user->deletion_requested_at === null
            && $user->phone_verified_at !== null
            && $this->validPhone($user->phone_e164)
            && $this->whatsAppCredentials->current() !== null;
    }

    private function validPhone(?string $phone): bool
    {
        return is_string($phone) && preg_match('/^\+[1-9][0-9]{6,14}$/D', trim($phone)) === 1;
    }
}
