<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Core\Auth\Infrastructure\Mail\VerinoxEmailChangedNoticeMail;
use App\Core\Auth\Infrastructure\Mail\VerinoxEmailChangeVerificationMail;
use App\Core\Auth\Infrastructure\Services\VerinoxIdentityHasher;
use App\Core\Auth\Infrastructure\Services\VerinoxMailConfig;
use App\Core\Auth\Interfaces\Api\V1\Requests\StartVerinoxEmailChangeRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\VerifyVerinoxEmailChangeRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Changement d'adresse e-mail Verinox : re-authentification par le mot de
 * passe courant, code a 8 chiffres envoye a la nouvelle adresse, puis
 * revocation de toutes les sessions. La nouvelle adresse n'est indexee que
 * sous forme HMAC en attente.
 */
final class VerinoxEmailChangeController extends Controller
{
    private const CODE_TTL_MINUTES = 20;
    private const MAX_ATTEMPTS = 5;
    private const MAX_SENDS_PER_HOUR = 5;
    private const RESEND_DELAY_SECONDS = 60;

    public function __construct(
        private readonly VerinoxMailConfig $mailConfig,
        private readonly VerinoxIdentityHasher $identityHasher,
    ) {}

    public function start(StartVerinoxEmailChangeRequest $request): JsonResponse
    {
        if (! (bool) config('services.verinox.email_change_enabled', false) || ! $this->mailConfig->ready()) {
            return new JsonResponse(['error' => 'Email change is temporarily unavailable.'], 503);
        }

        /** @var array{new_email: string, current_password: string} $validated */
        $validated = $request->validated();
        /** @var User $user */
        $user = $request->user('user_api');
        if ($user->email_verified_at === null) {
            return new JsonResponse(['error' => 'A verified email identity is required.'], 403);
        }
        if (! $user->password_hash || ! Hash::check($validated['current_password'], $user->password_hash)) {
            return new JsonResponse(['error' => 'INVALID_CURRENT_PASSWORD', 'message' => 'Mevcut parola hatalı.'], 422);
        }

        $currentEmail = $this->identityHasher->normalize((string) $user->email);
        $newEmail = $this->identityHasher->normalize($validated['new_email']);
        if ($newEmail === $currentEmail) {
            return new JsonResponse(['error' => 'SAME_EMAIL', 'message' => 'Yeni adres mevcut adresle aynı.'], 422);
        }

        $newHash = $this->identityHasher->hash($newEmail);
        $code = (string) random_int(10000000, 99999999);
        $send = false;

        try {
            DB::transaction(function () use ($user, $newEmail, $newHash, $code, &$send): void {
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-email-change:'.$newHash]);
                }

                /** @var User|null $locked */
                $locked = User::query()->whereKey($user->getKey())
                    ->where('status', 'active')
                    ->whereNotNull('email_verified_at')
                    ->lockForUpdate()
                    ->first();
                if (! $locked instanceof User) {
                    return;
                }

                $taken = User::query()->whereRaw('LOWER(email) = ?', [$newEmail])->whereKeyNot($locked->getKey())->exists();
                if ($taken) {
                    return;
                }

                $now = now();
                $pending = DB::table('public.verinox_email_change_requests')->where('user_id', $locked->getKey())->lockForUpdate()->first();
                if ($pending !== null) {
                    if ($pending->resend_after !== null && Carbon::parse((string) $pending->resend_after)->isFuture()) {
                        return;
                    }
                    $windowStart = Carbon::parse((string) $pending->send_window_started_at);
                    $sendCount = (int) $pending->send_count;
                    if (! $windowStart->greaterThan($now->copy()->subHour())) {
                        $sendCount = 0;
                    }
                    if ($sendCount >= self::MAX_SENDS_PER_HOUR) {
                        return;
                    }
                    DB::table('public.verinox_email_change_requests')->where('id', $pending->id)->update([
                        'new_email_hash' => $newHash,
                        'verification_code_hash' => Hash::make($code),
                        'attempts' => 0,
                        'send_count' => $sendCount + 1,
                        'send_window_started_at' => $sendCount === 0 ? $now : $windowStart,
                        'resend_after' => $now->copy()->addSeconds(self::RESEND_DELAY_SECONDS),
                        'expires_at' => $now->copy()->addMinutes(self::CODE_TTL_MINUTES),
                        'updated_at' => $now,
                    ]);
                } else {
                    $otherPending = DB::table('public.verinox_email_change_requests')
                        ->where('new_email_hash', $newHash)
                        ->where('user_id', '!=', $locked->getKey())
                        ->lockForUpdate()
                        ->first();
                    if ($otherPending !== null) {
                        return;
                    }
                    DB::table('public.verinox_email_change_requests')->insert([
                        'id' => (string) Str::uuid(),
                        'user_id' => $locked->getKey(),
                        'new_email_hash' => $newHash,
                        'verification_code_hash' => Hash::make($code),
                        'attempts' => 0,
                        'send_count' => 1,
                        'send_window_started_at' => $now,
                        'resend_after' => $now->copy()->addSeconds(self::RESEND_DELAY_SECONDS),
                        'expires_at' => $now->copy()->addMinutes(self::CODE_TTL_MINUTES),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $send = true;
            }, 3);
        } catch (\Throwable $exception) {
            Log::warning('verinox.email_change.start_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Email change is temporarily unavailable.'], 503);
        }

        if ($send) {
            try {
                Mail::to($newEmail)->queue(new VerinoxEmailChangeVerificationMail($code));
            } catch (\Throwable $exception) {
                Log::warning('verinox.email_change.mail_enqueue_failed', ['exception' => $exception::class]);
            }
        }

        return new JsonResponse(['status' => 'verification_if_eligible'], 202);
    }

    public function verify(VerifyVerinoxEmailChangeRequest $request): JsonResponse
    {
        if (! (bool) config('services.verinox.email_change_enabled', false)) {
            return new JsonResponse(['error' => 'Email change is temporarily unavailable.'], 503);
        }

        /** @var array{new_email: string, code: string} $validated */
        $validated = $request->validated();
        /** @var User $user */
        $user = $request->user('user_api');
        $newEmail = $this->identityHasher->normalize($validated['new_email']);
        $newHash = $this->identityHasher->hash($newEmail);

        /** @var array{state: string, old_email?: string} $result */
        $result = DB::transaction(function () use ($request, $user, $newEmail, $newHash, $validated): array {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-email-change:'.$newHash]);
            }

            /** @var User|null $locked */
            $locked = User::query()->whereKey($user->getKey())->where('status', 'active')->lockForUpdate()->first();
            if (! $locked instanceof User) {
                return ['state' => 'invalid'];
            }

            $pending = DB::table('public.verinox_email_change_requests')->where('user_id', $locked->getKey())->lockForUpdate()->first();
            if ($pending === null
                || ! hash_equals((string) $pending->new_email_hash, $newHash)
                || (int) $pending->attempts >= self::MAX_ATTEMPTS
                || ! Carbon::parse((string) $pending->expires_at)->isFuture()) {
                return ['state' => 'invalid'];
            }
            if (! Hash::check($validated['code'], (string) $pending->verification_code_hash)) {
                DB::table('public.verinox_email_change_requests')->where('id', $pending->id)->update([
                    'attempts' => (int) $pending->attempts + 1,
                    'updated_at' => now(),
                ]);

                return ['state' => 'invalid'];
            }

            $taken = User::query()->whereRaw('LOWER(email) = ?', [$newEmail])->whereKeyNot($locked->getKey())->exists();
            if ($taken) {
                return ['state' => 'invalid'];
            }

            $oldEmail = (string) $locked->email;
            $locked->forceFill(['email' => $newEmail, 'email_verified_at' => now()])->save();
            $locked->tokens()->delete();
            DB::table('public.verinox_user_password_reset_tokens')->where('user_id', $locked->getKey())->delete();
            DB::table('public.verinox_email_change_requests')->where('user_id', $locked->getKey())->delete();

            AuditLog::query()->create([
                'company_id' => null,
                'user_id' => null,
                'action' => 'auth.verinox_email_changed',
                'module' => 'auth',
                'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                'auditable_type' => User::class,
                'auditable_id' => $locked->getKey(),
                'old_values' => [],
                'new_values' => [],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                'metadata' => ['customer_user_id' => $locked->getKey(), 'changed_fields' => ['email']],
                'created_at' => now(),
            ]);

            return ['state' => 'changed', 'old_email' => $oldEmail];
        }, 3);

        if ($result['state'] !== 'changed') {
            return new JsonResponse(['error' => 'Email change code is invalid or expired.'], 422);
        }

        if (isset($result['old_email']) && $this->mailConfig->ready()) {
            try {
                Mail::to($result['old_email'])->queue(new VerinoxEmailChangedNoticeMail);
            } catch (\Throwable $exception) {
                Log::warning('verinox.email_change.notice_enqueue_failed', ['exception' => $exception::class]);
            }
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
