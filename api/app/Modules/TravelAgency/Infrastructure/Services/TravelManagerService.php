<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Infrastructure\Services;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\TravelAgency\Domain\Enums\BookingStatus;
use App\Modules\TravelAgency\Domain\Enums\PaymentStatus;
use App\Modules\TravelAgency\Domain\Enums\TravelStaffAssignmentStatus;
use App\Modules\TravelAgency\Domain\Enums\TripStatus;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCashSession;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use App\Modules\TravelAgency\Domain\Models\TravelCustomerContact;
use App\Modules\TravelAgency\Domain\Models\TravelLoyaltyAccount;
use App\Modules\TravelAgency\Domain\Models\TravelOffice;
use App\Modules\TravelAgency\Domain\Models\TravelPayment;
use App\Modules\TravelAgency\Domain\Models\TravelStaffAssignment;
use App\Modules\TravelAgency\Domain\Models\TravelTicket;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * #10247 (TRAVEL-MGR) — Agrégats de PILOTAGE du responsable d'agence.
 *
 * Le module exposait déjà des rapports par période (`TravelReportService`),
 * mais aucune surface ne répondait à la question que se pose réellement un
 * responsable en ouvrant son espace : « qu'est-ce qui m'attend aujourd'hui,
 * qui produit dans mon équipe, et qui sont mes clients ? ».
 *
 * Ce service ne crée AUCUNE table : il agrège en lecture le schéma existant
 * (bookings, payments, trips, staff assignments, contacts, corporate,
 * loyalty) et reste strictement borné au tenant de l'acteur.
 *
 * Règles :
 * - tous les montants sont en MINOR UNITS, calculés serveur ;
 * - une alerte n'est émise que si elle est ACTIONNABLE (un trajet annulé ne
 *   produit jamais d'alerte d'occupation, une réservation déjà confirmée ne
 *   produit jamais d'alerte d'expiration) ;
 * - un collaborateur sans vente apparaît avec des zéros, jamais masqué.
 */
final class TravelManagerService
{
    /** Seuil d'occupation sous lequel un départ imminent est signalé. */
    private const LOW_OCCUPANCY_THRESHOLD = 0.5;

    /** Fenêtre d'anticipation des départs (heures). */
    private const DEPARTURE_HORIZON_HOURS = 24;

    /** Fenêtre d'expiration des réservations en attente (heures). */
    private const PENDING_EXPIRY_HORIZON_HOURS = 2;

    /** Durée au-delà de laquelle une caisse ouverte est suspecte (heures). */
    private const CASH_SESSION_STALE_HOURS = 12;

    public function __construct(private readonly TravelReportService $reports) {}

    /**
     * Cockpit du jour : KPI, alertes actionnables et ventilation par bureau.
     *
     * @return array<string, mixed>
     */
    public function overview(Employee $actor, int $days = 1): array
    {
        $companyId = (string) $actor->company_id;
        $days = max(1, min(90, $days));

        $from = CarbonImmutable::now()->startOfDay()->subDays($days - 1);
        $to = CarbonImmutable::now()->endOfDay();

        $dashboard = $this->reports->dashboard($companyId, null, $days);
        $byOffices = $this->reports->byOffices($companyId, $from, $to);

        return [
            'date' => CarbonImmutable::now()->toDateString(),
            'period_days' => $days,
            'kpis' => $dashboard,
            'alerts' => $this->alerts($companyId),
            'offices' => $byOffices['offices'],
            'offices_totals' => $byOffices['totals'],
        ];
    }

