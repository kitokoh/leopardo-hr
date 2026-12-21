<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Services;

use App\Core\Auth\Infrastructure\Services\SSO\OidcIdTokenValidator;
use RuntimeException;

final class PlatformIdentityTokenVerifier
{
    public function __construct(
        private readonly GoogleIdentityVerifier $googleIdentityVerifier,
        private readonly OidcIdTokenValidator $oidcIdTokenValidator,
        private readonly PlatformIdentityProviderSettingsRepository $providerSettings,
    ) {}

    /** @return array{email: string, subject: string} */
    public function verify(string $provider, string $idToken): array
    {
        if ($provider === 'google') {
            $settings = $this->providerSettings->current();
            $audiences = array_values(array_filter([
                $settings['google_web_client_id'],
                $settings['google_android_client_id'],
                $settings['google_ios_client_id'],
            ], static fn (string $audience): bool => $audience !== ''));

            if ($audiences === []) {
                // Keep compatibility for deployments configured only through
                // the legacy environment variables.
                $identity = $this->googleIdentityVerifier->verify($idToken);
            } else {
                $claims = $this->oidcIdTokenValidator->validate($idToken, [
                    'issuer' => 'https://accounts.google.com',
                    'client_id' => $settings['google_web_client_id'],
                    'audiences' => $audiences,
                    'nonce' => null,
                    'jwks_uri' => 'https://www.googleapis.com/oauth2/v3/certs',
                ]);

                if (($claims['email_verified'] ?? false) !== true
                    || ! is_string($claims['email'] ?? null)
                    || ! is_string($claims['sub'] ?? null)
                    || trim($claims['email']) === ''
                    || trim($claims['sub']) === '') {
                    throw new RuntimeException('Le jeton Google ne contient pas une adresse vérifiée.');
                }

                $identity = [
                    'email' => strtolower(trim($claims['email'])),
                    'google_id' => $claims['sub'],
                ];
            }

            return [
                'email' => strtolower($identity['email']),
                'subject' => $identity['google_id'],
            ];
        }

        if ($provider !== 'microsoft') {
            throw new RuntimeException('Fournisseur d’identité non autorisé.');
        }

        $settings = $this->providerSettings->current();
        $tenantId = $settings['microsoft_tenant_id'];
        $clientId = $settings['microsoft_client_id'];
        if ($tenantId === '' || $clientId === '') {
            throw new RuntimeException('Microsoft SSO n’est pas configuré.');
        }

        $issuer = 'https://login.microsoftonline.com/'.$tenantId.'/v2.0';
        $claims = $this->oidcIdTokenValidator->validate($idToken, [
            'issuer' => $issuer,
            'client_id' => $clientId,
            'audiences' => [$clientId],
            'nonce' => null,
            'jwks_uri' => 'https://login.microsoftonline.com/'.$tenantId.'/discovery/v2.0/keys',
        ]);

        $claimTenant = strtolower((string) ($claims['tid'] ?? ''));
        $email = strtolower(trim((string) ($claims['email'] ?? $claims['preferred_username'] ?? '')));
        $subject = (string) ($claims['oid'] ?? $claims['sub'] ?? '');

        if ($claimTenant !== strtolower($tenantId) || $email === '' || $subject === '') {
            throw new RuntimeException('Le jeton Microsoft ne contient pas l’identité attendue.');
        }

        return ['email' => $email, 'subject' => $subject];
    }
}
