<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Annuaire public des evenements (verticale EVENTS, schema PUBLIC,
 * cross-tenant) — #10287.
 *
 * slug court -> (company_id, event_id) : permet le lien partageable
 * (`/evenements/{slug}`) alors que la donnee metier vit dans le schema
 * tenant. Ecrit a la publication, retire a la depublication et a
 * l'archivage (un brouillon n'a pas d'entree -> 404 public
 * anti-enumeration).
 *
 * EXCEPTION TENANT-SCOPE canonique (#7999, liste
 * dev-hub/governance/tenant-scope-exceptions.json) : annuaire plateforme de
 * resolution — `company_id` y est un pointeur de routage, pas une cle
 * d'isolation ; BelongsToCompany est donc inapplicable.
 *
 * @property int $id
 * @property string $slug
 * @property string $company_id
 * @property int $event_id
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class EventPublicLink extends Model
{
    protected $table = 'event_public_links';

    protected $fillable = [
        'slug',
        'company_id',
        'event_id',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'published',
    ];
}
