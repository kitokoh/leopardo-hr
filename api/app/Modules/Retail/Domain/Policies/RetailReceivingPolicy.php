<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailReceiving;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;

/**
 * RBAC des receptions de marchandises du module Retail (BC-17 RETAIL, #10161).
 *
 * Une reception ecrit du stock : lecture ouverte au tenant, creation
 * reservee a `retail.stock`. Pas de mise a jour ni de suppression — une
 * reception est un document comptable, on ne le reecrit pas ; une erreur se
 * corrige par un mouvement d'ajustement trace.
 */
class RetailReceivingPolicy
{
    public function __construct(private readonly RetailPermissions $permissions = new RetailPermissions) {}

    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, RetailReceiving $receiving): bool
    {
        return $receiving->company_id === (string) $actor->company_id;
    }

    public function create(Employee $actor): bool
    {
        return $this->permissions->canOperateStock($actor);
    }
}
