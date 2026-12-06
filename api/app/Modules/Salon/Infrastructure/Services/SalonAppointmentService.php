<?php

declare(strict_types=1);

namespace App\Modules\Salon\Infrastructure\Services;

use App\Modules\Salon\Domain\Exceptions\SalonAppointmentConflictException;
use App\Modules\Salon\Domain\Exceptions\SalonInvalidTransitionException;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Invariants métier des rendez-vous — issue #10239.
 *
 * - Anti-double-réservation : deux rendez-vous ACTIFS du même coiffeur ne se
 *   recouvrent jamais. La vérification est faite DANS une transaction avec
 *   `lockForUpdate()` sur les rendez-vous du coiffeur : deux requêtes
 *   concurrentes sur le même créneau ne peuvent pas toutes deux réussir.
 * - Machine à états bornée (spec §2) :
 *     pending    → confirmed | cancelled
 *     confirmed  → completed | cancelled | no_show
 *     completed / cancelled / no_show : terminaux.
 */
final class SalonAppointmentService
{
    /**
     * Transitions autorisées.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        SalonAppointment::STATUS_PENDING => [
            SalonAppointment::STATUS_CONFIRMED,
            SalonAppointment::STATUS_CANCELLED,
        ],
        SalonAppointment::STATUS_CONFIRMED => [
            SalonAppointment::STATUS_COMPLETED,
            SalonAppointment::STATUS_CANCELLED,
            SalonAppointment::STATUS_NO_SHOW,
        ],
        SalonAppointment::STATUS_COMPLETED => [],
        SalonAppointment::STATUS_CANCELLED => [],
        SalonAppointment::STATUS_NO_SHOW => [],
    ];

    /**
     * Crée un rendez-vous en garantissant l'absence de chevauchement.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(string $companyId, array $attributes): SalonAppointment
    {
        return DB::transaction(function () use ($companyId, $attributes): SalonAppointment {
            $start = Carbon::parse((string) $attributes['start_at']);
            $end = Carbon::parse((string) $attributes['end_at']);
            $staffId = (int) $attributes['staff_id'];

            $this->assertNoConflict($companyId, $staffId, $start, $end);

            /** @var SalonAppointment $appointment */
            $appointment = SalonAppointment::query()->create(array_merge($attributes, [
                'company_id' => $companyId,
                'start_at' => $start,
                'end_at' => $end,
            ]));

            return $appointment;
        });
    }

    /**
     * Déplace un rendez-vous vers un nouveau créneau (même coiffeur ou autre).
     */
    public function reschedule(
        SalonAppointment $appointment,
        Carbon $start,
        Carbon $end,
        ?int $staffId = null,
    ): SalonAppointment {
        return DB::transaction(function () use ($appointment, $start, $end, $staffId): SalonAppointment {
            $targetStaffId = $staffId ?? (int) $appointment->staff_id;

            $this->assertNoConflict(
                (string) $appointment->company_id,
                $targetStaffId,
                $start,
                $end,
                (int) $appointment->id,
            );

            $appointment->update([
                'staff_id' => $targetStaffId,
                'start_at' => $start,
                'end_at' => $end,
                // Un déplacement remet le rendez-vous en attente de validation
                // du salon : le créneau a changé, il doit être reconfirmé.
                'status' => SalonAppointment::STATUS_PENDING,
            ]);

            return $appointment->refresh();
        });
    }

    /**
     * Applique une transition de statut, en refusant tout saut interdit.
     */
    public function transition(SalonAppointment $appointment, string $to): SalonAppointment
    {
        $this->assertValidTransition((string) $appointment->status, $to);

        $appointment->update(['status' => $to]);

        return $appointment->refresh();
    }

    /**
     * Refuse tout chevauchement d'agenda du coiffeur (409).
     *
     * Le verrou porte sur les rendez-vous du coiffeur : la seconde transaction
     * attend la première, puis voit le rendez-vous qu'elle vient d'insérer.
     */
    public function assertNoConflict(
        string $companyId,
        int $staffId,
        Carbon $start,
        Carbon $end,
        ?int $ignoreAppointmentId = null,
    ): void {
        $conflict = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('staff_id', $staffId)
            ->whereNotIn('status', SalonAppointment::NON_BLOCKING_STATUSES)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when(
                $ignoreAppointmentId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreAppointmentId)
            )
            ->lockForUpdate()
            ->exists();

        if ($conflict) {
            throw new SalonAppointmentConflictException;
        }
    }

    /**
     * Refuse toute transition hors machine à états (422).
     */
    public function assertValidTransition(string $from, string $to): void
    {
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new SalonInvalidTransitionException($from, $to);
        }
    }
}
