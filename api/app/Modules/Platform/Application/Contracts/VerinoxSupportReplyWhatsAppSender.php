<?php

declare(strict_types=1);

namespace App\Modules\Platform\Application\Contracts;

use App\Core\Auth\Domain\Models\User;
use App\Modules\Platform\Domain\Models\PublicNotification;

interface VerinoxSupportReplyWhatsAppSender
{
    public function queue(User $client, PublicNotification $notification): void;
}
