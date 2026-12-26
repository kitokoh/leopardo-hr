<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Application\Actions\PayTravelAdvertAction;
use App\Modules\TravelAgency\Application\Actions\RejectTravelAdvertAction;
use App\Modules\TravelAgency\Application\Actions\RenewTravelAdvertAction;
use App\Modules\TravelAgency\Application\Actions\SubmitTravelAdvertAction;
use App\Modules\TravelAgency\Application\Actions\ValidateTravelAdvertAction;
use App\Modules\TravelAgency\Domain\Enums\AdvertStatus;
use App\Modules\TravelAgency\Domain\Models\TravelAdvert;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\ModerateTravelAdvertRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelAdvertRequest;
use App\Shared\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TRAVEL-907/908 (#6110/#6111) — Annonces payantes.
 *
 * Cycle : soumission (prix serveur) → paiement → validation (travel.manage)
 * → publication. Une annonce n'est visible qu'une fois payée ET validée ET
 * non expirée (`isVisible()`). Renouvellement = nouveau paiement qui
 * prolonge `expires_at`.
 */
class TravelAdvertController extends Controller
{
    public function __construct(
        private readonly SubmitTravelAdvertAction $submit,
        private readonly PayTravelAdvertAction $pay,
        private readonly ValidateTravelAdvertAction $validateAdvert,
        private readonly RejectTravelAdvertAction $rejectAdvert,
        private readonly RenewTravelAdvertAction $renew,
    ) {}

    /**
     * Liste des annonces.
     *
     * Mode public (défaut) : annonces VISIBLES uniquement (payée + validée
     * + non expirée). Mode gestion (`travel.manage`) : toutes les annonces
     * du tenant, filtrables par `?status=` (nécessaire à l'UI admin pour
     * modérer les soumissions/paiements — TRAVEL-911/#6416).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $query = TravelAdvert::query()->where('company_id', $actor->company_id);

        // #7418 — `$actor->can('moderate', TravelAdvert::class)` passait la
        // CLASSE au résolveur de policy : Laravel retire le nom de classe des
        // arguments (`Gate::callPolicyMethod`) et appelle donc
        // `TravelAdvertPolicy::moderate(Employee)` avec un seul argument, alors
        // que la policy en attend deux → ArgumentCountError → 500 sur
        // `GET /travel/adverts`, pour tout le monde. Le mode gestion est une
        // capacité de COLLECTION (aucune instance à contrôler) : on applique la
        // même condition que la policy/moderation, comme `manageIndex()` plus bas.
        $manage = $actor->hasManagerRole('principal', 'rh');

        if (! $manage) {
            $query
                ->where('status', AdvertStatus::VALIDATED->value)
                ->whereNotNull('paid_at')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        } else {
            $query->when($request->query('status'), fn ($query, $status) => $query->where('status', $status));
        }

        $adverts = $query
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request, 50));

        $data = collect($adverts->items())
            ->map(fn (TravelAdvert $advert): array => [
                'id' => $advert->id,
                'title' => $advert->title,
                'content' => $advert->content_redacted,
                'status' => $advert->status->value,
                'price_minor' => $advert->price_minor,
                'currency' => $advert->currency,
                'paid_at' => $advert->paid_at?->toIso8601String(),
                'validated_at' => $advert->validated_at?->toIso8601String(),
                'expires_at' => $advert->expires_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $adverts->currentPage(),
                'last_page' => $adverts->lastPage(),
                'per_page' => $adverts->perPage(),
                'total' => $adverts->total(),
            ],
        ]);
    }

    /**
     * TRAVEL-914 (#6422) — Liste admin des annonces (toutes, quel que soit
     * le statut) pour l'écran de modération. Réservé aux rôles gestion
     * (TravelAdvertPolicy::moderate) — l'index public reste limité aux
     * annonces visibles. Filtre optionnel `?status=` (draft|submitted|paid|
     * validated|rejected|expired|archived).
     */
    public function manageIndex(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        $adverts = TravelAdvert::query()
            ->where('company_id', $actor->company_id)
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request, 50));

        $data = collect($adverts->items())
            ->map(fn (TravelAdvert $advert): array => [
                'id' => $advert->id,
                'advert_type_id' => $advert->advert_type_id,
                'advert_position_id' => $advert->advert_position_id,
                'title' => $advert->title,
                'content' => $advert->content_redacted,
                'status' => $advert->status->value,
                'price_minor' => $advert->price_minor,
                'currency' => $advert->currency,
                'payment_reference' => $advert->payment_reference,
                'paid_at' => $advert->paid_at?->toIso8601String(),
                'validated_at' => $advert->validated_at?->toIso8601String(),
                'rejected_reason' => $advert->rejected_reason,
                'validity_days' => $advert->validity_days,
                'expires_at' => $advert->expires_at?->toIso8601String(),
                'visible' => $advert->isVisible(),
            ])
            ->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $adverts->currentPage(),
                'last_page' => $adverts->lastPage(),
                'per_page' => $adverts->perPage(),
                'total' => $adverts->total(),
            ],
        ]);
    }

    public function show(Request $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->company_id !== $travelAdvert->company_id) {
            abort(404);
        }

        return response()->json(['data' => [
            'id' => $travelAdvert->id,
            'title' => $travelAdvert->title,
            'content' => $travelAdvert->content_redacted,
            'status' => $travelAdvert->status->value,
            'price_minor' => $travelAdvert->price_minor,
            'currency' => $travelAdvert->currency,
            'paid_at' => $travelAdvert->paid_at?->toIso8601String(),
            'validated_at' => $travelAdvert->validated_at?->toIso8601String(),
            'expires_at' => $travelAdvert->expires_at?->toIso8601String(),
            'visible' => $travelAdvert->isVisible(),
        ]]);
    }

    public function store(StoreTravelAdvertRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        // Permission deja tranchee par StoreTravelAdvertRequest::authorize(),
        // donc AVANT la validation : garder ce controle ici le rendait
        // inatteignable et laissait croire que l'ordre etait correct.

        $advert = $this->submit->execute(
            $actor,
            (int) $request->validated('advert_type_id'),
            (int) $request->validated('advert_position_id'),
            (string) $request->validated('title'),
            (string) $request->validated('content'),
            $request->validated('image_asset_id') !== null ? (int) $request->validated('image_asset_id') : null,
            (int) ($request->validated('validity_days') ?? 30),
        );

        return response()->json(['data' => [
            'id' => $advert->id,
            'status' => $advert->status->value,
            'price_minor' => $advert->price_minor,
            'currency' => $advert->currency,
        ]], 201);
    }

    public function pay(Request $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('pay', $travelAdvert)) {
            abort(404);
        }

        $advert = $this->pay->execute($travelAdvert);

        return response()->json(['data' => [
            'id' => $advert->id,
            'status' => $advert->status->value,
            'payment_reference' => $advert->payment_reference,
        ]]);
    }

    public function validateAdvert(Request $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('moderate', $travelAdvert)) {
            abort(403);
        }

        $advert = $this->validateAdvert->execute($travelAdvert, $actor);

        return response()->json(['data' => [
            'id' => $advert->id,
            'status' => $advert->status->value,
            'expires_at' => $advert->expires_at?->toIso8601String(),
        ]]);
    }

    public function reject(ModerateTravelAdvertRequest $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('moderate', $travelAdvert)) {
            abort(403);
        }

        $advert = $this->rejectAdvert->execute($travelAdvert, $actor, (string) $request->validated('reason'));

        return response()->json(['data' => [
            'id' => $advert->id,
            'status' => $advert->status->value,
        ]]);
    }

    /**
     * TRAVEL-907/908 (#6110/#6111) — Suppression d'une annonce.
     *
     * Réservée aux rôles opérationnels du tenant (`TravelAdvertPolicy::delete`,
     * alignée sur `create`/`pay`). Une annonce d'un autre tenant est
     * indiscernable d'une annonce inexistante (404) — même contrat que
     * `show`/`pay`/`renew`. Réponse 204 sans corps, alignée sur les autres
     * `destroy()` de la verticale (ex. `TravelAdvertTypeController`).
     */
    public function destroyAdvert(Request $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($actor->cannot('delete', $travelAdvert)) {
            abort(404);
        }

        $travelAdvert->delete();

        return response()->json(null, 204);
    }

    public function renew(Request $request, TravelAdvert $travelAdvert): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        // Un refus de permission n'est PAS une ressource absente : le contrat
        // attendu (TravelAdvertExpirationTest « Renewal requires manage and
        // valid state ») est 403, et `abort(404)` ici maquillait un 403 en 404
        // (mesure #9098 : `Expected response status code [403] but received
        // 404`). Les autres refus de ce controleur renvoient deja 403.
        if ($actor->cannot('renew', $travelAdvert)) {
            abort(403);
        }

        $advert = $this->renew->execute($travelAdvert);

        return response()->json(['data' => [
            'id' => $advert->id,
            'status' => $advert->status->value,
            'payment_reference' => $advert->payment_reference,
            'expires_at' => $advert->expires_at?->toIso8601String(),
        ]]);
    }
}
