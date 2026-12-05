<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Salon\Domain\Access\SalonAccess;
use App\Modules\Salon\Domain\Models\SalonHour;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffInvite;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Domain\Models\SalonTimeOff;
use App\Modules\Salon\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Référentiel du salon — prestations, équipe, invitations, horaires, congés.
 *
 * RBAC : prestations = owner + staff ; équipe / invitations / horaires /
 * congés = owner uniquement (réglages du salon).
 */
class SalonSettingsController extends Controller
{
    use ChecksSalonSolution;

    // ── Prestations ────────────────────────────────────────────────────────

    public function services(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $services = SalonService::query()
            ->where('company_id', $actor->company_id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $services->map(fn (SalonService $service): array => $this->servicePayload($service))->values(),
        ]);
    }

    public function storeService(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $validated = $this->validateService($request);

        /** @var SalonService $service */
        $service = SalonService::query()->create(array_merge($validated, [
            'company_id' => $actor->company_id,
        ]));

        return response()->json(['data' => $this->servicePayload($service)], 201);
    }

    public function updateService(Request $request, int $service): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        /** @var SalonService $model */
        $model = SalonService::query()->where('company_id', $actor->company_id)->findOrFail($service);
        $model->update($this->validateService($request));

        return response()->json(['data' => $this->servicePayload($model->refresh())]);
    }

    public function destroyService(Request $request, int $service): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        /** @var SalonService $model */
        $model = SalonService::query()->where('company_id', $actor->company_id)->findOrFail($service);
        // Désactivation plutôt que suppression : l'historique des rendez-vous
        // référence la prestation.
        $model->update(['active' => false]);

        return response()->json(['data' => ['id' => $model->id, 'active' => false]]);
    }

    // ── Équipe ─────────────────────────────────────────────────────────────

    public function staff(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $members = SalonStaffMember::query()
            ->where('company_id', $actor->company_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $members->map(fn (SalonStaffMember $member): array => $this->staffPayload($member))->values(),
        ]);
    }

    public function storeStaff(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'title' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'max:16'],
            'active' => ['nullable', 'boolean'],
        ]);

        /** @var SalonStaffMember $member */
        $member = SalonStaffMember::query()->create(array_merge($validated, [
            'company_id' => $actor->company_id,
            'active' => $validated['active'] ?? true,
        ]));

        return response()->json(['data' => $this->staffPayload($member)], 201);
    }

    public function updateStaff(Request $request, int $staff): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'title' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'max:16'],
            'active' => ['nullable', 'boolean'],
        ]);

        /** @var SalonStaffMember $member */
        $member = SalonStaffMember::query()->where('company_id', $actor->company_id)->findOrFail($staff);
        $member->update($validated);

        return response()->json(['data' => $this->staffPayload($member->refresh())]);
    }

    public function destroyStaff(Request $request, int $staff): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        /** @var SalonStaffMember $member */
        $member = SalonStaffMember::query()->where('company_id', $actor->company_id)->findOrFail($staff);
        $member->update(['active' => false]);

        return response()->json(['data' => ['id' => $member->id, 'active' => false]]);
    }

    // ── Invitations ────────────────────────────────────────────────────────

    public function invites(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $invites = SalonStaffInvite::query()
            ->where('company_id', $actor->company_id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $invites->map(fn (SalonStaffInvite $invite): array => [
                'id' => $invite->id,
                'email' => $invite->email,
                'name' => $invite->name,
                'role' => $invite->role,
                'accepted_at' => $invite->accepted_at?->toIso8601String(),
                'created_at' => $invite->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function storeInvite(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:160'],
            'name' => ['required', 'string', 'max:160'],
        ]);

        /** @var SalonStaffInvite $invite */
        $invite = SalonStaffInvite::query()->updateOrCreate(
            ['company_id' => $actor->company_id, 'email' => strtolower((string) $validated['email'])],
            ['name' => $validated['name'], 'role' => 'staff']
        );

        return response()->json([
            'data' => [
                'id' => $invite->id,
                'email' => $invite->email,
                'name' => $invite->name,
                'role' => $invite->role,
                'accepted_at' => $invite->accepted_at?->toIso8601String(),
            ],
            // Aucun e-mail n'est envoyé : l'invitation est un enregistrement.
            'notice' => 'Invitation enregistrée. Aucun e-mail n’est envoyé : la personne devient coiffeuse en s’inscrivant avec cette adresse.',
        ], 201);
    }

    public function destroyInvite(Request $request, int $invite): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        SalonStaffInvite::query()->where('company_id', $actor->company_id)->findOrFail($invite)->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    // ── Horaires ───────────────────────────────────────────────────────────

    public function hours(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $hours = SalonHour::query()
            ->where('company_id', $actor->company_id)
            ->orderBy('weekday')
            ->get();

        return response()->json([
            'data' => $hours->map(fn (SalonHour $hour): array => [
                'weekday' => $hour->weekday,
                'open_min' => $hour->open_min,
                'close_min' => $hour->close_min,
                'closed' => $hour->closed,
            ])->values(),
        ]);
    }

    /**
     * Remplace la semaine d'ouverture (7 lignes, une par jour).
     */
    public function updateHours(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.open_min' => ['required', 'integer', 'between:0,1439'],
            'hours.*.close_min' => ['required', 'integer', 'between:1,1440'],
            'hours.*.closed' => ['required', 'boolean'],
        ]);

        foreach ($validated['hours'] as $row) {
            if (! $row['closed'] && $row['close_min'] <= $row['open_min']) {
                return response()->json([
                    'error' => 'L’heure de fermeture doit être postérieure à l’heure d’ouverture.',
                    'code' => 'SALON_INVALID_HOURS',
                ], 422);
            }

            SalonHour::query()->updateOrCreate(
                ['company_id' => $actor->company_id, 'weekday' => (int) $row['weekday']],
                [
                    'open_min' => (int) $row['open_min'],
                    'close_min' => (int) $row['close_min'],
                    'closed' => (bool) $row['closed'],
                ]
            );
        }

        return $this->hours($request);
    }

    // ── Congés ─────────────────────────────────────────────────────────────

    public function timeOff(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertTeamMember($actor);

        $rows = SalonTimeOff::query()
            ->where('company_id', $actor->company_id)
            ->where('end_at', '>=', Carbon::now()->subDays(30))
            ->orderBy('start_at')
            ->get();

        return response()->json([
            'data' => $rows->map(fn (SalonTimeOff $row): array => [
                'id' => $row->id,
                'staff_id' => $row->staff_id,
                'start_at' => $row->start_at->toIso8601String(),
                'end_at' => $row->end_at->toIso8601String(),
                'reason' => $row->reason,
            ])->values(),
        ]);
    }

    public function storeTimeOff(Request $request): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        $validated = $request->validate([
            'staff_id' => ['nullable', 'integer'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'reason' => ['nullable', 'string', 'max:160'],
        ]);

        if (isset($validated['staff_id'])) {
            SalonStaffMember::query()
                ->where('company_id', $actor->company_id)
                ->findOrFail((int) $validated['staff_id']);
        }

        /** @var SalonTimeOff $row */
        $row = SalonTimeOff::query()->create([
            'company_id' => $actor->company_id,
            'staff_id' => $validated['staff_id'] ?? null,
            'start_at' => Carbon::parse((string) $validated['start_at']),
            'end_at' => Carbon::parse((string) $validated['end_at']),
            'reason' => $validated['reason'] ?? null,
        ]);

        return response()->json([
            'data' => [
                'id' => $row->id,
                'staff_id' => $row->staff_id,
                'start_at' => $row->start_at->toIso8601String(),
                'end_at' => $row->end_at->toIso8601String(),
                'reason' => $row->reason,
            ],
        ], 201);
    }

    public function destroyTimeOff(Request $request, int $timeOff): JsonResponse
    {
        $this->assertSolutionActive();
        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertOwner($actor);

        SalonTimeOff::query()->where('company_id', $actor->company_id)->findOrFail($timeOff)->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function assertTeamMember(Employee $actor): void
    {
        if (! SalonAccess::managesSalon($actor)) {
            abort(403);
        }
    }

    private function assertOwner(Employee $actor): void
    {
        if (! SalonAccess::isOwner($actor)) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_min' => ['required', 'integer', 'between:5,480'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
            'active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function servicePayload(SalonService $service): array
    {
        return [
            'id' => $service->id,
            'name' => $service->name,
            'description' => $service->description,
            'duration_min' => $service->duration_min,
            'price_cents' => $service->price_cents,
            'active' => $service->active,
            'sort_order' => $service->sort_order,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function staffPayload(SalonStaffMember $member): array
    {
        return [
            'id' => $member->id,
            'name' => $member->name,
            'title' => $member->title,
            'bio' => $member->bio,
            'color' => $member->color,
            'active' => $member->active,
            'user_id' => $member->user_id,
        ];
    }
}
