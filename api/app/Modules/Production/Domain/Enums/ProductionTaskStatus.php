<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Statut d'une tache de production (BC-42, issue #10054).
 *
 * Deux etats seulement en plus du cycle normal : `blocked` existe parce
 * qu'une tache peut dependre d'une matiere qui n'est pas arrivee, et le
 * masquer obligerait l'atelier a mentir (« en cours » alors que rien ne se
 * passe). Un mensonge d'etat coute plus cher qu'un etat de plus.
 */
enum ProductionTaskStatus: string
{
    case TODO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case BLOCKED = 'blocked';
    case DONE = 'done';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::TODO => 'A faire',
            self::IN_PROGRESS => 'En cours',
            self::BLOCKED => 'Bloquee',
            self::DONE => 'Terminee',
            self::CANCELLED => 'Annulee',
        };
    }

    /** Une tache dans cet etat compte-t-elle comme terminee pour l'invariant ? */
    public function countsAsDone(): bool
    {
        return $this === self::DONE;
    }

    /**
     * L'etat est-il encore travaillable ?
     *
     * `done` et `cancelled` sont figes : rouvrir une tache terminee
     * invaliderait une validation qualite deja prononcee sur cet etat.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::TODO, self::IN_PROGRESS, self::BLOCKED], true);
    }
}
