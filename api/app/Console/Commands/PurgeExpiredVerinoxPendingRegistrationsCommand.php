<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PurgeExpiredVerinoxPendingRegistrationsCommand extends Command
{
    protected $signature = 'verinox:purge-expired-pending-registrations';

    protected $description = 'Purge expired Verinox registration codes and encrypted pending identity data';

    public function handle(): int
    {
        $deleted = DB::table('public.verinox_pending_registrations')->where('expires_at', '<=', now())->delete();
        $this->info(sprintf('Expired Verinox pending registrations purged: %d.', $deleted));

        return self::SUCCESS;
    }
}
