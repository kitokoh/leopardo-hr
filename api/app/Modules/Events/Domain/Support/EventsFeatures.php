<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Support;

/**
 * Feature flag de la verticale EVENTS (#10284).
 *
 * Le flag tenant `events` est resolu par `Company::hasFeature()` (JSON
 * `companies.features`). Defaut fail-closed : un tenant sans le flag ne voit
 * aucune route de gestion (middleware `module.events` -> 403) et sa surface
 * publique repond 404 uniforme.
 *
 * Enregistre aux TROIS points obligatoires (lecon #7220/#7235, sinon l'admin
 * plateforme ne peut jamais activer la verticale) :
 *   - `config/feature-flags.php` (projection lisible par le registre) ;
 *   - `App\Core\Feature\Domain\ModuleRegistry` (source declarative unique) ;
 *   - `Company::KNOWN_MODULES` (allowlist console plateforme).
 */
final class EventsFeatures
{
    /** Activation de la verticale Evenements pour un tenant. */
    public const EVENTS = 'events';
}
