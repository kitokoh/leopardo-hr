<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Application\Actions;

use App\Modules\RestaurantManager\Application\Services\BillCalculator;
use App\Modules\RestaurantManager\Domain\Enums\OrderItemStatus;
use App\Modules\RestaurantManager\Domain\Enums\OrderSource;
use App\Modules\RestaurantManager\Domain\Enums\OrderStatus;
use App\Modules\RestaurantManager\Domain\Enums\RestaurantRecordStatus;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantDeliveryZone;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderItem;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTaxRate;
use App\Modules\RestaurantManager\Infrastructure\Services\RestaurantOutboxPublisher;
use App\Shared\Services\PublicCommerce\IdempotentGuestWrite;
use App\Shared\Services\PublicCommerce\TrackingSecretService;
use Illuminate\Database\ConnectionInterface;

/**
 * RESTO-805 (#6226) — Création d'une commande en ligne publique.
 *
 * Variante de `CreateOrderAction` SANS acteur authentifié : le tenant est
 * résolu par le jeton de boutique (middleware `restaurant.public.shop`),
 * `currentCompany()` est donc posé — le scope BelongsToCompany s'applique.
 *
 * Invariants (mêmes que le POS) :
 * - aucun montant accepté depuis le client : prix unitaire + TVA serveur,
 *   totaux recalculés par `BillCalculator` (source de vérité unique) ;
 * - produit actif, disponible et servi par la branche de la commande ;
 * - idempotence : une même `idempotency_key` renvoie la commande existante ;
 * - `source = online` (nouveau cas OrderSource), notification cuisine par
 *   événement outbox `restaurant.order.created.v1` (consommé par la file
 *   cuisine / notifications).
 */
final class CreateOnlineOrderAction
{
    public function __construct(
        private readonly BillCalculator $calculator,
        private readonly RestaurantOutboxPublisher $outbox,
        private readonly IdempotentGuestWrite $guestWrites,
        private readonly TrackingSecretService $trackingSecrets,
        private readonly ConnectionInterface $db,
    ) {}

    /**
     * @param  array{
     *     branch_id: int,
     *     order_type?: string,
     *     items: array<int, array{product_id: int, quantity: float|string}>,
     *     customer_name?: string|null,
     *     customer_phone?: string|null,
     *     note_redacted?: string|null,
     *     delivery_address?: string|null,
     *     delivery_instructions?: string|null,
     *     delivery_zone_id?: int|null,
     *     idempotency_key?: string|null
     * }  $data
     */
    public function execute(array $data): RestaurantOrder
    {
        $company = currentCompany();
        $companyId = $company->id;

        /** @var RestaurantOrder $order */
        $order = $this->guestWrites->replay(
            findExisting: function () use ($companyId, $data): ?RestaurantOrder {
                if (! isset($data['idempotency_key']) || $data['idempotency_key'] === '') {
                    return null;
                }

                /** @var RestaurantOrder|null $existing */
                $existing = RestaurantOrder::query()
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $data['idempotency_key'])
                    ->first();

                return $existing;
            },
            create: fn (): RestaurantOrder => $this->createOrder($companyId, $data),
        )['result'];

