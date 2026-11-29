<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Services;

use App\Modules\Production\Domain\ValueObjects\AvailabilityVerdict;
use App\Shared\Contracts\Inventory\StockAvailabilityContract;

/**
 * Decide si une ligne de commande part du stock ou ouvre une production
 * (BC-42, issue #10052).
 *
 * ## La regle, en une phrase
 *
 * Si le stock produit fini couvre la quantite demandee, on sert depuis le
 * stock ; sinon on fabrique — et si la matiere manque aussi, on fabrique
 * en commandant d'abord.
 *
 * ## Ce que ce service ne fait PAS
 *
 * Il ne calcule PAS les besoins matiere : il ne connait pas la gamme. Le
 * calcul des besoins appartient a `MaterialRequirementPlanner`, appele au
 * moment du decoupage, quand on sait enfin ce qu'on fabrique. Melanger les
 * deux ici obligerait a charger la gamme pour repondre a une question qui
 * n'en a pas besoin (et a echouer sur une commande servie depuis le stock).
 *
 * Le service recoit donc les penuries DEJA calculees, s'il y en a. C'est
 * une inversion de dependance volontaire : le verdict reste une fonction
 * pure de ses entrees, testable sans base.
 */
final class ProductionAvailabilityService
{
    public function __construct(private readonly StockAvailabilityContract $stock) {}

    /**
     * @param  list<array{material: string, required: float, available: float, shortfall: float, unit: string}>  $shortages
     */
    public function assess(int $productId, float $quantityRequested, array $shortages = []): AvailabilityVerdict
    {
        $onHand = $this->stock->availableQuantityForProduct($productId);

        if ($onHand >= $quantityRequested && $quantityRequested > 0) {
            return AvailabilityVerdict::available($onHand, $quantityRequested);
        }

        return AvailabilityVerdict::makeToOrder($onHand, $quantityRequested, $shortages);
    }
}
