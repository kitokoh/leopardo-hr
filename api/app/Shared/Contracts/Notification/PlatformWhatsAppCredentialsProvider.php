<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Resolves the platform-owned WhatsApp sender without a tenant context. */
interface PlatformWhatsAppCredentialsProvider
{
    public function current(): ?TenantWhatsAppCredentials;
}
