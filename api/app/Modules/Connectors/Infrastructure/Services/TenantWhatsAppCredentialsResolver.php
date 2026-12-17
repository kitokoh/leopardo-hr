<?php

declare(strict_types=1);

namespace App\Modules\Connectors\Infrastructure\Services;

use App\Modules\Connectors\Domain\Models\ConnectorConnection;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentials;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentialsProvider;

/** Resolves WhatsApp secrets from the explicitly scoped tenant database. */
final class TenantWhatsAppCredentialsResolver implements TenantWhatsAppCredentialsProvider
{
    public function forCompany(string $companyId): ?TenantWhatsAppCredentials
    {
        if ($companyId === '') {
            return null;
        }

        $connection = ConnectorConnection::query()
            ->forCompany($companyId)
            ->where('catalog_key', 'whatsapp_business')
            ->where('status', 'active')
            ->orderBy('id')
            ->first();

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
