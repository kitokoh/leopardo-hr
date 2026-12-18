<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure\Services;

use App\Mail\CommunicationMail;
use App\Shared\Contracts\Notification\TenantSmtpCredentialsProvider;
use App\Shared\Contracts\Notification\TenantSmtpEmailSender;
use App\Shared\Services\OutboundSmtpTransportFactory;
use Illuminate\Mail\Mailer;

/** Delivers a message with the current tenant's verified SMTP identity. */
final class TenantSmtpMessageSender implements TenantSmtpEmailSender
{
    public function __construct(
        private readonly TenantSmtpCredentialsProvider $credentials,
        private readonly OutboundSmtpTransportFactory $transports,
    ) {}

    public function sendToAddress(string $companyId, string $email, string $subject, string $body): string
    {
        $config = $this->credentials->forCompany($companyId);
        if ($config === null) {
            return 'unconfigured';
        }

        $transport = $this->transports->make(
            $config->host,
            $config->port,
            $config->encryption,
            $config->username,
            $config->password,
        );
        $mailer = new Mailer('tenant-smtp', app('view'), $transport, app('events'));
        $message = new CommunicationMail($subject, $body);
        $message->from($config->fromAddress, $config->fromName);
        $mailer->to($email)->send($message);

        return 'queued';
    }
}
