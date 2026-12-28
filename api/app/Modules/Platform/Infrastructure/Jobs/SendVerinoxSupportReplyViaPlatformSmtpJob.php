<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Jobs;

use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;
use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Application\Contracts\VerinoxNotificationPreferenceReader;
use App\Modules\Platform\Domain\Models\PublicNotification;
use App\Modules\Platform\Infrastructure\Mail\VerinoxSupportReplyMail;
use App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider;
use App\Shared\Services\OutboundSmtpTransportFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailer;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Rechecks consent before selecting the platform connector or the configured mailer. */
final class SendVerinoxSupportReplyViaPlatformSmtpJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(
        public readonly string $recipient,
        public readonly string $locale,
        public readonly string $title,
        public readonly string $body,
        public readonly string $portalUrl,
        public readonly ?int $clientId = null,
        public readonly ?int $notificationId = null,
    ) {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    public function handle(
        PlatformSmtpCredentialsProvider $credentialsProvider,
        OutboundSmtpTransportFactory $transportFactory,
        VerinoxMailSettings $mailSettings,
        VerinoxNotificationPreferenceReader $preferences,
    ): void {
        if (! $this->deliveryAllowed($preferences)) {
            Log::info('verinox.support_email.suppressed', [
                'notification_id' => $this->notificationId ?? null,
            ]);

            return;
        }

        $credentials = $credentialsProvider->current();
        $mail = new VerinoxSupportReplyMail(
            title: $this->title,
            body: $this->body,
            portalUrl: $this->portalUrl,
            recipientAtEnqueue: $this->recipient,
            sender: $credentials !== null ? new Address($credentials->fromAddress, $credentials->fromName) : null,
        );

        if ($credentials === null) {
            if (! $mailSettings->ready()) {
                Log::warning('Verinox support email was not sent because no active SMTP connection is available.');

                return;
            }

            Mail::to($this->recipient)->locale($this->locale)->sendNow($mail);

            return;
        }

        $transport = $transportFactory->make(
            $credentials->host,
            $credentials->port,
            $credentials->encryption,
            $credentials->username,
            $credentials->password,
        );
        $mailer = new Mailer('platform-connector-smtp', app('view'), $transport, app('events'));

        $mailer->to($this->recipient)->locale($this->locale)->sendNow($mail);
    }

    private function deliveryAllowed(VerinoxNotificationPreferenceReader $preferences): bool
    {
        // Older encrypted jobs did not bind an address to a user and a notice.
        if (! isset($this->clientId, $this->notificationId)) {
            return false;
        }

        $client = User::query()->find($this->clientId);
        if (! $client instanceof User
            || $client->status !== 'active'
            || $client->deletion_requested_at !== null
            || $client->email_verified_at === null
            || trim((string) $client->email) !== $this->recipient
            || filter_var($this->recipient, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        return PublicNotification::query()
            ->whereKey($this->notificationId)
            ->where('user_id', $this->clientId)
            ->where('type', PublicNotification::TYPE_VERINOX_SUPPORT_REPLY)
            ->exists()
            && $preferences->supportEmailEnabled($this->clientId);
    }
}
