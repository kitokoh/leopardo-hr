<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Mail;

use App\Core\Auth\Domain\Models\User;
use App\Core\Auth\Infrastructure\Services\VerinoxMailConfig;
use App\Modules\Platform\Application\Contracts\VerinoxSupportReplyEmailSender;
use App\Modules\Platform\Domain\Models\PublicNotification;
use Illuminate\Support\Facades\Mail;

final class QueuedVerinoxSupportReplyEmailSender implements VerinoxSupportReplyEmailSender
{
    public function __construct(private readonly VerinoxMailConfig $mailConfig) {}

    public function queue(User $client, PublicNotification $notification, string $accountId): void
    {
        $email = trim((string) $client->email);
        if ($client->email_verified_at === null || filter_var($email, FILTER_VALIDATE_EMAIL) === false || ! $this->mailConfig->ready()) {
            return;
        }

        $locale = $client->preferred_language;
        if (! in_array($locale, ['ar', 'en', 'fr', 'tr'], true)) {
            $locale = 'fr';
        }

        Mail::to($email)
            ->locale($locale)
            ->queue(new VerinoxSupportReplyMail(
                title: $notification->title,
                body: $notification->body,
                portalUrl: $this->mailConfig->link('hesap/'.rawurlencode($accountId)),
            ));
    }
}
