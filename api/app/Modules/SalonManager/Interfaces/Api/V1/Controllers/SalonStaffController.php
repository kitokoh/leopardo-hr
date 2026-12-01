<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Exceptions\SalonResourceInUseException;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonStaff;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\StoreSalonStaffRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\UpdateSalonStaffRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Équipe du salon — SALON-001.
 *
 * RBAC (SalonStaffPolicy) : lecture pour tout membre, écriture réservée à la
 * direction. Un collaborateur qui a de l'agenda n'est jamais supprimé : il est
 * désactivé (`active = false`), sinon ses rendez-vous passés perdraient leur
 * titulaire.
 */
class SalonStaffController extends Controller
{
    use ChecksSalonSolution;

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', SalonStaff::class);

        $query = SalonStaff::query()->where('company_id', $actor->company_id);

        if ($request->boolean('active_only')) {
            $query->where('active', true);
        }

        $staff = $query->orderBy('display_name')->get();

        return response()->json([
            'data' => $staff->map(fn (SalonStaff $member): array => $this->payload($member))->all(),
        ]);
    }

    public function store(StoreSalonStaffRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', SalonStaff::class);

        /** @var SalonStaff $member */
        $member = SalonStaff::query()->create([
            'company_id' => $actor->company_id,
            'employee_id' => $request->input('employee_id'),
            'display_name' => (string) $request->input('display_name'),
            'role' => (string) $request->input('role'),
            'color' => $request->input('color'),
            'phone' => $request->input('phone'),
            'active' => $request->boolean('active', true),
        ]);

        return response()->json(['data' => $this->payload($member)], 201);
    }

    public function show(Request $request, SalonStaff $staff): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($staff, $actor->company_id);
        $this->authorize('view', $staff);

        return response()->json(['data' => $this->payload($staff)]);
    }

    public function update(UpdateSalonStaffRequest $request, SalonStaff $staff): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($staff, $actor->company_id);
        $this->authorize('update', $staff);

        $staff->fill($request->only([
            'employee_id', 'display_name', 'role', 'color', 'phone', 'active',
        ]));
        $staff->save();

        return response()->json(['data' => $this->payload($staff->refresh())]);
    }

    public function destroy(Request $request, SalonStaff $staff): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($staff, $actor->company_id);
        $this->authorize('delete', $staff);

        $inUse = SalonAppointment::query()
            ->where('company_id', $actor->company_id)
            ->where('staff_id', $staff->id)
            ->exists();

        if ($inUse) {
            throw new SalonResourceInUseException;
        }

        $staff->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonStaff $member): array
    {
        return [
            'id' => $member->id,
            'employee_id' => $member->employee_id,
            'display_name' => $member->display_name,
            'role' => $member->role,
            'color' => $member->color,
            'phone' => $member->phone,
            'active' => $member->active,
        ];
    }
}
