<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Mail;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Application\Contracts\VerinoxNotificationPreferenceReader;
use App\Modules\Platform\Application\Contracts\VerinoxSupportReplyWhatsAppSender;
use App\Modules\Platform\Domain\Models\PublicNotification;
use App\Modules\Platform\Infrastructure\Jobs\SendVerinoxSupportReplyWhatsAppJob;
use App\Shared\Contracts\Notification\PlatformWhatsAppCredentialsProvider;

final class QueuedVerinoxSupportReplyWhatsAppSender implements VerinoxSupportReplyWhatsAppSender
{
    public function __construct(
        private readonly VerinoxNotificationPreferenceReader $preferences,
        private readonly PlatformWhatsAppCredentialsProvider $credentials,
    ) {}

    public function queue(User $client, PublicNotification $notification): void
    {
        $phone = trim((string) $client->phone_e164);
        if ($client->status !== 'active'
            || $client->deletion_requested_at !== null
            || $client->phone_verified_at === null
            || preg_match('/^\\+[1-9][0-9]{6,14}$/D', $phone) !== 1
            || ! $this->preferences->supportWhatsAppEnabled((int) $client->getKey())
            || $this->credentials->current() === null) {
            return;
        }

        SendVerinoxSupportReplyWhatsAppJob::dispatch(
            clientId: (int) $client->getKey(),
            notificationId: (int) $notification->getKey(),
            verifiedPhone: $phone,
        );
    }
}