        return $order;
    }

    /**
     * Création effective (rejeu idempotent : uniquement quand la clé est
     * inédite — course 23505 relue côté gagnant par le socle). BOS-050
     * (#8208, tranche 7) : chaque commande invitée émet un secret de suivi
     * — hash persisté, clair exposé transitoirement sur
     * `RestaurantOrder::$trackingSecretPlain` (présenté une fois).
     *
     * @param  array{
     *     branch_id: int,
     *     order_type?: string,
     *     items: array<int, array{product_id: int, quantity: float|string}>,
     *     customer_name?: string|null,
     *     customer_phone?: string|null,
     *     note_redacted?: string|null,
     *     delivery_address?: string|null,
     *     delivery_instructions?: string|null,
     *     delivery_zone_id?: int|null,
     *     idempotency_key?: string|null
     * }  $data
     */
    private function createOrder(string $companyId, array $data): RestaurantOrder
    {
        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::query()
            ->where('company_id', $companyId)
            ->findOrFail($data['branch_id']);

        $orderType = $data['order_type'] ?? 'takeaway';

        // #10219 — la zone de livraison est résolue AVANT la transaction : une
        // zone d'une autre branche ou inactive doit être refusée en 422, jamais
        // silencieusement ignorée (le total serait alors faux).
        $zone = $this->resolveDeliveryZone($companyId, $branch, $orderType, $data);

        $secret = $this->trackingSecrets->generate();

        $order = $this->db->transaction(function () use ($companyId, $branch, $orderType, $data, $secret, $zone): RestaurantOrder {
            /** @var RestaurantOrder $order */
            $order = RestaurantOrder::query()->create([
                'company_id' => $companyId,
                'branch_id' => $branch->id,
                'pos_session_id' => null,
                'order_type' => $orderType,
                'table_id' => null,
                'zone_id' => $zone?->id,
                'covers' => null,
                'customer_contact_id' => null,
                'status' => OrderStatus::DRAFT->value,
                'currency' => $branch->currency ?: 'DZD',
                'source' => OrderSource::ONLINE->value,
                'note_redacted' => $data['note_redacted'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'delivery_fee_minor' => $zone->fee_minor ?? 0,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'version' => 1,
            ]);

            // Hors $fillable : le hash n'est jamais mass-assigné.
            $order->forceFill(['tracking_secret_hash' => $secret['hash']])->save();

            $lineIndex = 0;
            foreach ($data['items'] as $line) {
                $product = RestaurantProduct::query()
                    ->where('company_id', $companyId)
                    ->where('status', RestaurantRecordStatus::ACTIVE->value)
                    ->where('is_available', true)
                    ->find($line['product_id']);

                if (! $product instanceof RestaurantProduct) {
                    abort(422, __('restaurant.public_shop.product_unavailable'));
                }

                if ($product->branch_id !== null && $product->branch_id !== $branch->id) {
                    abort(422, __('restaurant.public_shop.product_not_served'));
                }

                if ($order->currency !== ($product->currency ?: $order->currency)) {
                    abort(422, __('restaurant.public_shop.currency_mismatch'));
                }

                $quantity = (float) $line['quantity'];
                if ($quantity <= 0) {
                    abort(422, __('restaurant.public_shop.quantity_invalid'));
                }

                $lineTotal = (int) round($product->price_minor * $quantity);
                $taxMinor = $this->taxMinorFor($product, $lineTotal, $companyId);

                RestaurantOrderItem::query()->create([
                    'company_id' => $companyId,
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'menu_id' => null,
                    'quantity' => $quantity,
                    'unit_price_minor' => $product->price_minor,
                    'line_total_minor' => $lineTotal,
                    'tax_rate_id' => $product->tax_rate_id,
                    'tax_minor' => $taxMinor,
                    'status' => OrderItemStatus::ACTIVE->value,
                    'line_index' => $lineIndex++,
                ]);
            }

            if ($lineIndex === 0) {
                abort(422, __('restaurant.public_shop.empty_order'));
            }

            $order->load('items');
            $totals = $this->calculator->calculate($order);
            // #10219 — le minimum de commande de la zone se vérifie sur le
            // sous-total SERVEUR (jamais sur un montant client), une fois les
            // lignes posées.
            if ($zone instanceof RestaurantDeliveryZone
                && $zone->min_order_minor !== null
                && $totals['subtotal_minor'] < (int) $zone->min_order_minor) {
                abort(422, __('restaurant.public_shop.delivery_minimum_not_reached'));
            }

            // Même workflow que le pipeline RESTO-805 routé
            // (RestaurantPublicOrderService::createOrder) : une commande en
            // ligne soumise par le client passe en `open` (payable / visible
            // cuisine) dès que les totaux serveur sont posés.
            $order->forceFill([
                'subtotal_minor' => $totals['subtotal_minor'],
                'tax_minor' => $totals['tax_minor'],
                'delivery_fee_minor' => $totals['delivery_fee_minor'],
                'discount_minor' => $totals['discount_minor'],
                'total_minor' => $totals['total_minor'],
                'status' => OrderStatus::OPEN->value,
            ])->save();

            return $order;
        });

        // Notification cuisine/service : commande en ligne arrivée.
        $this->outbox->publish($companyId, 'restaurant.order.created.v1', [
            'order_id' => $order->id,
            'reference' => $order->reference,
            'source' => OrderSource::ONLINE->value,
            'total_minor' => $order->total_minor,
            'currency' => $order->currency,
            'branch_id' => $order->branch_id,
        ]);

        $order->trackingSecretPlain = $secret['plain'];

        return $order;
    }

    /**
     * #10219 — Zone de livraison de la commande publique.
     *
     * - hors livraison : aucune zone, aucun frais (une commande à emporter ne
     *   doit jamais porter de frais de livraison) ;
     * - livraison : la zone est OBLIGATOIRE et doit appartenir à la branche et
     *   être active — sinon 422 explicite, jamais un total silencieusement faux.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveDeliveryZone(
        string $companyId,
        RestaurantBranch $branch,
        string $orderType,
        array $data,
    ): ?RestaurantDeliveryZone {
        if ($orderType !== 'delivery') {
            return null;
        }

        $zoneId = $data['delivery_zone_id'] ?? null;

        if ($zoneId === null) {
            abort(422, __('restaurant.public_shop.delivery_zone_required'));
        }

        $zone = RestaurantDeliveryZone::query()
            ->where('company_id', $companyId)
            ->where('branch_id', $branch->id)
            ->where('status', RestaurantRecordStatus::ACTIVE->value)
            ->find($zoneId);

        if (! $zone instanceof RestaurantDeliveryZone) {
            abort(422, __('restaurant.public_shop.delivery_zone_invalid'));
        }

        return $zone;
    }

    /**
     * TVA serveur : line_total × rate_bps / 10 000 (taux du produit) —
     * miroir exact de `AddOrderItemAction::taxMinorFor()`.
     */
    private function taxMinorFor(RestaurantProduct $product, int $lineTotal, string $companyId): ?int
    {
        if ($product->tax_rate_id === null) {
            return null;
        }

        $rate = RestaurantTaxRate::query()
            ->where('company_id', $companyId)
            ->find($product->tax_rate_id);

        if (! $rate instanceof RestaurantTaxRate) {
            return null;
        }

        return (int) round($lineTotal * $rate->rate_bps / 10000);
    }
}
