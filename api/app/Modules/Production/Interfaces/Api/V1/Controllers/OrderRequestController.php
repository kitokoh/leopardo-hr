<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Production\Application\Actions\CreateOrderRequestAction;
use App\Modules\Production\Application\Actions\CreateWorkOrderAction;
use App\Modules\Production\Application\Services\ProductionAvailabilityService;
use App\Modules\Production\Domain\Enums\OrderRequestSource;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;
use App\Modules\Production\Interfaces\Api\V1\Requests\StoreOrderRequestRequest;
use App\Modules\Production\Interfaces\Api\V1\Requests\StoreWorkOrderRequest;
use App\Modules\Production\Interfaces\Api\V1\Resources\ProductionWorkOrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Commandes sur mesure (BC-42, issues #10052 et #10053).
 *
 * ## Deux routes, deux regimes de confiance
 *
 * - `POST /production/order-requests` : collaborateur authentifie et
 *   habilite (`production.orders.create`). Il peut enchainer sur le
 *   decoupage.
 * - `POST /public/production/order-requests` : surface grand public, non
 *   authentifiee, servie par `PublicProductionController` — pas ici.
 *
 * ## La verification de disponibilite est une route a part
 *
 * `GET /production/availability` repond « faut-il fabriquer ? » AVANT de
 * creer quoi que ce soit. La fusionner avec la creation obligerait a creer
 * une demande pour savoir si on peut la servir — et laisserait des demandes
 * orphelines a chaque consultation.
 */
final class OrderRequestController extends Controller
{
    public function __construct(
        private readonly CreateOrderRequestAction $createRequest,
        private readonly CreateWorkOrderAction $createWorkOrder,
        private readonly ProductionAvailabilityService $availability,
    ) {}

    /**
     * Verifie la disponibilite d'un produit avant de commander.
     *
     * Le verdict porte son motif : le client affiche « a fabriquer, il
     * manque 3 m de tissu » plutot qu'un simple « indisponible ».
     */
    public function availability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ]);

        $verdict = $this->availability->assess(
            (int) $validated['product_id'],
            (float) $validated['quantity'],
        );

        return new JsonResponse(['data' => $verdict->toArray()]);
    }

    /**
     * Cree une demande de commande saisie par un collaborateur.
     *
     * `create_work_order` permet d'enchainer directement sur le decoupage :
     * c'est le cas normal d'un collaborateur qui prend une commande au
     * comptoir. Sans ce drapeau, la demande reste en `received` et attend
     * un decoupage ulterieur.
     */
    public function store(StoreOrderRequestRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', ProductionOrderRequest::class)) {
            throw ProductionException::roleRequired('production.orders.create');
        }

        /** @var array{product_id?: int|null, product_label: string, quantity: float, customer_name?: string|null, customer_phone?: string|null, customer_email?: string|null, notes?: string|null} $payload */
        $payload = $request->validated();

        $orderRequest = $this->createRequest->execute(
            OrderRequestSource::STAFF,
            $payload,
            $request->header('Idempotency-Key'),
            $actor->id,
        );

        $workOrder = null;

        if ($request->boolean('create_work_order')) {
            $workOrder = $this->createWorkOrder->execute(
                $orderRequest,
                [],
                $request->integer('workshop_id') ?: null,
                $request->input('due_at'),
                $actor->id,
            );
        }

        return new JsonResponse([
            'data' => [
                'order_request' => [
                    'id' => $orderRequest->id,
                    'reference' => $orderRequest->reference,
                    'status' => $orderRequest->status,
                    'source' => $orderRequest->source->value,
                ],
                'work_order' => $workOrder !== null
                    ? (new ProductionWorkOrderResource($workOrder))->resolve()
                    : null,
            ],
        ], 201);
    }

    /**
     * Decoupe une demande existante en ordre de production.
     */
    public function createWorkOrder(StoreWorkOrderRequest $request, int $orderRequestId): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', ProductionOrderRequest::class)) {
            throw ProductionException::roleRequired('production.work_orders.manage');
        }

        $orderRequest = ProductionOrderRequest::query()->find($orderRequestId);

        if (! $orderRequest instanceof ProductionOrderRequest) {
            throw ProductionException::orderRequestNotFound();
        }

        $workOrder = $this->createWorkOrder->execute(
            $orderRequest,
            $request->input('bill_of_materials', []),
            $request->integer('workshop_id') ?: null,
            $request->input('due_at'),
            $actor->id,
        );

        $workOrder->load(['tasks', 'materialRequirements']);

        return new JsonResponse([
            'data' => (new ProductionWorkOrderResource($workOrder))->resolve(),
        ], 201);
    }
}
