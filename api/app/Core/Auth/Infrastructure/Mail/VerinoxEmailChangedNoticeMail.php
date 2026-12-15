<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerinoxEmailChangedNoticeMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue('emails');
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('services.verinox.mail_from_address'), 'Verinox'),
            subject: 'Verinox hesabınızın e-posta adresi değiştirildi',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.verinox-email-changed-notice');
    }
}
