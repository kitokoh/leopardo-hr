<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Solution;

use App\Core\Solutions\Contracts\SolutionManifest;
use App\Core\Solutions\Enums\SolutionIndustry;

/**
 * Manifest de la solution sectorielle SalonManager — SALON-001.
 *
 * Un salon de coiffure ou un institut de beauté est un TENANT à part entière :
 * il utilise les capacités communes (RH, Documents, Notifications, Comptabilité
 * en option) et ajoute son propre référentiel (prestations, collaborateurs,
 * horaires), son registre clients, son agenda de rendez-vous et sa vitrine
 * publique avec réservation en ligne.
 *
 * Données personnelles : identité et coordonnées des clients (PII), historique
 * de fréquentation, préférences et notes de prestation. Chiffrées au repos,
 * jamais supprimées physiquement (archivage), jamais exposées hors tenant.
 *
 * @see docs/specifications/SALONMANAGER_SOLUTION.md
 */
final class SalonManagerManifest implements SolutionManifest
{
    public function code(): string
    {
        return 'salonmanager';
    }

    public function name(): string
    {
        return 'SalonManager';
    }

    public function maturity(): string
    {
        return 'pilot';
    }

    public function industry(): SolutionIndustry
    {
        return SolutionIndustry::Beauty;
    }

    public function description(): string
    {
        return 'Gestion de salons de coiffure et d’instituts de beauté : prestations et tarifs, collaborateurs, horaires, clients, agenda des rendez-vous et réservation en ligne.';
    }

    /** @return list<string> */
    public function requiredModules(): array
    {
        return ['rh', 'documents', 'notifications'];
    }

    /** @return list<string> */
    public function optionalModules(): array
    {
        return ['accounting', 'crm', 'payroll', 'attendance', 'marketing'];
    }

    /** @return list<string> */
    public function sensitiveData(): array
    {
        return [
            'clients (identité, téléphone, e-mail, date de naissance — PII)',
            'notes de prestation et préférences (données personnelles)',
            'historique de fréquentation et rendez-vous (données personnelles)',
            'chiffre d’affaires par prestation et par collaborateur (données financières)',
        ];
    }

    /** @return array<string, string> */
    public function permissions(): array
    {
        return [
            'salon.admin' => 'Direction du salon : prestations, tarifs, équipe, horaires, clients, agenda, activité',
            'salon.stylist' => 'Collaborateur : son agenda, ses rendez-vous, les clients qu’il reçoit',
            'salon.reception' => 'Accueil : clients, agenda de tout le salon, encaissement — jamais la configuration tarifaire',
        ];
    }
}
