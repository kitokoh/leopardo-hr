<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Retail\Application\Services\RetailInventoryCountService;
use App\Modules\Retail\Domain\Models\RetailInventoryCount;
use App\Modules\Retail\Domain\Models\RetailInventoryCountItem;
use App\Modules\Retail\Domain\Models\RetailLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Inventaires physiques du module Retail (BC-17 RETAIL, #10161).
 *
 * Workflow : creer (snapshot de l'attendu) -> saisir les comptes -> soumettre
 * -> approuver (applique les ecarts en `adjustment`). Toute la logique vit
 * dans `RetailInventoryCountService` ; ce controleur ne fait que valider,
 * autoriser et serialiser.
 */
class RetailInventoryCountController extends Controller
{
    public function __construct(private readonly RetailInventoryCountService $counts) {}

    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', RetailInventoryCount::class);

        $query = RetailInventoryCount::query()->where('company_id', $actor->company_id);

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $counts = $query
            ->orderByDesc('id')
            ->paginate(max(1, min(100, $request->integer('per_page', 25))));

        return response()->json([
            'data' => collect($counts->items())
                ->map(fn (RetailInventoryCount $c): array => $this->payload($c)),
            'meta' => [
                'current_page' => $counts->currentPage(),
                'last_page' => $counts->lastPage(),
                'total' => $counts->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', RetailInventoryCount::class);

        $data = $request->validate([
            'location_id' => [
                'required',
                'integer',
                Rule::exists('retail_locations', 'id')
                    ->where('company_id', (string) $actor->company_id),
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var RetailLocation $location */
        $location = RetailLocation::query()
            ->where('company_id', $actor->company_id)
            ->findOrFail((int) $data['location_id']);

        $count = $this->counts->createWithExpected(
            actor: $actor,
            location: $location,
            note: $data['note'] ?? null,
        );

        return response()->json([
            'data' => $this->payload($count->refresh()->load('items')),
        ], 201);
    }

    public function show(Request $request, RetailInventoryCount $inventoryCount): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($inventoryCount->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('view', $inventoryCount);

        return response()->json(['data' => $this->payload($inventoryCount->load('items'))]);
    }

    /**
     * Saisie d'une quantite comptee sur une ligne.
     */
    public function recordItem(Request $request, RetailInventoryCount $inventoryCount, int $item): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($inventoryCount->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('update', $inventoryCount);

        $data = $request->validate([
            'counted_qty' => ['required', 'numeric', 'min:0'],
            'reason_code' => ['nullable', 'string', 'max:30'],
        ]);

        /** @var RetailInventoryCountItem $line */
        $line = RetailInventoryCountItem::query()
            ->where('company_id', $actor->company_id)
            ->where('count_id', (int) $inventoryCount->id)
            ->findOrFail($item);

        $updated = $this->counts->recordCounted(
            count: $inventoryCount,
            item: $line,
            countedQty: (float) $data['counted_qty'],
            reasonCode: $data['reason_code'] ?? null,
        );

        return response()->json(['data' => $this->itemPayload($updated)]);
    }

    public function submit(Request $request, RetailInventoryCount $inventoryCount): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($inventoryCount->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('update', $inventoryCount);

        $count = $this->counts->submit($inventoryCount);

        return response()->json(['data' => $this->payload($count->refresh()->load('items'))]);
    }

    public function approve(Request $request, RetailInventoryCount $inventoryCount): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($inventoryCount->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('approve', $inventoryCount);

        $count = $this->counts->approve($inventoryCount, $actor);

        return response()->json(['data' => $this->payload($count->refresh()->load('items'))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RetailInventoryCount $count): array
    {
        return [
            'id' => $count->id,
            'company_id' => $count->company_id,
            'location_id' => $count->location_id,
            'counted_at' => $count->counted_at?->toIso8601String(),
            'status' => $count->status,
            'counted_by_user_id' => $count->counted_by_user_id,
            'approved_by' => $count->approved_by,
            'approved_at' => $count->approved_at?->toIso8601String(),
            'note' => $count->note,
            'items' => $count->relationLoaded('items')
                ? $count->items->map(fn (RetailInventoryCountItem $i): array => $this->itemPayload($i))->all()
                : [],
            'created_at' => $count->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(RetailInventoryCountItem $item): array
    {
        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'expected_qty' => $item->expected_qty,
            'counted_qty' => $item->counted_qty,
            'variance_qty' => $item->variance_qty,
            'reason_code' => $item->reason_code,
        ];
    }
}
