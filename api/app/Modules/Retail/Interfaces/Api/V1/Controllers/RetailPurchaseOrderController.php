<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailProduct;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrderItem;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Bons de commande fournisseur du module Retail (BC-17 RETAIL, #10161).
 *
 * Cycle : `draft` -> `ordered` -> (`partially_received` ->) `received`, ou
 * `cancelled`. La reception elle-meme vit dans `RetailReceivingController` :
 * c'est elle qui cree les mouvements de stock, jamais ce controleur.
 *
 * `total_minor` est recalcule depuis les lignes a chaque ecriture — jamais
 * fourni par le client, qui pourrait sinon annoncer un total different de ses
 * propres lignes.
 */
class RetailPurchaseOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', RetailPurchaseOrder::class);

        $query = RetailPurchaseOrder::query()->where('company_id', $actor->company_id);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        $orders = $query
            ->with('items')
            ->orderByDesc('id')
            ->paginate(max(1, min(100, $request->integer('per_page', 25))));

        return response()->json([
            'data' => collect($orders->items())
                ->map(fn (RetailPurchaseOrder $o): array => $this->payload($o)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', RetailPurchaseOrder::class);

        $data = $request->validate([
            'location_id' => [
                'required',
                'integer',
                Rule::exists('retail_locations', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('retail_suppliers', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('retail_purchase_orders', 'reference')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'expected_at' => ['nullable', 'date'],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('retail_products', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price_minor' => ['required', 'integer', 'min:0'],
        ]);

        /** @var RetailPurchaseOrder $order */
        $order = DB::transaction(function () use ($actor, $data): RetailPurchaseOrder {
            /** @var RetailPurchaseOrder $created */
            $created = RetailPurchaseOrder::query()->create([
                'company_id' => $actor->company_id,
                'location_id' => (int) $data['location_id'],
                'supplier_id' => (int) $data['supplier_id'],
                'reference' => $data['reference'] ?? null,
                'status' => RetailPurchaseOrder::STATUS_DRAFT,
                'expected_at' => $data['expected_at'] ?? null,
                'currency' => $data['currency'] ?? (string) currentCompany()->currency,
                'note' => $data['note'] ?? null,
                'created_by' => (int) $actor->id,
            ]);

            $this->replaceItems($created, $data['items'], (string) $actor->company_id);

            return $created;
        });

        return response()->json(['data' => $this->payload($order->load('items'))], 201);
    }

    public function show(Request $request, RetailPurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($purchaseOrder->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('view', $purchaseOrder);

        return response()->json(['data' => $this->payload($purchaseOrder->load('items'))]);
    }

    public function update(Request $request, RetailPurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($purchaseOrder->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('update', $purchaseOrder);

        // Une commande deja envoyee ou partiellement recue ne se reecrit pas :
        // ses lignes portent des quantites recues, et les modifier
        // desynchroniserait le journal de stock deja produit.
        if ($purchaseOrder->status !== RetailPurchaseOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Seul un bon de commande en brouillon peut etre modifie.',
            ]);
        }

        $data = $request->validate([
            'expected_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => [
                'required_with:items',
                'integer',
                Rule::exists('retail_products', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_price_minor' => ['required_with:items', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($purchaseOrder, $data, $actor): void {
            $purchaseOrder->update([
                'expected_at' => $data['expected_at'] ?? $purchaseOrder->expected_at,
                'note' => $data['note'] ?? $purchaseOrder->note,
            ]);

            if (isset($data['items'])) {
                $this->replaceItems($purchaseOrder, $data['items'], (string) $actor->company_id);
            }
        });

        return response()->json(['data' => $this->payload($purchaseOrder->refresh()->load('items'))]);
    }

    public function destroy(Request $request, RetailPurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($purchaseOrder->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('delete', $purchaseOrder);

        if ($purchaseOrder->status !== RetailPurchaseOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Seul un bon de commande en brouillon peut etre supprime.',
            ]);
        }

        DB::transaction(function () use ($purchaseOrder): void {
            RetailPurchaseOrderItem::query()
                ->where('company_id', (string) $purchaseOrder->company_id)
                ->where('purchase_order_id', (int) $purchaseOrder->id)
                ->delete();

            $purchaseOrder->delete();
        });

        return response()->json(['data' => null]);
    }

    /**
     * Envoi au fournisseur : `draft` -> `ordered`.
     */
    public function send(Request $request, RetailPurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($purchaseOrder->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('transition', $purchaseOrder);

        if ($purchaseOrder->status !== RetailPurchaseOrder::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Seul un bon de commande en brouillon peut etre envoye.',
            ]);
        }

        if ($purchaseOrder->items()->count() === 0) {
            throw ValidationException::withMessages([
                'items' => 'Un bon de commande sans ligne ne peut pas etre envoye.',
            ]);
        }

        $purchaseOrder->forceFill(['status' => RetailPurchaseOrder::STATUS_ORDERED])->save();

        return response()->json(['data' => $this->payload($purchaseOrder->refresh()->load('items'))]);
    }

    /**
     * Annulation : possible tant que rien n'a ete recu.
     */
    public function cancel(Request $request, RetailPurchaseOrder $purchaseOrder): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($purchaseOrder->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('transition', $purchaseOrder);

        if (in_array($purchaseOrder->status, [
            RetailPurchaseOrder::STATUS_RECEIVED,
            RetailPurchaseOrder::STATUS_CANCELLED,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Un bon de commande recu ou deja annule ne peut pas etre annule.',
            ]);
        }

        $purchaseOrder->forceFill(['status' => RetailPurchaseOrder::STATUS_CANCELLED])->save();

        return response()->json(['data' => $this->payload($purchaseOrder->refresh()->load('items'))]);
    }

    /**
     * Remplace les lignes d'un bon de commande et recalcule le total.
     *
     * @param  array<int, array{product_id: int, quantity: float|string, unit_price_minor: int}>  $items
     */
    private function replaceItems(RetailPurchaseOrder $order, array $items, string $companyId): void
    {
        RetailPurchaseOrderItem::query()
            ->where('company_id', $companyId)
            ->where('purchase_order_id', (int) $order->id)
            ->delete();

        $total = 0;

        foreach ($items as $item) {
            $quantity = round((float) $item['quantity'], 3);
            $unitPrice = (int) $item['unit_price_minor'];
            $lineTotal = (int) round($quantity * $unitPrice);

            RetailPurchaseOrderItem::query()->create([
                'company_id' => $companyId,
                'purchase_order_id' => (int) $order->id,
                'product_id' => (int) $item['product_id'],
                'quantity' => number_format($quantity, 3, '.', ''),
                'received_quantity' => '0.000',
                'unit_price_minor' => $unitPrice,
                'line_total_minor' => $lineTotal,
            ]);

            $total += $lineTotal;
        }

        $order->forceFill(['total_minor' => $total])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RetailPurchaseOrder $order): array
    {
        return [
            'id' => $order->id,
            'company_id' => $order->company_id,
            'location_id' => $order->location_id,
            'supplier_id' => $order->supplier_id,
            'reference' => $order->reference,
            'status' => $order->status,
            'expected_at' => $order->expected_at?->toIso8601String(),
            'received_at' => $order->received_at?->toIso8601String(),
            'total_minor' => $order->total_minor,
            'currency' => $order->currency,
            'note' => $order->note,
            'items' => $order->relationLoaded('items')
                ? $order->items->map(fn (RetailPurchaseOrderItem $i): array => [
                    'id' => $i->id,
                    'product_id' => $i->product_id,
                    'quantity' => $i->quantity,
                    'received_quantity' => $i->received_quantity,
                    'outstanding_quantity' => number_format($i->outstandingQuantity(), 3, '.', ''),
                    'unit_price_minor' => $i->unit_price_minor,
                    'line_total_minor' => $i->line_total_minor,
                ])->all()
                : [],
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }
}
