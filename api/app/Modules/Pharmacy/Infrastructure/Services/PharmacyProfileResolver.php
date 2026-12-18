<?php

declare(strict_types=1);

namespace App\Modules\Pharmacy\Infrastructure\Services;

use App\Shared\Contracts\Discovery\PublicProfileResolver;
use Illuminate\Support\Facades\DB;

/** Résout uniquement les officines explicitement publiées et joignables. */
final class PharmacyProfileResolver implements PublicProfileResolver
{
    public function type(): string
    {
        return 'pharmacy';
    }

    public function resolve(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }

        $isPostgres = DB::getDriverName() === 'pgsql';
        $profiles = $isPostgres ? 'shared_tenants.pharmacy_public_profiles' : 'pharmacy_public_profiles';

        $row = DB::table($profiles.' as p')
            ->join('companies as c', 'c.id', '=', 'p.company_id')
            ->where('p.public_slug', $slug)
            ->where('p.enabled', true)
            ->whereNotNull('p.public_name')
            ->where('p.public_name', '!=', '')
            ->whereNotIn('c.status', ['suspended', 'expired'])
            ->when($isPostgres, function ($query): void {
                $query->whereRaw("coalesce((c.features ->> 'pharmacy')::boolean, false) is true");
            })
            ->select(['p.company_id as company_id', 'p.public_name as public_name'])
            ->first();

        if ($row === null) {
            return null;
        }

        $data = (array) $row;
        $companyId = $data['company_id'] ?? null;
        $name = $data['public_name'] ?? null;

        if (! is_string($companyId) || $companyId === '' || ! is_string($name) || trim($name) === '') {
            return null;
        }

        return ['company_id' => $companyId, 'display_name' => $name];
    }
}
