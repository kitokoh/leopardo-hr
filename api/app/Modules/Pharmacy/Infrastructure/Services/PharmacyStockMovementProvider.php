<?php

declare(strict_types=1);

namespace App\Modules\Pharmacy\Infrastructure\Services;

use App\Modules\Pharmacy\Domain\Models\PharmacyBatch;
use App\Modules\Pharmacy\Domain\Models\PharmacyStockMovement;
use App\Shared\Contracts\Inventory\StockMovementContract;
use App\Shared\Contracts\Inventory\StockMovementDirection;
use InvalidArgumentException;

/**
 * Implementation Pharmacy du contrat d'ecriture de stock (#10166).
 *
 * La pharmacie est la verticale la plus contrainte : tout stock vit dans un
 * LOT, avec une date de peremption. Le contrat ne peut donc pas normaliser
 * ces donnees — elles arrivent par `$metadata` :
 *   - `batch_number` (obligatoire) ;
 *   - `expiry_date` (obligatoire a la creation du lot).
 *
 * Une entree sans ces donnees leve une `InvalidArgumentException` explicite :
 * inventer un numero de lot ou une date de peremption detruirait la
 * tracabilite pharmaceutique, qui est l'exigence premiere de la verticale.
 *
 * Une sortie consomme en FEFO (premier perime, premier sorti) via
 * `PharmacyStockService::dispenseFefo` — on ne reimplemente pas la regle.
 */
final class PharmacyStockMovementProvider implements StockMovementContract
{
    public function __construct(private readonly PharmacyStockService $stockService) {}

    public function vertical(): string
    {
        return 'pharmacy';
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

        $companyId = (string) currentCompany()->id;
        $intQuantity = (int) round($quantity);

        if ($intQuantity <= 0) {
            throw new InvalidArgumentException('Pharmacy quantities are whole units.');
        }

        if ($direction === StockMovementDirection::In) {
            $batchNumber = $metadata['batch_number'] ?? null;
            $expiryDate = $metadata['expiry_date'] ?? null;

            if (! is_string($batchNumber) || trim($batchNumber) === '') {
                throw new InvalidArgumentException(
                    'Pharmacy requires metadata.batch_number on an inbound movement.'
                );
            }

            if (! is_string($expiryDate) || trim($expiryDate) === '') {
                throw new InvalidArgumentException(
                    'Pharmacy requires metadata.expiry_date on an inbound movement.'
                );
            }

            $batch = $this->stockService->receive(
                companyId: $companyId,
                productId: $itemId,
                batchNumber: trim($batchNumber),
                expiryDate: trim($expiryDate),
                quantity: $intQuantity,
                unitCost: $unitCostMinor === null
                    ? '0'
                    : number_format($unitCostMinor / 100, 2, '.', ''),
                referenceType: $referenceType,
                referenceId: $referenceId,
            );

            return (int) $batch->id;
        }

        if ($direction === StockMovementDirection::Out) {
            // FEFO : la regle de sortie appartient a la pharmacie.
            $this->stockService->dispenseFefo(
                companyId: $companyId,
                productId: $itemId,
                quantity: $intQuantity,
                referenceType: $referenceType,
                referenceId: $referenceId,
            );

            /** @var PharmacyStockMovement $movement */
            // #7960 : le mouvement est relu sur le tenant EXPLICITE de l'appel
            // (contrat inter-modules), jamais sur le contexte ambiant.
            $movement = PharmacyStockMovement::query()
                ->forCompany($companyId)
                ->where('product_id', $itemId)
                ->where('type', 'sale')
                ->orderByDesc('id')
                ->firstOrFail();

            return (int) $movement->id;
        }

        // Ajustement : il porte sur un LOT precis, donc `batch_id` est requis.
        $batchId = $metadata['batch_id'] ?? null;

        if (! is_int($batchId) && ! (is_string($batchId) && ctype_digit($batchId))) {
            throw new InvalidArgumentException(
                'Pharmacy requires metadata.batch_id on an adjustment.'
            );
        }

        $this->stockService->adjust(
            companyId: $companyId,
            batchId: (int) $batchId,
            quantityDelta: $intQuantity,
            reason: $note ?? 'Contract adjustment',
        );

        /** @var PharmacyStockMovement $movement */
        // #7960 : idem, tenant explicite du contrat inter-modules.
        $movement = PharmacyStockMovement::query()
            ->forCompany($companyId)
            ->where('product_id', $itemId)
            ->where('type', 'adjustment')
            ->orderByDesc('id')
            ->firstOrFail();

        return (int) $movement->id;
    }

    public function consolidatedSnapshot(): array
    {
        $query = PharmacyBatch::query();

        $lines = (int) (clone $query)->count();
        $totalQuantity = (int) (clone $query)->sum('quantity');

        // `unit_cost` est un decimal(12,2) en unites majeures : on le ramene
        // en minor units pour rester comparable aux autres verticales.
        $totalValue = (clone $query)
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) AS total')
            ->value('total');

        // Une pharmacie n'a pas de seuil d'alerte par lot : les alertes
        // viennent des peremptions proches, pas d'un reorder_level.
        $belowThreshold = (int) (clone $query)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->where('quantity', '>', 0)
            ->count();

        return [
            'vertical' => $this->vertical(),
            'lines' => $lines,
            'total_quantity' => (float) $totalQuantity,
            'total_value_minor' => (int) round(((float) $totalValue) * 100),
            'below_threshold' => $belowThreshold,
        ];
    }
}
