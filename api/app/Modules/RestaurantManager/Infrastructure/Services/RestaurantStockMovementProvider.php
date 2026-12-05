<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Infrastructure\Services;

use App\Modules\RestaurantManager\Domain\Enums\StockMovementReason;
use App\Modules\RestaurantManager\Domain\Models\RestaurantInventoryMovement;
use App\Modules\RestaurantManager\Domain\Models\RestaurantStockLevel;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Implementation RestaurantManager du contrat d'ecriture de stock (#10166).
 *
 * Traduit le vocabulaire normalise vers celui de Restaurant :
 *  - `In`         -> `receiving` ;
 *  - `Out`        -> `sale` ;
 *  - `Adjustment` -> `adjustment`.
 *
 * Restaurant stocke des INGREDIENTS par BRANCHE : `locationId` est donc
 * obligatoire et designe la branche. Le verrou de ligne et l'invariant
 * « stock jamais negatif » sont reproduits ici, comme dans
 * `RestaurantStockService::decrementIngredient` — le contrat ne peut pas
 * reutiliser cette methode, qui ne gere que la sortie liee a une commande.
 */
final class RestaurantStockMovementProvider implements StockMovementContract
{
    public function vertical(): string
    {
        return 'restaurant';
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
            throw new InvalidArgumentException('Restaurant requires a branch_id (location_id).');
        }

        $reason = match ($direction) {
            StockMovementDirection::In => StockMovementReason::RECEIVING,
            StockMovementDirection::Out => StockMovementReason::SALE,
            StockMovementDirection::Adjustment => StockMovementReason::ADJUSTMENT,
        };

        $delta = $direction === StockMovementDirection::Out ? -$quantity : $quantity;

        return DB::transaction(function () use ($itemId, $locationId, $delta, $reason, $referenceType, $referenceId, $note, $unitCostMinor, $direction): int {
            /** @var RestaurantStockLevel|null $level */
            $level = RestaurantStockLevel::query()
                ->where('branch_id', $locationId)
                ->where('ingredient_id', $itemId)
                ->lockForUpdate()
                ->first();

            if ($level === null) {
                if ($delta < 0) {
                    throw new InvalidArgumentException(
                        'No stock level configured for this ingredient in this branch.'
                    );
                }

                /** @var RestaurantStockLevel $level */
                $level = RestaurantStockLevel::query()->create([
                    'branch_id' => $locationId,
                    'ingredient_id' => $itemId,
                    'quantity' => 0,
                ]);
            }

            $newQuantity = (float) $level->quantity + $delta;

            if ($newQuantity < 0) {
                throw new InvalidArgumentException(
                    'Insufficient stock: the movement would make the quantity negative.'
                );
            }

            $level->forceFill(['quantity' => $newQuantity])->save();

            /** @var RestaurantInventoryMovement $movement */
            $movement = RestaurantInventoryMovement::query()->create([
                'branch_id' => $locationId,
                'ingredient_id' => $itemId,
                'stock_level_id' => $level->id,
                'quantity_delta' => $delta,
                'reason_code' => $reason->value,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note_redacted' => $note,
            ]);

            return (int) $movement->id;
        });
    }

    public function consolidatedSnapshot(): array
    {
        $query = RestaurantStockLevel::query();

        $lines = (int) (clone $query)->count();
        $totalQuantity = (float) (clone $query)->sum('quantity');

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
