<?php

declare(strict_types=1);

namespace App\Modules\Salon\Infrastructure\Context;

use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Support\Facades\App;
use RuntimeException;

/**
 * Salon — resolution de l'entreprise courante cote Infrastructure.
 *
 * Meme contrat que `FarmOs\Infrastructure\Context\FarmCompanyContext` : les
 * controleurs Salon ne fabriquent jamais eux-memes le contexte de tenant, ce
 * point unique evite qu'un ecran salon finisse par interroger la mauvaise
 * entreprise (fuite inter-tenant sur des rendez-vous, des fiches client ou des
 * horaires).
 *
 * Fail-closed : si aucun contexte n'est etabli (middleware `tenant` traverse a
 * tort), on leve plutot que de renvoyer des lignes d'une autre entreprise.
 */
final class SalonCompanyContext
{
    public function current(): Company
    {
        $company = App::bound('current_company') ? currentCompany() : null;

        if (! $company instanceof Company) {
            throw new RuntimeException('No tenant context is established for this Salon request.');
        }

        return $company;
    }

    public function currentId(): string
    {
        return (string) $this->current()->id;
    }
}
