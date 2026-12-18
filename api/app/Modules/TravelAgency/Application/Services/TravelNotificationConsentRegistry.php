<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Application\Services;

use App\Modules\TravelAgency\Domain\Models\TravelNotificationConsent;
use App\Modules\TravelAgency\Domain\ValueObjects\TravelNotificationIdentifier;

/** Keeps the auditable consent registry in sync with every consent surface. */
final class TravelNotificationConsentRegistry
{
    public function grant(string $companyId, string $identifier, string $channel, string $source): void
    {
        $notificationIdentifier = TravelNotificationIdentifier::from($identifier, $channel);

        if ($notificationIdentifier->normalized === '') {
            abort(422, 'Un identifiant valide est requis pour ce consentement.');
        }

        $consent = TravelNotificationConsent::query()
            ->forCompany($companyId)
            ->firstOrCreate(
                [
                    'company_id' => $companyId,
                    'contact_identifier' => $notificationIdentifier->normalized,
                    'channel' => $channel,
                ],
                [
                    'source' => $source,
                    'granted_at' => now(),
                    'revoked_at' => null,
                ],
            );

        // Reaffirming an active consent must not rewrite when it was first
        // granted. A later opt-in after revocation starts a new consent period.
        if ($consent->revoked_at !== null) {
            $consent->forceFill([
                'source' => $source,
                'granted_at' => now(),
                'revoked_at' => null,
            ])->save();
        }
    }

    public function revoke(string $companyId, string $identifier, string $channel): void
    {
        $candidates = TravelNotificationIdentifier::from($identifier, $channel)->lookupCandidates;

        if ($candidates === []) {
            return;
        }

        TravelNotificationConsent::query()
            ->forCompany($companyId)
            ->whereIn('contact_identifier', $candidates)
            ->where('channel', $channel)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
    }
}
