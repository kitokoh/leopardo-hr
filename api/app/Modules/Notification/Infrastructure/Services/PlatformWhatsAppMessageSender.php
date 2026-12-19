<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure\Services;

use App\Modules\Notification\Infrastructure\Services\Providers\WhatsappCloudApiMessageProvider;
use App\Shared\Contracts\Notification\PlatformWhatsAppCredentialsProvider;
use App\Shared\Contracts\Notification\PlatformWhatsAppSender;

/** Uses only the active platform-owned WhatsApp connector; no env fallback. */
final class PlatformWhatsAppMessageSender implements PlatformWhatsAppSender
{
    public function __construct(private readonly PlatformWhatsAppCredentialsProvider $credentials) {}

    public function sendToPhone(string $phone, string $title, string $body): string
    {
        $config = $this->credentials->current();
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
