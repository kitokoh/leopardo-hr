<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Inventory;

/**
 * Sens d'un mouvement de stock, normalise entre toutes les verticales.
 *
 * Chaque module a son vocabulaire (`purchase`/`receipt`/`delivery` pour une
 * entree, `sale`/`issue`/`dispense` pour une sortie). Le contrat partage ne
 * reprend AUCUN de ces mots : il ne connait que le sens, et laisse chaque
 * implementation traduire vers son propre enum. C'est ce qui permet a un
 * appelant de parler stock sans connaitre la verticale.
 */
enum StockMovementDirection: string
{
    /** Entree de marchandise (achat, reception, retour client). */
    case In = 'in';

    /** Sortie de marchandise (vente, consommation, perte, casse). */
    case Out = 'out';

    /** Correction d'inventaire, dans un sens ou dans l'autre. */
    case Adjustment = 'adjustment';
}
