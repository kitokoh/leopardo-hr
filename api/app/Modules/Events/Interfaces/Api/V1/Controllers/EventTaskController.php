<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTask;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreTaskRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateTaskRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Checklist de production d'un evenement (#10289).
 *
 * RBAC : `EventPolicy@manageBudget` (meme portee que le budget : c'est le
 * meme travail de preparation).
 *
 * ## `is_done` et `completed_at` sont ecrits ensemble
 *
 * Cocher une tache pose la date, la decocher l'efface. Laisser le client
 * fournir `completed_at` permettrait une tache « terminee » sans date, ou
 * une date dans le futur — deux etats que le tri « terminees cette
 * semaine » ne saurait pas lire.
 */
final class EventTaskController extends Controller
{
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $query = EventTask::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->orderBy('is_done')
            ->orderBy('due_at')
            ->orderBy('position');

        $filter = $request->query('filter');
        if ($filter === 'overdue') {
            $query->where('is_done', false)->whereNotNull('due_at')->where('due_at', '<', now());
        } elseif ($filter === 'open') {
            $query->where('is_done', false);
        } elseif ($filter === 'done') {
            $query->where('is_done', true);
        }

        $tasks = $query->get();

        return response()->json([
            'data' => TaskResource::collection($tasks)->resolve(),
            'summary' => [
                'total' => $tasks->count(),
                'done' => $tasks->where('is_done', true)->count(),
                'overdue' => $tasks->filter(fn (EventTask $t) => $t->isOverdue())->count(),
            ],
        ]);
    }

    public function store(StoreTaskRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $task = EventTask::query()->create([
            ...$request->validated(),
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'is_done' => false,
        ]);

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function update(UpdateTaskRequest $request, Event $event, EventTask $task): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $task);

        $data = $request->validated();

        if (array_key_exists('is_done', $data)) {
            $data['completed_at'] = $data['is_done'] ? ($task->completed_at ?? now()) : null;
        }

        $task->fill($data)->save();

        return (new TaskResource($task->refresh()))->response();
    }

    public function destroy(Request $request, Event $event, EventTask $task): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $task);

        $task->delete();

        return response()->json(['deleted' => true]);
    }

    private function assertBelongsToEvent(Event $event, EventTask $task): void
    {
        if ((int) $task->event_id !== (int) $event->id
            || (string) $task->company_id !== (string) $event->company_id) {
            throw EventException::taskNotFound();
        }
    }
}
