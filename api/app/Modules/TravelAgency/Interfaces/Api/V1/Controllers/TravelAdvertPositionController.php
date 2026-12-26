<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Domain\Models\TravelAdvertPosition;
use App\Modules\TravelAgency\Interfaces\Api\V1\Controllers\Concerns\AuthorizesAdvertCatalogWrite;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelAdvertPositionRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelAdvertPositionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TRAVEL-905 (#6108) — Référentiel des positions d'annonces (CRUD tenant-scoped).
 */
class TravelAdvertPositionController extends Controller
{
    use AuthorizesAdvertCatalogWrite;

    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $positions = TravelAdvertPosition::query()
            ->where('company_id', $actor->company_id)
            ->orderBy('code')
            ->orderBy('id')
            ->cursorPaginate(50);

        $data = $positions->getCollection()
            ->map(fn (TravelAdvertPosition $p) => ['id' => $p->id, 'code' => $p->code, 'label' => $p->label])
            ->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'next_cursor' => $positions->nextCursor()?->encode(),
                'has_more' => $positions->hasMorePages(),
                'per_page' => $positions->perPage(),
            ],
        ]);
    }

    public function store(StoreTravelAdvertPositionRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $this->authorizeAdvertCatalogWrite($actor);

        $position = TravelAdvertPosition::query()->create([
            'company_id' => $actor->company_id,
            'code' => strtolower(trim((string) $request->validated('code'))),
            'label' => trim((string) $request->validated('label')),
        ]);

        return response()->json(['data' => ['id' => $position->id]], 201);
    }

    /**
     * TRAVEL-914 (#6422) — Mise à jour d'une position d'annonce (code
     * unique par tenant, l'enregistrement courant exclu).
     */
    public function update(UpdateTravelAdvertPositionRequest $request, TravelAdvertPosition $travelAdvertPosition): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        if ($actor->company_id !== $travelAdvertPosition->company_id) {
            abort(404);
        }

        $travelAdvertPosition->forceFill([
            'code' => strtolower(trim((string) $request->validated('code'))),
            'label' => trim((string) $request->validated('label')),
        ])->save();

        return response()->json(['data' => ['id' => $travelAdvertPosition->id]]);
    }

    public function destroy(Request $request, TravelAdvertPosition $travelAdvertPosition): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $this->authorizeAdvertCatalogWrite($actor);

        if ($actor->company_id !== $travelAdvertPosition->company_id) {
            abort(404);
        }

        $travelAdvertPosition->delete();

        return response()->json(null, 204);
    }
}
