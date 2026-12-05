<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Unite de mesure et conditionnement du module Retail (BC-17 RETAIL, #10161).
 *
 * `retail_products.unit` etait un `varchar(30)` libre : aucune conversion,
 * aucun conditionnement. Une reception « 1 carton de 12 » se saisissait donc
 * en 12 unites a la main, et rien ne garantissait que deux produits
 * utilisaient le meme vocabulaire.
 *
 * `conversion_factor` exprime le nombre d'unites de BASE contenues dans une
 * unite de ce code (1 carton = 12 pieces -> 12.000). L'unite de base du
 * tenant porte `is_base = true` et un facteur de 1.
 *
 * @property int $id
 * @property string $company_id
 * @property string $code
 * @property string $label
 * @property numeric-string $conversion_factor
 * @property bool $is_base
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class RetailUnit extends Model
{
    use BelongsToCompany;

    protected $table = 'retail_units';

    protected $fillable = [
        'company_id',
        'code',
        'label',
        'conversion_factor',
        'is_base',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'is_base' => false,
        'conversion_factor' => '1.000',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:3',
            'is_base' => 'boolean',
        ];
    }

    /**
     * Convertit une quantite exprimee dans cette unite vers l'unite de base.
     *
     * Garde fail-closed : un facteur nul ou negatif (donnee corrompue) ne
     * convertit rien — on retourne la quantite inchangee plutot que de
     * multiplier par zero et d'effacer un stock.
     */
    public function toBaseQuantity(float $quantity): float
    {
        $factor = (float) $this->conversion_factor;

        if ($factor <= 0.0) {
            return $quantity;
        }

        return round($quantity * $factor, 3);
    }
}
