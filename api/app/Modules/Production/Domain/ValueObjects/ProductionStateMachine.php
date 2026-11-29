<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\ValueObjects;

use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;

/**
 * Machine a etats d'un ordre de production (BC-42, issue #10051).
 *
 * Objet PUR : aucune dependance a Eloquent, a la base, a HTTP. C'est ce qui
 * permet de tester toutes les aretes du graphe sans monter une base — et
 * c'est la seule facon de garantir qu'une transition interdite le reste
 * apres un refactor de controleur.
 *
 * Le graphe est DECLARATIF et ferme : une transition absente de
 * `TRANSITIONS` est refusee. On n'ajoute pas de « transition libre pour
 * admin » — un etat qu'on peut forcer n'est plus un invariant.
 */
final class ProductionStateMachine
{
    /**
     * Graphe des transitions autorisees.
     *
     * Note : `quality_pending -> in_progress` existe parce qu'un controle
     * NON CONFORME renvoie la production en atelier (on reprend, on ne jette
     * pas). C'est le seul retour arriere du graphe, et il est volontaire.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        WorkOrderStatus::PLANNED->value => [
            WorkOrderStatus::AWAITING_MATERIALS->value,
            WorkOrderStatus::IN_PROGRESS->value,
            WorkOrderStatus::CANCELLED->value,
        ],
        WorkOrderStatus::AWAITING_MATERIALS->value => [
            WorkOrderStatus::IN_PROGRESS->value,
            WorkOrderStatus::CANCELLED->value,
        ],
        WorkOrderStatus::IN_PROGRESS->value => [
            WorkOrderStatus::QUALITY_PENDING->value,
            WorkOrderStatus::CANCELLED->value,
        ],
        WorkOrderStatus::QUALITY_PENDING->value => [
            WorkOrderStatus::RELEASED->value,
            // Controle non conforme : retour atelier.
            WorkOrderStatus::IN_PROGRESS->value,
            WorkOrderStatus::CANCELLED->value,
        ],
        WorkOrderStatus::RELEASED->value => [
            WorkOrderStatus::DELIVERED->value,
            WorkOrderStatus::CANCELLED->value,
        ],
        WorkOrderStatus::DELIVERED->value => [],
        WorkOrderStatus::CANCELLED->value => [],
    ];

    /** La transition est-elle autorisee par la FORME du graphe ? */
    public function canTransition(WorkOrderStatus $from, WorkOrderStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /**
     * Applique la transition ou refuse.
     *
     * @throws ProductionException 409 INVALID_PRODUCTION_TRANSITION
     */
    public function transition(WorkOrderStatus $from, WorkOrderStatus $to): WorkOrderStatus
    {
        if (! $this->canTransition($from, $to)) {
            throw ProductionException::invalidTransition($from->value, $to->value);
        }

        return $to;
    }

    /**
     * Etats atteignables depuis un etat donne.
     *
     * Expose pour que l'API puisse dire au client ce qu'il peut faire
     * ensuite, plutot que de le laisser deviner et se prendre un 409.
     *
     * @return list<string>
     */
    public function allowedFrom(WorkOrderStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }

    /**
     * Etat cible quand la matiere est couverte.
     *
     * Regle metier : un ordre `planned` dont la matiere est deja disponible
     * demarre directement ; un ordre `awaiting_materials` qui recoit sa
     * matiere demarre aussi. Toute autre situation ne bouge pas.
     */
    public function afterMaterialsCovered(WorkOrderStatus $current): WorkOrderStatus
    {
        return match ($current) {
            WorkOrderStatus::PLANNED, WorkOrderStatus::AWAITING_MATERIALS => WorkOrderStatus::IN_PROGRESS,
            default => $current,
        };
    }
}
