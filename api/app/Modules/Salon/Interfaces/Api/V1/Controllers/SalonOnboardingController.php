<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\Salon\Domain\Models\Salon;
use App\Modules\Salon\Domain\Models\SalonProfile;
use App\Modules\Salon\Domain\Models\SalonStaffInvite;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Interfaces\Api\V1\Requests\JoinSalonRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Rattachement d'un compte à un salon — issue #10238 (attribution des rôles).
 *
 * Règles (spécification §1) :
 *   - le PREMIER compte rattaché au salon devient `owner` ;
 *   - une personne dont l'e-mail figure dans les invitations d'équipe
 *     devient `staff` (et une fiche coiffeur lui est rattachée) ;
 *   - tout autre compte devient `client`.
 *
 * Aucun e-mail n'est envoyé : l'invitation est un enregistrement en base,
 * et le rattachement se fait à l'inscription avec la même adresse.
 */
class SalonOnboardingController extends Controller
{
    public function join(JoinSalonRequest $request, string $slug): JsonResponse
    {
        /** @var Salon|null $salon */
        // #7960 : resolution par slug public, hors contexte tenant.
        $salon = Salon::query()
            ->crossTenantForSystemTask('salon onboarding : resolution du salon par slug public (#10238)')
            ->where('slug', $slug)
            ->first();

        if ($salon === null) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user('user_api');

        $validated = $request->validated();

        $fullName = $validated['full_name'] ?? trim($actor->first_name.' '.$actor->last_name);

        $profile = DB::transaction(function () use ($salon, $actor, $fullName, $validated): SalonProfile {
            /** @var SalonProfile|null $existing */
            $existing = SalonProfile::query()
                ->where('company_id', $salon->company_id)
                ->where('user_type', SalonProfile::USER_TYPE_USER)
                ->where('user_id', $actor->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $hasOwner = SalonProfile::query()
                ->where('company_id', $salon->company_id)
                ->where('role', SalonProfile::ROLE_OWNER)
                ->exists();

            /** @var SalonStaffInvite|null $invite */
            $invite = SalonStaffInvite::query()
                ->where('company_id', $salon->company_id)
                ->where('email', strtolower((string) $actor->email))
                ->first();

            $role = match (true) {
                ! $hasOwner => SalonProfile::ROLE_OWNER,
                $invite !== null => SalonProfile::ROLE_STAFF,
                default => SalonProfile::ROLE_CLIENT,
            };

            /** @var SalonProfile $profile */
            $profile = SalonProfile::query()->create([
                'company_id' => $salon->company_id,
                'user_id' => $actor->id,
                'user_type' => SalonProfile::USER_TYPE_USER,
                'role' => $role,
                'full_name' => $fullName,
                'phone' => $validated['phone'] ?? $actor->phone,
            ]);

            if ($role === SalonProfile::ROLE_STAFF) {
                $invite?->update(['accepted_at' => now()]);

                // Rattache la fiche coiffeur existante (même nom) ou en crée une.
                $member = SalonStaffMember::query()
                    ->where('company_id', $salon->company_id)
                    ->whereNull('user_id')
                    ->where('name', $fullName)
                    ->first();

                if ($member !== null) {
                    $member->update(['user_id' => $actor->id]);
                } else {
                    SalonStaffMember::query()->create([
                        'company_id' => $salon->company_id,
                        'user_id' => $actor->id,
                        'name' => $fullName,
                        'title' => 'Coiffeur',
                        'active' => true,
                    ]);
                }
            }

            return $profile;
        });

        return response()->json([
            'data' => [
                'salon' => ['slug' => $salon->slug, 'name' => $salon->name],
                'role' => $profile->role,
                'full_name' => $profile->full_name,
            ],
        ], 201);
    }
}
