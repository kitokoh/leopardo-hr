<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Infrastructure\Jobs\SendPlatformPasswordResetEmailJob;
use App\Core\Auth\Interfaces\Api\V1\Requests\ForgotPlatformPasswordRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\ResetPlatformPasswordRequest;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PlatformPasswordResetController
{
    private const TOKEN_TTL_MINUTES = 15;

    public function forgot(ForgotPlatformPasswordRequest $request): JsonResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $admin = SuperAdmin::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', 'active')
            ->first();

        if ($admin !== null) {
            $code = Str::random(64);

            // Serialize concurrent requests per operator: only the latest
            // request retains a live code, including when two tabs race.
            $emailToNotify = DB::transaction(function () use ($admin, $code): ?string {
                /** @var SuperAdmin|null $lockedAdmin */
                $lockedAdmin = SuperAdmin::query()
                    ->whereKey($admin->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if ($lockedAdmin === null) {
                    return null;
                }

                DB::table('public.platform_password_reset_tokens')
                    ->where('super_admin_id', $lockedAdmin->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);

                DB::table('public.platform_password_reset_tokens')->insert([
                    'super_admin_id' => $lockedAdmin->id,
                    'token_hash' => hash('sha256', $code),
                    'expires_at' => now()->addMinutes(self::TOKEN_TTL_MINUTES),
                    'used_at' => null,
                    'created_at' => now(),
                ]);

                return $lockedAdmin->email;
            });

            if ($emailToNotify !== null) {
                try {
                    SendPlatformPasswordResetEmailJob::dispatch($emailToNotify, $code);
                } catch (\Throwable $exception) {
                    report($exception);
                    Log::warning('platform.password_reset.mail_send_failed', [
                        'super_admin_id' => $admin->id,
                        'exception' => $exception::class,
                    ]);
                }
            }
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'PASSWORD_RESET_SENT',
        ]);
    }

    public function reset(ResetPlatformPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim($validated['email']));
        $tokenHash = hash('sha256', $validated['code']);

        $updated = DB::transaction(function () use ($email, $tokenHash, $validated): bool {
            $row = DB::table('public.platform_password_reset_tokens')
                ->where('token_hash', $tokenHash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return false;
            }

            /** @var SuperAdmin|null $admin */
            $admin = SuperAdmin::query()
                ->whereKey($row->super_admin_id)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if ($admin === null) {
                return false;
            }

            $consumed = DB::table('public.platform_password_reset_tokens')
                ->where('id', $row->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->update(['used_at' => now()]);

            if ($consumed !== 1) {
                return false;
            }

            $admin->forceFill(['password_hash' => Hash::make($validated['new_password'])])->save();
            $admin->tokens()->delete();

            return true;
        });

        if (! $updated) {
            return new JsonResponse([
                'error' => 'INVALID_RESET_CODE',
                'message' => 'Kurtarma kodu geçersiz veya süresi dolmuş.',
            ], 422);
        }

        return new JsonResponse(['success' => true, 'message' => 'PASSWORD_RESET_DONE']);
    }
}
