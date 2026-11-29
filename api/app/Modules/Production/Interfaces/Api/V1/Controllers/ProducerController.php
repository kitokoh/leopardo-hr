<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\Production\Application\Actions\DeclareProducerAction;
use App\Modules\Production\Domain\Models\ProductionProducerProfile;
use App\Modules\Production\Interfaces\Api\V1\Requests\DeclareProducerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Declaration « je suis producteur » (BC-42, issue #10057).
 *
 * ## Pourquoi une route dediee et pas un champ sur l'employe
 *
 * Se declarer producteur est un ACTE, pas un attribut : il ouvre un
 * perimetre de lecture sur des commandes clients. Il doit donc etre
 * trace (le profil porte `declared_at`) et pouvoir etre retire sans
 * supprimer l'employe.
 *
 * ## Idempotence
 *
 * Se declarer deux fois retourne le profil existant. Un double clic sur le
 * bouton mobile ne doit pas echouer — c'est le premier geste de
 * l'utilisateur, il sera fait deux fois.
 */
final class ProducerController extends Controller
{
    public function __construct(private readonly DeclareProducerAction $declare) {}

    /**
     * Declare l'acteur comme producteur, avec un atelier optionnel.
     */
    public function declare(DeclareProducerRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $validated = $request->validated();

        $profile = $this->declare->execute(
            (int) $actor->id,
            isset($validated['workshop_id']) ? (int) $validated['workshop_id'] : null,
        );

        return new JsonResponse([
            'data' => [
                'employee_id' => $profile->employee_id,
                'is_active' => (bool) $profile->is_active,
                'declared_at' => $profile->declared_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Etat de la declaration de l'acteur.
     *
     * Renvoie `is_producer: false` plutot qu'un 404 : le client mobile doit
     * pouvoir afficher « deviens producteur » sans traiter une erreur comme
     * un cas normal.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $profile = ProductionProducerProfile::query()
            ->where('employee_id', $actor->id)
            ->first();

        return new JsonResponse([
            'data' => [
                'is_producer' => $profile instanceof ProductionProducerProfile && $profile->is_active,
                'declared_at' => $profile?->declared_at?->toIso8601String(),
            ],
        ]);
    }
}
