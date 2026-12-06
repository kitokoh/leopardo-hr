<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Mode de billetterie d'un evenement (verticale EVENTS, #10285).
 *
 * - `ticket` : billets emis, eventuellement payants, avec QR de controle.
 * - `rsvp`   : invitation nominative, reponse oui/non, sans QR.
 * - `both`   : les deux (mariage avec dîner payant, par exemple).
 *
 * Le mode est une propriete de l'EVENEMENT, pas du type : c'est lui qui
 * decide si la page publique affiche une billetterie, un formulaire de
 * reponse, ou les deux.
 */
enum TicketingMode: string
{
    case TICKET = 'ticket';
    case RSVP = 'rsvp';
    case BOTH = 'both';

    public function label(): string
    {
        return match ($this) {
            self::TICKET => 'Billetterie',
            self::RSVP => 'Invitation (RSVP)',
            self::BOTH => 'Billetterie et invitation',
        };
    }

    public function hasTickets(): bool
    {
        return in_array($this, [self::TICKET, self::BOTH], true);
    }

    public function hasRsvp(): bool
    {
        return in_array($this, [self::RSVP, self::BOTH], true);
    }
}
