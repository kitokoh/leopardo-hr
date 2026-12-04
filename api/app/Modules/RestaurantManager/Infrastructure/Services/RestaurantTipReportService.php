<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Infrastructure\Services;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * #10166 — Récapitulatif des pourboires par collaborateur.
 *
 * Le pourboire est encaissé sur `restaurant_order_payments.tip_minor` ; le
 * bénéficiaire est le serveur qui a porté la commande
 * (`restaurant_orders.served_by_employee_id`, migration #10166). Ce service
 * agrège **côté serveur** (jamais côté client) :
 *
 *  - total des pourboires de la période ;
 *  - répartition par employé (nom, nombre de commandes, total, part moyenne) ;
 *  - un bloc « non attribué » pour les commandes sans serveur (publiques,
 *    historiques) — jamais omis silencieusement, sinon le total ne se
 *    réconcilie pas avec la caisse.
 *
 * Isolation tenant : `company_id` est TOUJOURS filtré explicitement, en plus
 * du scope global, pour qu'un agrégat ne puisse pas fuiter entre sociétés.
 * Les bornes `from`/`to` sont inclusives (startOfDay / endOfDay).
 */
final class RestaurantTipReportService
{
    /**
     * @return array{
     *     period: array{from: string, to: string},
     *     currency: string,
     *     total_tip_minor: int,
     *     orders_with_tip: int,
     *     attributed_tip_minor: int,
     *     unassigned_tip_minor: int,
     *     by_employee: array<int, array{employee_id: int|null, name: string, orders_count: int, tip_minor: int, avg_tip_minor: int}>
     * }
     */
    public function summary(Employee $actor, Carbon $from, Carbon $to, ?int $branchId = null): array
    {
        $companyId = (string) $actor->company_id;

        // Paiements de la période, joints à leur commande pour connaître le
        // serveur et la devise. `paid_at` fait foi (un paiement pending n'est
        // pas un pourboire encaissé).
        $rows = DB::table('restaurant_order_payments as p')
            ->join('restaurant_orders as o', function ($join): void {
                $join->on('o.id', '=', 'p.order_id')
                    ->on('o.company_id', '=', 'p.company_id');
            })
            ->where('p.company_id', $companyId)
            ->whereNotNull('p.tip_minor')
            ->where('p.tip_minor', '>', 0)
            ->whereIn('p.status', ['confirmed'])
            ->whereBetween('p.paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($branchId !== null, fn ($query) => $query->where('o.branch_id', $branchId))
            ->select([
                'o.served_by_employee_id as employee_id',
                'o.currency as currency',
                'p.tip_minor as tip_minor',
                'p.order_id as order_id',
            ])
            ->get();

        $total = (int) $rows->sum('tip_minor');
        $currency = (string) ($rows->first()->currency ?? 'XAF');

        $byEmployee = [];
        $unassigned = 0;

        foreach ($rows as $row) {
            $employeeId = $row->employee_id !== null ? (int) $row->employee_id : null;
            $tip = (int) $row->tip_minor;

            if ($employeeId === null) {
                $unassigned += $tip;
                continue;
            }

            if (! isset($byEmployee[$employeeId])) {
                $byEmployee[$employeeId] = [
                    'employee_id' => $employeeId,
                    'name' => '',
                    'orders_count' => 0,
                    'tip_minor' => 0,
                    'avg_tip_minor' => 0,
                ];
            }

            $byEmployee[$employeeId]['orders_count']++;
            $byEmployee[$employeeId]['tip_minor'] += $tip;
        }

        // Noms des employés — une seule requête, bornée aux IDs collectés.
        if ($byEmployee !== []) {
            $employees = Employee::query()
                ->where('company_id', $companyId)
                ->whereIn('id', array_keys($byEmployee))
                ->get(['id', 'first_name', 'last_name', 'preferred_name']);

            foreach ($employees as $employee) {
                $id = (int) $employee->id;
                if (! isset($byEmployee[$id])) {
                    continue;
                }
                $name = trim(sprintf(
                    '%s %s',
                    (string) ($employee->preferred_name ?: $employee->first_name),
                    (string) $employee->last_name,
                ));
                $byEmployee[$id]['name'] = $name !== '' ? $name : sprintf('#%d', $id);
            }
        }

        foreach ($byEmployee as $id => $entry) {
            $byEmployee[$id]['avg_tip_minor'] = $entry['orders_count'] > 0
                ? (int) round($entry['tip_minor'] / $entry['orders_count'])
                : 0;
        }

        // Tri décroissant par montant : le responsable voit d'abord les plus
        // gros bénéficiaires.
        $byEmployee = array_values($byEmployee);
        usort($byEmployee, static fn (array $a, array $b): int => $b['tip_minor'] <=> $a['tip_minor']);

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'currency' => $currency,
            'total_tip_minor' => $total,
            'orders_with_tip' => $rows->count(),
            'attributed_tip_minor' => $total - $unassigned,
            'unassigned_tip_minor' => $unassigned,
            'by_employee' => $byEmployee,
        ];
    }
}
