<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Modules\SalonManager\Domain\Exceptions\SalonAppointmentConflictException;
use App\Modules\SalonManager\Domain\Exceptions\SalonInvalidTransitionException;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use Illuminate\Support\Carbon;

/**
 * Invariants métier des rendez-vous — SALON-001.
 *
 * - Chevauchement interdit : deux rendez-vous ACTIFS (statut hors
 *   cancelled/no_show) du même collaborateur ne se recouvrent jamais
 *   (starts_at < other.ends_at ET ends_at > other.starts_at) → 409.
 *   Les créneaux adjacents (ends_at == other.starts_at) sont autorisés.
 * - Machine à états : requested→confirmed|cancelled ;
 *   confirmed→checked_in|cancelled|no_show ; checked_in→completed ;
 *   completed/cancelled/no_show terminaux → 422.
 */
class SalonAppointmentService
{
    /**
     * Statuts qui ne bloquent PAS le créneau du collaborateur.
     *
     * @var list<string>
     */
    private const NON_BLOCKING_STATUSES = [
        SalonAppointment::STATUS_CANCELLED,
        SalonAppointment::STATUS_NO_SHOW,
    ];

    /**
     * Transitions autorisées.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        SalonAppointment::STATUS_REQUESTED => [
            SalonAppointment::STATUS_CONFIRMED,
            SalonAppointment::STATUS_CANCELLED,
        ],
        SalonAppointment::STATUS_CONFIRMED => [
            SalonAppointment::STATUS_CHECKED_IN,
            SalonAppointment::STATUS_CANCELLED,
            SalonAppointment::STATUS_NO_SHOW,
        ],
        SalonAppointment::STATUS_CHECKED_IN => [
            SalonAppointment::STATUS_COMPLETED,
        ],
        SalonAppointment::STATUS_COMPLETED => [],
        SalonAppointment::STATUS_CANCELLED => [],
        SalonAppointment::STATUS_NO_SHOW => [],
    ];

    /**
     * Refuse tout chevauchement d'agenda du collaborateur (409).
     */
    public function assertNoConflict(
        string $companyId,
        int $staffId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $ignoreAppointmentId = null,
    ): void {
        $conflict = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('staff_id', $staffId)
            ->whereNotIn('status', self::NON_BLOCKING_STATUSES)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when(
                $ignoreAppointmentId !== null,
                fn ($query) => $query->where('id', '!=', $ignoreAppointmentId)
            )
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

    /**
     * Transitions autorisées depuis un statut (pour l'UI).
     *
     * @return list<string>
     */
    public static function transitionsFrom(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }
}
