<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Statut d'un besoin de matiere rattache a un ordre de production (BC-42,
 * issues #10055 et #10052).
 *
 * Le besoin est l'unite qui relie trois acteurs : la gamme (ce qu'il faut),
 * le stock (ce qu'on a), le fournisseur (ce qu'on commande). Son statut est
 * donc la seule source de verite pour repondre a « peut-on demarrer ? ».
 */
enum MaterialRequirementStatus: string
{
    /** Rien n'est disponible, aucun bon de commande n'a ete emis. */
    case MISSING = 'missing';

    /** Disponible en totalite (stock ou reception deja faite). */
    case COVERED = 'covered';

    /** Bon de commande emis, marchandise pas encore recue. */
    case ORDERED = 'ordered';

    /** Recu partiellement : `quantity_covered` porte ce qui est arrive. */
    case PARTIALLY_COVERED = 'partially_covered';

    public function label(): string
    {
        return match ($this) {
            self::MISSING => 'Manquant',
            self::COVERED => 'Couvert',
            self::ORDERED => 'Commandé',
            self::PARTIALLY_COVERED => 'Partiellement couvert',
        };
    }

    /** Le besoin est-il satisfait au point de laisser demarrer la production ? */
    public function isSatisfied(): bool
    {
        return $this === self::COVERED;
    }
}
