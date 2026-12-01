<?php

declare(strict_types=1);

namespace App\Modules\Trade\Interfaces\Api\V1\Controllers;

use App\Modules\Trade\Application\Actions\CreateShipmentAction;
use App\Modules\Trade\Application\Actions\TransitionShipmentAction;
use App\Modules\Trade\Domain\Enums\TradeShipmentStatus;
use App\Modules\Trade\Domain\Exceptions\InvalidTradeStateTransitionException;
use App\Modules\Trade\Domain\Models\TradeOrder;
use App\Modules\Trade\Domain\Models\TradeShipment;
use App\Modules\Trade\Interfaces\Api\V1\Requests\ShipmentStoreRequest;
use App\Modules\Trade\Interfaces\Api\V1\Requests\ShipmentTransitionRequest;
use App\Modules\Trade\Interfaces\Api\V1\Resources\TradeShipmentResource;
use App\Shared\Enums\ApiError;
use Illuminate\Http\JsonResponse;

/**
 * Expeditions Trade — BC-36 TRADE, TRADE-004/#8479.
 *
 * ## Le trou que ce controleur ferme
 *
 * `trade_shipments` existait depuis #8479 : table, modele, factory, ressource,
 * machine a etats, et meme `TradeOrderStatus::allowsShipment()`. Mais **aucune
 * route ne servait la ressource** — une expedition ne pouvait etre ni creee ni
 * avancee. Le suivi de livraison B2B, c'est-a-dire la partie « jusqu'a la
 * livraison et son suivi » du besoin, n'existait donc pas.
 *
 * ## Ce que le controleur ne fait pas
 *
 * Il ne decide d'aucune transition : le verdict reste a
 * `TradeShipmentStateMachine`. Il ne fabrique pas de position GPS ni d'ETA :
 * `tracking_reference` et `eta` sont ce que l'utilisateur a SAISI.
 */
final class TradeShipmentController
{
    public function __construct(
        private readonly CreateShipmentAction $createShipment,
        private readonly TransitionShipmentAction $transitionShipment,
    ) {}

    /**
     * GET /trade/orders/{order}/shipments — expeditions d'une commande.
     */
    public function index(TradeOrder $order): JsonResponse
    {
        $shipments = $order->shipments()->orderByDesc('id')->get();

        return new JsonResponse([
            'data' => TradeShipmentResource::collection($shipments)->resolve(),
        ]);
    }

    /**
     * POST /trade/orders/{order}/shipments — cree une expedition.
     */
    public function store(ShipmentStoreRequest $request, TradeOrder $order): JsonResponse
    {
        /** @var array{mode: string, carrier_name?: string|null, tracking_reference?: string|null, origin?: string|null, destination?: string|null, eta?: string|null, notes?: string|null} $payload */
        $payload = $request->validated();

        try {
            $shipment = $this->createShipment->execute(
                $order,
                $payload,
                $request->user()?->getKey() !== null ? (int) $request->user()->getKey() : null,
            );
        } catch (InvalidTradeStateTransitionException $exception) {
            return ApiError::INVALID_STATUS_TRANSITION->response([
                'from' => $exception->from,
                'to' => $exception->to,
            ]);
        }

        return new JsonResponse(['data' => TradeShipmentResource::make($shipment)->resolve()], 201);
    }

    /**
     * GET /trade/shipments/{shipment} — detail d'une expedition.
     */
    public function show(TradeShipment $shipment): JsonResponse
    {
        return new JsonResponse(['data' => TradeShipmentResource::make($shipment)->resolve()]);
    }

    /**
     * POST /trade/shipments/{shipment}/transition — avance l'expedition.
     */
    public function transition(ShipmentTransitionRequest $request, TradeShipment $shipment): JsonResponse
    {
        /** @var string $target */
        $target = $request->validated('status');

        try {
            $updated = $this->transitionShipment->execute(
                $shipment,
                TradeShipmentStatus::from($target),
                $request->user()?->getKey() !== null ? (int) $request->user()->getKey() : null,
            );
        } catch (InvalidTradeStateTransitionException $exception) {
            return ApiError::INVALID_STATUS_TRANSITION->response([
                'from' => $exception->from,
                'to' => $exception->to,
            ]);
        }

        return new JsonResponse(['data' => TradeShipmentResource::make($updated)->resolve()]);
    }
}
