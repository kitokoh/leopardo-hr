<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Support;

/**
 * Port de transaction (BC-42).
 *
 * ## Pourquoi un port et pas `DB::transaction` directement
 *
 * La garde `check-layer-purity.sh` (#6568) interdit les facades Laravel
 * dans `Application/` : une action applicative ne doit pas savoir que la
 * persistance est Eloquent. `DB::transaction` est exactement cette
 * connaissance — il nomme le gestionnaire de base de donnees.
 *
 * Le port dit seulement « execute ce bloc atomiquement ». L'implementation
 * (`EloquentTransactionRunner`) est le seul endroit qui sait comment.
 *
 * ## Pourquoi `mixed` en retour
 *
 * Le bloc rend ce qu'il veut (un modele, un tableau, rien). Typer le port
 * sur un modele obligerait a un port par type de retour, et ferait rentrer
 * Eloquent dans le contrat.
 */
interface TransactionRunner
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed;
}
