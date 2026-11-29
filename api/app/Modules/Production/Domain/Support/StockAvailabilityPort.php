<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Support;

use App\Shared\Contracts\Inventory\StockAvailabilityContract;

/**
 * Port de lecture du stock produit fini (BC-42, issue #10052).
 *
 * Le module Production a besoin de savoir « combien en avons-nous ? » pour
 * decider entre servir depuis le stock et fabriquer. Il ne doit PAS pour
 * autant importer les modeles de Retail : ce serait un couplage de code
 * entre deux bounded contexts, que la garde `check-module-isolation.sh`
 * refuse (#5584).
 *
 * ## Pourquoi ce port etendu d'un contrat partage
 *
 * Le contrat vit dans `App\Shared\Contracts\Inventory` : c'est lui que
 * Production importe, et c'est lui que Retail implemente
 * (`RetailStockAvailabilityProvider`). Ce port local n'ajoute rien — il
 * existe pour que le code de Production parle un langage de Production
 * (`StockAvailabilityPort`) tout en restant, structurellement, le contrat
 * partage. Si demain le contrat gagne une methode, ce port la gagne aussi
 * sans qu'on touche aux actions.
 *
 * Le port est volontairement etroit : une seule methode, une quantite.
 * Un port large (« donne-moi le stock, les mouvements, les couts ») ferait
 * rentrer Retail dans Production par la porte de derriere.
 */
interface StockAvailabilityPort extends StockAvailabilityContract
{
}
