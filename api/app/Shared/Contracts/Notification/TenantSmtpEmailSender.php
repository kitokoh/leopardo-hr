<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Sends a customer email through the tenant's configured transactional relay. */
interface TenantSmtpEmailSender
{
    public function sendToAddress(string $companyId, string $email, string $subject, string $body): string;
}
