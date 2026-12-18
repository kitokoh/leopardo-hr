<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure\Services;

use App\Modules\Notification\Infrastructure\Services\Providers\WhatsappCloudApiMessageProvider;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentialsProvider;
use App\Shared\Contracts\Notification\TenantWhatsAppSender;

/** Adapts the tenant connector to the shared, recipient-agnostic contract. */
final class TenantWhatsAppMessageSender implements TenantWhatsAppSender
{
    public function __construct(private readonly TenantWhatsAppCredentialsProvider $credentials) {}

    public function sendToPhone(string $companyId, string $phone, string $title, string $body): string
    {
        $config = $this->credentials->forCompany($companyId);
        if ($config === null) {
            return 'unconfigured';
        }

        return (new WhatsappCloudApiMessageProvider(
            $config->phoneNumberId,
            $config->accessToken,
            templateName: $config->templateName,
            languageCode: $config->languageCode,
        ))->sendToPhone($phone, $title, $body);
    }
}
