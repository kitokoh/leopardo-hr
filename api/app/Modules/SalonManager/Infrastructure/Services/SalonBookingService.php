<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Modules\SalonManager\Domain\Exceptions\SalonAppointmentConflictException;
use App\Modules\SalonManager\Domain\Exceptions\SalonSlotUnavailableException;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonClient;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Domain\Models\SalonStaff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Réservation en ligne — SALON-001.
 *
 * Le parcours public est volontairement MINIMAL et sans compte : le client
 * choisit une prestation, un créneau, laisse son nom et un contact, et c'est
 * tout. Exiger une inscription avant un rendez-vous de 30 minutes ferait
 * perdre la majorité des réservations.
 *
 * ## Ce que le service garantit
 *
 * - **opt-in** : `booking_enabled` doit être vrai (sinon 404 côté route) ;
 * - **créneau réel** : le créneau doit exister dans les disponibilités
 *   calculées (`SalonAvailabilityService`) — on ne fait pas confiance au
 *   `starts_at` envoyé par le navigateur ;
 * - **anti-double-réservation** : la création se fait dans une transaction
 *   avec re-vérification du conflit (`SalonAppointmentService`), donc deux
 *   visiteurs simultanés ne peuvent pas obtenir le même créneau ;
 * - **fiche client réutilisée** : un contact déjà connu du salon retombe sur
 *   la fiche existante (empreinte HMAC), jamais un doublon par réservation ;
 * - **statut `requested`** : la réservation en ligne n'est PAS confirmée
 *   d'office. Le salon confirme (il peut avoir une contrainte que l'agenda
 *   ne connaît pas). C'est le comportement attendu d'un institut.
 */
class SalonBookingService
{
    public function __construct(
        private readonly SalonAvailabilityService $availability,
        private readonly SalonAppointmentService $appointments,
        private readonly SalonClientNumberService $clientNumbers,
        private readonly SalonContactHasher $hasher,
    ) {}

    /**
     * Crée une demande de rendez-vous en ligne.
     *
     * @param  array{service_id:int, staff_id?:int|null, starts_at:string, full_name:string, phone?:string|null, email?:string|null, notes?:string|null}  $input
     *
     * @throws SalonSlotUnavailableException créneau absent des disponibilités
     */
    public function book(string $companyId, SalonPublicProfile $profile, array $input): SalonAppointment
    {
        /** @var SalonService $service */
        $service = SalonService::query()
            ->where('company_id', $companyId)
            ->where('active', true)
            ->findOrFail((int) $input['service_id']);

        $startsAt = Carbon::parse($input['starts_at']);
        $endsAt = $startsAt->copy()->addMinutes($service->blockedMinutes());

        $requestedStaffId = isset($input['staff_id']) ? (int) $input['staff_id'] : null;

        // Le créneau doit exister dans les disponibilités RÉELLES. On compare
        // sur l'instant de début : c'est la clé que le client a vue.
        $slots = $this->availability->slotsForDay(
            $companyId,
            $startsAt->copy()->startOfDay(),
            $service,
            $requestedStaffId,
            $profile->lead_time_minutes,
        );

        $match = null;

        foreach ($slots as $slot) {
            if (Carbon::parse($slot['starts_at'])->equalTo($startsAt)) {
                $match = $slot;
                break;
            }
        }

        if ($match === null) {
            throw new SalonSlotUnavailableException(
                'Ce créneau n\'est plus disponible. Choisissez-en un autre.'
            );
        }

        $staffId = (int) $match['staff_id'];

        return DB::transaction(function () use ($companyId, $input, $service, $startsAt, $endsAt, $staffId): SalonAppointment {
            // Re-vérification DANS la transaction : entre le calcul des
            // créneaux et l'insertion, un autre visiteur a pu réserver.
            //
            // Le conflit est TRADUIT en indisponibilité de créneau : le 409
            // interne (« un autre rendez-vous de ce collaborateur chevauche »)
            // décrit l'agenda du salon, information qu'un visiteur anonyme n'a
            // pas à recevoir. Côté public, la seule réponse honnête et non
            // fuyante est « ce créneau n'est plus disponible » (422).
            try {
                $this->appointments->assertNoConflict($companyId, $staffId, $startsAt, $endsAt);
            } catch (SalonAppointmentConflictException) {
                throw new SalonSlotUnavailableException(
                    'Ce créneau n\'est plus disponible. Choisissez-en un autre.'
                );
            }

            $client = $this->resolveClient($companyId, $input);

            /** @var SalonAppointment $appointment */
            $appointment = SalonAppointment::query()->create([
                'company_id' => $companyId,
                'client_id' => $client->id,
                'staff_id' => $staffId,
                'service_id' => $service->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => SalonAppointment::STATUS_REQUESTED,
                'source' => SalonAppointment::SOURCE_ONLINE,
                'price' => $service->price,
                'currency' => $service->currency,
                'notes' => $input['notes'] ?? null,
            ]);

            return $appointment;
        });
    }

    /**
     * Fiche client existante (par empreinte de contact) ou nouvelle fiche.
     *
     * @param  array<string, mixed>  $input
     */
    private function resolveClient(string $companyId, array $input): SalonClient
    {
        $contact = $input['phone'] ?? $input['email'] ?? null;

        $existing = $this->hasher->findClient($companyId, is_string($contact) ? $contact : null);

        if ($existing instanceof SalonClient) {
            return $existing;
        }

        return $this->clientNumbers->createWithReference($companyId, [
            'full_name' => (string) $input['full_name'],
            'phone_encrypted' => $input['phone'] ?? null,
            'email_encrypted' => $input['email'] ?? null,
            'contact_hash' => $this->hasher->hash(is_string($contact) ? $contact : null),
            'status' => SalonClient::STATUS_ACTIVE,
        ]);
    }

    /**
     * Collaborateurs proposables au public pour une prestation.
     *
     * @return list<array{id:int, display_name:string, role:string}>
     */
    public function bookableStaff(string $companyId): array
    {
        /** @var list<SalonStaff> $staff */
        $staff = SalonStaff::query()
            ->where('company_id', $companyId)
            ->where('active', true)
            ->orderBy('display_name')
            ->get()
            ->all();

        return array_map(static fn (SalonStaff $member): array => [
            'id' => (int) $member->id,
            'display_name' => (string) $member->display_name,
            'role' => (string) $member->role,
        ], $staff);
    }
}