    /**
     * Alertes actionnables du tenant, triées par gravité.
     *
     * Chaque alerte porte `code`, `severity`, `count`, `label` et `href` : le
     * client n'a rien à décider, il a un lien vers la surface qui traite le
     * problème.
     *
     * @return list<array<string, mixed>>
     */
    public function alerts(string $companyId): array
    {
        $now = CarbonImmutable::now();
        $alerts = [];

        // 1. Départs imminents sous-remplis — uniquement les trajets encore
        //    vendables (publiés) : un trajet annulé n'est pas actionnable.
        $departureLimit = $now->addHours(self::DEPARTURE_HORIZON_HOURS);

        $imminentTrips = TravelTrip::query()
            ->where('company_id', $companyId)
            ->where('status', TripStatus::PUBLISHED->value)
            ->whereDate('departure_date', '>=', $now->toDateString())
            ->whereDate('departure_date', '<=', $departureLimit->toDateString())
            ->get(['id', 'code', 'departure_date', 'total_seats']);

        $lowOccupancy = 0;
        foreach ($imminentTrips as $trip) {
            $sold = TravelBooking::query()
                ->where('company_id', $companyId)
                ->where('trip_id', $trip->id)
                ->whereNotIn('status', [BookingStatus::CANCELLED->value, BookingStatus::REFUNDED->value])
                ->sum('passenger_count');

            $capacity = (int) $trip->total_seats;
            if ($capacity <= 0) {
                continue;
            }

            if (((int) $sold / $capacity) < self::LOW_OCCUPANCY_THRESHOLD) {
                $lowOccupancy++;
            }
        }

        if ($lowOccupancy > 0) {
            $alerts[] = $this->alert(
                'trip_low_occupancy',
                'warning',
                $lowOccupancy,
                'Départs sous 24 h sous-remplis',
                '/travel/trips',
            );
        }

        // 2. Réservations en attente qui expirent bientôt.
        $pendingExpiring = TravelBooking::query()
            ->where('company_id', $companyId)
            ->where('status', BookingStatus::PENDING->value)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$now, $now->addHours(self::PENDING_EXPIRY_HORIZON_HOURS)])
            ->count();

        if ($pendingExpiring > 0) {
            $alerts[] = $this->alert(
                'booking_pending_expiring',
                'critical',
                $pendingExpiring,
                'Réservations en attente expirant sous 2 h',
                '/travel/bookings',
            );
        }

        // 3. Caisse ouverte depuis trop longtemps (clôture oubliée).
        $staleCash = TravelCashSession::query()
            ->where('company_id', $companyId)
            ->where('status', TravelCashSession::STATUS_OPEN)
            ->where('opened_at', '<=', $now->subHours(self::CASH_SESSION_STALE_HOURS))
            ->count();

        if ($staleCash > 0) {
            $alerts[] = $this->alert(
                'cash_session_stale',
                'warning',
                $staleCash,
                'Sessions de caisse ouvertes depuis plus de 12 h',
                '/travel/bookings',
            );
        }

        // 4. Trajets publiés sans aucun tarif : invendables en l'état.
        $tripsWithoutPrice = TravelTrip::query()
            ->where('company_id', $companyId)
            ->where('status', TripStatus::PUBLISHED->value)
            ->whereDate('departure_date', '>=', $now->toDateString())
            ->whereNotExists(function ($query) use ($companyId): void {
                $query->selectRaw('1')
                    ->from('travel_trip_prices')
                    ->whereColumn('travel_trip_prices.trip_id', 'travel_trips.id')
                    ->where('travel_trip_prices.company_id', $companyId);
            })
            ->count();

        if ($tripsWithoutPrice > 0) {
            $alerts[] = $this->alert(
                'trip_without_price',
                'critical',
                $tripsWithoutPrice,
                'Trajets publiés sans tarif',
                '/travel/trips',
            );
        }

        // 5. Billets émis mais réservation non encaissée.
        $unpaidTickets = TravelTicket::query()
            ->where('company_id', $companyId)
            ->whereExists(function ($query) use ($companyId): void {
                $query->selectRaw('1')
                    ->from('travel_bookings')
                    ->whereColumn('travel_bookings.id', 'travel_tickets.booking_id')
                    ->where('travel_bookings.company_id', $companyId)
                    ->where('travel_bookings.payment_status', '!=', PaymentStatus::CONFIRMED->value);
            })
            ->count();

        if ($unpaidTickets > 0) {
            $alerts[] = $this->alert(
                'ticket_unpaid',
                'warning',
                $unpaidTickets,
                'Billets émis non encaissés',
                '/travel/bookings',
            );
        }

        // Gravité décroissante : le responsable traite d'abord le critique.
        usort($alerts, static function (array $a, array $b): int {
            $rank = ['critical' => 0, 'warning' => 1, 'info' => 2];

            return ($rank[$a['severity']] ?? 9) <=> ($rank[$b['severity']] ?? 9);
        });

        return $alerts;
    }

    /**
     * Performance des collaborateurs sur une période.
     *
     * Source : `travel_staff_assignments` (qui travaille ici) ×
     * `travel_bookings.booked_by_user_id` (ce qu'il a vendu). Un employé
     * affecté sans vente est présent avec des zéros — le responsable doit
     * voir un collaborateur inactif, pas un trou dans le tableau.
     *
     * @return array<string, mixed>
     */
    public function team(Employee $actor, CarbonInterface $from, CarbonInterface $to, ?int $officeId = null): array
    {
        $companyId = (string) $actor->company_id;

        $assignments = TravelStaffAssignment::query()
            ->where('company_id', $companyId)
            ->where('status', TravelStaffAssignmentStatus::ACTIVE->value)
            ->when($officeId !== null, fn (Builder $q) => $q->where('office_id', $officeId))
            ->with(['office:id,name'])
            ->get();

        // HR reste propriétaire des employés (spec §685) : le module travel
        // référence `employee_id` PAR VALEUR et lit les noms via Core, jamais
        // par une relation Eloquent inverse. Une seule requête pour tous les
        // employés concernés, bornée au tenant.
        $employeeIds = $assignments->pluck('employee_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();

        $employees = $employeeIds === []
            ? collect()
            : Employee::query()
                ->where('company_id', $companyId)
                ->whereIn('id', $employeeIds)
                ->get(['id', 'first_name', 'last_name', 'email'])
                ->keyBy('id');

        // Un employé peut porter plusieurs affectations (bureau + trajet) :
        // on agrège par employé, en gardant le premier rôle/bureau rencontré.
        /** @var array<int, array<string, mixed>> $rows */
        $rows = [];

        foreach ($assignments as $assignment) {
            $employeeId = (int) $assignment->employee_id;

            if (! isset($rows[$employeeId])) {
                $employee = $employees->get($employeeId);
                $rows[$employeeId] = [
                    'employee_id' => $employeeId,
                    'name' => $employee !== null
                        ? trim(((string) $employee->first_name).' '.((string) $employee->last_name))
                        : 'Employé #'.$employeeId,
                    'email' => $employee?->email,
                    'role' => $assignment->role?->value,
                    'role_label' => $assignment->role?->label(),
                    'office_id' => $assignment->office_id,
                    'office_name' => $assignment->office?->name,
                    'bookings_count' => 0,
                    'passengers_count' => 0,
                    'revenue_minor' => 0,
                    'cancellations_count' => 0,
                    'cancellation_rate' => 0.0,
                    'last_activity_at' => null,
                ];
            }
        }

        if ($rows === []) {
            return [
                'from' => $from->toIso8601String(),
                'to' => $to->toIso8601String(),
                'office_id' => $officeId,
                'members' => [],
                'totals' => [
                    'members_count' => 0,
                    'bookings_count' => 0,
                    'passengers_count' => 0,
                    'revenue_minor' => 0,
                    'cancellations_count' => 0,
                ],
            ];
        }

        $bookings = TravelBooking::query()
            ->where('company_id', $companyId)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('booked_by_user_id')
            ->whereIn('booked_by_user_id', array_keys($rows))
            ->get(['booked_by_user_id', 'status', 'passenger_count', 'total_amount_minor', 'created_at']);

        foreach ($bookings as $booking) {
            $employeeId = (int) $booking->booked_by_user_id;

            if (! isset($rows[$employeeId])) {
                continue;
            }

            $status = $booking->status instanceof BookingStatus
                ? $booking->status
                : BookingStatus::from((string) $booking->status);

            if ($status === BookingStatus::CANCELLED) {
                $rows[$employeeId]['cancellations_count']++;

                continue;
            }

            if ($status === BookingStatus::REFUNDED) {
                continue;
            }

            $rows[$employeeId]['bookings_count']++;
            $rows[$employeeId]['passengers_count'] += (int) $booking->passenger_count;
            $rows[$employeeId]['revenue_minor'] += (int) $booking->total_amount_minor;

            $createdAt = $booking->created_at;
            if ($createdAt !== null) {
                $current = $rows[$employeeId]['last_activity_at'];
                if ($current === null || $createdAt->greaterThan($current)) {
                    $rows[$employeeId]['last_activity_at'] = $createdAt;
                }
            }
        }

        $totals = [
            'members_count' => count($rows),
            'bookings_count' => 0,
            'passengers_count' => 0,
            'revenue_minor' => 0,
            'cancellations_count' => 0,
        ];

        foreach ($rows as $employeeId => $row) {
            $attempts = $row['bookings_count'] + $row['cancellations_count'];
            $rows[$employeeId]['cancellation_rate'] = $attempts > 0
                ? round($row['cancellations_count'] / $attempts, 4)
                : 0.0;

            $rows[$employeeId]['last_activity_at'] = $row['last_activity_at']?->toIso8601String();

            $totals['bookings_count'] += $row['bookings_count'];
            $totals['passengers_count'] += $row['passengers_count'];
            $totals['revenue_minor'] += $row['revenue_minor'];
            $totals['cancellations_count'] += $row['cancellations_count'];
        }

        // Tri : meilleur chiffre d'affaires d'abord, puis nom.
        $members = array_values($rows);
        usort($members, static function (array $a, array $b): int {
            return [$b['revenue_minor'], $a['name']] <=> [$a['revenue_minor'], $b['name']];
        });

        return [
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'office_id' => $officeId,
            'members' => $members,
            'totals' => $totals,
        ];
    }

    /**
     * Fiche client 360 : voyageurs, comptes corporate et fidélité.
     *
     * @return array<string, mixed>
     */
    public function customers(Employee $actor, ?string $search = null, int $limit = 50): array
    {
        $companyId = (string) $actor->company_id;
        $limit = max(1, min(200, $limit));
        $search = $search !== null ? trim($search) : '';
        $search = $search === '' ? null : $search;

        $contactsQuery = TravelCustomerContact::query()
            ->where('company_id', $companyId)
            ->when($search !== null, function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('email', 'ilike', '%'.$search.'%')
                        ->orWhere('first_name', 'ilike', '%'.$search.'%')
                        ->orWhere('last_name', 'ilike', '%'.$search.'%')
                        ->orWhere('phone', 'ilike', '%'.$search.'%');
                });
            });

        $contactsTotal = (clone $contactsQuery)->count();

        $contacts = $contactsQuery
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (TravelCustomerContact $contact) use ($companyId): array {
                $bookings = TravelBooking::query()
                    ->where('company_id', $companyId)
                    ->where('customer_contact_id', $contact->id)
                    ->whereNotIn('status', [BookingStatus::CANCELLED->value, BookingStatus::REFUNDED->value])
                    ->get(['total_amount_minor', 'passenger_count']);

                return [
                    'id' => $contact->id,
                    'name' => trim(((string) $contact->first_name).' '.((string) $contact->last_name)),
                    'email' => $contact->email,
                    'phone' => $contact->phone,
                    'consents' => [
                        'email' => (bool) $contact->email_consent_given,
                        'sms' => (bool) $contact->sms_consent_given,
                        'whatsapp' => (bool) $contact->whatsapp_consent_given,
                    ],
                    'bookings_count' => $bookings->count(),
                    'passengers_count' => (int) $bookings->sum('passenger_count'),
                    'revenue_minor' => (int) $bookings->sum('total_amount_minor'),
                ];
            })
            ->values()
            ->all();

        $corporate = TravelCorporateAccount::query()
            ->where('company_id', $companyId)
            ->when($search !== null, fn (Builder $q) => $q->where('name', 'ilike', '%'.$search.'%'))
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(static fn (TravelCorporateAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'contact_email' => $account->contact_email,
                'credit_limit_minor' => (int) $account->credit_limit_minor,
                'currency' => $account->currency,
                'is_active' => (bool) $account->is_active,
            ])
            ->values()
            ->all();

        $loyalty = TravelLoyaltyAccount::query()
            ->where('company_id', $companyId)
            ->when($search !== null, fn (Builder $q) => $q->where('contact_identifier', 'ilike', '%'.$search.'%'))
            ->orderByDesc('points_balance')
            ->limit($limit)
            ->get()
            ->map(static fn (TravelLoyaltyAccount $account): array => [
                'id' => $account->id,
                'contact_identifier' => $account->contact_identifier,
                'points_balance' => (int) $account->points_balance,
                'opt_in' => (bool) $account->opt_in,
            ])
            ->values()
            ->all();

        return [
            'search' => $search,
            'contacts' => $contacts,
            'contacts_total' => $contactsTotal,
            'corporate_accounts' => $corporate,
            'loyalty_accounts' => $loyalty,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function alert(string $code, string $severity, int $count, string $label, string $href): array
    {
        return [
            'code' => $code,
            'severity' => $severity,
            'count' => $count,
            'label' => $label,
            'href' => $href,
        ];
    }
}
