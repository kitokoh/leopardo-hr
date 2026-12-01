<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Production\Application\Actions\AddProductionTaskAction;
use App\Modules\Production\Application\Actions\AssignTaskAction;
use App\Modules\Production\Application\Actions\CompleteTaskAction;
use App\Modules\Production\Application\Actions\RecordQualityCheckAction;
use App\Modules\Production\Application\Actions\ReleaseWorkOrderAction;
use App\Modules\Production\Application\Actions\StartWorkOrderAction;
use App\Modules\Production\Domain\Enums\ProductionTaskKind;
use App\Modules\Production\Domain\Enums\QualityCheckResult;
use App\Modules\Production\Domain\Enums\WorkOrderStatus;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionTask;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Interfaces\Api\V1\Requests\AssignTaskRequest;
use App\Modules\Production\Interfaces\Api\V1\Requests\StoreProductionTaskRequest;
use App\Modules\Production\Interfaces\Api\V1\Requests\StoreQualityCheckRequest;
use App\Modules\Production\Interfaces\Api\V1\Resources\ProductionTaskResource;
use App\Modules\Production\Interfaces\Api\V1\Resources\ProductionWorkOrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ordres de production (BC-42, issues #10051, #10054, #10056, #10057).
 *
 * ## `mine` : la route de l'outil mobile
 *
 * `GET /production/work-orders?mine=1` renvoie les ordres ou l'acteur a des
 * taches ouvertes. C'est l'ecran d'accueil du producteur : « qu'est-ce que
 * je dois faire aujourd'hui ? ». Le filtre est applique cote serveur, pas
 * cote client — un client qui filtre lui-meme telecharge tout le tenant.
 *
 * ## Le perimetre est verifie a chaque action
 *
 * Chaque methode charge l'ordre puis appelle la policy. On ne se repose
 * PAS sur le filtre de la liste : un identifiant d'ordre peut arriver par
 * une autre route, un lien partage, ou une requete forgee.
 */
final class WorkOrderController extends Controller
{
    public function __construct(
        private readonly StartWorkOrderAction $start,
        private readonly AddProductionTaskAction $addTask,
        private readonly AssignTaskAction $assignTask,
        private readonly CompleteTaskAction $completeTask,
        private readonly RecordQualityCheckAction $recordQuality,
        private readonly ReleaseWorkOrderAction $release,
    ) {}

    /**
     * Liste les ordres de production du tenant.
     *
     * Filtres : `status`, `workshop_id`, `mine` (mes taches ouvertes).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('viewAny', ProductionWorkOrder::class)) {
            throw ProductionException::roleRequired('production.work_orders.manage');
        }

        $query = ProductionWorkOrder::query()->latest('id');

        $status = $request->query('status');
        if (is_string($status) && WorkOrderStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $workshopId = $request->query('workshop_id');
        if (is_numeric($workshopId)) {
            $query->where('workshop_id', (int) $workshopId);
        }

        if ($request->boolean('mine')) {
            $query->whereHas('tasks', function ($q) use ($actor): void {
                $q->where('assigned_employee_id', $actor->id)
                    ->whereIn('status', ['todo', 'in_progress', 'blocked']);
            });
        }

        $orders = $query
            ->with(['tasks', 'materialRequirements'])
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));

        return ProductionWorkOrderResource::collection($orders)->response();
    }

    public function show(Request $request, int $workOrderId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('view', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }

        $workOrder->load(['tasks', 'materialRequirements', 'qualityChecks']);

        return new JsonResponse([
            'data' => (new ProductionWorkOrderResource($workOrder))->resolve(),
        ]);
    }

    /** Demarre la production (refuse si la matiere n'est pas couverte). */
    public function start(Request $request, int $workOrderId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);
        $this->assertCanManage($request, $workOrder);

        $workOrder = $this->start->execute($workOrder);

        return new JsonResponse([
            'data' => (new ProductionWorkOrderResource($workOrder))->resolve(),
        ]);
    }

    /** Ajoute une tache a la gamme. */
    public function storeTask(StoreProductionTaskRequest $request, int $workOrderId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);
        $this->assertCanManage($request, $workOrder);

        $task = $this->addTask->execute(
            $workOrder,
            (string) $request->input('label'),
            ProductionTaskKind::tryFrom((string) $request->input('kind', 'transformation')) ?? ProductionTaskKind::TRANSFORMATION,
            $request->has('is_required') ? $request->boolean('is_required') : true,
            $request->integer('assigned_employee_id') ?: null,
            $request->filled('estimated_hours') ? (float) $request->input('estimated_hours') : null,
            $request->input('due_at'),
        );

        return new JsonResponse([
            'data' => (new ProductionTaskResource($task))->resolve(),
        ], 201);
    }

    /** Affecte une tache a un collaborateur du tenant. */
    public function assignTask(AssignTaskRequest $request, int $workOrderId, int $taskId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);
        $this->assertCanManage($request, $workOrder);

        $validated = $request->validated();

        $task = $this->findTaskOrFail($workOrder, $taskId);
        $task = $this->assignTask->execute($task, (int) $validated['employee_id']);

        return new JsonResponse([
            'data' => (new ProductionTaskResource($task))->resolve(),
        ]);
    }

    /**
     * Termine une tache.
     *
     * Un employe ne termine que ses taches ; un responsable peut terminer
     * n'importe laquelle (necessaire quand un employe est absent).
     */
    public function completeTask(Request $request, int $workOrderId, int $taskId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('view', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }

        $task = $this->findTaskOrFail($workOrder, $taskId);

        $canManageAll = $actor->can('manageTasks', $workOrder)
            && $actor->hasManagerRole('principal', 'rh', 'superviseur');

        $task = $this->completeTask->execute(
            $task,
            (int) $actor->id,
            $canManageAll,
            $request->input('note'),
        );

        return new JsonResponse([
            'data' => (new ProductionTaskResource($task))->resolve(),
        ]);
    }

    /** Enregistre un controle qualite. */
    public function storeQualityCheck(StoreQualityCheckRequest $request, int $workOrderId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('manageTasks', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }

        $check = $this->recordQuality->execute(
            $workOrder,
            QualityCheckResult::from((string) $request->input('result')),
            (float) $request->input('checked_quantity'),
            (float) $request->input('rejected_quantity', 0),
            $request->input('defect_reason'),
            (int) $actor->id,
        );

        return new JsonResponse([
            'data' => [
                'id' => $check->id,
                'result' => $check->result->value,
                'checked_quantity' => (float) $check->checked_quantity,
                'rejected_quantity' => (float) $check->rejected_quantity,
                'work_order_status' => $workOrder->fresh()?->status->value,
            ],
        ], 201);
    }

    /**
     * Valide la sortie de production.
     *
     * Porte bloquante : taches obligatoires terminees ET controle qualite
     * conforme. Reserve au responsable du tenant.
     */
    public function release(Request $request, int $workOrderId): JsonResponse
    {
        $workOrder = $this->findOrFail($workOrderId);

        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('release', $workOrder)) {
            throw ProductionException::roleRequired('production.quality');
        }

        $workOrder = $this->release->execute($workOrder);

        return new JsonResponse([
            'data' => (new ProductionWorkOrderResource($workOrder))->resolve(),
        ]);
    }

    private function findOrFail(int $workOrderId): ProductionWorkOrder
    {
        $workOrder = ProductionWorkOrder::query()->find($workOrderId);

        if (! $workOrder instanceof ProductionWorkOrder) {
            throw ProductionException::workOrderNotFound();
        }

        return $workOrder;
    }

    private function findTaskOrFail(ProductionWorkOrder $workOrder, int $taskId): ProductionTask
    {
        $task = ProductionTask::query()
            ->where('work_order_id', $workOrder->id)
            ->find($taskId);

        if (! $task instanceof ProductionTask) {
            throw ProductionException::taskNotFound();
        }

        return $task;
    }

    private function assertCanManage(Request $request, ProductionWorkOrder $workOrder): void
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('manageTasks', $workOrder)) {
            throw ProductionException::workshopForbidden();
        }
    }
}
