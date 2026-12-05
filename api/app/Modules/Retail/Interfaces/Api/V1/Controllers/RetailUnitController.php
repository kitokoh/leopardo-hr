<?php

declare(strict_types=1);

namespace App\Modules\Retail\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Retail\Domain\Models\RetailUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Unites et conditionnements du module Retail (BC-17 RETAIL, #10161).
 *
 * `retail_products.unit` etait un varchar libre : aucune conversion, aucun
 * conditionnement. Ce referentiel porte le `conversion_factor` vers l'unite
 * de base du tenant (1 carton = 12 pieces -> 12.000), ce qui permet de saisir
 * « 1 carton » et de stocker 12.
 */
class RetailUnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', RetailUnit::class);

        $units = RetailUnit::query()
            ->where('company_id', $actor->company_id)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();

        return response()->json([
            'data' => $units->map(fn (RetailUnit $u): array => $this->payload($u))->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', RetailUnit::class);

        $data = $this->validated($request, (string) $actor->company_id);

        /** @var RetailUnit $unit */
        $unit = RetailUnit::query()->create([
            'company_id' => $actor->company_id,
            ...$data,
        ]);

        return response()->json(['data' => $this->payload($unit->refresh())], 201);
    }

    public function show(Request $request, RetailUnit $unit): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($unit->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('view', $unit);

        return response()->json(['data' => $this->payload($unit)]);
    }

    public function update(Request $request, RetailUnit $unit): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($unit->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('update', $unit);

        $unit->update($this->validated($request, (string) $actor->company_id, (int) $unit->id));

        return response()->json(['data' => $this->payload($unit->refresh())]);
    }

    public function destroy(Request $request, RetailUnit $unit): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($unit->company_id !== (string) $actor->company_id) {
            abort(404);
        }

        $this->authorize('delete', $unit);

        $unit->delete();

        return response()->json(['data' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $companyId, int $ignoreId = 0): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('retail_units', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($ignoreId),
            ],
            'label' => ['required', 'string', 'max:60'],
            // Un facteur nul ou negatif effacerait un stock a la conversion :
            // on l'interdit plutot que de le corriger silencieusement.
            'conversion_factor' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'is_base' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RetailUnit $unit): array
    {
        return [
            'id' => $unit->id,
            'company_id' => $unit->company_id,
            'code' => $unit->code,
            'label' => $unit->label,
            'conversion_factor' => $unit->conversion_factor,
            'is_base' => $unit->is_base,
            'status' => $unit->status,
            'created_at' => $unit->created_at?->toIso8601String(),
            'updated_at' => $unit->updated_at?->toIso8601String(),
        ];
    }
}
