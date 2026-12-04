<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Infrastructure\Services;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\RestaurantManager\Domain\Enums\OrderStatus;
use App\Modules\RestaurantManager\Domain\Enums\PosSessionStatus;
use App\Modules\RestaurantManager\Domain\Enums\ReservationStatus;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantPosSession;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReservation;
use Illuminate\Support\Carbon;

/**
 * #10167 — Briefing du jour pour le responsable.
 *
 * Un seul appel renvoie ce qu'un responsable doit savoir en arrivant, au lieu
 * de quatre écrans : réservations du jour, commandes en cours, alertes de
 * stock, session de caisse ouverte, CA du jour. Lecture pure, tenant-scopée,
 * cohérente avec les endpoints unitaires (mêmes statuts, mêmes bornes).
 *
 * Une branche sans données renvoie une structure COMPLÈTE avec des zéros —
 * jamais de `null` inattendu ni de 500 : le responsable doit pouvoir ouvrir
 * son écran un jour creux.
 */
final class RestaurantBriefingService
{
    public function __construct(
        private readonly RestaurantReportService $reports,
        private readonly RestaurantStockAlertService $stockAlerts,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Employee $actor, ?int $branchId = null): array
    {
        $companyId = (string) $actor->company_id;
        $today = Carbon::today();
        $end = Carbon::today()->endOfDay();

        // ── Réservations du jour ────────────────────────────────────────────
        $reservations = RestaurantReservation::query()
            ->where('company_id', $companyId)
            ->whereBetween('reserved_at', [$today, $end])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $reservationsBlock = [
            'total' => $reservations->count(),
            'pending' => $reservations->where('status', ReservationStatus::PENDING)->count(),
            'confirmed' => $reservations->where('status', ReservationStatus::CONFIRMED)->count(),
            'seated' => $reservations->where('status', ReservationStatus::SEATED)->count(),
            'expected_covers' => (int) $reservations
                ->whereIn('status', [ReservationStatus::PENDING, ReservationStatus::CONFIRMED, ReservationStatus::SEATED])
                ->reduce(static fn (int $carry, RestaurantReservation $r): int => $carry + (int) $r->covers, 0),
        ];

        // ── Commandes en cours ──────────────────────────────────────────────
        $orders = RestaurantOrder::query()
            ->where('company_id', $companyId)
            ->whereIn('status', [
                OrderStatus::OPEN->value,
                OrderStatus::IN_PREPARATION->value,
                OrderStatus::READY->value,
            ])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->get();

        $ordersBlock = [
            'open' => $orders->where('status', OrderStatus::OPEN)->count(),
            'in_preparation' => $orders->where('status', OrderStatus::IN_PREPARATION)->count(),
            'ready' => $orders->where('status', OrderStatus::READY)->count(),
            'total_active' => $orders->count(),
        ];

        // ── Alertes de stock ────────────────────────────────────────────────
        $levels = $this->stockAlerts->belowThreshold($companyId, $branchId);
        $stockBlock = [
            'count' => $levels->count(),
            'top' => $levels->take(5)->map(fn ($level): array => [
                'ingredient_id' => (int) $level->ingredient_id,
                'branch_id' => (int) $level->branch_id,
                'quantity' => (float) $level->quantity,
                'threshold' => (float) $level->alert_threshold,
            ])->values()->all(),
        ];

        // ── Session de caisse ouverte ───────────────────────────────────────
        $session = RestaurantPosSession::query()
            ->where('company_id', $companyId)
            ->where('status', PosSessionStatus::OPEN->value)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('opened_at')
            ->first();

        $posBlock = [
            'is_open' => $session instanceof RestaurantPosSession,
            'opening_cash_minor' => $session instanceof RestaurantPosSession ? (int) $session->opening_cash_minor : 0,
            'opened_at' => $session instanceof RestaurantPosSession ? $session->opened_at?->toIso8601String() : null,
        ];

        // ── CA du jour ──────────────────────────────────────────────────────
        $sales = $this->reports->sales($companyId, $today, $end, $branchId);

        return [
            'date' => $today->toDateString(),
            'branch_id' => $branchId,
            'reservations' => $reservationsBlock,
            'orders' => $ordersBlock,
            'stock' => $stockBlock,
            'pos_session' => $posBlock,
            'revenue' => [
                'revenue_minor' => $sales['revenue_minor'],
                'orders_count' => $sales['orders_count'],
                'avg_basket_minor' => $sales['avg_basket_minor'],
            ],
        ];
    }
}
