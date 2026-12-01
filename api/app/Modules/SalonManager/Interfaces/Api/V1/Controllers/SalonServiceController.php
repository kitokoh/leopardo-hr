<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Exceptions\SalonResourceInUseException;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonService;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\StoreSalonServiceRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\UpdateSalonServiceRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Prestations & tarifs — SALON-001.
 *
 * RBAC (SalonServicePolicy) : lecture pour tout membre du salon, écriture
 * réservée à la direction. Une prestation qui a de l'activité n'est jamais
 * supprimée : elle est désactivée (`active = false`), sinon l'historique des
 * rendez-vous perdrait sa référence tarifaire.
 */
class SalonServiceController extends Controller
{
    use ChecksSalonSolution;

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', SalonService::class);

        $query = SalonService::query()->where('company_id', $actor->company_id);

        if ($request->filled('category')) {
            $query->where('category', (string) $request->input('category'));
        }

        if ($request->boolean('active_only')) {
            $query->where('active', true);
        }

        $services = $query->orderBy('category')->orderBy('name')->get();

        return response()->json([
            'data' => $services->map(fn (SalonService $service): array => $this->payload($service))->all(),
        ]);
    }

    public function store(StoreSalonServiceRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', SalonService::class);

        /** @var SalonService $service */
        $service = SalonService::query()->create([
            'company_id' => $actor->company_id,
            'code' => (string) $request->input('code'),
            'name' => (string) $request->input('name'),
            'category' => (string) $request->input('category'),
            'duration_minutes' => (int) $request->input('duration_minutes'),
            'buffer_minutes' => (int) $request->input('buffer_minutes', 0),
            'price' => $request->input('price'),
            'currency' => (string) $request->input('currency', 'EUR'),
            'description' => $request->input('description'),
            'active' => $request->boolean('active', true),
        ]);

        return response()->json(['data' => $this->payload($service)], 201);
    }

    public function show(Request $request, SalonService $service): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($service, $actor->company_id);
        $this->authorize('view', $service);

        return response()->json(['data' => $this->payload($service)]);
    }

    public function update(UpdateSalonServiceRequest $request, SalonService $service): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($service, $actor->company_id);
        $this->authorize('update', $service);

        $service->fill($request->only([
            'code', 'name', 'category', 'duration_minutes', 'buffer_minutes',
            'price', 'currency', 'description', 'active',
        ]));
        $service->save();

        return response()->json(['data' => $this->payload($service->refresh())]);
    }

    public function destroy(Request $request, SalonService $service): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($service, $actor->company_id);
        $this->authorize('delete', $service);

        // Une prestation déjà planifiée ne se supprime pas : l'historique des
        // rendez-vous la référence. On la désactive.
        $inUse = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->where('service_id', $service->id)
            ->exists();

        if ($inUse) {
            throw new SalonResourceInUseException;
        }

        $service->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonService $service): array
    {
        return [
            'id' => $service->id,
            'code' => $service->code,
            'name' => $service->name,
            'category' => $service->category,
            'duration_minutes' => $service->duration_minutes,
            'buffer_minutes' => $service->buffer_minutes,
            'blocked_minutes' => $service->blockedMinutes(),
            'price' => $service->price,
            'currency' => $service->currency,
            'description' => $service->description,
            'active' => $service->active,
        ];
    }
}
