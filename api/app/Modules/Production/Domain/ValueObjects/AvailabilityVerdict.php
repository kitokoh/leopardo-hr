<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\ValueObjects;

use App\Modules\Production\Domain\Enums\ProductionAvailability;

/**
 * Verdict de disponibilite d'une ligne de commande (BC-42, issue #10052).
 *
 * Le verdict ne se reduit PAS a un enum : il porte son MOTIF. Un ecran qui
 * affiche « indisponible » sans dire quelle matiere manque et en quelle
 * quantite oblige l'atelier a rouvrir trois fichiers pour comprendre. Le
 * motif voyage donc avec le verdict, jusqu'a l'API.
 *
 * Objet immuable : un verdict qu'on peut modifier apres coup n'est plus un
 * constat, c'est un brouillon.
 */
final class AvailabilityVerdict
{
    /**
     * @param  list<array{material: string, required: float, available: float, shortfall: float, unit: string}>  $shortages
     */
    public function __construct(
        public readonly ProductionAvailability $availability,
        public readonly float $stockOnHand,
        public readonly float $quantityRequested,
        public readonly array $shortages = [],
    ) {}

    public static function available(float $stockOnHand, float $quantityRequested): self
    {
        return new self(ProductionAvailability::AVAILABLE, $stockOnHand, $quantityRequested);
    }

    /**
     * @param  list<array{material: string, required: float, available: float, shortfall: float, unit: string}>  $shortages
     */
    public static function makeToOrder(float $stockOnHand, float $quantityRequested, array $shortages = []): self
    {
        $availability = $shortages === []
            ? ProductionAvailability::MAKE_TO_ORDER
            : ProductionAvailability::MAKE_TO_ORDER_AWAITING_MATERIALS;

        return new self($availability, $stockOnHand, $quantityRequested, $shortages);
    }

    public function requiresWorkOrder(): bool
    {
        return $this->availability->requiresWorkOrder();
    }

    public function requiresPurchasing(): bool
    {
        return $this->availability->requiresPurchasing();
    }

    /**
     * Representation stable pour l'API.
     *
     * `reason` est une phrase lisible, `shortages` la donnee structurée :
     * le client mobile affiche la phrase, le web peut construire un tableau
     * a partir des lignes. Servir l'un sans l'autre force le client a
     * re-parser du texte libre.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'availability' => $this->availability->value,
            'label' => $this->availability->label(),
            'requires_work_order' => $this->requiresWorkOrder(),
            'requires_purchasing' => $this->requiresPurchasing(),
            'stock_on_hand' => $this->stockOnHand,
            'quantity_requested' => $this->quantityRequested,
            'reason' => $this->reason(),
            'shortages' => $this->shortages,
        ];
    }

    private function reason(): string
    {
        if ($this->availability === ProductionAvailability::AVAILABLE) {
            return sprintf(
                'Disponible en stock (%s pour %s demandes).',
                $this->format($this->stockOnHand),
                $this->format($this->quantityRequested),
            );
        }

        if ($this->shortages === []) {
            return 'A fabriquer : matiere disponible, aucun approvisionnement necessaire.';
        }

        $parts = array_map(
            static fn (array $s): string => sprintf(
                '%s : %s %s manquants',
                $s['material'],
                $s['shortfall'],
                $s['unit'],
            ),
            $this->shortages,
        );

        return 'A fabriquer, matiere a commander — '.implode(' ; ', $parts).'.';
    }

    private function format(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
