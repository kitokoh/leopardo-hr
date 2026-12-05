<?php

declare(strict_types=1);

namespace App\Modules\Salon\Providers;

use App\Core\Solutions\SolutionCatalogue;
use App\Modules\Salon\Domain\Solution\SalonManifest;
use Illuminate\Support\ServiceProvider;

/**
 * Module Salon — enregistre le manifest de solution dans le catalogue
 * (allowlist, fail-closed).
 *
 * Le catalogue n'importe jamais `App\Modules\*` (garde d'isolation #5584) :
 * l'enregistrement se fait par inversion de dépendance via `resolving()`.
 */
class SalonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SolutionCatalogue::class, function (): SolutionCatalogue {
            return new SolutionCatalogue;
        });

        $this->app->resolving(SolutionCatalogue::class, function (SolutionCatalogue $catalogue): void {
            $catalogue->register('salon', static fn (): SalonManifest => new SalonManifest);
        });
    }
}
