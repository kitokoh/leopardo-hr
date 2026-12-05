<?php

declare(strict_types=1);

namespace App\Modules\FarmOs\Infrastructure\Services;

use App\Shared\Contracts\Discovery\PublicProfileResolver;
use Illuminate\Support\Facades\DB;

/**
 * FARM-UI-07 (#10262) — Résolution d'une exploitation PUBLIQUE vers son tenant.
 *
 * Le client d'un éleveur n'a aucun point d'entrée public : cette classe ouvre
 * le contrat `POST /api/v1/public/contact-requests` à la verticale agricole,
 * sous le type `farm`.
 *
 * ## Slug public
 *
 * Le slug est la `reference` de l'exploitation (`farm_sites.reference`),
 * unique par société (`farm_sites_company_reference_unique`). Le navigateur ne
 * transmet JAMAIS de `company_id` : le tenant est résolu ici, côté serveur.
 *
 * ## Fail-closed
 *
 * `null` dès que l'exploitation n'est plus `active`, que la société est
 * `suspended`/`expired`, ou que la feature `farm_os` a été retirée. Le
 * contrôleur public renvoie alors un 404 uniforme — un profil suspendu est
 * indistinguable d'un profil inexistant (anti-énumération).
 */
final class FarmProfileResolver implements PublicProfileResolver
{
    public function type(): string
    {
        return 'farm';
    }

    public function resolve(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }

        $row = DB::table('farm_sites as s')
            ->join('companies as c', 'c.id', '=', 's.company_id')
            ->where('s.reference', $slug)
            ->where('s.status', 'active')
            ->whereNotIn('c.status', ['suspended', 'expired'])
            ->when($this->isPostgres(), function ($query): void {
                $query->whereRaw("coalesce((c.features ->> 'farm_os')::boolean, false) is true");
            })
            ->select(['s.company_id as company_id', 's.name as site_name', 'c.name as company_name'])
            ->first();

        if ($row === null) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = (array) $row;

        $companyId = $data['company_id'] ?? null;

        if (! is_string($companyId) || $companyId === '') {
            return null;
        }

        $siteName = $data['site_name'] ?? null;
        $companyName = $data['company_name'] ?? null;

        return [
            'company_id' => $companyId,
            'display_name' => is_string($siteName) && $siteName !== ''
                ? $siteName
                : (is_string($companyName) ? $companyName : ''),
        ];
    }

    private function isPostgres(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }
}
