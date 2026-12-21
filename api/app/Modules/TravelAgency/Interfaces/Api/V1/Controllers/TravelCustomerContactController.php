<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Http\Controllers\Controller;
use App\Modules\TravelAgency\Application\Actions\TravelManualNotificationAction;
use App\Modules\TravelAgency\Application\Services\TravelNotificationConsentRegistry;
use App\Modules\TravelAgency\Domain\Models\TravelCustomerContact;
use App\Modules\TravelAgency\Domain\Models\TravelNotificationConsent;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\NotifyTravelContactRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelContactConsentChannelRequest;
use App\Modules\TravelAgency\Interfaces\Api\V1\Requests\UpdateTravelContactConsentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * TRAVEL-910 (#6113) — Notifications manuelles (legacy gv-back) via les
 * canaux de la plateforme + consentement. Aucune table maison.
 *
 * TRAVEL-913 (#6421) — Lecture et gestion des consentements pour l'écran
 * admin contacts (liste + opt-in/opt-out horodaté par canal).
 */
class TravelCustomerContactController extends Controller
{
    /**
     * Canaux de consentement gérés (RGPD §8.5).
     *
     * @var list<string>
     */
    private const CONSENT_CHANNELS = ['email', 'sms', 'whatsapp'];

    public function __construct(
        private readonly TravelManualNotificationAction $notify,
        private readonly TravelNotificationConsentRegistry $consentRegistry,
    ) {}

    /**
     * TRAVEL-913 (#6421) — Liste admin des contacts voyageurs (tenant-scoped).
     * Réservé aux rôles gestion (principal/rh/manager) — cohérent avec notify().
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        // #7655 (tranche 3) : `?search[]=x` (tableau) était concaténé tel quel
        // dans les motifs `ilike` — PHP convertissait le tableau en "Array" et
        // la recherche filtrait sur une chaîne parasite au lieu d'être ignorée.
        // Seule une chaîne non vide est désormais un critère de recherche.
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';

        // #8396 — l'enveloppe de liste ne portait pas de `meta` : le client ne
        // pouvait afficher ni total ni page, et le filtre `?consent=` documenté
        // (TRAVEL-913) n'existait pas. Les deux sont désormais servis.
        $consent = $request->query('consent');
        $consent = is_string($consent) ? strtolower(trim($consent)) : '';

        if (! in_array($consent, self::CONSENT_CHANNELS, true)) {
            $consent = '';
        }

        $query = TravelCustomerContact::query()
            ->where('company_id', $actor->company_id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('email', 'ilike', '%'.$search.'%')
                        ->orWhere('first_name', 'ilike', '%'.$search.'%')
                        ->orWhere('last_name', 'ilike', '%'.$search.'%')
                        ->orWhere('phone', 'ilike', '%'.$search.'%');
                });
            })
            ->when($consent !== '', fn ($query) => $query->where("{$consent}_consent_given", true));

        $total = (clone $query)->count();

        $contacts = $query
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return response()->json([
            'data' => $contacts->map(fn (TravelCustomerContact $contact) => [
                'id' => $contact->id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'email_consent_given' => $contact->email_consent_given,
                'email_consent_at' => $contact->email_consent_at?->toIso8601String(),
                'sms_consent_given' => $contact->sms_consent_given,
                'sms_consent_at' => $contact->sms_consent_at?->toIso8601String(),
                'whatsapp_consent_given' => $contact->whatsapp_consent_given,
                'whatsapp_consent_at' => $contact->whatsapp_consent_at?->toIso8601String(),
                'created_at' => $contact->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'total' => $total,
                'count' => $contacts->count(),
                'filters' => [
                    'search' => $search,
                    'consent' => $consent === '' ? null : $consent,
                ],
            ],
        ]);
    }

    /**
     * TRAVEL-913 (#6421) — Opt-in/opt-out horodaté par canal.
     * Chaque canal fourni est mis à jour ; `consent_at` reflète le dernier
     * changement (traçabilité RGPD dans les deux sens).
     */
    public function updateConsent(UpdateTravelContactConsentRequest $request, TravelCustomerContact $travelCustomerContact): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        if ($travelCustomerContact->company_id !== $actor->company_id) {
            abort(404);
        }

        $changes = [
            'email_consent_given' => $request->validated('email_consent') ?? $request->validated('email_consent_given'),
            'sms_consent_given' => $request->validated('sms_consent') ?? $request->validated('sms_consent_given'),
            'whatsapp_consent_given' => $request->validated('whatsapp_consent') ?? $request->validated('whatsapp_consent_given'),
        ];

        $fill = [];
        foreach ($changes as $channel => $value) {
            if ($value === null) {
                continue;
            }

            $fill[$channel] = (bool) $value;
            $fill[str_replace('_given', '_at', (string) $channel)] = now();
        }

        if ($fill !== []) {
            DB::transaction(function () use ($travelCustomerContact, $fill, $changes): void {
                $travelCustomerContact->forceFill($fill)->save();

                foreach ($changes as $column => $value) {
                    if ($value !== null) {
                        $this->syncConsentRecord(
                            $travelCustomerContact,
                            str_replace('_consent_given', '', (string) $column),
                            (bool) $value,
                        );
                    }
                }
            });
        }

        return response()->json(['data' => [
            'id' => $travelCustomerContact->id,
            'email_consent_given' => $travelCustomerContact->email_consent_given,
            'email_consent_at' => $travelCustomerContact->email_consent_at?->toIso8601String(),
            'sms_consent_given' => $travelCustomerContact->sms_consent_given,
            'sms_consent_at' => $travelCustomerContact->sms_consent_at?->toIso8601String(),
            'whatsapp_consent_given' => $travelCustomerContact->whatsapp_consent_given,
            'whatsapp_consent_at' => $travelCustomerContact->whatsapp_consent_at?->toIso8601String(),
        ]]);
    }

    public function notify(NotifyTravelContactRequest $request, TravelCustomerContact $travelCustomerContact): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($travelCustomerContact->company_id !== $actor->company_id) {
            abort(404);
        }

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        $result = $this->notify->execute(
            $travelCustomerContact,
            $actor,
            (string) $request->validated('message'),
            $request->validated('channels') ?? ['email'],
        );

        return response()->json(['data' => $result]);
    }

    public function updateConsentChannel(UpdateTravelContactConsentChannelRequest $request, TravelCustomerContact $travelCustomerContact): JsonResponse
    {
        /** @var Employee $actor */
        $actor = $request->user();

        if ($travelCustomerContact->company_id !== $actor->company_id) {
            abort(404);
        }

        if (! $actor->hasManagerRole('principal', 'rh')) {
            abort(403);
        }

        $channel = (string) $request->validated('channel');
        $given = $request->boolean('given');

        DB::transaction(function () use ($travelCustomerContact, $channel, $given): void {
            $attributes = ["{$channel}_consent_given" => $given];
            if ($given) {
                $attributes["{$channel}_consent_at"] = now();
            }

            $travelCustomerContact->forceFill($attributes)->save();
            $this->syncConsentRecord($travelCustomerContact, $channel, $given);
        });

        return response()->json(['data' => [
            'id' => $travelCustomerContact->id,
            'channel' => $channel,
            'given' => $given,
        ]]);
    }

    private function syncConsentRecord(TravelCustomerContact $contact, string $channel, bool $given): void
    {
        $consentChannel = $channel === 'email' ? TravelNotificationConsent::CHANNEL_MAIL : $channel;
        $identifier = $channel === 'email' ? $contact->email : $contact->phone;

        if ($given && $channel === 'email' && (! is_string($identifier) || filter_var(trim($identifier), FILTER_VALIDATE_EMAIL) === false)) {
            abort(422, __('validation.email', ['attribute' => 'email']));
        }

        if ($given && (! is_string($identifier) || trim($identifier) === '')) {
            abort(422, __('validation.required', ['attribute' => $channel === 'email' ? 'email' : 'phone']));
        }

        if (! is_string($identifier) || trim($identifier) === '') {
            return;
        }

        if ($given) {
            $this->consentRegistry->grant(
                (string) $contact->company_id,
                $identifier,
                $consentChannel,
                'tenant_contact_record',
            );

            return;
        }

        $this->consentRegistry->revoke((string) $contact->company_id, $identifier, $consentChannel);
    }
}
