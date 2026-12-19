<?php

declare(strict_types=1);

namespace App\Modules\Platform\Application\Contracts;

interface VerinoxNotificationPreferenceReader
{
    public function supportEmailEnabled(int $userId): bool;

    public function supportWhatsAppEnabled(int $userId): bool;
}
