<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\Platform\Domain\Models\VerinoxNotificationPreference;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdateVerinoxNotificationPreferenceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VerinoxNotificationPreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        $preference = VerinoxNotificationPreference::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            ['support_email_enabled' => true],
        );

        return new JsonResponse(['data' => ['support_email_enabled' => $preference->support_email_enabled]]);
    }

    public function update(UpdateVerinoxNotificationPreferenceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        $validated = $request->validated();
        $preference = VerinoxNotificationPreference::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            ['support_email_enabled' => (bool) $validated['support_email_enabled']],
        );

        AuditLog::query()->create([
            'company_id' => null,
            'user_id' => $user->getKey(),
            'action' => 'verinox.notification_preferences.updated',
            'module' => 'verinox',
            'auditable_type' => null,
            'auditable_id' => null,
            'old_values' => [],
            'new_values' => ['support_email_enabled' => $preference->support_email_enabled],
            'metadata' => ['preference_owner_user_id' => $user->getKey()],
            'created_at' => now(),
        ]);

        return new JsonResponse(['data' => ['support_email_enabled' => $preference->support_email_enabled]]);
    }
}
