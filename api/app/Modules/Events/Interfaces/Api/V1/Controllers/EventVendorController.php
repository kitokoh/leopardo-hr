<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventVendor;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreVendorRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateVendorRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\VendorResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Prestataires d'un evenement (#10289).
 *
 * RBAC : `EventPolicy@manageBudget`.
 *
 * La reponse distingue le montant ENGAGE (prestataires confirmes) du
 * montant seulement envisage : c'est la seule facon de savoir ce que
 * l'evenement coute vraiment.
 */
final class EventVendorController extends Controller
{
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $vendors = EventVendor::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $committed = (int) $vendors
            ->filter(fn (EventVendor $v) => $v->status->commitsBudget())
            ->sum('amount_minor');

        return response()->json([
            'data' => VendorResource::collection($vendors)->resolve(),
            'totals' => [
                'count' => $vendors->count(),
                'confirmed' => $vendors->filter(fn (EventVendor $v) => $v->status->commitsBudget())->count(),
                'committed_minor' => $committed,
                'currency' => $event->currency,
            ],
        ]);
    }

    public function store(StoreVendorRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $vendor = EventVendor::query()->create([
            ...$request->validated(),
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'currency' => $request->validated()['currency'] ?? $event->currency,
        ]);

        return (new VendorResource($vendor))->response()->setStatusCode(201);
    }

    public function update(UpdateVendorRequest $request, Event $event, EventVendor $vendor): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $vendor);

        $vendor->fill($request->validated())->save();

        return (new VendorResource($vendor->refresh()))->response();
    }

    public function destroy(Request $request, Event $event, EventVendor $vendor): JsonResponse
    {
        $this->authorize('manageBudget', $event);

        $this->assertBelongsToEvent($event, $vendor);

        $vendor->delete();

        return response()->json(['deleted' => true]);
    }

    private function assertBelongsToEvent(Event $event, EventVendor $vendor): void
    {
        if ((int) $vendor->event_id !== (int) $event->id
            || (string) $vendor->company_id !== (string) $event->company_id) {
            throw EventException::vendorNotFound();
        }
    }
}
