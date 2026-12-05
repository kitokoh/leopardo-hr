<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Services;

use App\Modules\Retail\Application\Services\RetailStockService;
use App\Modules\Retail\Domain\Enums\RetailStockReasonCode;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailProduct;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use InvalidArgumentException;

/**
 * Implementation Retail du contrat d'ecriture de stock partage (#10166).
 *
 * Traduit le vocabulaire normalise du contrat vers celui de Retail :
 *  - `In`         -> `purchase` (entree de marchandise) ;
 *  - `Out`        -> `sale` (sortie de marchandise) ;
 *  - `Adjustment` -> `adjustment` (correction d'inventaire).
 *
 * Le contrat ne remplace PAS `RetailStockService` : il l'appelle. Toute la
 * mecanique transactionnelle (verrou de ligne, stock jamais negatif, cout
 * moyen pondere, idempotence) reste dans le service metier — c'est la seule
 * facon de garantir qu'un appelant externe ne contourne pas les invariants.
 */
final class RetailStockMovementProvider implements StockMovementContract
{
    public function __construct(private readonly RetailStockService $stockService) {}

    public function vertical(): string
    {
        return 'retail';
    }

    public function recordMovement(
        int $itemId,
        float $quantity,
        StockMovementDirection $direction,
        ?int $locationId = null,
        ?int $unitCostMinor = null,
        ?string $idempotencyKey = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null,
        array $metadata = [],
    ): int {
        if ($quantity <= 0.0) {
            throw new InvalidArgumentException('Quantity must be strictly positive.');
        }

        if ($locationId === null) {
            throw new InvalidArgumentException('Retail requires a location_id.');
        }

        // Le scope tenant de RetailLocation/RetailProduct garantit qu'un
        // identifiant d'un autre tenant est introuvable : pas de fuite.
        /** @var RetailLocation $location */
        $location = RetailLocation::query()->findOrFail($locationId);

        /** @var RetailProduct $product */
        $product = RetailProduct::query()->findOrFail($itemId);

        [$delta, $reason] = match ($direction) {
            StockMovementDirection::In => [$quantity, RetailStockReasonCode::Purchase],
            StockMovementDirection::Out => [-$quantity, RetailStockReasonCode::Sale],
            StockMovementDirection::Adjustment => [$quantity, RetailStockReasonCode::Adjustment],
        };

        $movement = $this->stockService->applyMovement(
            location: $location,
            product: $product,
            quantityDelta: $delta,
            reasonCode: $reason,
            referenceType: $referenceType,
            referenceId: $referenceId,
            note: $note,
            unitCostMinor: $direction === StockMovementDirection::In ? $unitCostMinor : null,
            idempotencyKey: $idempotencyKey,
        );

        return (int) $movement->id;
    }

    public function consolidatedSnapshot(): array
    {
        $query = RetailStockLevel::query();

        $lines = (int) (clone $query)->count();
        $totalQuantity = (float) (clone $query)->sum('quantity');

        // Valorisation : quantite x cout moyen, arrondie au minor unit.
        $totalValue = (clone $query)
            ->whereNotNull('avg_cost_minor')
            ->selectRaw('COALESCE(SUM(quantity * avg_cost_minor), 0) AS total')
            ->value('total');

        $belowThreshold = (int) (clone $query)
            ->whereNotNull('alert_threshold')
            ->whereColumn('quantity', '<=', 'alert_threshold')
            ->count();

        return [
            'vertical' => $this->vertical(),
            'lines' => $lines,
            'total_quantity' => round($totalQuantity, 3),
            'total_value_minor' => (int) round((float) $totalValue),
            'below_threshold' => $belowThreshold,
        ];
    }
}
