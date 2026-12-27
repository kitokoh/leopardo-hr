<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Requests;

use App\Modules\TravelAgency\Domain\Enums\MeansOfTransport;
use App\Modules\TravelAgency\Domain\Enums\TripStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * TRAVEL-308 (#6038) — Validation stricte de création d'un trajet daté.
 *
 * L'arrivée doit être postérieure au départ (même jour ou jour suivant),
 * le moyen de transport est whitelisté dans l'enum, `total_seats` > 0
 * (contrainte DB aussi). Route, carrier et véhicule doivent appartenir au
 * même tenant. La génération des sièges est déclenchée par l'Action
 * applicative après création.
 */
class StoreTravelTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // TravelTripPolicy::create() tranche l'autorisation
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $means = array_column(MeansOfTransport::cases(), 'value');
        // `published` is reached only through PublishTripAction, which checks
        // the complete price set and writes the outbox event transactionally.
        $statuses = [TripStatus::DRAFT->value, TripStatus::SCHEDULED->value];
        $companyId = currentCompany()->id;

        $tenantExists = fn (string $table): Exists => Rule::exists($table, 'id')->where(
            fn (Builder $query): Builder => $query->where('company_id', $companyId)
        );

        return [
            'code' => ['required', 'string', 'max:40'],
            'route_id' => ['required', 'integer', $tenantExists('travel_routes')],
            'carrier_id' => ['nullable', 'integer', $tenantExists('travel_carriers')],
            'vehicle_id' => ['nullable', 'integer', $tenantExists('travel_vehicles')],
            'departure_date' => ['required', 'date', 'after_or_equal:today'],
            'departure_time' => ['required', 'date_format:H:i'],
            'arrival_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'arrival_time' => ['required', 'date_format:H:i'],
            'means_of_transport' => ['sometimes', 'string', Rule::in($means)],
            'total_seats' => ['required', 'integer', 'min:1', 'max:200'],
            'status' => ['sometimes', 'string', Rule::in($statuses)],
        ];
    }
}
