<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Resolves an active outbound SMTP sender for an explicit tenant. */
interface TenantSmtpCredentialsProvider
{
    public function forCompany(string $companyId): ?TenantSmtpCredentials;
}
