<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Traits;

use App\Core\Feature\Infrastructure\Services\FeatureFlag;
use App\Modules\SalonManager\Domain\Exceptions\SalonSolutionInactiveException;
use Illuminate\Database\Eloquent\Model;

/**
 * Gardes communes des contrôleurs API SalonManager — SALON-001.
 *
 * - `assertSolutionActive()` : feature flag `salonmanager` fail-closed
 *   (403 SALON_SOLUTION_INACTIVE si le tenant n'a pas activé la solution).
 * - `assertSameTenant()` : ressource d'un autre tenant → 404 (isolation
 *   fail-closed, aucune fuite cross-tenant).
 */
trait ChecksSalonSolution
{
    private function assertSolutionActive(): void
    {
        if (! FeatureFlag::enabled('salonmanager', currentCompany())) {
            throw new SalonSolutionInactiveException;
        }
    }

    /**
     * Tenant de l'acteur, garanti non nul.
     *
     * `Employee::$company_id` est `string|null` (un employé peut exister hors
     * tenant). Toute opération SalonManager est tenant-scoped : un acteur sans
     * tenant n'a aucun périmètre légitime, on refuse en 403 plutôt que de
     * propager un `null` dans les services (qui attendent `string`).
     */
    private function requireCompanyId(): string
    {
        $companyId = (string) currentCompany()->getKey();

        if ($companyId === '') {
            abort(403, 'SALON_TENANT_REQUIRED');
        }

        return $companyId;
    }

    private function assertSameTenant(Model $model, ?string $companyId): void
    {
        if ($companyId === null || $model->getAttribute('company_id') !== $companyId) {
            abort(404);
        }
    }
}
