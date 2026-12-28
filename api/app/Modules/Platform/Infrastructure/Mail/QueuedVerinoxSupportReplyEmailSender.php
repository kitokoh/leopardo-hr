<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Mail;

use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;
use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Application\Contracts\VerinoxSupportReplyEmailSender;
use App\Modules\Platform\Domain\Models\PublicNotification;
use App\Modules\Platform\Infrastructure\Jobs\SendVerinoxSupportReplyViaPlatformSmtpJob;
use App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider;

final class QueuedVerinoxSupportReplyEmailSender implements VerinoxSupportReplyEmailSender
{
    public function __construct(
        private readonly VerinoxMailSettings $mailConfig,
        private readonly PlatformSmtpCredentialsProvider $platformSmtpCredentials,
    ) {}

    public function queue(User $client, PublicNotification $notification, string $accountId): void
    {
        $email = trim((string) $client->email);
        if ($client->status !== 'active'
            || $client->deletion_requested_at !== null
            || $client->email_verified_at === null
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! $this->mailConfig->consoleReady()
            || (! $this->mailConfig->ready() && $this->platformSmtpCredentials->current() === null)) {
            return;
        }

        $locale = $client->preferred_language;
        if (! in_array($locale, ['ar', 'en', 'fr', 'tr'], true)) {
            $locale = 'fr';
        }

        SendVerinoxSupportReplyViaPlatformSmtpJob::dispatch(
            recipient: $email,
            locale: $locale,
            title: $notification->title,
            body: $notification->body,
            portalUrl: $this->mailConfig->link('hesap/'.rawurlencode($accountId)),
            clientId: $client->id,
            notificationId: $notification->id,
        );
    }
}
