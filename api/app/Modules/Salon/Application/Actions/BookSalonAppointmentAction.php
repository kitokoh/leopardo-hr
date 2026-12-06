<?php

declare(strict_types=1);

namespace App\Modules\Salon\Application\Actions;

use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Infrastructure\Services\SalonAppointmentService;
use Illuminate\Support\Carbon;

/**
 * Salon (SALON-001) — cas d'usage « prendre un rendez-vous ».
 *
 * La reservation vient de deux surfaces (tableau de bord salon et PWA
 * publique) qui ne different que par le STATUT initial et l'origine : le
 * reste — resolution du service et du coiffeur dans le tenant, calcul de la
 * fin a partir de la duree de la prestation, controle anti-chevauchement —
 * est identique. Le dupliquer dans les deux controleurs laissait la porte
 * ouverte a deux comportements divergents sur la meme regle metier.
 *
 * L'invariant anti-double-reservation reste porte par
 * {@see SalonAppointmentService} : cette action ne fait que composer.
 */
final class BookSalonAppointmentAction
{
    public function __construct(
        private readonly SalonAppointmentService $appointments,
    ) {}

    /**
     * @param  array{
     *     service_id: int|string,
     *     staff_id: int|string,
     *     start_at: string,
     *     client_name: string,
     *     client_phone?: string|null,
     *     client_email?: string|null,
     *     client_user_id?: int|null,
     *     notes?: string|null
     * }  $input
     */
    public function execute(
        string $companyId,
        array $input,
        string $status,
        string $createdBy,
        ?string $timezone = null,
        bool $activeOnly = false,
    ): SalonAppointment {
        /** @var SalonService $service */
        $service = SalonService::query()
            ->where('company_id', $companyId)
            ->when($activeOnly, fn ($query) => $query->where('active', true))
            ->findOrFail((int) $input['service_id']);

        SalonStaffMember::query()
            ->where('company_id', $companyId)
            ->when($activeOnly, fn ($query) => $query->where('active', true))
            ->findOrFail((int) $input['staff_id']);

        $start = $timezone !== null
            ? Carbon::parse((string) $input['start_at'], $timezone)
            : Carbon::parse((string) $input['start_at']);

        $end = $start->copy()->addMinutes((int) $service->duration_min);

        return $this->appointments->create($companyId, [
            'client_user_id' => $input['client_user_id'] ?? null,
            'client_name' => $input['client_name'],
            'client_phone' => $input['client_phone'] ?? null,
            'client_email' => $input['client_email'] ?? null,
            'service_id' => $service->id,
            'staff_id' => (int) $input['staff_id'],
            'start_at' => $start,
            'end_at' => $end,
            'status' => $status,
            'price_cents' => $service->price_cents,
            'notes' => $input['notes'] ?? null,
            'created_by' => $createdBy,
        ]);
    }
}
