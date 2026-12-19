<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Notification;

/** Revokes phone-bound customer WhatsApp consent when an identity changes its phone. */
interface WhatsAppConsentRevoker
{
    public function revokeForPhoneChange(int $userId): void;
}
