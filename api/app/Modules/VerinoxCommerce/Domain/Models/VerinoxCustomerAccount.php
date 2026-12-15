<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $display_name
 * @property string|null $legal_name
 * @property string $status
 * @property string $default_currency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $active_members_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, VerinoxCustomerAccountMember> $members
 */
final class VerinoxCustomerAccount extends Model
{
    use HasUuids;

    protected $table = 'verinox_customer_accounts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    /** @return HasMany<VerinoxCustomerAccountMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(VerinoxCustomerAccountMember::class, 'customer_account_id');
    }
}
