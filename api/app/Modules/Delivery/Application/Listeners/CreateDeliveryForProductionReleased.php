<?php

declare(strict_types=1);

namespace App\Modules\Delivery\Application\Listeners;

use App\Core\Tenant\Domain\Models\Company;
use App\Events\ProductionReleased;
use App\Modules\Delivery\Application\Actions\CreateDeliveryAction;
use App\Modules\Delivery\Domain\Enums\DeliverySource;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * BC-42 -> BC-26 (#10056) — passage de relais production -> livraison.
 *
 * A la validation d'un ordre de production (`ProductionReleased`), cree la
 * livraison BC-26 correspondante. Meme patron que
 * `CreateDeliveryForRetailOnlineOrder` (#7811) :
 *
 *  - integration par EVENEMENT uniquement : payload scalaire, aucun import
 *    du module Production (garde `check-module-isolation.sh`) ;
 *  - gated par le feature flag tenant `delivery` — un tenant sans module
 *    livraison ne recoit AUCUNE ligne ;
 *  - idempotence portee par `CreateDeliveryAction` : unique
 *    (company_id, source=production, source_reference=OF-...) — le rejeu de
 *    l'evenement retourne la livraison existante, zero doublon ;
 *  - FAIL-SOFT : une erreur du handoff est journalisee mais ne casse JAMAIS
 *    la validation qualite (deja committée).
 *
 * ## Ce que le listener ne fait PAS
 *
 * Il ne fabrique pas d'adresse. Une commande retiree sur place n'a pas
 * d'adresse de livraison : dans ce cas il ne cree rien et le dit dans le
 * journal. Inventer une adresse produirait une livraison que personne ne
 * peut executer.
 *
 * Il ne fixe pas non plus le statut de l'ordre de production a `delivered` :
 * c'est le module Production qui constate la livraison, pas Delivery qui
 * ecrit chez lui.
 */
final class CreateDeliveryForProductionReleased
{
    public function __construct(
        private readonly CreateDeliveryAction $createDelivery,
        private readonly LoggerInterface $logger,
    ) {}

    public function handle(ProductionReleased $event): void
    {
        try {
            $company = Company::query()->find($event->companyId);

            if (! $company instanceof Company || ! $company->hasFeature('delivery')) {
                return;
            }

            $dropoffAddress = trim((string) ($event->deliveryAddress ?? ''));

            if ($dropoffAddress === '') {
                // Retrait sur place, ou demande saisie sans adresse : pas de
                // livraison a creer. On trace pour que l'atelier sache
                // pourquoi aucune course n'apparait.
                $this->logger->info('Production released without a delivery address; no delivery created.', [
                    'company_id' => $event->companyId,
                    'work_order_reference' => $event->reference,
                ]);

                return;
            }

            if (($event->deliveryCity ?? '') !== '') {
                $dropoffAddress .= ', '.$event->deliveryCity;
            }

            $this->createDelivery->execute($event->companyId, [
                'source' => DeliverySource::Production->value,
                'source_reference' => $event->reference,
                'type' => $this->deliveryType($event->deliveryType),
                'declared_value_minor' => 0,
                'pickup_contact' => $event->productLabel,
                'dropoff_contact' => (string) ($event->customerName ?? 'Client'),
                'dropoff_phone' => $event->customerPhone,
                'dropoff_address' => $dropoffAddress,
            ]);
        } catch (Throwable $exception) {
            $this->logger->error('Production released delivery handoff failed.', [
                'company_id' => $event->companyId,
                'work_order_reference' => $event->reference,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Ramene le type de livraison demande a la liste fermee de BC-26.
     *
     * La liste de `DeliveryStoreRequest` est `parcel, order, food, grocery,
     * medication, document`. Une valeur inconnue retombe sur `order` : mieux
     * vaut une livraison de type generique qu'aucune livraison du tout.
     */
    private function deliveryType(string $requested): string
    {
        $allowed = ['parcel', 'order', 'food', 'grocery', 'medication', 'document'];

        return in_array($requested, $allowed, true) ? $requested : 'order';
    }
}
