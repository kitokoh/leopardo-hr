<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use App\Core\Auth\Domain\Models\User;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class VerinoxSupportTicket extends Model
{
    use HasUuids;

    public const STATUSES = ['open', 'pending', 'resolved', 'closed'];
    public const CATEGORIES = ['general', 'billing', 'domain', 'hosting', 'technical', 'account', 'other'];

    protected $table = 'verinox_support_tickets';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    // Subject and body may contain personal/service details and are not queried.
    protected $casts = ['subject' => 'encrypted', 'last_message_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(VerinoxCustomerAccount::class, 'customer_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'assigned_super_admin_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(VerinoxSupportMessage::class, 'ticket_id')->orderBy('id');
    }
}
