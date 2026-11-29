<?php

declare(strict_types=1);

namespace App\Modules\Production\Providers;

use App\Core\Solutions\SolutionCatalogue;
use App\Modules\Production\Domain\Manifests\ProductionManifest;
use App\Modules\Production\Domain\Support\StockAvailabilityPort;
use App\Modules\Production\Domain\Support\TransactionRunner;
use App\Modules\Production\Infrastructure\Services\EloquentTransactionRunner;
use App\Shared\Contracts\Inventory\StockAvailabilityContract;
use Illuminate\Support\ServiceProvider;

/**
 * Provider du module Production (BC-42).
 *
 * Trois responsabilites, et rien d'autre :
 *
 * 1. **lier le port de stock** a son adaptateur Retail — c'est le point
 *    unique ou Production accepte de connaitre Retail ;
 * 2. **enregistrer le manifest** au `SolutionCatalogue`, sans quoi
 *    `SolutionActivator` (fail-closed) refuse l'activation ;
 * 3. rien d'autre : les Policies sont enregistrees centralement dans
 *    `App\Providers\AuthServiceProvider` (regle PA2-ARCH-008), le gate
 *    `module.production` est aliasé dans `bootstrap/app.php`, le flag est
 *    declare dans `config/feature-flags.php` + `Company::KNOWN_MODULES`.
 *
 * Ces trois points d'enregistrement sont ceux que le depot a oublies cinq
 * fois (#7220, #7235, #7432, #7785, #7976). Ils sont listes dans l'issue
 * #10059 pour qu'on puisse les verifier un par un.
 */
class ProductionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Le port de Production est lie au CONTRAT PARTAGE, pas a une classe
        // Retail : c'est Retail qui implemente le contrat et le lie a sa
        // propre implementation (RetailServiceProvider). Production ne
        // connait donc aucun nom de classe Retail — regle d'isolation #5584.
        $this->app->bind(StockAvailabilityPort::class, StockAvailabilityContract::class);

        // Port de transaction : les actions applicatives ne nomment jamais
        // `DB` (garde check-layer-purity.sh #6568). L'implementation Eloquent
        // est le seul fichier du module qui connait le gestionnaire de base.
        $this->app->bind(TransactionRunner::class, EloquentTransactionRunner::class);

        if (! $this->app->bound(SolutionCatalogue::class)) {
            $this->app->singleton(SolutionCatalogue::class, static fn (): SolutionCatalogue => new SolutionCatalogue);
        }

        $this->app->resolving(SolutionCatalogue::class, function (SolutionCatalogue $catalogue): void {
            $catalogue->register(ProductionManifest::CODE, static fn (): ProductionManifest => new ProductionManifest);
        });
    }

    public function boot(): void
    {
        // Policies : enregistrees dans App\Providers\AuthServiceProvider.
    }
}
