<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Contracts\SmsCodeSenderContract;
use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Shared\Contracts\Notification\WhatsAppConsentRevoker;
use App\Support\PhoneNumber;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** Verifies a newly supplied phone before attaching it to an authenticated identity. */
final class UserPhoneVerificationController extends Controller
{
    private const CODE_TTL_MINUTES = 10;

    private const MAX_SEND_PER_PHONE = 3;

    private const MAX_VERIFY_ATTEMPTS = 5;

    public function request(Request $request, SmsCodeSenderContract $sms): JsonResponse
    {
        $input = $request->validate([
            'phone_e164' => ['required', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'size:2'],
            'current_password' => ['required', 'string', 'max:1024'],
        ]);
        /** @var User $user */
        $user = $request->user('user_api');

        if (! is_string($user->password_hash) || ! Hash::check($input['current_password'], $user->password_hash)) {
            return new JsonResponse(['error' => __('auth.current_password_incorrect')], 422);
        }

        $phone = PhoneNumber::toE164($input['phone_e164'], $input['country'] ?? null);
        if ($phone === null) {
            return new JsonResponse(['error' => __('auth.public_phone_change_invalid_number')], 422);
        }

        if ($user->phone_e164 === $phone && $user->phone_verified_at !== null) {
            return new JsonResponse(['data' => ['already_verified' => true]]);
        }

        if (! $sms->isConfigured()) {
            return new JsonResponse(['error' => __('auth.public_phone_change_sms_unavailable')], 503);
        }

        $phoneHash = hash('sha256', $phone);
        $userLimit = 'auth:user_phone_verify:user:'.$user->getKey();
        $phoneLimit = 'auth:user_phone_verify:phone:'.$phoneHash;
        $ipLimit = 'auth:user_phone_verify:ip:'.hash('sha256', (string) $request->ip());

        if (RateLimiter::tooManyAttempts($userLimit, self::MAX_SEND_PER_PHONE)
            || RateLimiter::tooManyAttempts($phoneLimit, self::MAX_SEND_PER_PHONE)
            || RateLimiter::tooManyAttempts($ipLimit, 10)) {
            return new JsonResponse(['error' => __('auth.public_phone_change_too_many_attempts')], 429);
        }

        RateLimiter::hit($userLimit, 900);
        RateLimiter::hit($phoneLimit, 900);
        RateLimiter::hit($ipLimit, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $locale = in_array($user->preferred_language, ['tr', 'en', 'fr', 'ar'], true) ? $user->preferred_language : 'fr';
        $traceId = $sms->send($phone, $code, $locale);

        if ($traceId === null) {
            Log::warning('auth.user_phone_verify_delivery_failed', ['user_id' => $user->getKey()]);

            return new JsonResponse(['error' => __('auth.public_phone_change_send_failed')], 503);
        }

        Cache::put($this->cacheKey((int) $user->getKey(), $phone), [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(self::CODE_TTL_MINUTES));

        Log::info('auth.user_phone_verify_code_sent', [
            'user_id' => $user->getKey(),
            'trace_id' => $traceId,
            'phone' => $this->mask($phone),
        ]);

        return new JsonResponse(['data' => ['code_sent' => true]], 202);
    }

    public function verify(Request $request, WhatsAppConsentRevoker $whatsAppConsentRevoker): JsonResponse
    {
        $input = $request->validate([
            'phone_e164' => ['required', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'size:2'],
            'current_password' => ['required', 'string', 'max:1024'],
            'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);
        /** @var User $authenticatedUser */
        $authenticatedUser = $request->user('user_api');
        if (! is_string($authenticatedUser->password_hash)
            || ! Hash::check($input['current_password'], $authenticatedUser->password_hash)) {
            return new JsonResponse(['error' => __('auth.current_password_incorrect')], 422);
        }

        $phone = PhoneNumber::toE164($input['phone_e164'], $input['country'] ?? null);
        if ($phone === null) {
            return new JsonResponse(['error' => __('auth.public_phone_change_invalid_number')], 422);
        }

        $key = $this->cacheKey((int) $authenticatedUser->getKey(), $phone);
        $challenge = Cache::get($key);
        if (! is_array($challenge) || ! is_string($challenge['hash'] ?? null)) {
            return new JsonResponse(['error' => __('auth.public_phone_change_code_expired')], 410);
        }

        $attempts = (int) ($challenge['attempts'] ?? 0);
        if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($key);

            return new JsonResponse(['error' => __('auth.public_phone_change_too_many_attempts')], 429);
        }

        if (! Hash::check($input['code'], $challenge['hash'])) {
            $challenge['attempts'] = $attempts + 1;
            Cache::put($key, $challenge, now()->addMinutes(self::CODE_TTL_MINUTES));

            return new JsonResponse(['error' => __('auth.public_phone_change_code_invalid')], 422);
        }

        Cache::forget($key);

        try {
            $updated = DB::transaction(function () use ($request, $authenticatedUser, $phone, $whatsAppConsentRevoker): ?User {
                /** @var User $user */
                $user = User::query()->whereKey($authenticatedUser->getKey())->lockForUpdate()->firstOrFail();

                if (User::query()->where('phone_e164', $phone)->whereKeyNot($user->getKey())->lockForUpdate()->exists()) {
                    return null;
                }

                if ($user->phone_e164 !== null && $user->phone_e164 !== $phone) {
                    $whatsAppConsentRevoker->revokeForPhoneChange((int) $user->getKey());
                }

                $user->forceFill([
                    'phone' => $phone,
                    'phone_e164' => $phone,
                    'phone_verified_at' => now(),
                ])->save();

                AuditLog::query()->create([
                    'company_id' => null,
                    'user_id' => null,
                    'action' => 'auth.public_phone.verified',
                    'module' => 'auth',
                    'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                    'auditable_type' => User::class,
                    'auditable_id' => $user->getKey(),
                    'old_values' => [],
                    'new_values' => [],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                    'metadata' => ['customer_user_id' => $user->getKey(), 'changed_fields' => ['phone', 'phone_e164', 'phone_verified_at']],
                    'created_at' => now(),
                ]);

                return $user;
            }, 3);
        } catch (QueryException $exception) {
            if (! in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw $exception;
            }

            $updated = null;
        }

        if (! $updated instanceof User) {
            return new JsonResponse(['error' => __('auth.public_phone_change_number_unavailable')], 422);
        }

        return new JsonResponse(['data' => [
            'phone_e164' => $updated->phone_e164,
            'phone_verified_at' => $updated->phone_verified_at?->toIso8601String(),
        ]]);
    }

    private function cacheKey(int $userId, string $phone): string
    {
        return 'auth:user_phone_verify:'.$userId.':'.hash('sha256', $phone);
    }

    private function mask(string $phone): string
    {
        $digits = ltrim($phone, '+');

        return strlen($digits) > 7
            ? '+'.substr($digits, 0, 4).'****'.substr($digits, -3)
            : str_repeat('*', strlen($digits));
    }
}
