<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\EmployeeResourceAssignment;
use App\Modules\Production\Domain\Models\ProductionProducerProfile;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;

/**
 * RBAC de la production (BC-42, issue #10057).
 *
 * ## Le modele, en deux etages
 *
 * 1. **Fonction** : etre producteur (`ProductionProducerProfile` actif) ou
 *    responsable du tenant (`hasManagerRole`).
 * 2. **Perimetre** : pour un producteur, l'acces a l'ATELIER de l'ordre,
 *    porte par `EmployeeResourceAssignment` au niveau `operate` minimum.
 *
 * Un producteur sans atelier ne voit rien : c'est voulu. « Producteur »
 * n'est pas un droit global, c'est une fonction exercee dans un lieu.
 *
 * ## Pourquoi le perimetre est verifie par propriete
 *
 * C'est la lecon du module Delivery (`DeliveryRoutePolicy`) : un role seul
 * ne dit pas QUELLE ressource on peut toucher. Verifier le role sans
 * verifier la ressource laisse un producteur de l'atelier A lire les
 * commandes de l'atelier B.
 *
 * ## Deny-by-default
 *
 * Tout ce qui n'est pas explicitement autorise est refuse. Un ordre sans
 * atelier (`workshop_id` null) n'est visible que du responsable : on ne
 * peut pas prouver qu'un producteur y a droit.
 */
class ProductionWorkOrderPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return $this->isManager($actor) || $this->isProducer($actor);
    }

    public function view(Employee $actor, ProductionWorkOrder $workOrder): bool
    {
        if ((string) $workOrder->company_id !== (string) $actor->company_id) {
            return false;
        }

        if ($this->isManager($actor)) {
            return true;
        }

        return $this->canOperateWorkshop($actor, $workOrder->workshop_id);
    }

    /** Decouper une production : responsable, ou producteur de l'atelier. */
    public function create(Employee $actor): bool
    {
        return $this->isManager($actor) || $this->isProducer($actor);
    }

    public function update(Employee $actor, ProductionWorkOrder $workOrder): bool
    {
        return $this->view($actor, $workOrder);
    }

    /** Ajouter / affecter des taches : responsable, ou producteur de l'atelier. */
    public function manageTasks(Employee $actor, ProductionWorkOrder $workOrder): bool
    {
        return $this->view($actor, $workOrder);
    }

    /** Valider la qualite et sortir de production : responsable uniquement. */
    public function release(Employee $actor, ProductionWorkOrder $workOrder): bool
    {
        return $this->isManager($actor)
            && (string) $workOrder->company_id === (string) $actor->company_id;
    }

    /** Emettre un bon de commande matiere : responsable, ou producteur de l'atelier. */
    public function purchase(Employee $actor, ProductionWorkOrder $workOrder): bool
    {
        return $this->view($actor, $workOrder);
    }

    /**
     * Responsable du tenant.
     *
     * Les valeurs sont celles de l'enum `manager_role` de la table
     * `employees` (`principal`, `rh`, `dept`, `comptable`, `superviseur`) :
     * on ne peut pas en inventer une, `hasManagerRole()` compare a la
     * colonne. `superviseur` est le role d'encadrement d'atelier ;
     * `principal` et `rh` gardent la main sur tout le tenant.
     */
    public function isManager(Employee $actor): bool
    {
        return $actor->hasManagerRole('principal', 'rh', 'superviseur');
    }

    public function isProducer(Employee $actor): bool
    {
        return ProductionProducerProfile::query()
            ->where('employee_id', $actor->id)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * L'acteur peut-il operer cet atelier ?
     *
     * `null` = ordre non rattache a un atelier : seul un responsable peut
     * y toucher (on ne peut pas prouver qu'un producteur y a droit).
     */
    public function canOperateWorkshop(Employee $actor, ?int $workshopId): bool
    {
        if ($workshopId === null) {
            return false;
        }

        if (! $this->isProducer($actor)) {
            return false;
        }

        $assignment = EmployeeResourceAssignment::query()
            ->where('employee_id', $actor->id)
            ->where('resource_type', 'production_workshop')
            ->where('resource_id', $workshopId)
            ->first();

        if (! $assignment instanceof EmployeeResourceAssignment) {
            return false;
        }

        // `satisfies()` porte l'ordre des niveaux (`view` < `operate` <
        // `manage`) et le fail-closed sur une valeur inconnue. Reimplementer
        // la comparaison ici divergerait a la premiere evolution du modele.
        return EmployeeResourceAssignment::satisfies(
            $assignment->access_level,
            EmployeeResourceAssignment::LEVEL_OPERATE,
        );
    }
}
