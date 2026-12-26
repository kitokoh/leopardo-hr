<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use App\Modules\TravelAgency\Domain\Models\TravelQuote;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Infrastructure\Services\CorporateBookingService;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelCorporateAccountRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\StoreTravelCorporateQuoteRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelCorporateAccountRequest;
use App\Shared\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TRAVEL-803 (#6094) — Comptes corporate & devis.
 *
 * Écritures réservées `travel.manage` ; la création de la réservation
 * groupée passe par `POST /travel/bookings` avec `corporate_account_id`
 * (routée par le contrôleur réservations vers `CorporateBookingService`).
 */
class TravelCorporateController extends Controller
{
    // ── Comptes ─────────────────────────────────────────────────────────────

    public function indexAccounts(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $accounts = TravelCorporateAccount::query()
            ->where('company_id', $actor->company_id)
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(Pagination::perPage($request, 25));

        return response()->json([
            'data' => $accounts->items(),
            'meta' => [
                'current_page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
            ],
        ]);
    }

    public function storeAccount(StoreTravelCorporateAccountRequest $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $data = $request->validated();

        $account = TravelCorporateAccount::query()->create([
            'company_id' => $actor->company_id,
            'name' => $data['name'],
            'contact_email' => $data['contact_email'] ?? null,
            'credit_limit_minor' => (int) $data['credit_limit_minor'],
            'currency' => $data['currency'] ?? $actor->company?->currency ?? 'XAF',
            'is_active' => true,
        ]);

        return response()->json(['data' => $account])->setStatusCode(201);
    }

    public function updateAccount(UpdateTravelCorporateAccountRequest $request, TravelCorporateAccount $account): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($account->company_id !== $actor->company_id) {
            abort(404);
        }

        $account->update($request->validated());

        return response()->json(['data' => $account->refresh()]);
    }

    // ── Devis ───────────────────────────────────────────────────────────────

    public function indexQuotes(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $quotes = TravelQuote::query()
            ->where('company_id', $actor->company_id)
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request, 25));

        return response()->json([
            'data' => $quotes->items(),
            'meta' => [
                'current_page' => $quotes->currentPage(),
                'last_page' => $quotes->lastPage(),
                'per_page' => $quotes->perPage(),
                'total' => $quotes->total(),
            ],
        ]);
    }

    public function storeQuote(StoreTravelCorporateQuoteRequest $request, CorporateBookingService $service): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        $data = $request->validated();

        /** @var TravelCorporateAccount $account */
        $account = TravelCorporateAccount::query()
            ->where('company_id', $actor->company_id)
            ->findOrFail($data['corporate_account_id']);

        /** @var TravelTrip $trip */
        $trip = TravelTrip::query()
            ->where('company_id', $actor->company_id)
            ->findOrFail($data['trip_id']);

        $quote = $service->createQuote(
            $account,
            $trip,
            (int) $data['class_id'],
            (int) $data['passengers_count'],
            $actor,
        );

        return response()->json(['data' => $quote])->setStatusCode(201);
    }

    public function acceptQuote(Request $request, TravelQuote $quote, CorporateBookingService $service): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($quote->company_id !== $actor->company_id) {
            abort(404);
        }

        $this->denyUnlessManager($actor);

        return response()->json(['data' => $service->acceptQuote($quote, $actor)]);
    }

    public function cancelQuote(Request $request, TravelQuote $quote, CorporateBookingService $service): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($quote->company_id !== $actor->company_id) {
            abort(404);
        }

        $this->denyUnlessManager($actor);

        return response()->json(['data' => $service->cancelQuote($quote)]);
    }

    private function denyUnlessManager(Employee $actor): void
    {
        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }
    }
}
