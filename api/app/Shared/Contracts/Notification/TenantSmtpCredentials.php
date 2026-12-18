<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** SMTP settings for one tenant, resolved only for the current delivery. */
final readonly class TenantSmtpCredentials
{
    public function __construct(
        public string $host,
        public int $port,
        public string $encryption,
        public string $username,
        public string $password,
        public string $fromAddress,
        public string $fromName,
    ) {}
}
