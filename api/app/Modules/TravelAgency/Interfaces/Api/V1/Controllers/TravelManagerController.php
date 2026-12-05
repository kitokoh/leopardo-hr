<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Infrastructure\Services\TravelManagerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * #10247 (TRAVEL-MGR) — Surface de PILOTAGE du responsable d'agence.
 *
 * Trois lectures agrégées, toutes bornées au tenant de l'acteur et gardées
 * par la permission `travel.reports` (Gate existante, fail-closed) :
 *
 *  - `overview`  : KPI du jour + alertes actionnables + ventilation bureaux ;
 *  - `team`      : performance par collaborateur affecté à la verticale ;
 *  - `customers` : fiche client 360 (voyageurs, corporate, fidélité).
 *
 * Aucune écriture : ces endpoints ne font que lire le schéma existant. Les
 * montants sont en minor units, calculés serveur.
 */
class TravelManagerController extends Controller
{
    public function __construct(private readonly TravelManagerService $manager) {}

    public function overview(Request $request): JsonResponse
    {
        $actor = $this->authorizeManager($request);

        $days = $request->query('days');
        $days = is_numeric($days) ? (int) $days : 1;

        return new JsonResponse(['data' => $this->manager->overview($actor, $days)]);
    }

    public function team(Request $request): JsonResponse
    {
        $actor = $this->authorizeManager($request);

        $from = $this->parseDate($request->query('from'), CarbonImmutable::now()->startOfMonth());
        $to = $this->parseDate($request->query('to'), CarbonImmutable::now()->endOfDay());

        // Une période inversée n'est pas une erreur silencieuse : on la refuse.
        if ($from->greaterThan($to)) {
            abort(422, 'La date de début doit précéder la date de fin.');
        }

        $officeId = $request->query('office_id');
        $officeId = is_numeric($officeId) ? (int) $officeId : null;

        return new JsonResponse(['data' => $this->manager->team($actor, $from, $to, $officeId)]);
    }

    public function customers(Request $request): JsonResponse
    {
        $actor = $this->authorizeManager($request);

        $search = $request->query('search');
        $search = is_string($search) ? $search : null;

        $limit = $request->query('limit');
        $limit = is_numeric($limit) ? (int) $limit : 50;

        return new JsonResponse(['data' => $this->manager->customers($actor, $search, $limit)]);
    }

    private function authorizeManager(Request $request): Employee
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('travel.reports')) {
            abort(403);
        }

        return $actor;
    }

    private function parseDate(mixed $value, CarbonImmutable $fallback): CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            abort(422, 'Date invalide.');
        }
    }
}
