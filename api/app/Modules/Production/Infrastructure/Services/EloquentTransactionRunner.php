<?php

declare(strict_types=1);

namespace App\Modules\Production\Infrastructure\Services;

use App\Modules\Production\Domain\Support\TransactionRunner;
use Illuminate\Support\Facades\DB;

/**
 * Implementation Eloquent du port de transaction (BC-42).
 *
 * C'est le seul fichier du module qui nomme `DB`. Les actions applicatives
 * recoivent le port et ignorent comment l'atomicite est obtenue — demain
 * une autre implementation (savepoint, transaction distribuee) ne changerait
 * aucune action.
 */
final class EloquentTransactionRunner implements TransactionRunner
{
    public function run(callable $callback): mixed
    {
        // `DB::transaction()` attend une Closure qui recoit la connexion ;
        // le port expose un `callable` sans argument. L'adaptateur fait la
        // traduction, et c'est exactement son role : le domaine ne connait
        // ni Closure ni Connection.
        return DB::transaction(static fn (): mixed => $callback());
    }
}
