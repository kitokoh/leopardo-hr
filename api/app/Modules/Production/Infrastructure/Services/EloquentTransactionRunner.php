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
        return DB::transaction($callback);
    }
}
