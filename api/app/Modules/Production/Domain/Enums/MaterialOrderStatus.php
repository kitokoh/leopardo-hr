<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Statut d'un bon de commande de matiere (BC-42, issue #10055).
 *
 * Volontairement court : la production n'est pas un ERP d'achat. On sait
 * emettre un bon, le recevoir et l'annuler — pas negocier trois devis.
 * `received` est l'etat terminal qui declenche la couverture des besoins.
 */
enum MaterialOrderStatus: string
{
    case DRAFT = 'draft';
    case SENT = 'sent';
    case RECEIVED = 'received';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::SENT => 'Envoyé',
            self::RECEIVED => 'Receptionne',
            self::CANCELLED => 'Annule',
        };
    }

    /** Un bon recu peut-il etre receptionne a nouveau ? (non : idempotence) */
    public function canReceive(): bool
    {
        return in_array($this, [self::DRAFT, self::SENT], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::RECEIVED, self::CANCELLED], true);
    }
}
