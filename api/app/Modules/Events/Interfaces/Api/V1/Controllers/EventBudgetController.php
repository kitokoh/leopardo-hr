<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventBudgetLine;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreBudgetLineRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateBudgetLineRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\BudgetLineResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Budget d'un evenement (#10289).
 *
 * RBAC : `EventPolicy@manageBudget`.
 *
 * La reponse porte toujours les TOTAUX : un budget dont on doit additionner
 * les lignes a la main n'aide pas a decider. Les totaux sont calcules en
 * centimes entiers, jamais en flottants.
 */
final class EventBudgetController extends Controller
{
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $lines = EventBudgetLine::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->orderBy('category')
            ->orderBy('id')
            ->get();

        $planned = (int) $lines->sum('planned_minor');
        $actual = (int) $lines->sum('actual_minor');
        $revenue = $event->revenueMinor();

        $byCategory = $lines
            ->groupBy(fn (EventBudgetLine $line) => $line->category->value)
            ->map(fn ($group, string $category): array => [
                'category' => $category,
                'label' => $group->first()?->category->label() ?? $category,
                'planned_minor' => (int) $group->sum('planned_minor'),
                'actual_minor' => (int) $group->sum('actual_minor'),
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => BudgetLineResource::collection($lines)->resolve(),
            'totals' => [
                'planned_minor' => $planned,
                'actual_minor' => $actual,
                'variance_minor' => $planned - $actual,
                'revenue_minor' => $revenue,
                'margin_minor' => $revenue - $actual,
                'currency' => $event->currency,
                'by_category' => $byCategory,
            ],
        ]);
    }

    public function store(StoreBudgetLineRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $line = EventBudgetLine::query()->create([
            ...$request->validated(),
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'currency' => $request->validated()['currency'] ?? $event->currency,
        ]);

        return (new BudgetLineResource($line))->response()->setStatusCode(201);
    }

    public function update(UpdateBudgetLineRequest $request, Event $event, EventBudgetLine $budgetLine): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $budgetLine);

        $budgetLine->fill($request->validated())->save();

        return (new BudgetLineResource($budgetLine->refresh()))->response();
    }

    public function destroy(Request $request, Event $event, EventBudgetLine $budgetLine): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $budgetLine);

        $budgetLine->delete();

        return response()->json(['deleted' => true]);
    }

    private function assertBelongsToEvent(Event $event, EventBudgetLine $line): void
    {
        if ((int) $line->event_id !== (int) $event->id
            || (string) $line->company_id !== (string) $event->company_id) {
            throw EventException::budgetLineNotFound();
        }
    }
}
