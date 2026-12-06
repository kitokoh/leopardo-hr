<?php

declare(strict_types=1);

namespace App\Http\Middleware\Salon;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate du module Salon (SALON-001, #10238 / #10400).
 *
 * Exige que la company courante ait le feature flag `salon` activé
 * (companies.features.salon = true, mécanisme Core/Feature) — pattern calqué
 * sur EnsureRetailModuleMiddleware (BC-17, #7672) et
 * EnsureCatalogModuleMiddleware (BC-28, #6881).
 *
 * Placé APRÈS le middleware `tenant`, qui a déjà résolu la company courante.
 * Kill switch opérationnel : désactiver le flag → 403 immédiat, sans toucher
 * aux données.
 *
 * Défaut corrigé (#10400) : `routes/modules/salon.php` déclarait son groupe
 * d'équipe avec `ModuleRoutes::tenantModule('salon', …)`, qui n'empile QUE la
 * pile tenant commune — aucun gate de module. Une company sans la verticale
 * Salon pouvait donc appeler `/api/v1/salon/*` et lire l'agenda, les fiches
 * clients et les réglages dès qu'un employé existait. Retail et
 * RestaurantManager, eux, portent bien leur gate.
 */
class EnsureSalonModuleMiddleware
{
    /**
     * @param  Closure(Request): (Response)  $next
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

        if (! $company->hasFeature('salon')) {
            return new JsonResponse([
                'error' => 'FEATURE_NOT_ENABLED',
                'message' => 'Your plan does not include the Salon module.',
            ], 403);
        }

        return $next($request);
    }
}
