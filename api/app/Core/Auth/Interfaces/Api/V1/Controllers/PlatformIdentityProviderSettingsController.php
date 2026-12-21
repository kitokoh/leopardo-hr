<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Infrastructure\Services\PlatformIdentityProviderSettingsRepository;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PlatformIdentityProviderSettingsController extends Controller
{
    public function __construct(
        private readonly PlatformIdentityProviderSettingsRepository $repository,
    ) {}

    /** Public OAuth client metadata only; client IDs and redirect URIs are not secrets. */
    public function publicConfig(): JsonResponse
    {
        $settings = $this->repository->current();
        $googleReady = $settings['google_web_client_id'] !== '';
        $microsoftReady = $settings['microsoft_client_id'] !== ''
            && $settings['microsoft_tenant_id'] !== '';

        return response()->json([
            'data' => [
                'google' => [
                    'configured' => $googleReady,
                    'web_client_id' => $settings['google_web_client_id'],
                    'android_client_id' => $settings['google_android_client_id'],
                    'ios_client_id' => $settings['google_ios_client_id'],
                ],
                'microsoft' => [
                    'configured' => $microsoftReady,
                    'client_id' => $settings['microsoft_client_id'],
                    'tenant_id' => $settings['microsoft_tenant_id'],
                    'web_redirect_uri' => $settings['microsoft_web_redirect_uri'],
                    'android_redirect_uri' => $settings['microsoft_android_redirect_uri'],
                    'ios_redirect_uri' => $settings['microsoft_ios_redirect_uri'],
                ],
            ],
        ]);
    }

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->repository->all()]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array:google_web_client_id,google_android_client_id,google_ios_client_id,google_ios_reversed_client_id,microsoft_client_id,microsoft_tenant_id,microsoft_web_redirect_uri,microsoft_android_redirect_uri,microsoft_android_signature_hash,microsoft_ios_redirect_uri'],
            'settings.google_web_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_android_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_ios_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_ios_reversed_client_id' => ['nullable', 'string', 'max:255'],
            'settings.microsoft_client_id' => ['nullable', 'string', 'max:255'],
            'settings.microsoft_tenant_id' => ['nullable', 'uuid'],
            'settings.microsoft_web_redirect_uri' => ['nullable', 'string', 'max:500'],
            'settings.microsoft_android_redirect_uri' => ['nullable', 'string', 'max:500'],
            'settings.microsoft_android_signature_hash' => ['nullable', 'string', 'max:128'],
            'settings.microsoft_ios_redirect_uri' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $settings = $this->repository->save(
                $validated['settings'],
                $request->user()?->email,
            );
        } catch (Throwable $exception) {
            Log::error('platform.identity_provider_settings.write_failed', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'error' => 'IDENTITY_PROVIDER_SETTINGS_UNAVAILABLE',
                'message' => 'Les réglages de connexion ne sont pas disponibles.',
            ], 503);
        }

        Log::info('platform.identity_provider_settings.updated', [
            'keys' => array_keys($validated['settings']),
            'updated_by' => $request->user()?->email,
        ]);

        return response()->json([
            'data' => [
                'settings' => $settings,
                'source' => 'database',
            ],
        ]);
    }
}
