<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Models\SalonOpeningHour;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\StoreSalonOpeningHourRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Horaires & disponibilités — SALON-001.
 *
 * Deux niveaux : horaires du SALON (`staff_id = null`) et dérogations par
 * collaborateur. La lecture est ouverte à tout membre, l'écriture réservée à
 * la direction (les horaires déterminent ce que le public peut réserver).
 */
class SalonOpeningHourController extends Controller
{
    use ChecksSalonSolution;

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('viewAny', SalonOpeningHour::class);

        $query = SalonOpeningHour::query()->where('company_id', $actor->company_id);

        if ($request->filled('staff_id')) {
            $query->where('staff_id', (int) $request->input('staff_id'));
        } elseif ($request->boolean('salon_only')) {
            $query->whereNull('staff_id');
        }

        $hours = $query->orderBy('weekday')->get();

        return response()->json([
            'data' => $hours->map(fn (SalonOpeningHour $hour): array => $this->payload($hour))->all(),
        ]);
    }

    public function store(StoreSalonOpeningHourRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->authorize('create', SalonOpeningHour::class);

        $staffId = $request->filled('staff_id') ? (int) $request->input('staff_id') : null;

        // Un seul horaire par (jour, collaborateur) : on met à jour la ligne
        // existante plutôt que d'en empiler une seconde, qui rendrait le
        // calcul de disponibilité ambigu.
        /** @var SalonOpeningHour $hour */
        $hour = SalonOpeningHour::query()->updateOrCreate(
            [
                'company_id' => $actor->company_id,
                'weekday' => (int) $request->input('weekday'),
                'staff_id' => $staffId,
            ],
            [
                'is_closed' => $request->boolean('is_closed'),
                'opens_at' => $request->boolean('is_closed') ? null : $request->input('opens_at'),
                'closes_at' => $request->boolean('is_closed') ? null : $request->input('closes_at'),
            ]
        );

        return response()->json(['data' => $this->payload($hour)], 201);
    }

    public function destroy(Request $request, SalonOpeningHour $hour): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $this->assertSameTenant($hour, $actor->company_id);
        $this->authorize('delete', $hour);

        $hour->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonOpeningHour $hour): array
    {
        return [
            'id' => $hour->id,
            'weekday' => $hour->weekday,
            'staff_id' => $hour->staff_id,
            'is_closed' => $hour->is_closed,
            'opens_at' => $hour->opens_at,
            'closes_at' => $hour->closes_at,
        ];
    }
}
