<?php

declare(strict_types=1);

namespace App\Http\Middleware\Travel;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Models\TravelCarrier;
use App\Modules\TravelAgency\Domain\Models\TravelCarrierApiKey;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * TRAVEL-807 (#6086) — Authentification des transporteurs (API entrante).
 *
 * Le transporteur présente sa clé API dans le header `X-Partner-Key` ; la
 * clé est hashée (SHA-256, jamais en clair au repos — pattern
 * AuthenticateZktecoDevice #4934) et rattachée à une compagnie + un
 * transporteur. Le scope withinTenant() protège la requête et expose le transporteur via
 * `$request->attributes->get('travel_partner_carrier')`, restaure le
 * search_path en finally (pattern #4787) et journalise les échecs.
 */
class TravelPartnerAuthMiddleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return app(TenantManager::class)->withinSearchPath(
                'shared_tenants,public',
                fn (): Response => $this->authenticate($request, $next),
            );
        } catch (\Throwable $exception) {
            Log::channel('audit')->warning('travel_partner_auth.error', [
                'error' => $exception->getMessage(),
                'ip' => $request->ip(),
            ]);

            return $this->unauthorized('PARTNER_AUTH_FAILED');
        }
    }

    private function authenticate(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Partner-Key', '');

        if ($token === '') {
            return $this->unauthorized('PARTNER_KEY_MISSING');
        }

        /** @var TravelCarrierApiKey|null $apiKey */
        // #9741 — la clé est le SECRET d'authentification : on ne peut pas
        // la chercher « dans le tenant » puisque le tenant est justement ce
        // qu'elle sert à résoudre. `TravelCarrierApiKey` porte
        // `BelongsToCompany`, donc le global scope exigeait un contexte
        // déjà posé et levait `TenantContextMissingException` → 401
        // PARTNER_AUTH_FAILED sur TOUTE synchronisation transporteur.
        // La lecture est donc explicitement non scopée, et le hash
        // SHA-256 (unique) reste le seul critère de sélection.
        $apiKey = TravelCarrierApiKey::query()
            ->crossTenantForSystemTask('carrier authentication: the API key resolves the tenant, so it cannot be read inside a tenant (#9741)')
            ->where('api_key_hash', hash('sha256', $token))
            ->first();

        if (! $apiKey instanceof TravelCarrierApiKey || ! $apiKey->enabled) {
            return $this->unauthorized('INVALID_PARTNER_KEY');
        }

        /** @var Company|null $company */
        $company = Company::query()->whereKey($apiKey->company_id)->first();

        if (! $company instanceof Company || $company->status !== 'active') {
            return $this->unauthorized('PARTNER_COMPANY_UNAVAILABLE');
        }

        /** @var TravelCarrier|null $carrier */
        // #9741 — même raison : le transporteur est résolu APRÈS la clé,
        // donc avant que le contexte tenant ne soit posé.
        $carrier = TravelCarrier::query()
            ->crossTenantForSystemTask('carrier authentication: the carrier is resolved after the key, before the tenant context is set (#9741)')
            ->whereKey($apiKey->carrier_id)
            ->first();

        if (! $carrier instanceof TravelCarrier) {
            return $this->unauthorized('PARTNER_CARRIER_NOT_FOUND');
        }

        return app(TenantManager::class)->withinTenant($company, function () use ($apiKey, $request, $next, $carrier, $company): Response {
            $hadPreviousRequirement = app()->bound('tenant_scope_required');
            $previousRequirement = $hadPreviousRequirement && app('tenant_scope_required') === true;
            app()->instance('tenant_scope_required', true);

            try {
                $apiKey->forceFill(['last_used_at' => now()])->save();
                $request->attributes->set('travel_partner_carrier', $carrier);
                $request->attributes->set('travel_partner_company', $company);

                $response = $next($request);
                if (! $response instanceof Response) {
                    throw new \UnexpectedValueException('Travel partner middleware must return an HTTP response.');
                }

                return $response;
            } finally {
                if (! $hadPreviousRequirement) {
                    app()->forgetInstance('tenant_scope_required');
                } else {
                    app()->instance('tenant_scope_required', $previousRequirement);
                }
            }
        });
    }

    private function unauthorized(string $error): JsonResponse
    {
        return new JsonResponse([
            'error' => $error,
            'message' => $error,
        ], 401);
    }
}
