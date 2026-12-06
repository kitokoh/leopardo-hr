<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Statut d'une commande de billets (verticale EVENTS, #10285).
 *
 * `pending` n'est pas un etat d'attente vague : c'est une commande dont
 * les places sont RESERVEES mais dont le paiement n'est pas encaisse. Le
 * stock est decremente a la creation (sinon deux acheteurs peuvent payer
 * la meme place), et une commande `pending` expiree doit etre annulee
 * pour rendre les places — c'est le role de `cancelled`.
 */
enum TicketOrderStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';
    case REFUNDED = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente de paiement',
            self::PAID => 'Payee',
            self::CANCELLED => 'Annulee',
            self::REFUNDED => 'Remboursee',
        };
    }

    /** La commande occupe-t-elle encore des places ? */
    public function holdsSeats(): bool
    {
        return in_array($this, [self::PENDING, self::PAID], true);
    }

    /** Les billets sont-ils valides a l'entree ? */
    public function admitsEntry(): bool
    {
        return $this === self::PAID;
    }
}
