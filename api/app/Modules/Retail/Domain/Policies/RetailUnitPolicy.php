<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailUnit;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;

/**
 * RBAC des unites et conditionnements du module Retail (BC-17 RETAIL, #10161).
 *
 * Referentiel de catalogue : lecture ouverte au tenant, ecriture reservee a
 * `retail.catalog` (meme portee que les produits — une unite se cree en meme
 * temps qu'un produit).
 */
class RetailUnitPolicy
{
    public function __construct(private readonly RetailPermissions $permissions = new RetailPermissions) {}

    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, RetailUnit $unit): bool
    {
        return $unit->company_id === (string) $actor->company_id;
    }

    public function create(Employee $actor): bool
    {
        return $this->permissions->canManageCatalog($actor);
    }

    public function update(Employee $actor, RetailUnit $unit): bool
    {
        return $unit->company_id === (string) $actor->company_id
            && $this->permissions->canManageCatalog($actor);
    }

    public function delete(Employee $actor, RetailUnit $unit): bool
    {
        return $this->update($actor, $unit);
    }
}
