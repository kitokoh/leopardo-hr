<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonOpeningHour;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Domain\Models\SalonStaff;
use Illuminate\Support\Carbon;

/**
 * Calcul des créneaux réservables — SALON-001.
 *
 * ## Règles (dans cet ordre)
 *
 * 1. **Horaires** : pour un jour donné, la dérogation du collaborateur
 *    (`staff_id`) prime sur l'horaire du salon (`staff_id = null`). Aucune
 *    ligne → le salon est fermé ce jour-là (fail-closed : on n'invente pas
 *    d'ouverture).
 * 2. **Durée** : un créneau n'est proposé que si `début + durée bloquée`
 *    (prestation + battement) tient AVANT la fermeture.
 * 3. **Conflits** : un créneau qui chevauche un rendez-vous actif du
 *    collaborateur est retiré.
 * 4. **Préavis** : en réservation en ligne, un créneau plus proche que
 *    `lead_time_minutes` est retiré (le salon doit avoir le temps de voir
 *    passer la demande).
 *
 * Le pas est de 15 minutes : c'est le grain réel d'un agenda de salon, et un
 * pas plus fin produirait des listes illisibles sans gagner de capacité.
 */
class SalonAvailabilityService
{
    public const SLOT_STEP_MINUTES = 15;

    /**
     * Créneaux libres d'une journée pour une prestation.
     *
     * @return list<array{starts_at: string, ends_at: string, staff_id: int}>
     */
    public function slotsForDay(
        string $companyId,
        Carbon $day,
        SalonService $service,
        ?int $staffId = null,
        ?int $leadTimeMinutes = null,
    ): array {
        $weekday = (int) $day->dayOfWeekIso - 1; // 0 = lundi … 6 = dimanche

        $staffIds = $staffId !== null
            ? [$staffId]
            : $this->activeStaffIds($companyId);

        $earliest = $leadTimeMinutes !== null
            ? now()->addMinutes($leadTimeMinutes)
            : null;

        $slots = [];

        foreach ($staffIds as $candidateStaffId) {
            $window = $this->openingWindow($companyId, $weekday, $candidateStaffId);

            if ($window === null) {
                continue;
            }

            [$opensAt, $closesAt] = $window;

            $cursor = $day->copy()->setTimeFromTimeString($opensAt);
            $closing = $day->copy()->setTimeFromTimeString($closesAt);
            $blocked = $service->blockedMinutes();

            $busy = $this->busyRanges($companyId, $candidateStaffId, $day);

            while ($cursor->copy()->addMinutes($blocked)->lessThanOrEqualTo($closing)) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($blocked);

                $isFree = true;

                foreach ($busy as [$busyStart, $busyEnd]) {
                    if ($slotStart->lessThan($busyEnd) && $slotEnd->greaterThan($busyStart)) {
                        $isFree = false;
                        break;
                    }
                }

                if ($isFree && ($earliest === null || $slotStart->greaterThanOrEqualTo($earliest))) {
                    $slots[] = [
                        'starts_at' => $slotStart->toIso8601String(),
                        'ends_at' => $slotEnd->toIso8601String(),
                        'staff_id' => $candidateStaffId,
                    ];
                }

                $cursor->addMinutes(self::SLOT_STEP_MINUTES);
            }
        }

        usort($slots, static fn (array $a, array $b): int => strcmp($a['starts_at'], $b['starts_at']));

        return $slots;
    }

    /**
     * Le créneau demandé est-il dans les horaires d'ouverture ?
     *
     * Vérification SÉPARÉE du calcul de liste : un rendez-vous pris au comptoir
     * peut être hors des créneaux proposés au public (le gérant décide), mais
     * jamais hors des horaires d'ouverture du salon.
     */
    public function isWithinOpeningHours(
        string $companyId,
        Carbon $startsAt,
        Carbon $endsAt,
        int $staffId,
    ): bool {
        $weekday = (int) $startsAt->dayOfWeekIso - 1;
        $window = $this->openingWindow($companyId, $weekday, $staffId);

        if ($window === null) {
            return false;
        }

        [$opensAt, $closesAt] = $window;

        $opens = $startsAt->copy()->setTimeFromTimeString($opensAt);
        $closes = $startsAt->copy()->setTimeFromTimeString($closesAt);

        return $startsAt->greaterThanOrEqualTo($opens) && $endsAt->lessThanOrEqualTo($closes);
    }

    /**
     * Fenêtre d'ouverture d'un jour : dérogation collaborateur, sinon salon.
     *
     * @return array{0: string, 1: string}|null null = fermé
     */
    private function openingWindow(string $companyId, int $weekday, int $staffId): ?array
    {
        $staffHour = SalonOpeningHour::query()
            ->where('company_id', $companyId)
            ->where('weekday', $weekday)
            ->where('staff_id', $staffId)
            ->first();

        $hour = $staffHour ?? SalonOpeningHour::query()
            ->where('company_id', $companyId)
            ->where('weekday', $weekday)
            ->whereNull('staff_id')
            ->first();

        if ($hour === null || $hour->is_closed) {
            return null;
        }

        if ($hour->opens_at === null || $hour->closes_at === null) {
            return null;
        }

        return [(string) $hour->opens_at, (string) $hour->closes_at];
    }

    /**
     * Plages occupées du collaborateur sur la journée.
     *
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    private function busyRanges(string $companyId, int $staffId, Carbon $day): array
    {
        $appointments = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('staff_id', $staffId)
            ->whereNotIn('status', [
                SalonAppointment::STATUS_CANCELLED,
                SalonAppointment::STATUS_NO_SHOW,
            ])
            ->where('starts_at', '<', $day->copy()->endOfDay())
            ->where('ends_at', '>', $day->copy()->startOfDay())
            ->get();

        $ranges = [];

        foreach ($appointments as $appointment) {
            $ranges[] = [$appointment->starts_at->copy(), $appointment->ends_at->copy()];
        }

        return $ranges;
    }

    /**
     * @return list<int>
     */
    private function activeStaffIds(string $companyId): array
    {
        /** @var list<int> $ids */
        $ids = SalonStaff::query()
            ->where('company_id', $companyId)
            ->where('active', true)
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return $ids;
    }
}
