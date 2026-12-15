<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerinoxUserEmailVerificationMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly string $verificationUrl,
    ) {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('services.verinox.mail_from_address'), 'Verinox'),
            subject: 'Verinox e-posta doğrulama kodunuz',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.verinox-user-email-verification',
            with: ['code' => $this->code, 'verificationUrl' => $this->verificationUrl],
        );
    }
}
