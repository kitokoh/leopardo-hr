<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Nature d'une tache de production (BC-42, issue #10054).
 *
 * La nature sert a DEUX choses, et rien d'autre :
 *
 *  - `required` : une tache obligatoire non terminee bloque le passage en
 *    controle qualite (invariant central du module) ;
 *  - l'affichage : l'atelier voit d'un coup d'oeil ce qui vient de
 *    l'exterieur (fournisseur / sous-traitance) et ce qui est fait maison.
 *
 * On ne code AUCUNE duree ni aucun ordrement automatique ici : le
 * sequencage est manuel et explicite (hors perimetre assume, #10050).
 */
enum ProductionTaskKind: string
{
    /** Preparation : decoupe, tracage, dosage. */
    case PREPARATION = 'preparation';

    /** Transformation principale : assemblage, cuisson, couture, usinage. */
    case TRANSFORMATION = 'transformation';

    /** Finition : poncage, peinture, repassage, controle visuel. */
    case FINISHING = 'finishing';

    /** Controle : verification dimensionnelle, essai, metrologie. */
    case INSPECTION = 'inspection';

    /** Emballage / conditionnement avant livraison. */
    case PACKAGING = 'packaging';

    public function label(): string
    {
        return match ($this) {
            self::PREPARATION => 'Preparation',
            self::TRANSFORMATION => 'Transformation',
            self::FINISHING => 'Finition',
            self::INSPECTION => 'Controle',
            self::PACKAGING => 'Conditionnement',
        };
    }
}
