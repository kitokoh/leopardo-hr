<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Jobs;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Application\Contracts\VerinoxNotificationPreferenceReader;
use App\Modules\Platform\Domain\Models\PublicNotification;
use App\Shared\Contracts\Notification\PlatformWhatsAppSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Sends only a generic Verinox support reply notice after rechecking its recipient. */
final class SendVerinoxSupportReplyWhatsAppJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var array<int> */
    public array $backoff = [10, 60, 180];

    /** Missing on jobs serialized before phone snapshots were required. */
    public ?string $verifiedPhone = null;

    public function __construct(
        public readonly int $clientId,
        public readonly int $notificationId,
        string $verifiedPhone,
    ) {
        $this->verifiedPhone = $verifiedPhone;
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(
        VerinoxNotificationPreferenceReader $preferences,
        PlatformWhatsAppSender $sender,
    ): void {
        // Old encrypted jobs did not bind a destination. Drop them rather than
        // resolving the customer's current number and sending a stale notice.
        if (! isset($this->verifiedPhone)) {
            return;
        }

        $verifiedPhone = trim($this->verifiedPhone);
        if (preg_match('/^\\+[1-9][0-9]{6,14}$/D', $verifiedPhone) !== 1) {
            return;
        }

        $noticeExists = PublicNotification::query()
            ->whereKey($this->notificationId)
            ->where('user_id', $this->clientId)
            ->where('type', PublicNotification::TYPE_VERINOX_SUPPORT_REPLY)
            ->exists();
        if (! $noticeExists) {
            return;
        }

        /** @var User|null $client */
        $client = User::query()->find($this->clientId);
        $phone = trim((string) ($client->phone_e164 ?? ''));

        if (! $client instanceof User
            || $client->status !== 'active'
            || $client->deletion_requested_at !== null
            || $client->phone_verified_at === null
            || preg_match('/^\\+[1-9][0-9]{6,14}$/D', $phone) !== 1
            || ! $preferences->supportWhatsAppEnabled($this->clientId)
            || $phone !== $verifiedPhone) {
            return;
        }

        $locale = in_array($client->preferred_language, ['tr', 'en', 'fr', 'ar'], true)
            ? $client->preferred_language
            : 'tr';
        $previousLocale = App::getLocale();
        App::setLocale($locale);

        try {
            $status = $sender->sendToPhone(
                $phone,
                (string) __('notifications.verinox_support_reply_title'),
                (string) __('notifications.verinox_support_reply_body'),
            );
        } finally {
            App::setLocale($previousLocale);
        }

        if ($status !== 'queued') {
            Log::warning('Verinox support WhatsApp delivery did not complete.', [
                'user_id' => $this->clientId,
                'notification_id' => $this->notificationId,
                'status' => $status,
            ]);

            throw new RuntimeException('Verinox support WhatsApp delivery did not complete.');
        }
    }
}
