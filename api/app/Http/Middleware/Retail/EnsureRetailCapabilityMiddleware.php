<?php

declare(strict_types=1);

namespace App\Http\Middleware\Retail;

use App\Modules\Retail\Domain\Support\RetailFeatures;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate d'une **capacite** Retail (#10163).
 *
 * Le middleware de groupe `module.retail` verifie qu'au moins une capacite est
 * ouverte ; celui-ci verifie qu'une capacite precise l'est. Il permet a un
 * tenant de n'activer que `retail.stock` : ses routes de stock repondent, ses
 * routes de caisse et de boutique en ligne repondent 403.
 *
 * Utilisation : `->middleware('module.retail.cap:retail.stock')`.
 *
 * Placé APRES `tenant` (company resolue) et APRES `module.retail` (au moins
 * une capacite ouverte) : un tenant sans aucun flag Retail est rejete plus
 * tot, avec le message generique du module.
 */
class EnsureRetailCapabilityMiddleware
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        $company = app()->bound('current_company') ? currentCompany() : null;

        if ($company === null) {
            return new JsonResponse([
                'error' => 'COMPANY_NOT_FOUND',
                'message' => 'COMPANY_NOT_FOUND',
            ], 403);
        }

        if (! RetailFeatures::enabled($company, $capability)) {
            return new JsonResponse([
                'error' => 'FEATURE_NOT_ENABLED',
                'message' => 'Your plan does not include this Retail capability.',
                'capability' => $capability,
            ], 403);
        }

        return $next($request);
    }
}
