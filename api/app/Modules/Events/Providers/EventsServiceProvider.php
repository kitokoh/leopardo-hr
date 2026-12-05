<?php

declare(strict_types=1);

namespace App\Modules\Events\Providers;

use App\Core\Solutions\SolutionCatalogue;
use App\Modules\Events\Domain\Manifests\EventsManifest;
use Illuminate\Support\ServiceProvider;

/**
 * Provider du module Events (#10284).
 *
 * Aucun binding metier : la verticale n'a pas de passerelle externe (le
 * paiement en ligne passe par le module `Paiements`, deja transversal).
 *
 * Les Policies metier sont enregistrees centralement dans
 * `App\Providers\AuthServiceProvider` (regle PA2-ARCH-008) ; le gate
 * `module.events` est aliase dans `bootstrap/app.php` ; le feature flag
 * `events` est declare dans `config/feature-flags.php` + `ModuleRegistry` +
 * `Company::KNOWN_MODULES` (3 points d'enregistrement obligatoires).
 */
class EventsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // #10284 : manifest au catalogue des solutions — sans lui,
        // `SolutionActivator` (fail-closed) refuserait toute activation de la
        // verticale au provisioning (onboarding) ; seul l'admin plateforme
        // pourrait poser le flag. Pattern identique aux autres verticales.
        if (! $this->app->bound(SolutionCatalogue::class)) {
            $this->app->singleton(SolutionCatalogue::class, static fn (): SolutionCatalogue => new SolutionCatalogue);
        }

        $this->app->resolving(SolutionCatalogue::class, function (SolutionCatalogue $catalogue): void {
            $catalogue->register(EventsManifest::CODE, static fn (): EventsManifest => new EventsManifest);
        });
    }

    public function boot(): void
    {
        // Les Policies metier sont enregistrees centralement dans
        // App\Providers\AuthServiceProvider (regle PA2-ARCH-008).
    }
}
