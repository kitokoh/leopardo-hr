<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Sends a template notification to a phone using a tenant-owned sender. */
interface TenantWhatsAppSender
{
    public function sendToPhone(string $companyId, string $phone, string $title, string $body): string;
}
