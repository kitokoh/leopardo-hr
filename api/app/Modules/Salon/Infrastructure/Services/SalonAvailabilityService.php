<?php

declare(strict_types=1);

namespace App\Modules\Salon\Infrastructure\Services;

use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonHour;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Domain\Models\SalonTimeOff;
use Illuminate\Support\Carbon;

/**
 * Moteur de disponibilité — issue #10239.
 *
 * Les créneaux ne sont PAS stockés : ils sont calculés à la volée à partir
 *   - des horaires d'ouverture (`salon_hours`, minutes depuis minuit) ;
 *   - de la durée de la prestation (`salon_services.duration_min`) ;
 *   - des congés (`salon_time_off`, salon entier ou un coiffeur) ;
 *   - des rendez-vous actifs déjà pris par le coiffeur.
 *
 * Un pas de 15 minutes décale les départs possibles ; un créneau n'est
 * proposé que s'il tient ENTIÈREMENT dans les horaires et ne recouvre ni un
 * congé ni un rendez-vous. Les créneaux adjacents (fin == début) sont
 * autorisés.
 *
 * Le calcul est pur (aucune écriture) : la garantie anti-double-réservation
 * est portée par `SalonAppointmentService::assertNoConflict()` sous verrou.
 */
final class SalonAvailabilityService
{
    /** Pas de départ des créneaux, en minutes. */
    public const SLOT_STEP_MIN = 15;

    /**
     * Créneaux libres d'un coiffeur pour une date donnée.
     *
     * @return list<array{start_at: string, end_at: string, staff_id: int}>
     */
    public function slotsFor(
        string $companyId,
        SalonService $service,
        SalonStaffMember $staff,
        Carbon $date,
        ?int $ignoreAppointmentId = null,
    ): array {
        $weekday = (int) $date->isoWeekday();

        /** @var SalonHour|null $hour */
        $hour = SalonHour::query()
            ->where('company_id', $companyId)
            ->where('weekday', $weekday)
            ->first();

        if ($hour === null || $hour->closed) {
            return [];
        }

        $duration = max(5, (int) $service->duration_min);
        $dayStart = $date->copy()->startOfDay();
        $open = $dayStart->copy()->addMinutes((int) $hour->open_min);
        $close = $dayStart->copy()->addMinutes((int) $hour->close_min);
        $openUtc = $open->copy()->setTimezone('UTC');
        $closeUtc = $close->copy()->setTimezone('UTC');

        // Rendez-vous actifs du coiffeur ce jour-là.
        $busy = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('staff_id', $staff->id)
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->when(
                $ignoreAppointmentId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreAppointmentId),
            )
            ->where('start_at', '<', $closeUtc)
            ->where('end_at', '>', $openUtc)
            ->get(['start_at', 'end_at'])
            ->map(fn (SalonAppointment $appointment): array => [
                $appointment->start_at->getTimestamp(),
                $appointment->end_at->getTimestamp(),
            ])
            ->values()
            ->all();

        // Congés : salon entier (staff_id null) ou ce coiffeur.
        $timeOff = SalonTimeOff::query()
            ->where('company_id', $companyId)
            ->where(function ($query) use ($staff): void {
                $query->whereNull('staff_id')->orWhere('staff_id', $staff->id);
            })
            ->where('start_at', '<', $closeUtc)
            ->where('end_at', '>', $openUtc)
            ->get(['start_at', 'end_at'])
            ->map(fn (SalonTimeOff $off): array => [
                $off->start_at->getTimestamp(),
                $off->end_at->getTimestamp(),
            ])
            ->values()
            ->all();

        $now = Carbon::now();
        $slots = [];

        for ($cursor = $open->copy(); $cursor->copy()->addMinutes($duration)->lte($close); $cursor->addMinutes(self::SLOT_STEP_MIN)) {
            $slotStart = $cursor->getTimestamp();
            $slotEnd = $cursor->copy()->addMinutes($duration)->getTimestamp();

            // Un créneau déjà commencé n'est pas réservable.
            if ($cursor->lt($now)) {
                continue;
            }

            if ($this->overlapsAny($slotStart, $slotEnd, array_values($busy))) {
                continue;
            }

            if ($this->overlapsAny($slotStart, $slotEnd, array_values($timeOff))) {
                continue;
            }

            $slots[] = [
                'start_at' => $cursor->toIso8601String(),
                'end_at' => $cursor->copy()->addMinutes($duration)->toIso8601String(),
                'staff_id' => (int) $staff->id,
            ];
        }

        return $slots;
    }

    /**
     * Créneaux libres pour TOUS les coiffeurs actifs, fusionnés par heure de
     * départ (la vitrine affiche une grille unique, le coiffeur est choisi
     * avant ou après selon le parcours).
     *
     * @param  iterable<SalonStaffMember>  $staff
     * @return list<array{start_at: string, end_at: string, staff_id: int}>
     */
    public function slotsForAnyStaff(
        string $companyId,
        SalonService $service,
        iterable $staff,
        Carbon $date,
    ): array {
        $merged = [];

        foreach ($staff as $member) {
            foreach ($this->slotsFor($companyId, $service, $member, $date) as $slot) {
                $merged[$slot['start_at'].'#'.$slot['staff_id']] = $slot;
            }
        }

        usort($merged, static fn (array $a, array $b): int => strcmp($a['start_at'], $b['start_at']));

        return $merged;
    }

    /**
     * @param  array<int, array{0:int,1:int}>  $ranges
     */
    private function overlapsAny(int $start, int $end, array $ranges): bool
    {
        foreach ($ranges as [$busyStart, $busyEnd]) {
            if ($start < $busyEnd && $end > $busyStart) {
                return true;
            }
        }

        return false;
    }
}
