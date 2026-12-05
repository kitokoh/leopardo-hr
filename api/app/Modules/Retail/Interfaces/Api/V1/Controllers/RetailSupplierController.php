<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Fournisseurs du module Retail (BC-17 RETAIL, #10161).
 *
 * CRUD complet, tenant-scoped. Toute ressource d'un autre tenant repond 404
 * (jamais 403, qui revelerait son existence) : le controle `company_id`
 * precede systematiquement l'appel a la policy.
 */
class RetailSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', RetailSupplier::class);

        $query = RetailSupplier::query()->where('company_id', $actor->company_id);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('q')) {
            $q = (string) $request->input('q');
            $query->where(fn ($builder) => $builder
                ->where('name', 'ilike', '%'.$q.'%')
                ->orWhere('contact_name', 'ilike', '%'.$q.'%')
                ->orWhere('email', 'ilike', '%'.$q.'%'));
        }

        $suppliers = $query
            ->orderBy('name')
            ->paginate(max(1, min(100, $request->integer('per_page', 25))));

        return response()->json([
            'data' => collect($suppliers->items())
                ->map(fn (RetailSupplier $s): array => $this->payload($s)),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'total' => $suppliers->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', RetailSupplier::class);

        $data = $this->validated($request, (string) $actor->company_id);

        /** @var RetailSupplier $supplier */
        $supplier = RetailSupplier::query()->create([
            'company_id' => $actor->company_id,
            ...$data,
        ]);

        return response()->json(['data' => $this->payload($supplier->refresh())], 201);
    }

    public function show(Request $request, RetailSupplier $supplier): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($supplier->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('view', $supplier);

        return response()->json(['data' => $this->payload($supplier)]);
    }

    public function update(Request $request, RetailSupplier $supplier): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($supplier->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('update', $supplier);

        $supplier->update($this->validated($request, (string) $actor->company_id));

        return response()->json(['data' => $this->payload($supplier->refresh())]);
    }

    public function destroy(Request $request, RetailSupplier $supplier): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($supplier->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('delete', $supplier);

        $supplier->delete();

        return response()->json(['data' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $companyId): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RetailSupplier $supplier): array
    {
        return [
            'id' => $supplier->id,
            'company_id' => $supplier->company_id,
            'name' => $supplier->name,
            'contact_name' => $supplier->contact_name,
            'contact_phone' => $supplier->contact_phone,
            'email' => $supplier->email,
            'address' => $supplier->address,
            'tax_id' => $supplier->tax_id,
            'payment_terms' => $supplier->payment_terms,
            'status' => $supplier->status,
            'note' => $supplier->note,
            'created_at' => $supplier->created_at?->toIso8601String(),
            'updated_at' => $supplier->updated_at?->toIso8601String(),
        ];
    }
}
