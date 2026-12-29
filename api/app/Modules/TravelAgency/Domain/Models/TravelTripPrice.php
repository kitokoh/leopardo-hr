<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Database\Factories\TravelTripPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarif d'un trajet par classe (TRAVEL-207, issue #6020).
 *
 * Montants entiers en unités mineures ISO 4217 — jamais de flottant; la
 * devise détermine l'exposant déclaré par `TravelCurrencyPolicy`. Un prix par
 * (trip, classe) : contrainte DB
 * `travel_trip_prices_company_trip_class_unique`.
 *
 * @property int $adult_price_minor
 * @property int|null $child_price_minor
 * @property int $class_id
 * @property string $company_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property string $currency
 * @property int $id
 * @property int $trip_id
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class TravelTripPrice extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<TravelTripPriceFactory> */
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'class_id',
        'adult_price_minor',
        'child_price_minor',
        'currency',
    ];

    protected $casts = [
        'adult_price_minor' => 'integer',
        'child_price_minor' => 'integer',
    ];

    /**
     * @return BelongsTo<TravelTrip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(TravelTrip::class, 'trip_id');
    }

    /**
     * @return BelongsTo<TravelClass, $this>
     */
    public function travelClass(): BelongsTo
    {
        return $this->belongsTo(TravelClass::class, 'class_id');
    }
}
