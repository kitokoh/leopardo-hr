<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;

/**
 * RBAC des fournisseurs du module Retail (BC-17 RETAIL, #10161).
 *
 * deny-by-default : lecture ouverte aux membres du tenant (scope
 * `company_id` verifie), ecriture reservee a `retail.stock` — un fournisseur
 * est un referentiel d'approvisionnement, pas un geste de caisse.
 */
class RetailSupplierPolicy
{
    public function __construct(private readonly RetailPermissions $permissions = new RetailPermissions) {}

    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, RetailSupplier $supplier): bool
    {
        return $supplier->company_id === (string) $actor->company_id;
    }

    public function create(Employee $actor): bool
    {
        return $this->permissions->canOperateStock($actor);
    }

    public function update(Employee $actor, RetailSupplier $supplier): bool
    {
        return $supplier->company_id === (string) $actor->company_id
            && $this->permissions->canOperateStock($actor);
    }

    public function delete(Employee $actor, RetailSupplier $supplier): bool
    {
        return $this->update($actor, $supplier);
    }
}
