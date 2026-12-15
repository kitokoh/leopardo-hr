<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use App\Core\Auth\Domain\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $customer_account_id
 * @property int $user_id
 * @property string $role
 * @property string $status
 * @property Carbon|null $joined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read VerinoxCustomerAccount|null $account
 * @property-read User|null $user
 */
final class VerinoxCustomerAccountMember extends Model
{
    protected $table = 'verinox_customer_account_members';

    protected $guarded = ['id'];

    protected $casts = ['joined_at' => 'datetime'];

    /** @return BelongsTo<VerinoxCustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(VerinoxCustomerAccount::class, 'customer_account_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
