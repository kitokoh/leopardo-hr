<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $customer_account_id
 * @property int $invited_by_user_id
 * @property string $email_hash
 * @property string $recipient_email
 * @property string $code_hash
 * @property string $role
 * @property int $attempts
 * @property int $send_count
 * @property Carbon|null $send_window_started_at
 * @property Carbon|null $resend_after
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read VerinoxCustomerAccount|null $account
 */
final class VerinoxCustomerAccountInvitation extends Model
{
    protected $table = 'verinox_customer_account_invitations';

    protected $guarded = ['id'];

    protected $casts = [
        'recipient_email' => 'encrypted',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
        'send_window_started_at' => 'datetime',
        'resend_after' => 'datetime',
    ];

    /** @return BelongsTo<VerinoxCustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(VerinoxCustomerAccount::class, 'customer_account_id');
    }
}
