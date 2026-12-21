<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Platform wide, encrypted identity-provider configuration for operator SSO. */
final class PlatformIdentityProviderSettingsRepository
{
    private const TABLE = 'platform_identity_provider_settings';

    /** @var list<string> */
    private const KEYS = [
        'google_web_client_id',
        'google_android_client_id',
        'google_ios_client_id',
        'google_ios_reversed_client_id',
        'microsoft_client_id',
        'microsoft_tenant_id',
        'microsoft_web_redirect_uri',
        'microsoft_android_redirect_uri',
        'microsoft_android_signature_hash',
        'microsoft_ios_redirect_uri',
    ];

    /** @return array{settings: array<string, string>, source: 'database'|'environment'} */
    public function all(): array
    {
        $environment = $this->environmentSettings();
        $stored = $this->storedSettings();

        return [
            'settings' => array_replace($environment, $stored ?? []),
            'source' => $stored === null ? 'environment' : 'database',
        ];
    }

    /** @return array<string, string> */
    public function current(): array
    {
        return $this->all()['settings'];
    }

    /** @param array<string, string|null> $changes
     *  @return array<string, string>
     */
    public function save(array $changes, ?string $updatedBy): array
    {
        $settings = $this->current();
        foreach (self::KEYS as $key) {
            if (array_key_exists($key, $changes)) {
                $settings[$key] = trim((string) ($changes[$key] ?? ''));
                if ($key === 'microsoft_tenant_id') {
                    $settings[$key] = strtolower($settings[$key]);
                }
            }
        }

        $encrypted = Crypt::encryptString(json_encode($settings, JSON_THROW_ON_ERROR));
        DB::table(self::TABLE)->updateOrInsert(['id' => 1], [
            'settings' => $encrypted,
            'updated_by' => $updatedBy,
            'updated_at' => now(),
            'created_at' => now(),
        ]);

        return $settings;
    }

    /** @return array<string, string> */
    private function environmentSettings(): array
    {
        return [
            'google_web_client_id' => (string) config('services.google.web_client_id', ''),
            'google_android_client_id' => (string) config('services.google.android_client_id', ''),
            'google_ios_client_id' => (string) config('services.google.ios_client_id', ''),
            'google_ios_reversed_client_id' => (string) config('services.google.ios_reversed_client_id', ''),
            'microsoft_client_id' => (string) config('services.microsoft.platform_client_id', ''),
            'microsoft_tenant_id' => (string) config('services.microsoft.platform_tenant_id', ''),
            'microsoft_web_redirect_uri' => (string) config('services.microsoft.platform_web_redirect_uri', ''),
            'microsoft_android_redirect_uri' => (string) config('services.microsoft.platform_android_redirect_uri', ''),
            'microsoft_android_signature_hash' => (string) config('services.microsoft.platform_android_signature_hash', ''),
            'microsoft_ios_redirect_uri' => (string) config('services.microsoft.platform_ios_redirect_uri', ''),
        ];
    }

    /** @return array<string, string>|null */
    private function storedSettings(): ?array
    {
        try {
            $row = DB::table(self::TABLE)->where('id', 1)->first();
            if ($row === null || ! is_string($row->settings ?? null)) {
                return null;
            }

            $decoded = json_decode(Crypt::decryptString($row->settings), true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                return null;
            }

            $settings = [];
            foreach (self::KEYS as $key) {
                if (isset($decoded[$key]) && is_string($decoded[$key])) {
                    $settings[$key] = $decoded[$key];
                }
            }

            return $settings;
        } catch (\Throwable $exception) {
            // Existing environment credentials must keep working before the
            // migration is applied and if a database read is temporarily down.
            Log::warning('platform.identity_provider_settings.unavailable', [
                'exception' => $exception::class,
            ]);

            return null;
        }
    }
}
