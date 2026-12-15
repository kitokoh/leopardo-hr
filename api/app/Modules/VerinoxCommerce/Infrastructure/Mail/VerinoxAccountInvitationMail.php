<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerinoxAccountInvitationMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public readonly string $portalUrl;

    public function __construct(public readonly string $code, public readonly string $accountName)
    {
        $this->onQueue('emails');
        $this->afterCommit();
        $this->portalUrl = rtrim((string) config('services.verinox.console_url', 'https://panel.verinox.com.tr'), '/').'/hesap';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('services.verinox.mail_from_address'), 'Verinox'),
            subject: 'Verinox müşteri hesabı daveti',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.verinox-account-invitation', with: ['code' => $this->code, 'accountName' => $this->accountName, 'portalUrl' => $this->portalUrl]);
    }
}
