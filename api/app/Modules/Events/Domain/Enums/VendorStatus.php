<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Statut d'un prestataire (verticale EVENTS, #10289).
 *
 * `prospect` (contacté, pas engagé) → `confirmed` (devis signé) →
 * `declined` (refus ou désistement). Un prestataire `confirmed` engage un
 * montant dans le budget : c'est ce statut qui décide si la dépense est
 * « prévue » ou seulement envisagée.
 */
enum VendorStatus: string
{
    case PROSPECT = 'prospect';
    case CONFIRMED = 'confirmed';
    case DECLINED = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::PROSPECT => 'Contacte',
            self::CONFIRMED => 'Confirme',
            self::DECLINED => 'Refuse',
        };
    }

    /** Le montant est-il engage (compte dans le budget prevu) ? */
    public function commitsBudget(): bool
    {
        return $this === self::CONFIRMED;
    }
}
