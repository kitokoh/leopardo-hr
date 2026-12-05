<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Policies;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Events\Domain\Models\Event;

/**
 * RBAC des evenements d'un tenant (verticale EVENTS, #10284).
 *
 * ## Qui fait quoi
 *
 * - **Gestion** (creation, edition, publication, archivage, suppression,
 *   budget, prestataires, checklist, invites) : responsable du tenant
 *   (`principal`, `rh`).
 * - **Billetterie** : le responsable, plus les sous-roles qui tiennent une
 *   caisse (`principal`, `rh`, `manager`). Vendre un billet n'est pas
 *   administrer l'evenement.
 * - **Controle d'acces** : tout collaborateur du tenant peut scanner — le
 *   jour J, ce sont les agents a la porte qui tiennent le telephone. La
 *   policy verifie l'appartenance au tenant, jamais un role.
 *
 * Deny-by-default : une methode non declaree refuse. La policy reste le
 * filet SOUS le middleware de route.
 */
class EventPolicy
{
    public function viewAny(Employee $actor): bool
    {
        return true;
    }

    public function view(Employee $actor, Event $event): bool
    {
        return $this->sameTenant($actor, $event);
    }

    public function create(Employee $actor): bool
    {
        return $actor->hasManagerRole('principal', 'rh');
    }

    public function update(Employee $actor, Event $event): bool
    {
        return $actor->hasManagerRole('principal', 'rh') && $this->sameTenant($actor, $event);
    }

    public function delete(Employee $actor, Event $event): bool
    {
        return $this->update($actor, $event);
    }

    /** Publication, depublication, archivage — meme portee que l'edition. */
    public function publish(Employee $actor, Event $event): bool
    {
        return $this->update($actor, $event);
    }

    /** Billetterie : types, commandes, emission. */
    public function manageTickets(Employee $actor, Event $event): bool
    {
        return $actor->hasManagerRole('principal', 'rh', 'manager') && $this->sameTenant($actor, $event);
    }

    /**
     * Controle d'acces a l'entree.
     *
     * Aucun role exige : le jour de l'evenement, n'importe quel
     * collaborateur du tenant peut tenir la porte. Seul le perimetre tenant
     * est verifie — un employe d'une autre societe ne voit rien.
     */
    public function checkIn(Employee $actor, Event $event): bool
    {
        return $this->sameTenant($actor, $event);
    }

    /** Budget, prestataires, checklist. */
    public function manageBudget(Employee $actor, Event $event): bool
    {
        return $this->update($actor, $event);
    }

    /** Liste d'invites et suivi des reponses. */
    public function manageGuests(Employee $actor, Event $event): bool
    {
        return $this->update($actor, $event);
    }

    private function sameTenant(Employee $actor, Event $event): bool
    {
        return (string) $event->company_id === (string) $actor->company_id;
    }
}
