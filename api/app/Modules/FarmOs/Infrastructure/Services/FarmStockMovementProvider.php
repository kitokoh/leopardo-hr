<?php

declare(strict_types=1);

namespace App\Modules\FarmOs\Infrastructure\Services;

use App\Core\Tenant\Domain\Models\Company;
use App\Modules\FarmOs\Domain\Models\FarmInput;
use App\Modules\FarmOs\Domain\Models\FarmInputLot;
use App\Modules\FarmOs\Domain\Models\FarmInputStockMovement;
use App\Modules\FarmOs\Domain\Services\FarmInputStockService;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use InvalidArgumentException;

/**
 * Implementation FarmOs du contrat d'ecriture de stock (#10166).
 *
 * FarmOs stocke des INTRANTS par LOT (`lot_number`). Le contrat ne peut pas
 * normaliser cette donnee : elle arrive par `$metadata['lot_number']`, et son
 * absence leve une `InvalidArgumentException` — un intrant sans lot n'a pas
 * de tracabilite, et la tracabilite est l'exigence de la verticale.
 *
 * Le service metier `FarmInputStockService` porte deja les invariants
 * (quantite toujours positive, sens porte par le type, `quantity_after`
 * relisible, idempotence par `client_movement_id`) : on l'appelle, on ne le
 * reimplemente pas.
 */
final class FarmStockMovementProvider implements StockMovementContract
{
    public function __construct(private readonly FarmInputStockService $stockService) {}

    public function vertical(): string
    {
        return 'farm';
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

        $lotNumber = $metadata['lot_number'] ?? null;

        if (! is_string($lotNumber) || trim($lotNumber) === '') {
            throw new InvalidArgumentException(
                'FarmOs requires metadata.lot_number on every movement.'
            );
        }

        /** @var Company $company */
        $company = currentCompany();

        /** @var FarmInput $input */
        $input = FarmInput::query()->findOrFail($itemId);

        $amount = number_format($quantity, 3, '.', '');

        $movement = match ($direction) {
            StockMovementDirection::In => $this->stockService->receive(
                company: $company,
                input: $input,
                lotNumber: trim($lotNumber),
                quantity: $amount,
                expiryDate: isset($metadata['expiry_date']) && is_string($metadata['expiry_date'])
                    ? $metadata['expiry_date']
                    : null,
                clientMovementId: $idempotencyKey,
            ),
            StockMovementDirection::Out => $this->stockService->issue(
                company: $company,
                input: $input,
                lotNumber: trim($lotNumber),
                quantity: $amount,
                reason: $note,
                clientMovementId: $idempotencyKey,
            ),
            StockMovementDirection::Adjustment => $this->stockService->adjust(
                company: $company,
                input: $input,
                lotNumber: trim($lotNumber),
                // `adjust` attend une quantite CIBLE absolue, pas un delta :
                // le contrat recoit une quantite positive, on la traite comme
                // la cible. Un appelant qui veut retirer du stock passe par
                // `Out`, pas par un ajustement negatif.
                targetQuantity: $amount,
                reason: $note,
                clientMovementId: $idempotencyKey,
            ),
        };

        return (int) $movement->id;
    }

    public function consolidatedSnapshot(): array
    {
        $query = FarmInputLot::query();

        $lines = (int) (clone $query)->count();
        $totalQuantity = (float) (clone $query)->sum('quantity');

        // FarmOs ne porte pas de cout unitaire sur le lot : la valeur de
        // stock n'est pas calculable ici, et on le dit (`null`) plutot que
        // d'inventer un zero trompeur.
        $belowThreshold = (int) (clone $query)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->where('quantity', '>', 0)
            ->count();

        return [
            'vertical' => $this->vertical(),
            'lines' => $lines,
            'total_quantity' => round($totalQuantity, 3),
            'total_value_minor' => null,
            'below_threshold' => $belowThreshold,
        ];
    }
}
