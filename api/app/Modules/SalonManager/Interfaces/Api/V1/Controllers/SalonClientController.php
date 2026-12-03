<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use App\Modules\SalonManager\Domain\Models\SalonClient;
use App\Modules\SalonManager\Infrastructure\Services\SalonClientNumberService;
use App\Modules\SalonManager\Infrastructure\Services\SalonContactHasher;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\StoreSalonClientRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Requests\UpdateSalonClientRequest;
use App\Modules\SalonManager\Interfaces\Api\V1\Traits\ChecksSalonSolution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Registre clients — SALON-001.
 *
 * RBAC (SalonClientPolicy) : lecture direction/accueil/collaborateur, écriture
 * direction/accueil. Aucune suppression physique : `status = archived`
 * (donnée personnelle, historique de fréquentation à conserver).
 *
 * Les coordonnées sont chiffrées au repos : elles ne sont donc PAS
 * interrogeables en SQL. La recherche par contact passe par l'empreinte HMAC
 * (`SalonContactHasher`), la recherche par nom par un LIKE sur `full_name`
 * (non chiffré — c'est le seul champ indexable, et il ne suffit pas à
 * identifier une personne).
 */
class SalonClientController extends Controller
{
    use ChecksSalonSolution;

    public function __construct(
        private readonly SalonClientNumberService $numbers,
        private readonly SalonContactHasher $hasher,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->authorize('viewAny', SalonClient::class);

        $query = SalonClient::query()->where('company_id', $companyId);

        if ($request->filled('q')) {
            $term = '%'.mb_strtolower((string) $request->input('q')).'%';
            $query->whereRaw('LOWER(full_name) LIKE ?', [$term]);
        }

        if ($request->filled('contact')) {
            $hash = $this->hasher->hash((string) $request->input('contact'));
            $query->where('contact_hash', $hash);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $clients = $query->orderBy('full_name')->paginate((int) ($request->input('per_page') ?? 25));

        return response()->json([
            'data' => collect($clients->items())->map(fn (SalonClient $client): array => $this->payload($client))->all(),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    public function store(StoreSalonClientRequest $request): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->authorize('create', SalonClient::class);

        $contact = $request->input('phone') ?? $request->input('email');

        $client = $this->numbers->createWithReference($companyId, [
            'full_name' => (string) $request->input('full_name'),
            'phone_encrypted' => $request->input('phone'),
            'email_encrypted' => $request->input('email'),
            'birth_date_encrypted' => $request->input('birth_date'),
            'notes_encrypted' => $request->input('notes'),
            'contact_hash' => $this->hasher->hash(is_string($contact) ? $contact : null),
            'preferred_staff_id' => $request->input('preferred_staff_id'),
            'status' => (string) $request->input('status', SalonClient::STATUS_ACTIVE),
        ]);

        return response()->json(['data' => $this->payload($client)], 201);
    }

    public function show(Request $request, SalonClient $client): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->assertSameTenant($client, $companyId);
        $this->authorize('view', $client);

        $history = SalonAppointment::query()
            ->where('company_id', $companyId)
            ->where('client_id', $client->id)
            ->orderByDesc('starts_at')
            ->limit(20)
            ->get()
            ->map(fn (SalonAppointment $appointment): array => [
                'id' => $appointment->id,
                'starts_at' => $appointment->starts_at->toIso8601String(),
                'status' => $appointment->status,
                'service_id' => $appointment->service_id,
                'staff_id' => $appointment->staff_id,
                'price' => $appointment->price,
            ])
            ->all();

        return response()->json([
            'data' => $this->payload($client) + ['recent_appointments' => $history],
        ]);
    }

    public function update(UpdateSalonClientRequest $request, SalonClient $client): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->assertSameTenant($client, $companyId);
        $this->authorize('update', $client);

        $client->fill([
            'full_name' => $request->input('full_name', $client->full_name),
            'phone_encrypted' => $request->has('phone') ? $request->input('phone') : $client->phone_encrypted,
            'email_encrypted' => $request->has('email') ? $request->input('email') : $client->email_encrypted,
            'birth_date_encrypted' => $request->has('birth_date') ? $request->input('birth_date') : $client->birth_date_encrypted,
            'notes_encrypted' => $request->has('notes') ? $request->input('notes') : $client->notes_encrypted,
            'preferred_staff_id' => $request->has('preferred_staff_id') ? $request->input('preferred_staff_id') : $client->preferred_staff_id,
            'status' => $request->input('status', $client->status),
        ]);

        // L'empreinte suit le contact : sinon une fiche modifiée ne serait
        // plus retrouvée à la réservation en ligne suivante.
        if ($request->has('phone') || $request->has('email')) {
            $contact = $request->input('phone') ?? $request->input('email');
            $client->contact_hash = $this->hasher->hash(is_string($contact) ? $contact : null);
        }

        $client->save();

        return response()->json(['data' => $this->payload($client->refresh())]);
    }

    /**
     * Archivage (jamais de suppression physique).
     */
    public function destroy(Request $request, SalonClient $client): JsonResponse
    {
        $this->assertSolutionActive();

        /** @var Employee $actor */
        $actor = $request->user();
        $companyId = $this->requireCompanyId();
        $this->assertSameTenant($client, $companyId);
        $this->authorize('delete', $client);

        $client->status = SalonClient::STATUS_ARCHIVED;
        $client->save();

        return response()->json(['data' => $this->payload($client->refresh())]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SalonClient $client): array
    {
        return [
            'id' => $client->id,
            'reference' => $client->reference,
            'full_name' => $client->full_name,
            // Déchiffré à la volée pour l'API tenant (casts `encrypted`).
            'phone' => $client->phone_encrypted,
            'email' => $client->email_encrypted,
            'birth_date' => $client->birth_date_encrypted,
            'notes' => $client->notes_encrypted,
            'preferred_staff_id' => $client->preferred_staff_id,
            'status' => $client->status,
        ];
    }
}
