<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Http\Middleware;

use App\Modules\Production\Domain\Support\ProductionFeatures;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate de la verticale PRODUCTION (BC-42).
 *
 * Exige que la company courante ait le feature flag `production` actif.
 * Place APRES le middleware `tenant` (company deja resolue).
 *
 * ## Kill switch operationnel
 *
 * Desactiver le flag coupe immediatement la gestion, sans toucher aux
 * donnees : un ordre en cours reste en base, il redevient visible quand le
 * flag revient. C'est ce qu'on veut d'un interrupteur — pas une suppression.
 *
 * ## La surface publique n'emprunte PAS ce middleware
 *
 * Elle applique ses propres gardes fail-closed (resolution du tenant par
 * slug, 404 uniforme si le flag est coupe). Un 403 sur une surface publique
 * revelerait l'existence du tenant ; un 404 ne dit rien.
 *
 * ## Pourquoi le middleware vit dans le module
 *
 * Tout `use App\Modules\X\` depuis `app/Http` est un couplage croise refuse
 * par la garde #5584. Les gates `module.*` nouvelles se declarent donc dans
 * leur module proprietaire (#8059).
 */
class EnsureProductionModuleMiddleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $company = app()->bound('current_company') ? currentCompany() : null;

        if ($company === null) {
            return new JsonResponse([
                'error' => 'COMPANY_NOT_FOUND',
                'message' => 'COMPANY_NOT_FOUND',
            ], 403);
        }

        if (! $company->hasFeature(ProductionFeatures::PRODUCTION)) {
            return new JsonResponse([
                'error' => 'FEATURE_NOT_ENABLED',
                'message' => 'Your plan does not include the Production module.',
            ], 403);
        }

        return $next($request);
    }
}
