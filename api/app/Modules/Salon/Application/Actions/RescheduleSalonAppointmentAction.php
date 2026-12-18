<?php

declare(strict_types=1);

namespace App\Modules\Salon\Application\Actions;

use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Infrastructure\Services\SalonAvailabilityService;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Salon (SALON-001) — cas d'usage « deplacer un rendez-vous ».
 *
 * Le deplacement revalide tout ce que la reservation initiale avait valide :
 * la prestation existe toujours dans le tenant (elle fixe la duree, donc la
 * fin du nouveau creneau), et le coiffeur cible — s'il change — est actif.
 * Sans cette revalidation, un deplacement pourrait poser un rendez-vous sur
 * un coiffeur desactive, ou avec une duree qui ne correspond plus a la
 * prestation.
 */
final class RescheduleSalonAppointmentAction
{
    public function __construct(
        private readonly SalonAppointmentService $appointments,
        private readonly SalonAvailabilityService $availability,
    ) {}

    /**
     * @param  array{start_at: string, staff_id?: int|null}  $input
     */
    public function execute(
        SalonAppointment $appointment,
        array $input,
        ?string $timezone = null,
    ): SalonAppointment {
        $companyId = (string) $appointment->company_id;

        /** @var SalonService $service */
        $service = SalonService::query()
            ->where('company_id', $companyId)
            ->findOrFail((int) $appointment->service_id);

        $start = $timezone !== null
            ? Carbon::parse((string) $input['start_at'], $timezone)
            : Carbon::parse((string) $input['start_at']);

        $end = $start->copy()->addMinutes((int) $service->duration_min);

        $staffId = isset($input['staff_id'])
            ? (int) $input['staff_id']
            : (int) $appointment->staff_id;

        /** @var SalonStaffMember $staff */
        $staff = SalonStaffMember::query()
            ->where('company_id', $companyId)
            ->where('active', true)
            ->findOrFail($staffId);

        $slots = $this->availability->slotsFor(
            $companyId,
            $service,
            $staff,
            $start->copy()->startOfDay(),
            (int) $appointment->id,
        );
        $slotIsAvailable = collect($slots)->contains(
            static fn (array $slot): bool => Carbon::parse($slot['start_at'])->equalTo($start),
        );
        if (! $slotIsAvailable) {
            throw ValidationException::withMessages([
                'start_at' => 'Ce créneau n’est plus disponible. Choisissez un horaire ouvert, sans congé ni conflit.',
            ]);
        }

        return $this->appointments->reschedule($appointment, $start, $end, $staffId);
    }
}
