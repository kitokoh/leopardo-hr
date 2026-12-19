<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Payments;

/**
 * Vérifie si un profil de paiement est encore référencé par des transactions.
 * La lecture des transactions appartient au module qui en est propriétaire.
 */
interface TenantPaymentProfileUsageGuardInterface
{
    public function isReferenced(string $companyId, int $profileId, string $profileType): bool;
}
