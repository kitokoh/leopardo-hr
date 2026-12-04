<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Retail\Application\Services\RetailReceivingService;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailReceiving;
use App\Modules\Retail\Domain\Models\RetailReceivingItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Receptions de marchandises du module Retail (BC-17 RETAIL, #10161).
 *
 * `POST /retail/receivings` accepte N lignes en UNE requete : un bon de
 * livraison de 20 references se saisit en une fois, pas en 20 appels. Tout
 * passe par `RetailReceivingService` (transaction unique, mouvements
 * `purchase` via `RetailStockService`, idempotence par reference).
 *
 * Une reception peut etre rattachee a un bon de commande (`purchase_order_id`)
 * ou etre libre (achat direct sans commande prealable) — le fournisseur et le
 * bon de livraison restent traces dans les deux cas.
 */
class RetailReceivingController extends Controller
{
    public function __construct(private readonly RetailReceivingService $receivings) {}

    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', RetailReceiving::class);

        $query = RetailReceiving::query()->where('company_id', $actor->company_id);

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($request->filled('purchase_order_id')) {
            $query->where('purchase_order_id', $request->integer('purchase_order_id'));
        }

        $receivings = $query
            ->with('items')
            ->orderByDesc('id')
            ->paginate(max(1, min(100, $request->integer('per_page', 25))));

        return response()->json([
            'data' => collect($receivings->items())
                ->map(fn (RetailReceiving $r): array => $this->payload($r)),
            'meta' => [
                'current_page' => $receivings->currentPage(),
                'last_page' => $receivings->lastPage(),
                'total' => $receivings->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', RetailReceiving::class);

        $data = $request->validate([
            'location_id' => [
                'required',
                'integer',
                Rule::exists('retail_locations', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'purchase_order_id' => [
                'nullable',
                'integer',
                Rule::exists('retail_purchase_orders', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('retail_suppliers', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'reference' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('retail_receivings', 'reference')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'document_ref' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'min:8', 'max:120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('retail_products', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost_minor' => ['nullable', 'integer', 'min:0'],
        ]);

        /** @var RetailLocation $location */
        $location = RetailLocation::query()
            ->where('company_id', $actor->company_id)
            ->findOrFail((int) $data['location_id']);

        $purchaseOrder = null;

        if (isset($data['purchase_order_id'])) {
            /** @var RetailPurchaseOrder $purchaseOrder */
            $purchaseOrder = RetailPurchaseOrder::query()
                ->where('company_id', $actor->company_id)
                ->findOrFail((int) $data['purchase_order_id']);

            // Une commande en brouillon n'a pas ete envoyee : la recevoir
            // reviendrait a valider une commande que personne n'a passee.
            if (! $purchaseOrder->isReceivable()) {
                throw ValidationException::withMessages([
                    'purchase_order_id' => 'Ce bon de commande n\'est pas receptionnable (statut '
                        .$purchaseOrder->status.').',
                ]);
            }
        }

        $receiving = $this->receivings->receive(
            actor: $actor,
            location: $location,
            lines: $data['items'],
            purchaseOrder: $purchaseOrder,
            supplierId: isset($data['supplier_id']) ? (int) $data['supplier_id'] : null,
            reference: $data['reference'] ?? null,
            documentRef: $data['document_ref'] ?? null,
            note: $data['note'] ?? null,
            idempotencyKey: $data['idempotency_key'] ?? null,
        );

        return response()->json([
            'data' => $this->payload($receiving->refresh()->load('items')),
        ], 201);
    }

    public function show(Request $request, RetailReceiving $receiving): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($receiving->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('view', $receiving);

        return response()->json(['data' => $this->payload($receiving->load('items'))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RetailReceiving $receiving): array
    {
        return [
            'id' => $receiving->id,
            'company_id' => $receiving->company_id,
            'location_id' => $receiving->location_id,
            'purchase_order_id' => $receiving->purchase_order_id,
            'supplier_id' => $receiving->supplier_id,
            'reference' => $receiving->reference,
            'document_ref' => $receiving->document_ref,
            'received_at' => $receiving->received_at?->toIso8601String(),
            'note' => $receiving->note,
            'items' => $receiving->relationLoaded('items')
                ? $receiving->items->map(fn (RetailReceivingItem $i): array => [
                    'id' => $i->id,
                    'product_id' => $i->product_id,
                    'quantity' => $i->quantity,
                    'unit_cost_minor' => $i->unit_cost_minor,
                    'movement_id' => $i->movement_id,
                ])->all()
                : [],
            'created_at' => $receiving->created_at?->toIso8601String(),
        ];
    }
}
