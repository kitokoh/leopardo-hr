<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Type d'evenement (verticale EVENTS, #10284).
 *
 * Le type n'est pas qu'une etiquette : il porte le mode de billetterie
 * attendu. Un mariage se gere par invitation (RSVP), un concert par
 * billet payant, un seminaire par inscription nominative. Le type sert
 * donc de valeur par defaut a la creation, jamais de contrainte rigide —
 * un organisateur peut vendre des billets pour un mariage.
 */
enum EventType: string
{
    case WEDDING = 'wedding';
    case CEREMONY = 'ceremony';
    case CONCERT = 'concert';
    case CONFERENCE = 'conference';
    case FESTIVAL = 'festival';
    case CORPORATE = 'corporate';
    case SPORT = 'sport';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::WEDDING => 'Mariage',
            self::CEREMONY => 'Ceremonie',
            self::CONCERT => 'Concert',
            self::CONFERENCE => 'Conference',
            self::FESTIVAL => 'Festival',
            self::CORPORATE => 'Evenement d\'entreprise',
            self::SPORT => 'Evenement sportif',
            self::OTHER => 'Autre',
        };
    }

    /** Mode de billetterie suggere a la creation (jamais impose). */
    public function defaultTicketingMode(): TicketingMode
    {
        return match ($this) {
            self::WEDDING, self::CEREMONY => TicketingMode::RSVP,
            default => TicketingMode::TICKET,
        };
    }
}
