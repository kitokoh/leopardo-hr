<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Statut d'un evenement (verticale EVENTS, #10284).
 *
 * Cycle de vie : draft -> published -> (sold_out) -> archived.
 * `cancelled` est terminal et retire la page publique.
 *
 * ## Pourquoi `archived` n'est pas `deleted`
 *
 * La fin d'un evenement ne doit pas effacer sa comptabilite : billets
 * emis, presence, budget engage et prestataires payes restent necessaires
 * apres coup (litige, bilan, declaration). `archived` retire la page
 * publique et gele les ventes, sans detruire une ligne. La suppression
 * reelle existe (`DELETE /events/{event}`) mais est refusee des qu'une
 * commande a ete payee — on n'efface pas une recette.
 */
enum EventStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case SOLD_OUT = 'sold_out';
    case ARCHIVED = 'archived';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::PUBLISHED => 'Publie',
            self::SOLD_OUT => 'Complet',
            self::ARCHIVED => 'Archive',
            self::CANCELLED => 'Annule',
        };
    }

    /** La page publique est-elle servie ? (archived/cancelled/draft : non) */
    public function isPubliclyVisible(): bool
    {
        return in_array($this, [self::PUBLISHED, self::SOLD_OUT], true);
    }

    /** La billetterie accepte-t-elle encore des commandes ? */
    public function acceptsOrders(): bool
    {
        return in_array($this, [self::PUBLISHED, self::SOLD_OUT], true);
    }

    /** Peut-on encore editer l'evenement ? (un evenement archive est fige) */
    public function isEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::PUBLISHED, self::SOLD_OUT], true);
    }

    /** Transition autorisee par la machine a etats. */
    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::DRAFT => in_array($target, [self::PUBLISHED, self::CANCELLED], true),
            self::PUBLISHED => in_array($target, [self::SOLD_OUT, self::ARCHIVED, self::CANCELLED], true),
            self::SOLD_OUT => in_array($target, [self::PUBLISHED, self::ARCHIVED, self::CANCELLED], true),
            self::ARCHIVED => false,
            self::CANCELLED => false,
        };
    }
}
