<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Fournisseur du module Retail (BC-17 RETAIL, #10161).
 *
 * L'audit a releve qu'aucune table ne portait l'identite d'un fournisseur :
 * le motif `purchase` existait dans l'enum des mouvements, mais le seul
 * endroit ou ecrire « recu de X » etait le champ `note` libre — non
 * structure, non exploitable pour un historique d'achat.
 *
 * Tenant-scoped (`company_id`), sans FK (conventions migrations tenant §2.6).
 *
 * @property int $id
 * @property string $company_id
 * @property string $name
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $tax_id
 * @property string|null $payment_terms
 * @property string $status
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailSupplier extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_suppliers';

    protected $fillable = [
        'company_id',
        'name',
        'contact_name',
        'contact_phone',
        'email',
        'address',
        'tax_id',
        'payment_terms',
        'status',
        'note',
    ];

    /**
     * Valeurs par defaut alignees sur le schema SQL.
     *
     * Eloquent ne lit JAMAIS les `default()` SQL : juste apres `save()`,
     * l'attribut vaut `null` en memoire tant que la ligne n'a pas ete relue
     * (lecon #8396 — un `$model->status` sur ce `null` faisait un 500).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return HasMany<RetailPurchaseOrder, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(RetailPurchaseOrder::class, 'supplier_id');
    }
}
