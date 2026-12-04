<?php

declare(strict_types=1);

namespace App\Modules\FuelStation\Infrastructure\Services;

use App\Modules\FuelStation\Domain\Models\FuelStockMovement;
use App\Modules\FuelStation\Domain\Models\FuelTank;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Implementation FuelStation du contrat d'ecriture de stock (#10166).
 *
 * Le carburant est un cas a part : le stock vit dans une CUVE, en VOLUME
 * (litres, stockes en minor units), et il n'y a ni produit catalogue ni cout
 * unitaire de stock. `itemId` designe donc la CUVE, et `locationId` la
 * STATION.
 *
 * `total_value_minor` vaut `null` dans l'instantane : un volume de carburant
 * n'a pas de valeur de stock sans prix du jour, et inventer un zero laisserait
 * croire a un stock vide.
 */
final class FuelStockMovementProvider implements StockMovementContract
{
    public function vertical(): string
    {
        return 'fuel';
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
            throw new InvalidArgumentException('FuelStation requires a station_id (location_id).');
        }

        // Le volume est exprime en minor units (millilitres) : on arrondit
        // pour ne jamais ecrire une fraction de millilitre.
        $quantityMinor = (int) round($quantity * 1000);

        if ($quantityMinor <= 0) {
            throw new InvalidArgumentException('Fuel quantity is too small to record.');
        }

        return DB::transaction(function () use ($itemId, $locationId, $quantityMinor, $direction, $idempotencyKey, $referenceType, $referenceId, $note): int {
            /** @var FuelTank $tank */
            $tank = FuelTank::query()
                ->where('station_id', $locationId)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $isIn = $direction !== StockMovementDirection::Out;
            $newLevel = (int) $tank->current_level_minor + ($isIn ? $quantityMinor : -$quantityMinor);

            if ($newLevel < 0) {
                throw new InvalidArgumentException(
                    'Insufficient fuel: the movement would make the tank level negative.'
                );
            }

            $tank->forceFill(['current_level_minor' => $newLevel])->save();

            /** @var FuelStockMovement $movement */
            $movement = FuelStockMovement::query()->create([
                'station_id' => $locationId,
                'tank_id' => $tank->id,
                'product_type' => $tank->product_type,
                'quantity_minor' => $quantityMinor,
                'direction' => $isIn
                    ? FuelStockMovement::DIRECTION_IN
                    : FuelStockMovement::DIRECTION_OUT,
                'reason' => match ($direction) {
                    StockMovementDirection::In => FuelStockMovement::REASON_DELIVERY,
                    StockMovementDirection::Out => FuelStockMovement::REASON_SALE,
                    StockMovementDirection::Adjustment => FuelStockMovement::REASON_ADJUSTMENT,
                },
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'movement_at' => now(),
                'idempotency_key' => $idempotencyKey,
                'notes' => $note,
            ]);

            return (int) $movement->id;
        });
    }

    public function consolidatedSnapshot(): array
    {
        $query = FuelTank::query();

        $lines = (int) (clone $query)->count();
        $totalMinor = (int) (clone $query)->sum('current_level_minor');

        return [
            'vertical' => $this->vertical(),
            'lines' => $lines,
            // Volume en litres (les minor units sont des millilitres).
            'total_quantity' => round($totalMinor / 1000, 3),
            'total_value_minor' => null,
            'below_threshold' => 0,
        ];
    }
}
