<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;

/**
 * RBAC des demandes de commande sur mesure (BC-42, issue #10053).
 *
 * ## Qui peut saisir une commande ?
 *
 * Un responsable du tenant, ou un producteur declare. C'est le sens de
 * « une commande initiee directement par un collaborateur ayant le droit de
 * decouper la production » : le droit de saisir et le droit de decouper
 * sont le meme, parce que celui qui prend la commande est celui qui sait
 * s'il peut la fabriquer.
 *
 * ## La surface publique n'emprunte pas cette policy
 *
 * Elle n'a pas d'acteur. Elle est servie par `PublicProductionController`
 * avec ses propres gardes (tenant par slug, 404 uniforme, honeypot).
 */
class ProductionOrderRequestPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return $this->canCreate($actor);
    }

    public function view(Employee $actor, ProductionOrderRequest $orderRequest): bool
    {
        return (string) $orderRequest->company_id === (string) $actor->company_id
            && $this->canCreate($actor);
    }

    public function create(Employee $actor): bool
    {
        return $this->canCreate($actor);
    }

    private function canCreate(Employee $actor): bool
    {
        if ($actor->hasManagerRole('principal', 'rh', 'superviseur')) {
            return true;
        }

        return \App\Modules\Production\Domain\Models\ProductionProducerProfile::query()
            ->where('employee_id', $actor->id)
            ->where('is_active', true)
            ->exists();
    }
}
