<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Shared\Services\Inventory\StockMovementRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vue consolidee du stock multi-activites (#10166).
 *
 * ## Le probleme
 *
 * Un tenant qui exploite une boutique ET un restaurant tient deux inventaires
 * separes, sans total d'entreprise : chaque verticale a ses tables et son
 * ecran, et rien ne les additionne. Le responsable doit ouvrir cinq pages
 * pour repondre a « combien de stock avons-nous, toutes activites confondues ? ».
 *
 * ## Ce que cet endpoint repond
 *
 * Une ligne par verticale active, avec le nombre de references, la quantite
 * totale, la valorisation (quand elle est calculable) et le nombre de lignes
 * sous seuil. Plus un total d'entreprise.
 *
 * ## Ce qu'il ne fait PAS
 *
 * Il n'additionne PAS les quantites entre verticales dans un « total
 * d'entreprise » de quantite : 10 kg de farine et 10 litres de gasoil ne
 * s'additionnent pas. Le total de quantite est donc laisse par verticale ;
 * seul le NOMBRE de references et la VALEUR (en minor units, donc comparable)
 * sont agreges.
 *
 * ## Isolation
 *
 * Chaque implementation s'appuie sur le scope `BelongsToCompany` de ses
 * modeles : aucune methode ne recoit de `companyId`, et un tenant ne peut pas
 * lire le stock d'un autre.
 */
class ConsolidatedStockController extends Controller
{
    public function __construct(private readonly StockMovementRegistry $registry) {}

    /**
     * Instantane consolide du stock du tenant courant.
     */
    public function snapshot(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        // Deny-by-default : la vue d'entreprise est reservee aux managers.
        // Un employe n'a pas a voir la valorisation globale du stock.
        abort_unless(
            $actor->role === 'manager' || $actor->role === 'admin',
            403,
            'Consolidated stock is restricted to managers.'
        );

        $verticals = [];
        $totalLines = 0;
        $totalValueMinor = 0;
        $valueComplete = true;
        $totalBelowThreshold = 0;

        foreach ($this->registry->all() as $vertical => $implementation) {
            $snapshot = $implementation->consolidatedSnapshot();

            $verticals[] = $snapshot;

            $totalLines += (int) $snapshot['lines'];
            $totalBelowThreshold += (int) $snapshot['below_threshold'];

            if ($snapshot['total_value_minor'] === null) {
                // Une verticale sans valorisation (carburant, intrants) rend
                // le total d'entreprise INCOMPLET : on le signale plutot que
                // de laisser croire a un total exact.
                $valueComplete = false;
            } else {
                $totalValueMinor += (int) $snapshot['total_value_minor'];
            }
        }

        return response()->json([
            'data' => [
                'verticals' => $verticals,
                'totals' => [
                    'verticals' => count($verticals),
                    'lines' => $totalLines,
                    'total_value_minor' => $valueComplete ? $totalValueMinor : null,
                    'value_complete' => $valueComplete,
                    'below_threshold' => $totalBelowThreshold,
                ],
            ],
        ]);
    }
}
