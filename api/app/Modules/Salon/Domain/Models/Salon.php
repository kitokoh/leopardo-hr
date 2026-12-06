<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Le salon (tenant) — une ligne par entreprise.
 *
 * `company_id` EST l'identifiant de tenant (salonId dans la spécification) :
 * toutes les tables métier de la verticale le portent, et le trait
 * `BelongsToCompany` garantit qu'aucune requête ne traverse un tenant.
 *
 * @property int $id
 * @property string $company_id
 * @property string $slug
 * @property string $name
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $description
 * @property string $timezone
 * @property string $currency
 * @property string|null $cover_image_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class Salon extends Model
{
    use BelongsToCompany;

    protected $table = 'salons';

    protected $fillable = [
        'company_id',
        'slug',
        'name',
        'address',
        'phone',
        'email',
        'description',
        'timezone',
        'currency',
        'cover_image_url',
    ];

    protected $casts = [
        'id' => 'integer',
    ];

    /** @return HasMany<SalonService, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(SalonService::class, 'company_id', 'company_id');
    }

    /** @return HasMany<SalonStaffMember, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(SalonStaffMember::class, 'company_id', 'company_id');
    }

    /** @return HasMany<SalonHour, $this> */
    public function hours(): HasMany
    {
        return $this->hasMany(SalonHour::class, 'company_id', 'company_id');
    }
}
