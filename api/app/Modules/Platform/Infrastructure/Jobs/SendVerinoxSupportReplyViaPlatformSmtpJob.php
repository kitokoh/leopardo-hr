<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Jobs;

use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;
use App\Modules\Platform\Infrastructure\Mail\VerinoxSupportReplyMail;
use App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider;
use App\Shared\Services\OutboundSmtpTransportFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailer;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Delivers a Verinox support alert using the active platform SMTP connector. */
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
    ): void {
        $mail = (new VerinoxSupportReplyMail(
            title: $this->title,
            body: $this->body,
            portalUrl: $this->portalUrl,
            clientId: $this->clientId ?? null,
            notificationId: $this->notificationId ?? null,
            recipientAtEnqueue: $this->recipient,
        ))->locale($this->locale);

        // Refuse a revoked identity before resolving or constructing a transport.
        if (! $mail->deliveryAllowed()) {
            $mail->logSuppressedDelivery();

            return;
        }

        $credentials = $credentialsProvider->current();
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
        $mail->from($credentials->fromAddress, $credentials->fromName);

        $mailer->to($this->recipient)->locale($this->locale)->sendNow($mail);
    }
}
