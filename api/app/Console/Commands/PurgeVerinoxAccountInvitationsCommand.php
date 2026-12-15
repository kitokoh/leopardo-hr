<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PurgeVerinoxAccountInvitationsCommand extends Command
{
    protected $signature = 'verinox:purge-account-invitations';

    protected $description = 'Remove expired, accepted and revoked Verinox invitation records';

    public function handle(): int
    {
        $deleted = DB::table('public.verinox_customer_account_invitations')
            ->where('expires_at', '<=', now())
            ->orWhereNotNull('accepted_at')
            ->orWhereNotNull('revoked_at')
            ->delete();
        $this->info(sprintf('Verinox invitation records purged: %d.', $deleted));

        return self::SUCCESS;
    }
}
