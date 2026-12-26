<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Mail;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Application\Contracts\VerinoxNotificationPreferenceReader;
use App\Modules\Platform\Domain\Models\PublicNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Log;

/** A generic, encrypted email alert; ticket content is deliberately excluded. */
final class VerinoxSupportReplyMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $portalUrl,
        public readonly ?int $clientId = null,
        public readonly ?int $notificationId = null,
        public readonly ?string $recipientAtEnqueue = null,
    ) {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    /**
     * An old queued payload without the original verified identity is unsafe
     * to deliver. Do not retarget it to a newly verified address.
     */
    public function deliveryAllowed(): bool
    {
        if (! isset($this->clientId, $this->notificationId, $this->recipientAtEnqueue)) {
            return false;
        }

        $client = User::query()->find($this->clientId);

        if (! $client instanceof User
            || $client->status !== 'active'
            || $client->deletion_requested_at !== null
            || $client->email_verified_at === null
            || trim((string) $client->email) !== $this->recipientAtEnqueue
            || filter_var($this->recipientAtEnqueue, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        return PublicNotification::query()
            ->whereKey($this->notificationId)
            ->where('user_id', $this->clientId)
            ->where('type', PublicNotification::TYPE_VERINOX_SUPPORT_REPLY)
            ->exists()
            && app(VerinoxNotificationPreferenceReader::class)->supportEmailEnabled($this->clientId);
    }

    /**
     * @param  \Illuminate\Contracts\Mail\Factory|\Illuminate\Contracts\Mail\Mailer  $mailer
     */
    public function send($mailer): ?SentMessage
    {
        // The direct Laravel queue and the platform SMTP job both reach this
        // boundary just before transport. Never substitute a new recipient.
        if (! $this->deliveryAllowed()
            || ! $this->hasTo($this->recipientAtEnqueue ?? '')
            || count($this->to) !== 1
            || $this->cc !== []
            || $this->bcc !== []) {
            $this->logSuppressedDelivery();

            return null;
        }

        return parent::send($mailer);
    }

    public function logSuppressedDelivery(): void
    {
        Log::info('verinox.support_email.suppressed', [
            'notification_id' => $this->notificationId ?? null,
        ]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('services.verinox.mail_from_address'), 'Verinox'),
            subject: $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.verinox-support-reply',
            with: ['title' => $this->title, 'body' => $this->body, 'portalUrl' => $this->portalUrl],
        );
    }
}
