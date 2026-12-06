<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;

/**
 * RBAC des bons de commande du module Retail (BC-17 RETAIL, #10161).
 *
 * Lecture ouverte aux membres du tenant ; creation, envoi, reception et
 * annulation reservees a `retail.stock` (geste d'approvisionnement).
 */
class RetailPurchaseOrderPolicy
{
    public function __construct(private readonly RetailPermissions $permissions = new RetailPermissions) {}

    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, RetailPurchaseOrder $order): bool
    {
        return $order->company_id === (string) $actor->company_id;
    }

    public function create(Employee $actor): bool
    {
        return $this->permissions->canOperateStock($actor);
    }

    public function update(Employee $actor, RetailPurchaseOrder $order): bool
    {
        return $order->company_id === (string) $actor->company_id
            && $this->permissions->canOperateStock($actor);
    }

    public function delete(Employee $actor, RetailPurchaseOrder $order): bool
    {
        return $this->update($actor, $order);
    }

    /**
     * Envoyer / recevoir / annuler — meme portee que l'edition.
     */
    public function transition(Employee $actor, RetailPurchaseOrder $order): bool
    {
        return $this->update($actor, $order);
    }
}
