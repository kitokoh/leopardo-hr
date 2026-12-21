<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class PlatformPasswordResetMail extends Mailable
{
    public function __construct(public readonly string $code)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verinox operatör hesabı parola kurtarma kodu');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.platform-password-reset',
            with: ['code' => $this->code],
        );
    }
}
