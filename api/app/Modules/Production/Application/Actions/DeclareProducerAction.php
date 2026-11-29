<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionProducerProfile;
use App\Core\Tenant\Domain\Models\EmployeeResourceAssignment;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Un collaborateur se declare producteur (BC-42, issue #10057).
 *
 * ## Deux objets, deux roles
 *
 * - `ProductionProducerProfile` : la DECLARATION d'appartenance a la
 *   fonction (« je suis producteur ») ;
 * - `EmployeeResourceAssignment` : le PERIMETRE (« j'ai acces a l'atelier
 *   Menuiserie au niveau operate »).
 *
 * Les separer permet a un producteur de changer d'atelier sans perdre son
 * statut, et a un responsable de lui retirer un atelier sans le radier de
 * la fonction. Fusionner les deux obligerait a re-declarer la fonction a
 * chaque changement d'affectation.
 *
 * ## Idempotence
 *
 * Se declarer deux fois ne cree pas deux profils : la contrainte d'unicite
 * `(company_id, employee_id)` est en base, et l'action retourne le profil
 * existant. Un double clic sur le bouton mobile ne doit pas echouer.
 */
final class DeclareProducerAction
{

    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}
    public function execute(int $employeeId, ?int $workshopId = null): ProductionProducerProfile
    {
        return $this->transactions->run(function () use ($employeeId, $workshopId): ProductionProducerProfile {
            $profile = ProductionProducerProfile::query()
                ->where('employee_id', $employeeId)
                ->first();

            if (! $profile instanceof ProductionProducerProfile) {
                $profile = new ProductionProducerProfile([
                    'employee_id' => $employeeId,
                    'is_active' => true,
                    'declared_at' => now(),
                ]);

                $profile->save();
            }

            if ($workshopId !== null) {
                $this->grantWorkshopAccess($employeeId, $workshopId);
            }

            return $profile;
        });
    }

    /**
     * Pose (ou renforce) l'acces a un atelier.
     *
     * On ne RETROGRADE jamais un niveau existant : si le collaborateur a
     * deja `manage`, se re-declarer ne doit pas le ramener a `operate`.
     * Une retrogradation est une decision explicite d'un responsable, pas
     * un effet de bord d'une declaration.
     */
    private function grantWorkshopAccess(int $employeeId, int $workshopId): void
    {
        $existing = EmployeeResourceAssignment::query()
            ->where('employee_id', $employeeId)
            ->where('resource_type', 'production_workshop')
            ->where('resource_id', $workshopId)
            ->first();

        if ($existing instanceof EmployeeResourceAssignment) {
            return;
        }

        $assignment = new EmployeeResourceAssignment([
            'employee_id' => $employeeId,
            'resource_type' => 'production_workshop',
            'resource_id' => $workshopId,
            'access_level' => EmployeeResourceAssignment::LEVEL_OPERATE,
        ]);

        // `company_id` est deliberement ABSENT du `$fillable` de
        // `EmployeeResourceAssignment` (#3597) : il se pose depuis le
        // contexte tenant, jamais depuis une charge utile.
        $assignment->company_id = currentCompany()?->id;

        $assignment->save();
    }
}
