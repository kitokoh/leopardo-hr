<?php

declare(strict_types=1);

namespace App\Modules\Connectors\Infrastructure\Services;

use App\Shared\Contracts\Notification\PlatformWhatsAppCredentialsProvider;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentials;

/** Resolves the active, platform-owned WhatsApp Cloud API connection. */
final class PlatformWhatsAppCredentialsResolver implements PlatformWhatsAppCredentialsProvider
{
    public function __construct(private readonly ActivePlatformConnectorSelector $selector) {}

    public function current(): ?TenantWhatsAppCredentials
    {
        $connection = $this->selector->forCatalogKey('whatsapp_business');

        if ($connection === null) {
            return null;
        }

        $phoneNumberId = trim((string) ($connection->config['phone_number_id'] ?? ''));
        $templateName = trim((string) ($connection->config['template_name'] ?? ''));
        $languageCode = trim((string) ($connection->config['language_code'] ?? ''));
        $accessToken = trim((string) (($connection->secrets ?? [])['access_token'] ?? ''));

        if ($accessToken === ''
            || preg_match('/^[0-9]{5,32}$/', $phoneNumberId) !== 1
            || preg_match('/^[a-z0-9_]{1,512}$/i', $templateName) !== 1
            || preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/', $languageCode) !== 1) {
            return null;
        }

        return new TenantWhatsAppCredentials($phoneNumberId, $accessToken, $templateName, $languageCode);
    }
}
