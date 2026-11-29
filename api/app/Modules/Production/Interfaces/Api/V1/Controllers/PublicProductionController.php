<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Production\Application\Actions\CreateOrderRequestAction;
use App\Modules\Production\Domain\Enums\OrderRequestSource;
use App\Modules\Production\Domain\Support\ProductionFeatures;
use App\Shared\Services\PublicCommerce\PublicTenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API PUBLIQUE des commandes sur mesure (BC-42, issue #10053).
 *
 * ## Le canal « espace grand public »
 *
 * Un client final commande un bien qui n'est pas en stock, depuis une page
 * publique du tenant. Il n'a pas de compte : la route est sans auth, sous
 * `throttle:shop-public`.
 *
 * ## Les gardes, et pourquoi elles sont toutes necessaires
 *
 * 1. **Tenant par slug** : `PublicTenantResolver::companyBySlug()` verifie
 *    que la societe existe, n'est ni suspendue ni expiree, et que le flag
 *    `production` est actif. Toute condition manquante -> **404 uniforme**.
 *    Un 403 revelerait l'existence du tenant ; un 404 ne dit rien.
 * 2. **Honeypot** : un champ cache que seuls les robots remplissent. S'il
 *    est rempli, on repond 201 sans rien creer — le robot croit avoir
 *    reussi, l'atelier ne recoit rien.
 * 3. **Plafond de quantite** : la validation borne a 100000, comme la
 *    surface collaborateur. Une quantite absurde ferait exploser le calcul
 *    de besoins matiere.
 *
 * ## Ce que la surface publique ne peut PAS faire
 *
 * Elle ne cree PAS d'ordre de production. La demande reste en `received` :
 * le decoupage est une decision interne. Sinon n'importe qui ouvrirait une
 * fabrication dans l'atelier.
 *
 * ## Ce qu'elle ne renvoie PAS
 *
 * Ni `company_id`, ni identifiant interne d'ordre, ni liste des autres
 * demandes. Seulement la reference de suivi de SA demande.
 */
final class PublicProductionController extends Controller
{
    public function __construct(
        private readonly PublicTenantResolver $publicTenantResolver,
        private readonly CreateOrderRequestAction $createRequest,
    ) {}

    /**
     * Depose une demande de commande sur mesure.
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        $company = $this->publicTenantResolver->companyBySlug($slug, ProductionFeatures::PRODUCTION);

        // Honeypot : champ invisible pour un humain, rempli par les robots.
        // On repond 201 sans rien creer pour ne pas leur apprendre la regle.
        if ($request->filled('website')) {
            return new JsonResponse([
                'data' => ['reference' => null, 'status' => 'received'],
            ], 201);
        }

        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'min:1'],
            'product_label' => ['required', 'string', 'max:190'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'customer_name' => ['required', 'string', 'max:190'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'delivery_address' => ['nullable', 'string', 'max:2000'],
            'delivery_city' => ['nullable', 'string', 'max:120'],
            'delivery_type' => ['nullable', 'string', 'in:parcel,order,food,grocery,medication,document'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $orderRequest = $this->publicTenantResolver->withinTenant(
            $company,
            fn () => $this->createRequest->execute(
                OrderRequestSource::PUBLIC_SPACE,
                $validated,
                $request->header('Idempotency-Key'),
                null,
            ),
        );

        return new JsonResponse([
            'data' => [
                'reference' => $orderRequest->reference,
                'status' => $orderRequest->status,
            ],
        ], 201);
    }

    /**
     * Suit une demande par sa reference.
     *
     * On ne renvoie que le statut et le libelle produit : pas de nom du
     * client, pas de telephone, pas d'identifiant interne. La reference est
     * le seul secret — elle est aleatoire (voir `ProductionReference`), donc
     * non enumerable.
     */
    public function show(string $slug, string $reference): JsonResponse
    {
        $company = $this->publicTenantResolver->companyBySlug($slug, ProductionFeatures::PRODUCTION);

        $orderRequest = $this->publicTenantResolver->withinTenant(
            $company,
            fn () => \App\Modules\Production\Domain\Models\ProductionOrderRequest::query()
                ->where('reference', $reference)
                ->first(),
        );

        if ($orderRequest === null) {
            abort(404);
        }

        return new JsonResponse([
            'data' => [
                'reference' => $orderRequest->reference,
                'product_label' => $orderRequest->product_label,
                'quantity' => (float) $orderRequest->quantity,
                'status' => $orderRequest->status,
            ],
        ]);
    }
}
