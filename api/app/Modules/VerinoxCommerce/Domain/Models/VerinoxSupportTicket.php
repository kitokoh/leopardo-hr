<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Domain\Models;

use App\Core\Auth\Domain\Models\User;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $customer_account_id
 * @property int $created_by_user_id
 * @property int|null $assigned_super_admin_id
 * @property string $subject
 * @property string $category
 * @property string $status
 * @property string $priority
 * @property Carbon|null $last_message_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $messages_count
 * @property-read VerinoxCustomerAccount|null $account
 * @property-read User|null $creator
 * @property-read SuperAdmin|null $assignee
 * @property-read Collection<int, VerinoxSupportMessage> $messages
 */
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

    /** @return BelongsTo<VerinoxCustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(VerinoxCustomerAccount::class, 'customer_account_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<SuperAdmin, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'assigned_super_admin_id');
    }

    /** @return HasMany<VerinoxSupportMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(VerinoxSupportMessage::class, 'ticket_id')->orderBy('id');
    }
}
