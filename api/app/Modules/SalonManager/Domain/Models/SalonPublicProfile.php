<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Vitrine publique du salon — SALON-001.
 *
 * Deux interrupteurs DISTINCTS, tous deux à `false` par défaut (fail-closed) :
 *   - `enabled`         : le salon apparaît dans l'annuaire public ;
 *   - `booking_enabled` : la réservation en ligne est ouverte.
 *
 * Un salon peut donc être visible sans accepter de réservation en ligne —
 * c'est le cas d'un institut qui veut être trouvé mais préfère le téléphone.
 *
 * @property int $id
 * @property string $company_id
 * @property bool $enabled
 * @property string|null $public_slug
 * @property string|null $public_name
 * @property string|null $public_city
 * @property string|null $public_address
 * @property string|null $public_phone
 * @property string|null $public_description
 * @property bool $booking_enabled
 * @property int $lead_time_minutes
 * @property int $max_days_ahead
 *
 * @mixin Builder<static>
 */
class SalonPublicProfile extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_public_profiles';

    protected $fillable = [
        'company_id',
        'enabled',
        'public_slug',
        'public_name',
        'public_city',
        'public_address',
        'public_phone',
        'public_description',
        'booking_enabled',
        'lead_time_minutes',
        'max_days_ahead',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'booking_enabled' => 'boolean',
        'lead_time_minutes' => 'integer',
        'max_days_ahead' => 'integer',
    ];

    /**
     * Un profil n'est publiable que s'il est activé ET complet.
     *
     * Fail-closed : un slug ou un nom vide ne sort JAMAIS, même si `enabled`
     * est vrai — un annuaire qui pointe vers une fiche vide est pire qu'une
     * absence.
     */
    public function isPubliclyVisible(): bool
    {
        return $this->enabled
            && is_string($this->public_slug) && trim($this->public_slug) !== ''
            && is_string($this->public_name) && trim($this->public_name) !== '';
    }
}
