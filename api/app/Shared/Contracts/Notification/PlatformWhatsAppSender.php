<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Sends a short, consented customer notice through the platform WhatsApp connection. */
interface PlatformWhatsAppSender
{
    public function sendToPhone(string $phone, string $title, string $body): string;
}
