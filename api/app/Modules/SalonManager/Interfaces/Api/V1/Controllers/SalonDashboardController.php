<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Access\SalonAccess;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonClient;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Domain\Models\SalonStaff;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Suivi de l'activité du salon — SALON-001.
 *
 * Chiffres du JOUR et du MOIS en cours, plus la répartition par prestation et
 * par collaborateur. Un collaborateur non gestionnaire ne voit QUE ses
 * chiffres : le revenu d'un collègue n'est pas une information d'équipe.
 *
 * Le chiffre d'affaires compte les rendez-vous `completed` uniquement — un
 * rendez-vous planifié n'est pas de l'argent encaissé, et un `no_show` n'en
 * est pas non plus.
 */
class SalonDashboardController extends Controller
{
    use ChecksSalonSolution;

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', SalonAppointment::class);

        $companyId = $actor->company_id;
        $ownStaffId = SalonAccess::managesAgenda($actor) ? null : SalonAccess::staffId($actor);

        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $scoped = fn () => SalonAppointment::query()
            ->where('company_id', $companyId)
            ->when($ownStaffId !== null, fn ($q) => $q->where('staff_id', $ownStaffId));

        $todayAppointments = $scoped()
            ->whereDate('starts_at', $today)
            ->orderBy('starts_at')
            ->get();

        $monthCompleted = $scoped()
            ->where('status', SalonAppointment::STATUS_COMPLETED)
            ->where('starts_at', '>=', $monthStart)
            ->get();

        $revenueByService = $monthCompleted
            ->groupBy('service_id')
            ->map(fn ($rows, $serviceId): array => [
                'service_id' => (int) $serviceId,
                'count' => $rows->count(),
                'revenue' => round((float) $rows->sum(fn ($a): float => (float) $a->price), 2),
            ])
            ->values()
            ->all();

        $revenueByStaff = $monthCompleted
            ->groupBy('staff_id')
            ->map(fn ($rows, $staffId): array => [
                'staff_id' => (int) $staffId,
                'count' => $rows->count(),
                'revenue' => round((float) $rows->sum(fn ($a): float => (float) $a->price), 2),
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'today' => [
                    'date' => $today->toDateString(),
                    'appointments' => $todayAppointments->count(),
                    'expected_revenue' => round((float) $todayAppointments
                        ->whereNotIn('status', [SalonAppointment::STATUS_CANCELLED, SalonAppointment::STATUS_NO_SHOW])
                        ->sum(fn ($a): float => (float) $a->price), 2),
                    'by_status' => $todayAppointments->groupBy('status')->map->count()->all(),
                ],
                'month' => [
                    'from' => $monthStart->toDateString(),
                    'completed_appointments' => $monthCompleted->count(),
                    'revenue' => round((float) $monthCompleted->sum(fn ($a): float => (float) $a->price), 2),
                    'no_show' => $scoped()
                        ->where('status', SalonAppointment::STATUS_NO_SHOW)
                        ->where('starts_at', '>=', $monthStart)
                        ->count(),
                    'revenue_by_service' => $revenueByService,
                    'revenue_by_staff' => $revenueByStaff,
                ],
                'catalogue' => [
                    'active_services' => SalonService::query()
                        ->where('company_id', $companyId)->where('active', true)->count(),
                    'active_staff' => SalonStaff::query()
                        ->where('company_id', $companyId)->where('active', true)->count(),
                    'active_clients' => SalonClient::query()
                        ->where('company_id', $companyId)
                        ->where('status', SalonClient::STATUS_ACTIVE)->count(),
                ],
            ],
        ]);
    }
}
