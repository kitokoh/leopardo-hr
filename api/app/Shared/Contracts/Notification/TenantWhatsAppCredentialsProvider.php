<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Resolves an active WhatsApp sender for an explicit tenant. */
interface TenantWhatsAppCredentialsProvider
{
    public function forCompany(string $companyId): ?TenantWhatsAppCredentials;
}
