<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailInventoryCount;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;

/**
 * RBAC des inventaires physiques du module Retail (BC-17 RETAIL, #10161).
 *
 * Deux niveaux distincts, volontairement :
 *
 *  - `create` / `update` (compter, saisir, soumettre) : `retail.stock` —
 *    c'est un geste d'operateur, celui qui tient le rayon ;
 *  - `approve` (valider les ecarts et les passer en stock) : `retail.reports`
 *    — niveau `manage` sur la boutique. Un compteur ne doit pas pouvoir
 *    approuver son propre ecart : c'est la separation des taches qui rend
 *    l'inventaire opposable.
 */
class RetailInventoryCountPolicy
{
    public function __construct(private readonly RetailPermissions $permissions = new RetailPermissions) {}

    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, RetailInventoryCount $count): bool
    {
        return $count->company_id === (string) $actor->company_id;
    }

    public function create(Employee $actor): bool
    {
        return $this->permissions->canOperateStock($actor);
    }

    public function update(Employee $actor, RetailInventoryCount $count): bool
    {
        return $count->company_id === (string) $actor->company_id
            && $this->permissions->canOperateStock($actor);
    }

    /**
     * Approbation : niveau `manage` (ou direction). Separation des taches.
     */
    public function approve(Employee $actor, RetailInventoryCount $count): bool
    {
        return $count->company_id === (string) $actor->company_id
            && $this->permissions->canViewReports($actor);
    }
}
