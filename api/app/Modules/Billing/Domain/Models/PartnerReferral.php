<?php

declare(strict_types=1);

namespace App\Modules\Billing\Domain\Models;

use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $partner_id
 * @property string $company_id
 * @property Carbon $referred_at
 * @property array|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<static>
 */
class PartnerReferral extends Model
{
    // EXCEPTION TENANT-SCOPE (#7999) : Parrainages de la plateforme agrégés par partenaire pour plusieurs sociétés.

    // Issue #7711 (exceptions BelongsToCompany) — PAS de trait : parrainage
    // Growth PLATEFORME (table public). company_id désigne la société
    // PARRAINÉE ; le flux (attribution au signup, calcul de commission,
    // dashboard partenaire multi-sociétés) est cross-tenant par nature.

    protected $fillable = [
        'partner_id',
        'company_id',
        'referred_at',
        'metadata',
    ];

    protected $casts = [
        'referred_at' => 'datetime',
        'metadata' => 'array',
    ];

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
