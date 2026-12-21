<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Jobs;

use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;
use App\Core\Auth\Infrastructure\Mail\PlatformPasswordResetMail;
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

/** Sends recovery codes through the platform SMTP connector, with mail config fallback. */
final class SendPlatformPasswordResetEmailJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(
        public readonly string $recipient,
        public readonly string $code,
    ) {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    public function handle(
        PlatformSmtpCredentialsProvider $credentialsProvider,
        OutboundSmtpTransportFactory $transportFactory,
        VerinoxMailSettings $mailSettings,
    ): void {
        $mail = new PlatformPasswordResetMail($this->code);
        $credentials = $credentialsProvider->current();

        if ($credentials === null) {
            if (! $mailSettings->ready()) {
                Log::warning('platform.password_reset.mail_not_sent', [
                    'reason' => 'no_active_platform_smtp_or_default_mailer',
                ]);

                return;
            }

            Mail::to($this->recipient)->sendNow($mail);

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

        $mailer->to($this->recipient)->sendNow($mail);
    }
}
