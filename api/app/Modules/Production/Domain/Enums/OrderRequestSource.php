<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Origine d'une demande de commande sur mesure (BC-42, issue #10053).
 *
 * Le besoin nomme explicitement DEUX canaux : l'espace grand public et la
 * saisie par un collaborateur habilite. Les distinguer est necessaire parce
 * que les deux n'ont pas le meme regime de confiance :
 *
 *  - `public` : non authentifie, anti-robot obligatoire, plafonne, et la
 *    demande ne peut PAS declencher un ordre de production (sinon
 *    n'importe qui ouvre une fabrication dans l'atelier) ;
 *  - `staff` : collaborateur authentifie et habilite, qui peut enchainer
 *    directement sur le decoupage.
 */
enum OrderRequestSource: string
{
    case PUBLIC_SPACE = 'public_space';
    case STAFF = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC_SPACE => 'Espace grand public',
            self::STAFF => 'Saisie collaborateur',
        };
    }

    /** Cette origine peut-elle decouper la production elle-meme ? */
    public function canTriggerWorkOrder(): bool
    {
        return $this === self::STAFF;
    }
}
