<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Resultat d'un scan a l'entree (verticale EVENTS, #10286).
 *
 * ## Pourquoi `already_checked_in` n'est pas `ok`
 *
 * Un second scan du meme billet n'est pas un succes : c'est le signal
 * qu'une personne tente d'entrer avec un billet deja utilise (partage de
 * QR, capture d'ecran). Le controleur doit voir l'heure du PREMIER scan
 * pour trancher. Repondre `ok` deux fois rendrait le controle inutile.
 */
enum CheckInResult: string
{
    case OK = 'ok';
    case ALREADY_CHECKED_IN = 'already_checked_in';
    case INVALID = 'invalid';
    case WRONG_EVENT = 'wrong_event';
    case CANCELLED = 'cancelled';
    case NOT_PAID = 'not_paid';

    public function label(): string
    {
        return match ($this) {
            self::OK => 'Entree validee',
            self::ALREADY_CHECKED_IN => 'Billet deja utilise',
            self::INVALID => 'Billet invalide',
            self::WRONG_EVENT => 'Billet d\'un autre evenement',
            self::CANCELLED => 'Billet annule',
            self::NOT_PAID => 'Billet non paye',
        };
    }

    public function admitsEntry(): bool
    {
        return $this === self::OK;
    }
}
