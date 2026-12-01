<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Exceptions;

use App\Shared\Exceptions\DomainException;

/**
 * Exception metier de la verticale PRODUCTION (BC-42).
 *
 * Chaque fabrique porte un CODE STABLE, expose au client par le renderer
 * dedie de `bootstrap/app.php` sous la forme `{error, message,
 * localized_message}`. C'est le seul moyen de servir un code exploitable :
 * un `abort(404, 'CODE')` n'expose jamais CODE (lecon #8247).
 *
 * Les codes sont prefixes `PRODUCTION_` pour qu'un client puisse les
 * distinguer de ceux des autres verticales sans lire le statut HTTP.
 */
final class ProductionException extends DomainException
{
    public static function workOrderNotFound(): self
    {
        return new self('Ordre de production introuvable.', 404, 'PRODUCTION_WORK_ORDER_NOT_FOUND');
    }

    public static function orderRequestNotFound(): self
    {
        return new self('Demande de commande introuvable.', 404, 'PRODUCTION_ORDER_REQUEST_NOT_FOUND');
    }

    public static function taskNotFound(): self
    {
        return new self('Tache de production introuvable.', 404, 'PRODUCTION_TASK_NOT_FOUND');
    }

    public static function materialOrderNotFound(): self
    {
        return new self('Bon de commande matiere introuvable.', 404, 'PRODUCTION_MATERIAL_ORDER_NOT_FOUND');
    }

    public static function supplierNotFound(): self
    {
        return new self('Fournisseur introuvable.', 404, 'PRODUCTION_SUPPLIER_NOT_FOUND');
    }

    /**
     * Transition refusee par la machine a etats.
     *
     * On nomme les deux etats : « transition invalide » sans les etats
     * oblige a rejouer la requete pour savoir ou on en etait.
     */
    public static function invalidTransition(string $from, string $to): self
    {
        return new self(
            sprintf('Transition de production invalide : %s -> %s.', $from, $to),
            409,
            'INVALID_PRODUCTION_TRANSITION',
        );
    }

    /**
     * Une tache obligatoire n'est pas terminee : l'ordre ne peut pas partir
     * en controle qualite. C'est l'invariant central du module.
     */
    public static function requiredTasksIncomplete(int $remaining): self
    {
        return new self(
            sprintf('%d tache(s) obligatoire(s) non terminee(s) : controle qualite impossible.', $remaining),
            409,
            'PRODUCTION_REQUIRED_TASKS_INCOMPLETE',
        );
    }

    /** Aucun controle qualite conforme : la sortie de production est refusee. */
    public static function qualityNotPassed(): self
    {
        return new self(
            'Aucun controle qualite conforme : la production ne peut pas etre validee.',
            409,
            'PRODUCTION_QUALITY_NOT_PASSED',
        );
    }

    /** La matiere n'est pas couverte : impossible de demarrer la production. */
    public static function materialsNotCovered(int $missing): self
    {
        return new self(
            sprintf('%d besoin(s) matiere non couvert(s) : demarrage impossible.', $missing),
            409,
            'PRODUCTION_MATERIALS_NOT_COVERED',
        );
    }

    /** Une seule production active par commande. */
    public static function workOrderAlreadyExists(): self
    {
        return new self(
            'Un ordre de production actif existe deja pour cette commande.',
            409,
            'PRODUCTION_WORK_ORDER_ALREADY_EXISTS',
        );
    }

    /** L'ordre n'accepte plus de nouvelle tache (qualite demandee ou termine). */
    public static function workOrderClosedForTasks(string $status): self
    {
        return new self(
            sprintf('Ordre en statut %s : aucune tache ne peut plus y etre ajoutee.', $status),
            409,
            'PRODUCTION_WORK_ORDER_CLOSED_FOR_TASKS',
        );
    }

    /** Un employe ne peut terminer que ses propres taches. */
    public static function taskNotAssignedToEmployee(): self
    {
        return new self(
            'Cette tache est affectee a un autre collaborateur.',
            403,
            'PRODUCTION_TASK_NOT_ASSIGNED_TO_EMPLOYEE',
        );
    }

    /** L'employe cible n'appartient pas au tenant : 404, jamais 403. */
    public static function employeeNotFound(): self
    {
        return new self('Collaborateur introuvable.', 404, 'PRODUCTION_EMPLOYEE_NOT_FOUND');
    }

    /** Role insuffisant (deny-by-default). */
    public static function roleRequired(string $permission): self
    {
        return new self(
            sprintf('Droit requis : %s.', $permission),
            403,
            'PRODUCTION_ROLE_REQUIRED',
        );
    }

    /** Le producteur n'a pas acces a cet atelier. */
    public static function workshopForbidden(): self
    {
        return new self(
            'Cet atelier ne fait pas partie de votre perimetre de production.',
            403,
            'PRODUCTION_WORKSHOP_FORBIDDEN',
        );
    }

    /** Quantite invalide (0, negative, ou au-dela du plafond public). */
    public static function invalidQuantity(string $reason): self
    {
        return new self('Quantite invalide : '.$reason, 422, 'PRODUCTION_INVALID_QUANTITY');
    }

    /** Le produit demande n'existe pas dans le catalogue du tenant. */
    public static function productNotFound(): self
    {
        return new self('Produit introuvable dans le catalogue.', 404, 'PRODUCTION_PRODUCT_NOT_FOUND');
    }

    /** Le module est coupe pour ce tenant : 404 uniforme sur la surface publique. */
    public static function moduleDisabled(): self
    {
        return new self('Service indisponible.', 404, 'PRODUCTION_MODULE_DISABLED');
    }
}
