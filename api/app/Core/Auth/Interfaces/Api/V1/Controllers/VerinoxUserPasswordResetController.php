<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\User;
use App\Core\Auth\Infrastructure\Mail\VerinoxUserPasswordResetMail;
use App\Core\Auth\Infrastructure\Services\VerinoxIdentityHasher;
use App\Core\Auth\Infrastructure\Services\VerinoxMailConfig;
use App\Core\Auth\Interfaces\Api\V1\Requests\RequestVerinoxPasswordResetRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\ResetVerinoxUserPasswordRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Reinitialisation du mot de passe Verinox : jeton de 64 caracteres, valable
 * 60 minutes, usage unique. Seul le hash SHA-256 du jeton est stocke.
 */
final class VerinoxUserPasswordResetController extends Controller
{
    private const TOKEN_TTL_MINUTES = 60;

    public function __construct(
        private readonly VerinoxMailConfig $mailConfig,
        private readonly VerinoxIdentityHasher $identityHasher,
    ) {}

    public function requestReset(RequestVerinoxPasswordResetRequest $request): JsonResponse
    {
        if (! $this->mailConfig->ready()) {
            return new JsonResponse(['error' => 'Password reset is temporarily unavailable.'], 503);
        }

        /** @var array{email: string} $validated */
        $validated = $request->validated();
        $email = $this->identityHasher->normalize($validated['email']);
        $token = bin2hex(random_bytes(32));

        try {
            $queued = DB::transaction(function () use ($email, $token): bool {
                /** @var User|null $user */
                $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
                if (! $user instanceof User
                    || $user->email_verified_at === null
                    || $user->status !== 'active'
                    || $user->deletion_requested_at !== null) {
                    return false;
                }

                $now = now();
                DB::table('public.verinox_user_password_reset_tokens')->where('user_id', $user->getKey())->delete();
                DB::table('public.verinox_user_password_reset_tokens')->insert([
                    'user_id' => $user->getKey(),
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => $now->copy()->addMinutes(self::TOKEN_TTL_MINUTES),
                    'created_at' => $now,
                ]);

                return true;
            }, 3);
        } catch (\Throwable $exception) {
            Log::warning('verinox.password_reset.request_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Password reset is temporarily unavailable.'], 503);
        }

        if ($queued) {
            try {
                Mail::to($email)->queue(new VerinoxUserPasswordResetMail($this->mailConfig->link('/sifre-sifirla'), $token));
            } catch (\Throwable $exception) {
                Log::warning('verinox.password_reset.mail_enqueue_failed', ['exception' => $exception::class]);
            }
        }

        return new JsonResponse(['status' => 'reset_if_eligible'], 202);
    }

    public function reset(ResetVerinoxUserPasswordRequest $request): JsonResponse
    {
        /** @var array{email: string, token: string, password: string} $validated */
        $validated = $request->validated();
        $email = $this->identityHasher->normalize($validated['email']);
        $tokenHash = hash('sha256', $validated['token']);

        try {
            $updated = DB::transaction(function () use ($email, $tokenHash, $validated): bool {
                /** @var User|null $user */
                $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
                if (! $user instanceof User
                    || $user->email_verified_at === null
                    || $user->status !== 'active'
                    || $user->deletion_requested_at !== null) {
                    return false;
                }

                $record = DB::table('public.verinox_user_password_reset_tokens')
                    ->where('user_id', $user->getKey())
                    ->where('token_hash', $tokenHash)
                    ->whereNull('used_at')
                    ->where('expires_at', '>', now())
                    ->lockForUpdate()
                    ->first();
                if ($record === null) {
                    return false;
                }

                $user->forceFill(['password_hash' => Hash::make($validated['password'])])->save();
                $user->tokens()->delete();
                DB::table('public.verinox_user_password_reset_tokens')->where('user_id', $user->getKey())->delete();
                Log::info('auth.verinox_password_reset_completed', ['user_id' => $user->getKey()]);

                return true;
            }, 3);
        } catch (\Throwable $exception) {
            Log::warning('verinox.password_reset.failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Password reset is temporarily unavailable.'], 503);
        }

        if (! $updated) {
            return new JsonResponse(['error' => 'Reset token is invalid or expired.'], 422);
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
