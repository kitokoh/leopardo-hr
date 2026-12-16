<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdateVerinoxNotificationPreferenceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class VerinoxNotificationPreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        DB::table('verinox_notification_preferences')->insertOrIgnore([
            'user_id' => $user->getKey(),
            'support_email_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $enabled = filter_var(DB::table('verinox_notification_preferences')
            ->where('user_id', $user->getKey())->value('support_email_enabled'), FILTER_VALIDATE_BOOLEAN);

        return new JsonResponse(['data' => ['support_email_enabled' => $enabled]]);
    }

    public function update(UpdateVerinoxNotificationPreferenceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        $validated = $request->validated();
        $enabled = (bool) $validated['support_email_enabled'];
        $now = now();
        DB::transaction(function () use ($user, $enabled, $now): void {
            DB::table('verinox_notification_preferences')->insertOrIgnore([
                'user_id' => $user->getKey(),
                'support_email_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $previousValue = DB::table('verinox_notification_preferences')
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->value('support_email_enabled');
            $previous = $previousValue === null
                ? true
                : filter_var($previousValue, FILTER_VALIDATE_BOOLEAN);

            DB::table('verinox_notification_preferences')
                ->where('user_id', $user->getKey())
                ->update(['support_email_enabled' => $enabled, 'updated_at' => $now]);

            AuditLog::query()->create([
                'company_id' => null,
                'user_id' => $user->getKey(),
                'action' => 'verinox.notification_preferences.updated',
                'module' => 'verinox',
                'auditable_type' => null,
                'auditable_id' => null,
                'old_values' => ['support_email_enabled' => $previous],
                'new_values' => ['support_email_enabled' => $enabled],
                'metadata' => ['preference_owner_user_id' => $user->getKey()],
                'created_at' => $now,
            ]);
        });

        return new JsonResponse(['data' => ['support_email_enabled' => $enabled]]);
    }
}
