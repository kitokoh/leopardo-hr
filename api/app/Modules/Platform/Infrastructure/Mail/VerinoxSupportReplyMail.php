<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;

/** A generic, encrypted email alert; ticket content is deliberately excluded. */
final class VerinoxSupportReplyMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $portalUrl,
        private readonly ?string $recipientAtEnqueue = null,
        private readonly ?Address $sender = null,
    ) {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    /** @param  \Illuminate\Contracts\Mail\Factory|\Illuminate\Contracts\Mail\Mailer  $mailer */
    public function send($mailer): ?SentMessage
    {
        // Legacy SendQueuedMailable payloads predate the job's consent check.
        if (! isset($this->recipientAtEnqueue)
            || ! $this->hasTo($this->recipientAtEnqueue)
            || count($this->to) !== 1
            || $this->cc !== []
            || $this->bcc !== []) {
            return null;
        }

        return parent::send($mailer);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->sender ?? new Address(config()->string('services.verinox.mail_from_address'), 'Verinox'),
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
