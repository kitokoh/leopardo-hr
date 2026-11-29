<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Statut d'un ordre de production (BC-42 PRODUCTION, issue #10051).
 *
 * Cycle de vie d'une fabrication SUR COMMANDE :
 *
 *   planned → awaiting_materials → in_progress → quality_pending
 *          → released → delivered
 *
 * `cancelled` est atteignable depuis tous les etats non terminaux.
 *
 * Deux invariants sont portes par la machine a etats
 * ({@see \App\Modules\Production\Domain\ValueObjects\ProductionStateMachine})
 * et pas par ce fichier :
 *
 *  - `in_progress` exige que TOUS les besoins matiere soient couverts ;
 *  - `released` exige un controle qualite `passed`.
 *
 * Les regles ne sont volontairement PAS mises dans `canTransition()` : une
 * transition « autorisee par la forme » peut etre refusee par un invariant
 * metier. Confondre les deux fait croire a un bug de machine a etats quand
 * c'est une regle produit qui refuse (lecon #9536 du depot).
 */
enum WorkOrderStatus: string
{
    /** Cree, pas encore lance : la gamme est en cours de decoupage. */
    case PLANNED = 'planned';

    /** Decoupe, mais il manque de la matiere : fournisseur en jeu. */
    case AWAITING_MATERIALS = 'awaiting_materials';

    /** Matiere couverte, les taches s'executent. */
    case IN_PROGRESS = 'in_progress';

    /** Toutes les taches obligatoires sont terminees : controle qualite attendu. */
    case QUALITY_PENDING = 'quality_pending';

    /** Qualite validee : le bien peut partir en livraison. */
    case RELEASED = 'released';

    /** Livraison effectuee (constatee par le module Delivery, BC-26). */
    case DELIVERED = 'delivered';

    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PLANNED => 'Planifie',
            self::AWAITING_MATERIALS => 'Attente matiere',
            self::IN_PROGRESS => 'En production',
            self::QUALITY_PENDING => 'Controle qualite',
            self::RELEASED => 'Valide qualite',
            self::DELIVERED => 'Livre',
            self::CANCELLED => 'Annule',
        };
    }

    /** Etats terminaux : plus aucune transition possible. */
    public function isTerminal(): bool
    {
        return in_array($this, [self::DELIVERED, self::CANCELLED], true);
    }

    /**
     * L'ordre peut-il encore recevoir des taches ?
     *
     * Une fois le controle qualite demande, ajouter une tache obligatoire
     * rendrait l'invariant « toutes les taches obligatoires terminees »
     * impossible a satisfaire sans rouvrir l'ordre — on refuse la tache au
     * lieu de laisser l'atelier se peindre dans un coin.
     */
    public function acceptsNewTasks(): bool
    {
        return in_array($this, [self::PLANNED, self::AWAITING_MATERIALS, self::IN_PROGRESS], true);
    }

    /** Un controle qualite peut-il etre enregistre maintenant ? */
    public function acceptsQualityCheck(): bool
    {
        return in_array($this, [self::IN_PROGRESS, self::QUALITY_PENDING], true);
    }

    /** Annulable ? (un bien deja livre ne s'annule pas) */
    public function isCancellable(): bool
    {
        return ! $this->isTerminal();
    }
}
