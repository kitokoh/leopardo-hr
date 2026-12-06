<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * #10217 (RESTO-PUB-01) - Allergene declare sur un produit.
 *
 * `allergen_code` appartient au referentiel figé `RestaurantAllergen` ;
 * `presence` vaut `contains` (l'allergene entre dans la recette) ou
 * `may_contain` (traces / contamination croisee possible).
 */
class RestaurantProductAllergen extends Model
{
    use BelongsToCompany;

    public const PRESENCE_CONTAINS = 'contains';

    public const PRESENCE_MAY_CONTAIN = 'may_contain';

    protected $table = 'restaurant_product_allergens';

    protected $fillable = [
        'company_id',
        'product_id',
        'allergen_code',
        'presence',
    ];

    /**
     * Valeurs par defaut alignees sur le schema SQL (Eloquent ne lit jamais
     * les `default()` SQL, cf. #8396).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'presence' => self::PRESENCE_CONTAINS,
    ];

    /**
     * @return BelongsTo<RestaurantProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(RestaurantProduct::class, 'product_id');
    }
}
