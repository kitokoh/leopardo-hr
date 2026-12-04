<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\RestaurantManager\Infrastructure\Services\RestaurantTipReportService;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Requests\RestaurantTipSummaryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * #10166 — Récapitulatif des pourboires par collaborateur.
 *
 * `GET /restaurant/tips/summary?from=&to=&branch_id=`
 *
 * Permission `restaurant.reports` (même garde que les autres rapports). Le
 * périmètre branche est celui de l'acteur : un `branch_id` hors de son
 * périmètre est refusé (403), jamais silencieusement élargi.
 */
class RestaurantTipReportController extends Controller
{
    public function __construct(
        private readonly RestaurantTipReportService $tips,
    ) {}

    public function summary(RestaurantTipSummaryRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $request->validated();

        $from = $request->query('from') !== null
            ? Carbon::parse((string) $request->query('from'))->startOfDay()
            : Carbon::today()->startOfDay();
        $to = $request->query('to') !== null
            ? Carbon::parse((string) $request->query('to'))->endOfDay()
            : Carbon::today()->endOfDay();

        $branchId = $request->query('branch_id') !== null ? (int) $request->query('branch_id') : null;

        if ($branchId !== null) {
            $allowed = $actor->accessibleResourceIds('restaurant_branch');
            if ($allowed !== null && ! in_array($branchId, $allowed, true)) {
                abort(403);
            }
        }

        return response()->json([
            'data' => $this->tips->summary($actor, $from, $to, $branchId),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
