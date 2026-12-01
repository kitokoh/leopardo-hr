<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Services;

use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Shared\Contracts\Inventory\StockAvailabilityContract;

/**
 * Implementation Retail du contrat de stock partage (BC-17, #10052).
 *
 * C'est le module PROPRIETAIRE du stock qui implemente le contrat — pas le
 * consommateur. Production ne connait que
 * `App\Shared\Contracts\Inventory\StockAvailabilityContract` ; ce fichier
 * est le seul endroit qui sait que la reponse vient de `RetailStockLevel`.
 *
 * ## Pourquoi une somme et pas une lecture par emplacement
 *
 * La question posee est « peut-on servir cette commande ? », pas « ou est
 * la marchandise ? ». Un produit peut etre reparti sur trois emplacements
 * et couvrir la commande au total : repondre non parce qu'aucun
 * emplacement ne suffit seul serait faux. Le choix de l'emplacement de
 * sortie appartient a Retail, pas a Production.
 *
 * ## Le scope tenant
 *
 * `RetailStockLevel` porte `BelongsToCompany` : la requete est deja
 * restreinte au tenant courant par le scope global. On n'ajoute donc AUCUN
 * filtre `company_id` a la main — le faire en plus serait redondant, et le
 * faire a la place du scope serait une fuite (lecon #3727).
 */
final class RetailStockAvailabilityProvider implements StockAvailabilityContract
{
    public function availableQuantityForProduct(int $productId): float
    {
        $total = RetailStockLevel::query()
            ->where('product_id', $productId)
            ->sum('quantity');

        return round((float) $total, 3);
    }
}
