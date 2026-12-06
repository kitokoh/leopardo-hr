<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Reponse d'un invite (verticale EVENTS, #10290).
 *
 * `pending` est l'etat initial de TOUT invite importe : on ne suppose
 * jamais qu'un invite vient. C'est la difference entre une liste de
 * diffusion et une liste d'invites.
 */
enum GuestRsvpStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case DECLINED = 'declined';
    case MAYBE = 'maybe';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente de reponse',
            self::ACCEPTED => 'Present',
            self::DECLINED => 'Absent',
            self::MAYBE => 'Peut-etre',
        };
    }

    /** Le nombre de places est-il compte dans le remplissage ? */
    public function countsTowardsAttendance(): bool
    {
        return $this === self::ACCEPTED;
    }

    public function hasAnswered(): bool
    {
        return $this !== self::PENDING;
    }
}
