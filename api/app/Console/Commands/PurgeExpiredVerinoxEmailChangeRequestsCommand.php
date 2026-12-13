<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PurgeExpiredVerinoxEmailChangeRequestsCommand extends Command
{
    protected $signature = 'verinox:purge-expired-email-change-requests';

    protected $description = 'Purge expired Verinox email-change verification requests';

    public function handle(): int
    {
        $deleted = DB::table('public.verinox_email_change_requests')->where('expires_at', '<=', now())->delete();
        $this->info(sprintf('Expired Verinox email-change requests purged: %d.', $deleted));

        return self::SUCCESS;
    }
}
