<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Manifests;

use App\Core\Solutions\Contracts\SolutionManifest;
use App\Core\Solutions\Enums\SolutionIndustry;

/**
 * Manifest de la solution « Evenements » (verticale EVENTS, #10284).
 *
 * Declare l'identite, les dependances, les donnees sensibles et les
 * permissions. Sans cet enregistrement au `SolutionCatalogue`,
 * `SolutionActivator` — fail-closed — refuse l'activation au provisioning :
 * seul l'admin plateforme pourrait poser le flag a la main.
 *
 * @see \App\Core\Solutions\SolutionCatalogue
 * @see \App\Modules\Events\Providers\EventsServiceProvider
 */
final class EventsManifest implements SolutionManifest
{
    public const CODE = 'events';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Evenements';
    }

    public function maturity(): string
    {
        return 'pilot';
    }

    public function industry(): SolutionIndustry
    {
        return SolutionIndustry::Services;
    }

    public function description(): string
    {
        return 'Organisation d\'evenements : creation et pilotage (budget, prestataires, checklist), billetterie avec QR signe et controle d\'entree, liste d\'invites et RSVP, page publique par evenement publiable et supprimable en fin d\'evenement.';
    }

    /**
     * @return list<string>
     */
    public function requiredModules(): array
    {
        // La verticale est autonome : 9 tables tenant + 1 annuaire public.
        // `notifications` porte les alertes de commande et de presence.
        return ['notifications'];
    }

    /**
     * @return list<string>
     */
    public function optionalModules(): array
    {
        return ['accounting', 'crm', 'marketing', 'paiements'];
    }

    /**
     * @return list<string>
     */
    public function sensitiveData(): array
    {
        return [
            'identite et coordonnees des invites (nom, e-mail, telephone)',
            'identite et coordonnees des acheteurs de billets',
            'budget et engagements financiers par prestataire',
            'journal de presence a l\'entree',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function permissions(): array
    {
        return [
            'events.manage' => 'Evenements : creation, edition, publication, archivage et suppression',
            'events.ticketing' => 'Billetterie : types de billets, commandes et emission',
            'events.checkin' => 'Controle d\'acces : validation des billets a l\'entree',
            'events.budget' => 'Budget, prestataires et checklist de production',
            'events.guests' => 'Liste d\'invites et suivi des reponses',
        ];
    }
}
