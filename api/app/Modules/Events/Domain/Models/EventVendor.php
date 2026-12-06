<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use App\Modules\Events\Domain\Enums\VendorStatus;
use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Prestataire d'un evenement (verticale EVENTS, #10289).
 *
 * ## Le statut decide de l'engagement budgetaire
 *
 * Un prestataire `prospect` est un devis en discussion : son montant ne
 * compte pas dans le budget engage. `confirmed` engage le montant. C'est
 * `VendorStatus::commitsBudget()` qui porte cette regle, pas le controleur —
 * une regle metier dupliquee dans une vue finit par diverger.
 *
 * @property int $id
 * @property string $company_id
 * @property int $event_id
 * @property string $name
 * @property BudgetCategory $category
 * @property string|null $contact_name
 * @property string|null $phone
 * @property string|null $email
 * @property int $amount_minor
 * @property string $currency
 * @property VendorStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventVendor extends Model
{
    use BelongsToCompany;

    protected $table = 'event_vendors';

    protected $fillable = [
        'company_id',
        'event_id',
        'name',
        'category',
        'contact_name',
        'phone',
        'email',
        'amount_minor',
        'currency',
        'status',
        'notes',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'category' => 'other',
        'amount_minor' => 0,
        'currency' => 'EUR',
        'status' => 'prospect',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => BudgetCategory::class,
            'status' => VendorStatus::class,
            'amount_minor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
