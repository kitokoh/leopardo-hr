<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Resolves the platform-owned outbound SMTP sender without a tenant context. */
interface PlatformSmtpCredentialsProvider
{
    public function current(): ?TenantSmtpCredentials;
}
