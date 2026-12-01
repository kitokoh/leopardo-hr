<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Manifests;

use App\Core\Solutions\Contracts\SolutionManifest;
use App\Core\Solutions\Enums\SolutionIndustry;

/**
 * Manifest de la solution « Production sur commande » (BC-42, #10051).
 *
 * Sans cet enregistrement au `SolutionCatalogue`, `SolutionActivator` —
 * fail-closed — refuse d'activer la verticale au provisioning : seul
 * l'admin plateforme pourrait poser le flag a la main. C'est exactement
 * l'incident que le depot a vecu cinq fois (#7220, #7235, #7432, #7785,
 * #7976) et que cette classe existe pour ne pas reproduire.
 *
 * @see \App\Core\Solutions\SolutionCatalogue
 * @see \App\Modules\Production\Providers\ProductionServiceProvider
 */
final class ProductionManifest implements SolutionManifest
{
    public const CODE = 'production';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Production sur commande';
    }

    public function maturity(): string
    {
        return 'pilot';
    }

    public function industry(): SolutionIndustry
    {
        return SolutionIndustry::Manufacturing;
    }

    public function description(): string
    {
        return 'Fabrication sur commande : reception d\'une commande (espace grand public ou saisie collaborateur), decoupage en ordre de production et taches affectees aux employes, approvisionnement fournisseur quand la matiere manque, controle qualite bloquant, puis passage de relais a la livraison et a son suivi.';
    }

    /** @return list<string> */
    public function requiredModules(): array
    {
        // Le socle minimal : la verticale tient son propre referentiel
        // (ateliers, fournisseurs, matieres) et n'exige aucun autre module
        // pour fonctionner. `notifications` porte les alertes d'atelier.
        return ['notifications'];
    }

    /** @return list<string> */
    public function optionalModules(): array
    {
        // `retail` : lecture du stock produit fini (port BC-42 -> BC-17).
        // `delivery` : consommation de l'evenement ProductionReleased.
        // `accounting` : valorisation du cout matiere (hors perimetre de ce lot).
        return ['retail', 'delivery', 'accounting', 'hr'];
    }

    /** @return list<string> */
    public function sensitiveData(): array
    {
        return [
            'commandes clients (nom, telephone, email, adresse de livraison)',
            'nomenclature et couts matiere (secret industriel de l\'atelier)',
            'affectation nominative des taches aux employes',
            'controles qualite et rebuts',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function permissions(): array
    {
        return [
            'production.orders.create' => 'Commandes : saisie d\'une demande de commande sur mesure par un collaborateur habilite',
            'production.work_orders.manage' => 'Production : decoupage en ordre de production, ajout et affectation des taches',
            'production.tasks.complete' => 'Taches : terminer les taches affectees (un employe ne termine que les siennes)',
            'production.purchasing' => 'Approvisionnement : emission et reception des bons de commande matiere',
            'production.quality' => 'Qualite : enregistrement des controles et validation de la sortie de production',
            'production.producers.manage' => 'Producteurs : declaration et perimetre des ateliers',
        ];
    }
}
