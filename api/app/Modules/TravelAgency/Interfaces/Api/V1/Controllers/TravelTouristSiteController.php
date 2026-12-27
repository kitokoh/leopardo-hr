<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Domain\Enums\TravelRecordStatus;
use App\Modules\TravelAgency\Domain\Models\TravelTouristSite;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\ListTravelTouristSitesRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\SearchTravelTouristSitesRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelTouristSiteRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelTouristSiteRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TRAVEL-909 (#6112) — Annuaire des sites touristiques.
 *
 * CRUD tenant-scoped + recherche par ville (`?city_id=`) et par nom
 * (`?search=`). La description est redigée (pas de PII inutile).
 */
class TravelTouristSiteController extends Controller
{
    public function index(ListTravelTouristSitesRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $filters = $request->validated();

        $sites = TravelTouristSite::query()
            ->where('company_id', $actor->company_id)
            ->when(isset($filters['city_id']), fn ($query) => $query->where('city_id', (int) $filters['city_id']))
            ->when(isset($filters['search']), fn ($query) => $query->where('name', 'ilike', '%'.$filters['search'].'%'))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 50), ['*'], 'page', (int) ($filters['page'] ?? 1));

        $data = $sites->getCollection()->map(fn (TravelTouristSite $site): array => [
            'id' => $site->id,
            'name' => $site->name,
            'city_id' => $site->city_id,
            'status' => $site->status->value,
        ])->values()->all();

        return response()->json(['data' => $data, 'meta' => $this->paginationMeta($sites)]);
    }

    public function show(Request $request, TravelTouristSite $travelTouristSite): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelTouristSite->company_id) {
            abort(404);
        }

        return response()->json(['data' => [
            'id' => $travelTouristSite->id,
            'name' => $travelTouristSite->name,
            'description' => $travelTouristSite->description_redacted,
            'city_id' => $travelTouristSite->city_id,
            'latitude' => $travelTouristSite->latitude,
            'longitude' => $travelTouristSite->longitude,
            'image_asset_id' => $travelTouristSite->image_asset_id,
            'status' => $travelTouristSite->status->value,
        ]]);
    }

    public function store(StoreTravelTouristSiteRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('create', TravelTouristSite::class)) {
            abort(403);
        }

        $site = TravelTouristSite::query()->create([
            'company_id' => $actor->company_id,
            'name' => trim((string) $request->validated('name')),
            'description_redacted' => $request->validated('description'),
            'city_id' => $request->validated('city_id'),
            'latitude' => $request->validated('latitude'),
            'longitude' => $request->validated('longitude'),
            'image_asset_id' => $request->validated('image_asset_id'),
            'status' => $request->validated('status') ?? TravelRecordStatus::ACTIVE->value,
        ]);

        // #9741 — `store` ne renvoyait que `{id}`. Un client ne pouvait donc
        // pas confirmer ce qu'il venait de créer (nom, ville, statut) sans un
        // second GET, et toute UI qui affiche la réponse affichait un objet
        // vide. On renvoie la même représentation que `show`, ce qui rend
        // `POST` et `GET` interchangeables côté consommateur.
        return response()->json(['data' => [
            'id' => $site->id,
            'name' => $site->name,
            'description' => $site->description_redacted,
            'city_id' => $site->city_id,
            'latitude' => $site->latitude,
            'longitude' => $site->longitude,
            'image_asset_id' => $site->image_asset_id,
            'status' => $site->status->value,
        ]], 201);
    }

    public function update(UpdateTravelTouristSiteRequest $request, TravelTouristSite $travelTouristSite): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelTouristSite)) {
            abort(404);
        }

        // Mise a jour PARTIELLE : on n'ecrit que les champs reellement envoyes.
        // L'ancienne version utilisait `StoreTravelTouristSiteRequest` (ou
        // `name` est obligatoire) puis `forceFill` sur TOUTES les cles : un PUT
        // ne portant que `status` etait rejete en 422, et s'il avait passe, il
        // aurait ecrase `city_id`/`latitude`/`longitude` par `null`. Les deux
        // defauts sont corriges ensemble parce qu'ils sont la meme erreur —
        // traiter une mise a jour partielle comme un remplacement (refs #8396).
        $attributes = [];

        if ($request->has('name')) {
            $attributes['name'] = trim((string) $request->validated('name'));
        }

        if ($request->has('description')) {
            $attributes['description_redacted'] = $request->validated('description');
        }

        if ($request->has('city_id')) {
            $attributes['city_id'] = $request->validated('city_id');
        }

        if ($request->has('latitude')) {
            $attributes['latitude'] = $request->validated('latitude');
        }

        if ($request->has('longitude')) {
            $attributes['longitude'] = $request->validated('longitude');
        }

        if ($request->has('image_asset_id')) {
            $attributes['image_asset_id'] = $request->validated('image_asset_id');
        }

        if ($request->has('status')) {
            $attributes['status'] = $request->validated('status') ?? $travelTouristSite->status->value;
        }

        if ($attributes !== []) {
            $travelTouristSite->forceFill($attributes)->save();
        }

        return response()->json(['data' => ['id' => $travelTouristSite->id]]);
    }

    public function destroy(Request $request, TravelTouristSite $travelTouristSite): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('update', $travelTouristSite)) {
            abort(404);
        }

        $travelTouristSite->delete();

        return response()->json(null, 204);
    }

    public function search(SearchTravelTouristSitesRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();
        $filters = $request->validated();

        $sites = TravelTouristSite::query()
            ->where('company_id', $actor->company_id)
            ->where('city_id', (int) $filters['city_id'])
            ->where('status', 'active')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 50), ['*'], 'page', (int) ($filters['page'] ?? 1));

        $data = $sites->getCollection()
            ->map(fn (TravelTouristSite $site): array => $this->payload($site))
            ->values()
            ->all();

        return response()->json(['data' => $data, 'meta' => $this->paginationMeta($sites)]);
    }

    /**
     * @param  LengthAwarePaginator<int, TravelTouristSite>  $sites
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function paginationMeta(LengthAwarePaginator $sites): array
    {
        return [
            'current_page' => $sites->currentPage(),
            'per_page' => $sites->perPage(),
            'total' => $sites->total(),
            'last_page' => $sites->lastPage(),
        ];
    }

    private function payload(TravelTouristSite $site): array
    {
        return [
            'id' => $site->id,
            'name' => $site->name,
            'description' => $site->description_redacted,
            'city_id' => $site->city_id,
            'latitude' => $site->latitude,
            'longitude' => $site->longitude,
            'images' => $site->images ?? [],
            'status' => $site->status,
            'created_at' => $site->created_at?->toIso8601String(),
        ];
    }
}
