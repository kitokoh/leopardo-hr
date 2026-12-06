<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Traits;

use App\Core\Feature\Infrastructure\Services\FeatureFlag;
use App\Modules\Salon\Domain\Exceptions\SalonSolutionInactiveException;
use App\Modules\Salon\Infrastructure\Context\SalonCompanyContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Gardes communes des contrôleurs API Salon.
 *
 * - `assertSolutionActive()` : feature flag `salon` fail-closed (403 si le
 *   tenant n'a pas activé la solution).
 * - `assertSameTenant()` : ressource d'un autre tenant → 404 (aucune fuite).
 */
trait ChecksSalonSolution
{
    private function assertSolutionActive(): void
    {
        if (! FeatureFlag::enabled('salon', app(SalonCompanyContext::class)->current())) {
            throw new SalonSolutionInactiveException;
        }
    }

    private function assertSameTenant(Model $model, ?string $companyId): void
    {
        if ($companyId === null || $model->getAttribute('company_id') !== $companyId) {
            abort(404);
        }
    }
}
