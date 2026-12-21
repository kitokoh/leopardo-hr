<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Infrastructure\Services\PlatformIdentityTokenVerifier;
use App\Core\Auth\Infrastructure\Services\SuperAdminService;
use App\Core\Auth\Interfaces\Api\V1\Requests\PlatformSsoMfaRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\PlatformSsoRequest;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class PlatformSsoController extends Controller
{
    public function __construct(
        private readonly PlatformIdentityTokenVerifier $identityTokenVerifier,
        private readonly SuperAdminService $superAdminService,
    ) {}

    public function login(PlatformSsoRequest $request, string $provider): JsonResponse
    {
        try {
            $identity = $this->identityTokenVerifier->verify(
                $provider,
                $request->validated('id_token'),
            );
        } catch (Throwable $exception) {
            Log::notice('platform.sso.token_rejected', [
                'provider' => $provider,
                'exception' => $exception::class,
            ]);

            return new JsonResponse([
                'error' => 'INVALID_SSO_IDENTITY',
                'message' => 'La connexion fournisseur n’a pas pu être vérifiée.',
            ], 401);
        }

        /** @var SuperAdmin|null $admin */
        $admin = SuperAdmin::query()
            ->whereRaw('LOWER(email) = ?', [$identity['email']])
            ->first();

        if ($admin === null || $admin->status !== 'active') {
            return new JsonResponse([
                'error' => 'INVALID_CREDENTIALS',
                'message' => 'Ce compte opérateur ne peut pas ouvrir de session.',
            ], 401);
        }

        if ($admin->two_fa_secret) {
            $challengeId = Str::random(64);
            Cache::put($this->challengeKey($challengeId), [
                'super_admin_id' => $admin->id,
                'provider' => $provider,
                'attempts' => 0,
            ], now()->addMinutes(5));

            return new JsonResponse([
                'error' => 'TWO_FA_REQUIRED',
                'message' => 'La vérification MFA est obligatoire.',
                'challenge_id' => $challengeId,
            ], 202);
        }

        return $this->issueToken($admin, $request->validated('device_name'));
    }

    public function verifyMfa(PlatformSsoMfaRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $challengeId = $validated['challenge_id'];
        $key = $this->challengeKey($challengeId);
        $challenge = Cache::get($key);

        if (! is_array($challenge) || ! isset($challenge['super_admin_id'])) {
            return new JsonResponse([
                'error' => 'INVALID_SSO_CHALLENGE',
                'message' => 'La vérification a expiré. Recommencez la connexion.',
            ], 401);
        }

        /** @var SuperAdmin|null $admin */
        $admin = SuperAdmin::query()
            ->whereKey((int) $challenge['super_admin_id'])
            ->where('status', 'active')
            ->first();

        if ($admin === null || ! $admin->two_fa_secret) {
            Cache::forget($key);

            return new JsonResponse(['error' => 'INVALID_SSO_CHALLENGE'], 401);
        }

        if (! $this->superAdminService->verifyCode($admin, $validated['two_fa_code'])) {
            $attempts = (int) ($challenge['attempts'] ?? 0) + 1;
            if ($attempts >= 5) {
                Cache::forget($key);
            } else {
                $challenge['attempts'] = $attempts;
                Cache::put($key, $challenge, now()->addMinutes(5));
            }

            return new JsonResponse([
                'error' => 'INVALID_2FA_CODE',
                'message' => 'Le code MFA est incorrect.',
            ], 401);
        }

        Cache::forget($key);

        return $this->issueToken($admin, $validated['device_name'] ?? null);
    }

    private function issueToken(SuperAdmin $admin, ?string $deviceName): JsonResponse
    {
        $mfaRequired = (bool) config('platform.mfa_required', true);
        $enrollmentPending = $mfaRequired && ! $admin->two_fa_secret;
        $token = $enrollmentPending
            ? $admin->createToken($deviceName ?? 'platform-sso-enrollment', ['platform:mfa-enrollment'])->plainTextToken
            : $admin->createToken($deviceName ?? 'platform-sso')->plainTextToken;

        return new JsonResponse([
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'super_admin',
                'mfa_enrollment_required' => $enrollmentPending,
                'platform_role' => $admin->platformRole()->value,
                'permissions' => $admin->platformRole()->permissionValues(),
                'two_fa_enabled' => (bool) $admin->two_fa_secret,
            ],
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    private function challengeKey(string $challengeId): string
    {
        return 'platform_sso_mfa:'.hash('sha256', $challengeId);
    }
}
