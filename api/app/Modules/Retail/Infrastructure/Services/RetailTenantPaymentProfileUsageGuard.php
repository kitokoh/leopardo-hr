<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Services;

use App\Shared\Contracts\Payments\TenantPaymentProfileUsageGuardInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Retail owns the payment intents that reference tenant Chargily profiles. */
final class RetailTenantPaymentProfileUsageGuard implements TenantPaymentProfileUsageGuardInterface
{
    public function isReferenced(string $companyId, int $profileId, string $profileType): bool
    {
        if ($companyId === '' || $profileId <= 0 || $profileType !== 'chargily_keys') {
            return false;
        }

        try {
            return DB::table('retail_online_payment_intents')
                ->where('company_id', $companyId)
                ->where('provider', 'chargily')
                ->where('provider_payload->tenant_payment_profile_id', (string) $profileId)
                ->exists();
        } catch (Throwable $exception) {
            // Do not permit credential deletion or rotation when usage cannot
            // be checked (for example during a partial schema migration).
            Log::warning('Retail payment profile usage could not be checked; refusing mutation.', [
                'company_id' => $companyId,
                'profile_id' => $profileId,
                'error' => $exception->getMessage(),
            ]);

            return true;
        }
    }
}
