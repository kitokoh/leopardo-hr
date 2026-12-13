<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class VerinoxSupportMessage extends Model
{
    public $timestamps = false;

    protected $table = 'verinox_support_messages';

    protected $guarded = ['id'];

    // Support text can include personal/account details; keep it encrypted at rest.
    protected $casts = ['created_at' => 'datetime', 'body' => 'encrypted'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(VerinoxSupportTicket::class, 'ticket_id');
    }
}
