<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Models\SalonPublicProfile;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\UpdateSalonPublicProfileRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vitrine publique du salon — SALON-001.
 *
 * Un profil par tenant, créé à la première lecture (désactivé). Deux
 * interrupteurs : `enabled` (visible dans l'annuaire) et `booking_enabled`
 * (réservation en ligne ouverte). Écriture réservée à la direction.
 */
class SalonPublicProfileController extends Controller
{
    use ChecksSalonSolution;

    public function show(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();

        $profile = $this->profileFor($companyId);

        $this->authorize('view', $profile);

        return response()->json(['data' => $this->payload($profile)]);
    }

    public function update(UpdateSalonPublicProfileRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();

        $profile = $this->profileFor($companyId);

        $this->authorize('update', $profile);

        $profile->fill($request->only([
            'enabled', 'booking_enabled', 'public_slug', 'public_name', 'public_city',
            'public_address', 'public_phone', 'public_description',
            'lead_time_minutes', 'max_days_ahead',
        ]));

        $profile->save();

        return response()->json(['data' => $this->payload($profile->refresh())]);
    }

    /**
     * Profil du tenant, créé désactivé à la première lecture.
     */
    private function profileFor(string $companyId): SalonPublicProfile
    {
        /** @var SalonPublicProfile $profile */
        $profile = SalonPublicProfile::query()->firstOrCreate(
            ['company_id' => $companyId],
            [
                'enabled' => false,
                'booking_enabled' => false,
                'lead_time_minutes' => 60,
                'max_days_ahead' => 30,
            ]
        );

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonPublicProfile $profile): array
    {
        return [
            'enabled' => $profile->enabled,
            'booking_enabled' => $profile->booking_enabled,
            'public_slug' => $profile->public_slug,
            'public_name' => $profile->public_name,
            'public_city' => $profile->public_city,
            'public_address' => $profile->public_address,
            'public_phone' => $profile->public_phone,
            'public_description' => $profile->public_description,
            'lead_time_minutes' => $profile->lead_time_minutes,
            'max_days_ahead' => $profile->max_days_ahead,
            'publicly_visible' => $profile->isPubliclyVisible(),
            'public_url' => $profile->isPubliclyVisible() ? '/salons/'.$profile->public_slug : null,
        ];
    }
}
