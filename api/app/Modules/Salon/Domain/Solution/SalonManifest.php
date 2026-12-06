<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Solution;

use App\Core\Solutions\Contracts\SolutionManifest;
use App\Core\Solutions\Enums\SolutionIndustry;

/**
 * Manifest de la solution sectorielle « Salon » — salle de coiffure.
 *
 * Un salon de coiffure utilise les capacités communes (RH, Documents,
 * Notifications) et ajoute son propre référentiel : prestations, coiffeurs,
 * horaires d'ouverture, congés, rendez-vous et fiches clients.
 *
 * Particularité de la verticale : elle sert DEUX publics dans le même tenant —
 * l'équipe du salon (owner/staff) et la clientèle, qui dispose de son propre
 * accès (rôle `client`) pour réserver, consulter, déplacer et annuler ses
 * rendez-vous. L'isolation tenant est portée par `company_id` sur chaque
 * table métier ; un client ne lit jamais que ses propres lignes.
 *
 * @see docs/specifications/SALON_SOLUTION.md
 */
final class SalonManifest implements SolutionManifest
{
    public function code(): string
    {
        return 'salon';
    }

    public function name(): string
    {
        return 'Salon';
    }

    public function maturity(): string
    {
        return 'pilot';
    }

    public function industry(): SolutionIndustry
    {
        return SolutionIndustry::Retail;
    }

    public function description(): string
    {
        return 'Gestion d’un salon de coiffure : prestations et tarifs, équipe de coiffeurs, horaires et congés, agenda des rendez-vous, fiches clients — et un espace client dédié pour réserver, déplacer et annuler.';
    }

    /** @return list<string> */
    public function requiredModules(): array
    {
        return ['rh', 'documents', 'notifications'];
    }

    /** @return list<string> */
    public function optionalModules(): array
    {
        return ['accounting', 'crm', 'marketing', 'attendance'];
    }

    /** @return list<string> */
    public function sensitiveData(): array
    {
        return [
            'profils clients (nom, téléphone, e-mail — PII)',
            'rendez-vous (historique de fréquentation, préférences)',
            'notes internes du salon sur un client (jamais visibles du client)',
        ];
    }

    /** @return array<string, string> */
    public function permissions(): array
    {
        return [
            'salon.admin' => 'Gérant : réglages du salon, horaires, congés, équipe, invitations, prestations, agenda, clients',
            'salon.staff' => 'Coiffeur : agenda du salon, fiches clients, prestations — pas les réglages ni l’équipe',
            'salon.client' => 'Client : ses propres rendez-vous et son profil uniquement',
        ];
    }
}
