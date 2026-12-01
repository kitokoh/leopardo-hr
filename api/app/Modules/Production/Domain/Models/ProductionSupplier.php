<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Fournisseur de matiere du module Production (BC-42, issue #10055).
 *
 * Pourquoi un referentiel PROPRE et pas une reutilisation de
 * `restaurant_suppliers` / `pharmacy_suppliers` : chaque bounded context
 * tient son referentiel. Une FK vers la table d'un autre BC serait un
 * couplage que `check-bounded-context-dependencies.sh` refuse, et surtout
 * elle ferait qu'une modification du referentiel restaurant casserait
 * l'atelier. Un fournisseur de tissu n'est pas un fournisseur de tomates,
 * meme quand c'est la meme entreprise.
 *
 * @property int $id
 * @property string $company_id
 * @property string $name
 * @property string|null $contact_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $notes
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionSupplier extends Model
{
    use BelongsToCompany;

    protected $table = 'production_suppliers';

    protected $fillable = [
        'company_id',
        'name',
        'contact_name',
        'phone',
        'email',
        'address',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
