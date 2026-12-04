<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\RestaurantManager\Infrastructure\Services\RestaurantBriefingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * #10167 — Briefing du jour pour le responsable.
 *
 * `GET /restaurant/dashboard/briefing?branch_id=`
 *
 * Permission `restaurant.reports`. Le périmètre branche est celui de l'acteur :
 * un `branch_id` hors de son périmètre est refusé (403), jamais élargi.
 */
class RestaurantBriefingController extends Controller
{
    public function __construct(
        private readonly RestaurantBriefingService $briefing,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('restaurant.reports')) {
            abort(403);
        }

        $request->validate([
            'branch_id' => ['nullable', 'integer'],
        ]);

        $branchId = $request->query('branch_id') !== null ? (int) $request->query('branch_id') : null;

        if ($branchId !== null) {
            $allowed = $actor->accessibleResourceIds('restaurant_branch');
            if ($allowed !== null && ! in_array($branchId, $allowed, true)) {
                abort(403);
            }
        }

        return response()->json([
            'data' => $this->briefing->build($actor, $branchId),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
