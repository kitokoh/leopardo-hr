<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PurgeExpiredVerinoxPasswordResetTokensCommand extends Command
{
    protected $signature = 'verinox:purge-expired-password-reset-tokens';

    protected $description = 'Purge expired Verinox public-user password-reset tokens';

    public function handle(): int
    {
        $deleted = DB::table('public.verinox_user_password_reset_tokens')
            ->where('expires_at', '<=', now())
            ->delete();

        $this->info(sprintf('Expired Verinox password-reset tokens purged: %d.', $deleted));

        return self::SUCCESS;
    }
}
