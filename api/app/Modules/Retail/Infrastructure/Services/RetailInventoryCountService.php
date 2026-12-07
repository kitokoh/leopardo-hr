<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Services;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Retail\Application\Services\RetailStockService;
use App\Modules\Retail\Domain\Enums\RetailStockReasonCode;
use App\Modules\Retail\Domain\Models\RetailInventoryCount;
use App\Modules\Retail\Domain\Models\RetailInventoryCountItem;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Modules\Retail\Application\Services\RetailStockService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * BC-17 RETAIL (#10161) — inventaires physiques.
 *
 * L'audit a releve qu'il n'existait AUCUNE session de comptage : seul le
 * motif `adjustment` (delta libre) permettait de corriger un stock, sans
 * snapshot de l'attendu, sans ecart calcule, sans validation. Un responsable
 * ne pouvait donc pas prouver qu'un ecart venait d'un comptage.
 *
 * Cycle, calque sur `RestaurantInventoryCountService` (#6203) :
 *
 *  1. `createWithExpected()` — cree la session `draft` et fige l'attendu
 *     (`expected_qty`) depuis les niveaux de stock de l'emplacement. Le
 *     snapshot est essentiel : des ventes peuvent avoir lieu pendant le
 *     comptage, et l'ecart doit rester celui constate au comptage.
 *  2. `recordCounted()` — saisit le compte et calcule `variance_qty`.
 *  3. `submit()` — `draft` -> `submitted`.
 *  4. `approve()` — `submitted` -> `approved`, applique les ecarts au stock
 *     via `RetailStockService` (mouvements `adjustment`), et REFUSE
 *     l'approbation si un ecart non nul n'est pas justifie.
 *
 * L'approbation est transactionnelle : un ecart refuse n'applique aucun
 * ajustement, et un ajustement en echec annule l'approbation entiere.
 */
final class RetailInventoryCountService
{
    /** Reference polymorphe des mouvements issus d'un inventaire. */
    public const REFERENCE_TYPE = 'retail_inventory_count';

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly RetailStockService $stockService,
    ) {}

    /**
     * Cree une session de comptage pre-remplie avec le stock courant.
     */
    public function createWithExpected(
        Employee $actor,
        RetailLocation $location,
        ?string $note = null,
    ): RetailInventoryCount {
        $companyId = (string) $location->company_id;

        /** @var RetailInventoryCount $count */
        $count = $this->connection->transaction(
            function () use ($actor, $location, $note, $companyId): RetailInventoryCount {
                /** @var RetailInventoryCount $created */
                $created = RetailInventoryCount::query()->create([
                    'company_id' => $companyId,
                    'location_id' => (int) $location->id,
                    'counted_at' => now(),
                    'status' => RetailInventoryCount::STATUS_DRAFT,
                    'counted_by_user_id' => (int) $actor->id,
                    'note' => $note,
                ]);

                /** @var RetailStockLevel[] $levels */
                $levels = RetailStockLevel::query()
                    ->where('company_id', $companyId)
                    ->where('location_id', (int) $location->id)
                    ->get()
                    ->all();

                foreach ($levels as $level) {
                    RetailInventoryCountItem::query()->create([
                        'company_id' => $companyId,
                        'count_id' => (int) $created->id,
                        'product_id' => (int) $level->product_id,
                        'expected_qty' => (string) $level->quantity,
                        'counted_qty' => null,
                        'variance_qty' => null,
                    ]);
                }

                return $created;
            }
        );

        return $count;
    }

    /**
     * Saisit une quantite comptee et recalcule l'ecart.
     *
     * @throws ValidationException 422 si la quantite est negative ou si la
     *                             session n'est plus en brouillon.
     */
    public function recordCounted(
        RetailInventoryCount $count,
        RetailInventoryCountItem $item,
        float $countedQty,
        ?string $reasonCode = null,
    ): RetailInventoryCountItem {
        if ($count->status !== RetailInventoryCount::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Seul un inventaire en brouillon peut etre saisi.',
            ]);
        }

        if ((int) $item->count_id !== (int) $count->id) {
            throw ValidationException::withMessages([
                'item' => 'Cette ligne n\'appartient pas a cet inventaire.',
            ]);
        }

        if ($countedQty < 0.0) {
            throw ValidationException::withMessages([
                'counted_qty' => 'La quantite comptee ne peut pas etre negative.',
            ]);
        }

        $expected = (float) ($item->expected_qty ?? 0.0);
        $variance = round($countedQty - $expected, 3);

        $item->forceFill([
            'counted_qty' => number_format($countedQty, 3, '.', ''),
            'variance_qty' => number_format($variance, 3, '.', ''),
            'reason_code' => $reasonCode,
        ])->save();

        return $item;
    }

    /**
     * Soumet l'inventaire (draft -> submitted).
     *
     * @throws ValidationException 422 si le statut n'est pas `draft`.
     */
    public function submit(RetailInventoryCount $count): RetailInventoryCount
    {
        if ($count->status !== RetailInventoryCount::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Seul un inventaire en brouillon peut etre soumis.',
            ]);
        }

        $count->forceFill(['status' => RetailInventoryCount::STATUS_SUBMITTED])->save();

        return $count;
    }

    /**
     * Approuve l'inventaire et applique les ecarts au stock.
     *
     * @throws ValidationException 422 si le statut n'est pas `submitted`, ou
     *                             si un ecart non nul n'a pas de justification.
     */
    public function approve(RetailInventoryCount $count, Employee $actor): RetailInventoryCount
    {
        if ($count->status !== RetailInventoryCount::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Seul un inventaire soumis peut etre approuve.',
            ]);
        }

        /** @var RetailInventoryCountItem[] $items */
        $items = RetailInventoryCountItem::query()
            ->where('company_id', (string) $count->company_id)
            ->where('count_id', (int) $count->id)
            ->get()
            ->all();

        // Un ecart non nul sans motif bloque l'approbation : c'est le critere
        // d'acceptation de l'inventaire (RESTO-504, repris ici). Sans lui,
        // l'inventaire devient un moyen d'effacer une perte sans trace.
        $unjustified = [];

        foreach ($items as $item) {
            if ($item->hasVariance() && ($item->reason_code === null || $item->reason_code === '')) {
                $unjustified[] = (int) $item->product_id;
            }
        }

        if ($unjustified !== []) {
            throw ValidationException::withMessages([
                'items' => 'Ecart non justifie : une raison est requise pour les produits #'
                    .implode(', #', $unjustified).'.',
            ]);
        }

        /** @var RetailLocation $location */
        $location = RetailLocation::query()
            ->where('company_id', (string) $count->company_id)
            ->findOrFail((int) $count->location_id);

        $this->connection->transaction(function () use ($count, $items, $actor, $location): void {
            foreach ($items as $item) {
                if (! $item->hasVariance()) {
                    continue;
                }

                $product = \App\Modules\Retail\Domain\Models\RetailProduct::query()
                    ->where('company_id', (string) $count->company_id)
                    ->find((int) $item->product_id);

                if ($product === null) {
                    // Produit supprime entre le comptage et l'approbation :
                    // on n'invente pas un mouvement sur une cible absente.
                    continue;
                }

                $this->stockService->applyMovement(
                    location: $location,
                    product: $product,
                    quantityDelta: (float) $item->variance_qty,
                    reasonCode: RetailStockReasonCode::Adjustment,
                    referenceType: self::REFERENCE_TYPE,
                    referenceId: (int) $count->id,
                    note: 'Ajustement inventaire #'.$count->id
                        .($item->reason_code !== null ? ' — '.$item->reason_code : ''),
                    userId: (int) $actor->id,
                );
            }

            $count->forceFill([
                'status' => RetailInventoryCount::STATUS_APPROVED,
                'approved_by' => (int) $actor->id,
                'approved_at' => now(),
            ])->save();
        });

        return $count;
    }
}
