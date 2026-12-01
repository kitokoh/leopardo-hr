<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * BC-42 PRODUCTION (#10056) — une production est validee et peut partir en
 * livraison.
 *
 * ## Pourquoi un evenement PARTAGE et pas un evenement du module
 *
 * Le module Production ne doit pas dependre de Delivery : si demain la
 * livraison est assuree par un transporteur externe, ou pas du tout (retrait
 * sur place), Production ne doit pas changer. Il publie un FAIT ; qui s'y
 * interesse s'y abonne.
 *
 * L'evenement vit dans `App\Events` (hors module) et ne porte que des
 * SCALAIRES, exactement comme `RetailOnlineOrderConfirmed` (#7811) : c'est ce
 * qui permet a Delivery de l'ecouter sans importer une classe du module
 * Production — la garde `check-module-isolation.sh` refuse tout import
 * croise, et la matrice BC ne declare que BC-42 -> BC-26 (contrat
 * d'evenement, pas acces de donnees).
 *
 * Il ne porte PAS le modele Eloquent : un abonne qui recevrait le modele
 * pourrait le modifier, et l'evenement deviendrait un chemin d'ecriture
 * cache.
 *
 * ## Les champs de livraison
 *
 * `deliveryAddress` / `deliveryCity` / `deliveryType` viennent de la demande
 * de commande. Ils sont nullables : une commande retiree sur place n'a pas
 * d'adresse, et le listener ne fabrique alors aucune livraison.
 */
class ProductionReleased
{
    use Dispatchable;

    public function __construct(
        public string $companyId,
        public int $workOrderId,
        public string $reference,
        public ?int $productId,
        public string $productLabel,
        public float $quantity,
        public ?string $customerName,
        public ?string $customerPhone,
        public ?string $deliveryAddress,
        public ?string $deliveryCity,
        public string $deliveryType,
        public ?string $releasedAt,
    ) {}
}
