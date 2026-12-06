<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Services;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Application\Services\RetailStockService;
use App\Modules\Retail\Domain\Enums\RetailStockReasonCode;
use App\Modules\Retail\Domain\Models\RetailInventoryMovement;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailProduct;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrderItem;
use App\Modules\Retail\Domain\Models\RetailReceiving;
use App\Modules\Retail\Domain\Models\RetailReceivingItem;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * BC-17 RETAIL (#10161) — receptions de marchandises.
 *
 * Une reception est le document qui justifie une ENTREE de stock. Ce service
 * est le seul a creer des mouvements `purchase` : il passe par
 * `RetailStockService::applyMovement`, donc il herite du verrou de ligne, de
 * l'invariant « stock jamais negatif » et du cout moyen pondere — il ne
 * reecrit JAMAIS une quantite lui-meme.
 *
 * Trois garanties :
 *
 *  - **atomicite** : la reception, ses lignes, les mouvements de stock et la
 *    mise a jour des quantites recues du bon de commande vivent dans UNE
 *    transaction. Une ligne refusee (produit d'un autre tenant, quantite
 *    nulle) annule tout : pas de reception a moitie appliquee.
 *  - **idempotence** : `reference` est unique par tenant (contrainte SQL).
 *    Un rejeu de la meme reception est refuse par la base, pas par une
 *    verification applicative sujette a une course.
 *  - **reception partielle** : `received_quantity` est cumulee par ligne de
 *    bon de commande ; le statut passe a `partially_received` puis
 *    `received` quand toutes les lignes sont soldees. Une quantite recue
 *    superieure au reste attendu est refusee (422) — on ne solde pas une
 *    commande en douce.
 *
 * Pas de facade Laravel (purete de couche Application, garde #6568) : la
 * connexion est injectee via ConnectionInterface, comme RetailStockService.
 */
final class RetailReceivingService
{
    /** Reference polymorphe des mouvements issus d'une reception. */
    public const REFERENCE_TYPE = 'retail_receiving';

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly RetailStockService $stockService,
    ) {}

    /**
     * Enregistre une reception multi-lignes et applique les entrees de stock.
     *
     * @param  array<int, array{product_id: int, quantity: float|string, unit_cost_minor?: int|null}>  $lines
     *
     * @throws ValidationException 422 si une ligne est invalide ou depasse le reste attendu.
     */
    public function receive(
        Employee $actor,
        RetailLocation $location,
        array $lines,
        ?RetailPurchaseOrder $purchaseOrder = null,
        ?int $supplierId = null,
        ?string $reference = null,
        ?string $documentRef = null,
        ?string $note = null,
        ?string $idempotencyKey = null,
    ): RetailReceiving {
        if ($lines === []) {
            throw ValidationException::withMessages([
                'items' => 'Une reception doit contenir au moins une ligne.',
            ]);
        }

        $companyId = (string) $location->company_id;

        /** @var RetailReceiving $receiving */
        $receiving = $this->connection->transaction(
            function () use ($actor, $location, $lines, $purchaseOrder, $supplierId, $reference, $documentRef, $note, $idempotencyKey, $companyId): RetailReceiving {
                /** @var RetailReceiving $created */
                $created = RetailReceiving::query()->create([
                    'company_id' => $companyId,
                    'location_id' => (int) $location->id,
                    'purchase_order_id' => $purchaseOrder?->id,
                    'supplier_id' => $supplierId ?? $purchaseOrder?->supplier_id,
                    'reference' => $reference,
                    'document_ref' => $documentRef,
                    'received_at' => now(),
                    'note' => $note,
                    'received_by' => (int) $actor->id,
                ]);

                foreach ($lines as $index => $line) {
                    $this->applyLine(
                        actor: $actor,
                        location: $location,
                        receiving: $created,
                        purchaseOrder: $purchaseOrder,
                        line: $line,
                        index: $index,
                        idempotencyKey: $idempotencyKey,
                    );
                }

                if ($purchaseOrder instanceof RetailPurchaseOrder) {
                    $this->refreshPurchaseOrderStatus($purchaseOrder);
                }

                return $created;
            }
        );

        return $receiving;
    }

    /**
     * @param  array{product_id: int, quantity: float|string, unit_cost_minor?: int|null}  $line
     */
    private function applyLine(
        Employee $actor,
        RetailLocation $location,
        RetailReceiving $receiving,
        ?RetailPurchaseOrder $purchaseOrder,
        array $line,
        int $index,
        ?string $idempotencyKey,
    ): void {
        $companyId = (string) $location->company_id;
        $quantity = round((float) $line['quantity'], 3);

        if ($quantity <= 0.0) {
            throw ValidationException::withMessages([
                "items.{$index}.quantity" => 'La quantite recue doit etre strictement positive.',
            ]);
        }

        /** @var RetailProduct|null $product */
        $product = RetailProduct::query()
            ->where('company_id', $companyId)
            ->find((int) $line['product_id']);

        if (! $product instanceof RetailProduct) {
            throw ValidationException::withMessages([
                "items.{$index}.product_id" => 'Produit introuvable dans cette entreprise.',
            ]);
        }

        // `isset()` exclut deja `null` : la comparaison `!== null` etait
        // toujours vraie (PHPStan `notIdentical.alwaysTrue`).
        $unitCostMinor = isset($line['unit_cost_minor'])
            ? (int) $line['unit_cost_minor']
            : null;

        // Reception partielle : on ne peut pas recevoir plus que le reste
        // attendu sur la ligne de commande. Sans cette garde, une faute de
        // frappe (120 au lieu de 12) soldait la commande et gonflait le stock.
        $orderItem = null;

        if ($purchaseOrder instanceof RetailPurchaseOrder) {
            /** @var RetailPurchaseOrderItem|null $orderItem */
            $orderItem = RetailPurchaseOrderItem::query()
                ->where('company_id', $companyId)
                ->where('purchase_order_id', (int) $purchaseOrder->id)
                ->where('product_id', (int) $product->id)
                ->lockForUpdate()
                ->first();

            if (! $orderItem instanceof RetailPurchaseOrderItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'Ce produit ne figure pas sur le bon de commande.',
                ]);
            }

            if ($quantity > $orderItem->outstandingQuantity() + 0.0005) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'La quantite recue depasse le reste attendu ('
                        .number_format($orderItem->outstandingQuantity(), 3, '.', '').').',
                ]);
            }
        }

        // Cle d'idempotence par ligne : la cle globale du client est suffixee
        // de l'index, sinon deux lignes d'une meme reception se dedupliqueraient
        // l'une l'autre et la seconde ne serait jamais appliquee.
        $lineKey = $idempotencyKey !== null
            ? $idempotencyKey.'#'.$index
            : null;

        /** @var RetailInventoryMovement $movement */
        $movement = $this->stockService->applyMovement(
            location: $location,
            product: $product,
            quantityDelta: $quantity,
            reasonCode: RetailStockReasonCode::Purchase,
            referenceType: self::REFERENCE_TYPE,
            referenceId: (int) $receiving->id,
            note: $receiving->document_ref !== null
                ? 'Reception '.$receiving->reference.' (BL '.$receiving->document_ref.')'
                : 'Reception '.$receiving->reference,
            userId: (int) $actor->id,
            unitCostMinor: $unitCostMinor,
            idempotencyKey: $lineKey,
            supplierId: $receiving->supplier_id !== null ? (int) $receiving->supplier_id : null,
            documentRef: $receiving->document_ref,
        );

        RetailReceivingItem::query()->create([
            'company_id' => $companyId,
            'receiving_id' => (int) $receiving->id,
            'product_id' => (int) $product->id,
            'quantity' => number_format($quantity, 3, '.', ''),
            'unit_cost_minor' => $unitCostMinor,
            'movement_id' => (int) $movement->id,
        ]);

        if ($orderItem instanceof RetailPurchaseOrderItem) {
            $orderItem->forceFill([
                'received_quantity' => number_format(
                    round((float) $orderItem->received_quantity + $quantity, 3),
                    3,
                    '.',
                    ''
                ),
            ])->save();
        }
    }

    /**
     * Recalcule le statut du bon de commande apres reception.
     *
     * `received` seulement quand TOUTES les lignes sont soldees ; sinon
     * `partially_received`. Une commande `draft` n'aurait pas du etre
     * receptionnable (le controleur le refuse), mais on ne la promeut pas
     * silencieusement ici.
     */
    private function refreshPurchaseOrderStatus(RetailPurchaseOrder $purchaseOrder): void
    {
        /** @var RetailPurchaseOrderItem[] $items */
        $items = RetailPurchaseOrderItem::query()
            ->where('company_id', (string) $purchaseOrder->company_id)
            ->where('purchase_order_id', (int) $purchaseOrder->id)
            ->get()
            ->all();

        if ($items === []) {
            return;
        }

        $fullyReceived = true;

        foreach ($items as $item) {
            if ($item->outstandingQuantity() > 0.0005) {
                $fullyReceived = false;
                break;
            }
        }

        $purchaseOrder->forceFill([
            'status' => $fullyReceived
                ? RetailPurchaseOrder::STATUS_RECEIVED
                : RetailPurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            'received_at' => $fullyReceived ? now() : $purchaseOrder->received_at,
        ])->save();
    }
}
