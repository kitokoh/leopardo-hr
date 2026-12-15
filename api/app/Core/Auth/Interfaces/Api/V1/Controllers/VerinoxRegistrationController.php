<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\User;
use App\Core\Auth\Infrastructure\Mail\VerinoxUserEmailVerificationMail;
use App\Core\Auth\Infrastructure\Services\UserAuthService;
use App\Core\Auth\Infrastructure\Services\VerinoxIdentityHasher;
use App\Core\Auth\Infrastructure\Services\VerinoxMailConfig;
use App\Core\Auth\Interfaces\Api\V1\Requests\StartVerinoxRegistrationRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\VerifyVerinoxRegistrationRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Inscription Verinox : code a 8 chiffres envoye par e-mail avant toute
 * creation d'identite. Les reponses de `start` sont identiques pour tous les
 * appelants (anti-enumeration) ; l'adresse en attente n'est stockee que sous
 * forme HMAC et les noms sont chiffres.
 */
final class VerinoxRegistrationController extends Controller
{
    private const CODE_TTL_MINUTES = 20;

    private const MAX_ATTEMPTS = 5;

    private const MAX_SENDS_PER_HOUR = 5;

    private const RESEND_DELAY_SECONDS = 60;

    public function __construct(
        private readonly UserAuthService $userAuthService,
        private readonly VerinoxMailConfig $mailConfig,
        private readonly VerinoxIdentityHasher $identityHasher,
    ) {}

    public function start(StartVerinoxRegistrationRequest $request): JsonResponse
    {
        if (! (bool) config('services.verinox.registration_enabled', false) || ! $this->mailConfig->ready()) {
            return new JsonResponse(['error' => 'Registration is temporarily unavailable.'], 503);
        }

        /** @var array{first_name: string, last_name: string, email: string} $validated */
        $validated = $request->validated();
        $email = $this->identityHasher->normalize($validated['email']);
        $firstName = trim($validated['first_name']);
        $lastName = trim($validated['last_name']);
        $emailHash = $this->identityHasher->hash($email);
        $code = (string) random_int(10000000, 99999999);
        $verificationUrl = $this->mailConfig->link('/kayit');
        $send = false;
        $recipient = $email;

        try {
            DB::transaction(function () use ($email, $firstName, $lastName, $emailHash, $code, &$send, &$recipient): void {
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-registration:'.$emailHash]);
                }

                /** @var User|null $existing */
                $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
                if ($existing instanceof User && ($existing->email_verified_at !== null || $existing->status !== 'active' || $existing->deletion_requested_at !== null)) {
                    return;
                }
                $existingUserId = $existing?->getKey();

                $pending = DB::table('public.verinox_pending_registrations')->where('email_hash', $emailHash)->lockForUpdate()->first();
                if ($pending === null && $existingUserId !== null) {
                    $pending = DB::table('public.verinox_pending_registrations')->where('existing_user_id', $existingUserId)->lockForUpdate()->first();
                }

                $now = now();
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
                    DB::table('public.verinox_pending_registrations')->where('id', $pending->id)->update([
                        'existing_user_id' => $existingUserId,
                        'first_name' => Crypt::encryptString($firstName),
                        'last_name' => Crypt::encryptString($lastName),
                        'verification_code_hash' => Hash::make($code),
                        'attempts' => 0,
                        'send_count' => $sendCount + 1,
                        'send_window_started_at' => $sendCount === 0 ? $now : $windowStart,
                        'resend_after' => $now->copy()->addSeconds(self::RESEND_DELAY_SECONDS),
                        'expires_at' => $now->copy()->addMinutes(self::CODE_TTL_MINUTES),
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('public.verinox_pending_registrations')->insert([
                        'id' => (string) Str::uuid(),
                        'existing_user_id' => $existingUserId,
                        'email_hash' => $emailHash,
                        'first_name' => Crypt::encryptString($firstName),
                        'last_name' => Crypt::encryptString($lastName),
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
                $recipient = $existing instanceof User ? (string) $existing->email : $email;
            }, 3);
        } catch (\Throwable $exception) {
            Log::warning('verinox.registration.start_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Registration is temporarily unavailable.'], 503);
        }

        if ($send) {
            try {
                Mail::to($recipient)->queue(new VerinoxUserEmailVerificationMail($code, $verificationUrl));
            } catch (\Throwable $exception) {
                Log::warning('verinox.registration.mail_enqueue_failed', ['exception' => $exception::class]);
            }
        }

        return new JsonResponse(['status' => 'verification_if_eligible'], 202);
    }

    public function verify(VerifyVerinoxRegistrationRequest $request): JsonResponse
    {
        if (! (bool) config('services.verinox.registration_enabled', false)) {
            return new JsonResponse(['error' => 'Registration is temporarily unavailable.'], 503);
        }

        /** @var array{email: string, code: string, password: string} $validated */
        $validated = $request->validated();
        $email = $this->identityHasher->normalize($validated['email']);
        $emailHash = $this->identityHasher->hash($email);

        /** @var array{state: string, result?: array{user: User, token: string, token_type: string, token_expires_at: ?string}} $result */
        $result = DB::transaction(function () use ($email, $emailHash, $validated): array {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-registration:'.$emailHash]);
            }

            $pending = DB::table('public.verinox_pending_registrations')->where('email_hash', $emailHash)->lockForUpdate()->first();
            if ($pending === null
                || (int) $pending->attempts >= self::MAX_ATTEMPTS
                || ! Carbon::parse((string) $pending->expires_at)->isFuture()) {
                return ['state' => 'invalid'];
            }
            if (! Hash::check($validated['code'], (string) $pending->verification_code_hash)) {
                DB::table('public.verinox_pending_registrations')->where('id', $pending->id)->update([
                    'attempts' => (int) $pending->attempts + 1,
                    'updated_at' => now(),
                ]);

                return ['state' => 'invalid'];
            }

            /** @var User|null $user */
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if ($user instanceof User) {
                if ($user->email_verified_at !== null || $user->status !== 'active' || $user->deletion_requested_at !== null) {
                    return ['state' => 'invalid'];
                }
                $issued = $this->userAuthService->verifyExistingEmail($user, $validated['password']);
            } else {
                try {
                    $firstName = Crypt::decryptString((string) $pending->first_name);
                    $lastName = Crypt::decryptString((string) $pending->last_name);
                } catch (\Throwable) {
                    return ['state' => 'invalid'];
                }
                $issued = $this->userAuthService->registerVerifiedEmail($firstName, $lastName, $email, $validated['password']);
            }

            DB::table('public.verinox_pending_registrations')->where('id', $pending->id)->delete();

            return ['state' => 'created', 'result' => $issued];
        }, 3);

        if ($result['state'] !== 'created' || ! isset($result['result'])) {
            return new JsonResponse(['error' => __('auth.verinox_registration_code_invalid')], 422);
        }

        $issued = $result['result'];

        return new JsonResponse([
            'data' => $this->formatUser($issued['user']),
            'token' => $issued['token'],
            'token_type' => $issued['token_type'],
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => (string) $user->getKey(),
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $user->avatar_url,
            'provider' => $user->provider,
            'preferred_language' => $user->preferred_language,
            'status' => $user->status,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'account_type' => 'user',
        ];
    }
}
