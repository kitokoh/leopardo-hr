<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Core\Tenant\Domain\Models\Company;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;
use App\Shared\Contracts\Discovery\PublicDiscoverableProvider;

/**
 * Provider de découverte publique — salons de coiffure & instituts de beauté
 * (SALON-001).
 *
 * Même doctrine que Pharmacy (#9592), Trade (#8802) et Retail (#8773) :
 *
 *  - **opt-in explicite** (`salon_public_profiles.enabled`, défaut `false`) ;
 *  - **fail-closed** : un profil incomplet (slug ou nom vide) n'est jamais
 *    publié, même si `enabled` est vrai ;
 *  - **périmètre public minimal** : nom, ville, description. Jamais
 *    `company_id`, ni clients, ni rendez-vous, ni chiffre d'affaires.
 *
 * ## Actions exposées
 *
 * `booking` — et c'est RÉEL : `POST /public/salons/{slug}/bookings` crée un
 * rendez-vous dans l'agenda du salon. `contact` est également servi (la fiche
 * publique affiche le téléphone du salon). Aucune action n'est déclarée sans
 * service métier derrière : la garde
 * `PublicDiscoverableProviderContractTest` refuse un bouton inopérant.
 */
final class SalonDiscoverableProvider implements PublicDiscoverableProvider
{
    public function type(): string
    {
        return 'salon';
    }

    /**
     * @return list<string>
     */
    public function supportedActions(): array
    {
        return ['booking', 'contact'];
    }

    /**
     * `booking` pointe vers la fiche publique, où vit le parcours de
     * réservation. `contact` est servi par la passerelle elle-même → `null`.
     *
     * @return array<string, string|null>
     */
    public function supportedActionUrls(): array
    {
        return [
            'booking' => '/salons/{slug}#reserver',
            'contact' => null,
        ];
    }

    public function search(array $filters): array
    {
        $term = $this->textFilter($filters['q'] ?? null);
        $city = $this->textFilter($filters['city'] ?? null);

        // Fail-closed à la requête : `enabled = true` est dans le WHERE, donc
        // un salon non opt-in ne peut pas sortir par erreur.
        $query = SalonPublicProfile::query()
            ->where('enabled', true)
            ->whereNotNull('public_slug')
            ->whereNotNull('public_name')
            ->where('public_slug', '!=', '')
            ->where('public_name', '!=', '');

        if ($city !== null) {
            $query->whereRaw('LOWER(public_city) = ?', [mb_strtolower($city)]);
        }

        if ($term !== null) {
            $like = '%'.mb_strtolower($term).'%';

            $query->where(function ($inner) use ($like): void {
                $inner->whereRaw('LOWER(public_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(public_description) LIKE ?', [$like]);
            });
        }

        $limit = isset($filters['limit']) && is_numeric($filters['limit'])
            ? max(1, min(500, (int) $filters['limit']))
            : 200;

        /** @var list<SalonPublicProfile> $profiles */
        $profiles = $query->orderBy('public_name')->limit($limit)->get()->all();

        $companies = $this->companiesById(
            array_values(array_unique(array_map(
                static fn (SalonPublicProfile $p): string => (string) $p->company_id,
                $profiles
            )))
        );

        $items = [];

        foreach ($profiles as $profile) {
            // Double barrière : le WHERE ci-dessus ET la règle du modèle.
            if (! $profile->isPubliclyVisible()) {
                continue;
            }

            $items[] = $this->toPublicItem($profile, $companies[(string) $profile->company_id] ?? null);
        }

        return $items;
    }

    /**
     * @param  list<string>  $companyIds
     * @return array<string, Company>
     */
    private function companiesById(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        /** @var array<string, Company> $companies */
        $companies = Company::query()
            ->whereIn('id', $companyIds)
            ->get()
            ->keyBy(static fn (Company $c): string => (string) $c->id)
            ->all();

        return $companies;
    }

    /**
     * DTO public STRICT.
     *
     * @return array<string, mixed>
     */
    private function toPublicItem(SalonPublicProfile $profile, ?Company $company): array
    {
        $slug = (string) $profile->public_slug;

        return [
            'type' => $this->type(),
            'slug' => $slug,
            'name' => (string) $profile->public_name,
            // Catégorie : la réservation en ligne ouverte est l'information de
            // service la plus utile au public. `null` quand elle est fermée —
            // on n'annonce jamais une réservation indisponible.
            'category' => $profile->booking_enabled ? 'booking_open' : null,
            'city' => $profile->public_city,
            'country' => $company?->country,
            'description' => $profile->public_description,
            'image_url' => null,
            // Aucune géolocalisation stockée : en inventer rendrait la
            // recherche `near` faussement pertinente.
            'latitude' => null,
            'longitude' => null,
            'url' => '/salons/'.$slug,
        ];
    }

    /**
     * Valeur texte non vide, sinon null (les filtres HTTP ne sont pas fiables).
     */
    private function textFilter(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
