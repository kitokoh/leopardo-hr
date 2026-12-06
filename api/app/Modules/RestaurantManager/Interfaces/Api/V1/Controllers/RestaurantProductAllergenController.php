<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProductAllergen;
use App\Modules\RestaurantManager\Interfaces\Api\V1\Requests\UpdateRestaurantProductAllergensRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * #10217 (RESTO-PUB-01) — Déclaration des allergènes d'un produit.
 *
 * `PUT /restaurant/products/{restaurantProduct}/allergens`
 * (permission `restaurant.products.manage`).
 *
 * Remplacement intégral et idempotent : la déclaration envoyée devient la
 * déclaration du produit. Le scope `BelongsToCompany` du modèle garantit qu'un
 * produit d'un autre tenant est un 404, jamais une écriture croisée.
 */
class RestaurantProductAllergenController extends Controller
{
    public function update(
        UpdateRestaurantProductAllergensRequest $request,
        RestaurantProduct $restaurantProduct,
    ): JsonResponse {
        /** @var Employee $actor */
        $actor = $request->user();

        // 404 sûr cross-tenant : ne jamais révéler l'existence d'un produit
        // d'une autre société (même convention que RestaurantProductController).
        if ($actor->company_id !== $restaurantProduct->company_id) {
            abort(404);
        }

        // #7599 — écriture ressource-scopée : la déclaration d'allergènes est
        // une modification du produit, donc soumise à `RestaurantProductPolicy::update()`.
        if ($actor->cannot('update', $restaurantProduct)) {
            abort(403);
        }

        /** @var array<int, array{code: string, presence?: string}> $allergens */
        $allergens = $request->validated()['allergens'];

        DB::transaction(function () use ($restaurantProduct, $allergens): void {
            RestaurantProductAllergen::query()
                ->where('product_id', $restaurantProduct->id)
                ->delete();

            foreach ($allergens as $allergen) {
                RestaurantProductAllergen::query()->create([
                    'company_id' => $restaurantProduct->company_id,
                    'product_id' => $restaurantProduct->id,
                    'allergen_code' => $allergen['code'],
                    'presence' => $allergen['presence'] ?? RestaurantProductAllergen::PRESENCE_CONTAINS,
                ]);
            }
        });

        $saved = RestaurantProductAllergen::query()
            ->where('product_id', $restaurantProduct->id)
            ->orderBy('allergen_code')
            ->get();

        return response()->json([
            'data' => $saved
                ->map(fn (RestaurantProductAllergen $allergen): array => [
                    'code' => $allergen->allergen_code,
                    'presence' => $allergen->presence,
                ])
                ->values()
                ->all(),
        ]);
    }
}
