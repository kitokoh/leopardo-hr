<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Lookup public des webhooks CRM (issue #5725).
 *
 * Vit dans le schéma `public` (hors tenant) : les webhooks fournisseur sont
 * reçus sans session, la table mappe provider_key → tenant avant traitement.
 *
 * @property string $id
 * @property string $company_id
 * @property string $channel_id
 * @property string $provider
 * @property string $provider_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class CrmWebhookChannelLookup extends Model
{
    // EXCEPTION TENANT-SCOPE (#7999) : Annuaire public des canaux. Le webhook doit résoudre le tenant avant toute ouverture de contexte.

    use HasUuids;

    protected $table = 'public.crm_webhook_channel_lookup';

    // #7646 — allowlist explicite. `company_id` reste volontairement
    // assignable ICI (exception justifiée) : table `public` hors tenant,
    // sans BelongsToCompany — le mapping provider_key → tenant est écrit
    // côté serveur (CrmWebhookLookupService::upsert) depuis le canal
    // propriétaire, jamais depuis un payload utilisateur.
    protected $fillable = [
        'company_id',
        'channel_id',
        'provider',
        'provider_key',
    ];
}
