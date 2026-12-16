<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Secrets for one tenant's WhatsApp sender, held in memory only. */
final readonly class TenantWhatsAppCredentials
{
    public function __construct(
        public string $phoneNumberId,
        public string $accessToken,
        public string $templateName,
        public string $languageCode,
    ) {}
}
