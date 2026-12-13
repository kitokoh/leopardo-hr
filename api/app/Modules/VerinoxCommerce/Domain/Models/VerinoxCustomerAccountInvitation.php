<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function account(): BelongsTo
    {
        return $this->belongsTo(VerinoxCustomerAccount::class, 'customer_account_id');
    }
}
