<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Providers;

use App\Core\Solutions\SolutionCatalogue;
use App\Modules\SalonManager\Domain\Solution\SalonManagerManifest;
use App\Modules\SalonManager\Infrastructure\Services\SalonDiscoverableProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Module SalonManager — SALON-001.
 *
 * Enregistre le manifest de la solution `salonmanager` dans le catalogue
 * (allowlist fail-closed) et le provider de découverte publique tagué
 * `public.discoverable` (inversion de dépendance : l'agrégateur partagé ne
 * référence jamais `App\Modules\*`, garde d'isolation #5584).
 *
 * Les policies RBAC sont enregistrées dans AuthServiceProvider (point unique
 * d'enregistrement, PA2-ARCH-008 / #6575).
 */
class SalonManagerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->resolving(SolutionCatalogue::class, function (SolutionCatalogue $catalogue): void {
            $catalogue->register('salonmanager', static fn (): SalonManagerManifest => new SalonManagerManifest);
        });

        $this->app->tag([SalonDiscoverableProvider::class], 'public.discoverable');
    }
}
