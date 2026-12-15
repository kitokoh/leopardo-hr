<?php

declare(strict_types=1);

namespace App\Modules\Platform\Application\Contracts;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Domain\Models\PublicNotification;

interface VerinoxSupportReplyEmailSender
{
    public function queue(User $client, PublicNotification $notification, string $accountId): void;
}
