<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Events\Domain\Enums\GuestRsvpStatus;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventGuest;
use App\Modules\Events\Interfaces\Api\V1\Requests\ImportGuestsRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\StoreGuestRequest;
use App\Modules\Events\Interfaces\Api\V1\Requests\UpdateGuestRequest;
use App\Modules\Events\Interfaces\Api\V1\Resources\GuestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Liste d'invites et suivi des reponses (#10290).
 *
 * RBAC : `EventPolicy@manageGuests`.
 *
 * ## Le jeton de reponse est genere ici, jamais fourni
 *
 * Chaque invite recoit un `rsvp_token` opaque (32 octets). C'est lui qui
 * permet de repondre sans compte, sans rendre la liste enumerable. Le
 * jeton n'est pas renvoye dans la liste de gestion (voir GuestResource) :
 * il est destine au lien envoye a l'invite.
 */
final class EventGuestController extends Controller
{
    public function index(Request $request, Event $event): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $query = EventGuest::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->orderBy('name');

        $status = $request->query('rsvp_status');
        if (is_string($status) && $status !== '' && GuestRsvpStatus::tryFrom($status) !== null) {
            $query->where('rsvp_status', $status);
        }

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $query->whereRaw('LOWER(name) LIKE ?', [$term]);
        }

        $guests = $query->get();

        return response()->json([
            'data' => GuestResource::collection($guests)->resolve(),
            'summary' => $this->summary($event),
        ]);
    }

    public function store(StoreGuestRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $data = $request->validated();

        $guest = EventGuest::query()->create([
            ...$data,
            'company_id' => $event->company_id,
            'event_id' => $event->id,
            'rsvp_token' => $this->newToken(),
            'responded_at' => isset($data['rsvp_status']) && $data['rsvp_status'] !== 'pending' ? now() : null,
        ]);

        return (new GuestResource($guest))->response()->setStatusCode(201);
    }

    /**
     * Import en lot : tableau structure ou texte colle.
     *
     * Le texte accepte `Nom`, `Nom;email`, `Nom;email;places` — le format
     * qu'on obtient en collant une colonne depuis un tableur.
     */
    public function import(ImportGuestsRequest $request, Event $event): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $rows = $request->validated()['guests'] ?? $this->parseRaw((string) $request->validated()['raw']);

        $created = 0;

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            EventGuest::query()->create([
                'company_id' => $event->company_id,
                'event_id' => $event->id,
                'name' => mb_substr($name, 0, 190),
                'email' => $row['email'] ?? null,
                'phone' => $row['phone'] ?? null,
                'group_label' => $row['group_label'] ?? null,
                'seats' => max(1, (int) ($row['seats'] ?? 1)),
                'rsvp_status' => GuestRsvpStatus::PENDING,
                'rsvp_token' => $this->newToken(),
            ]);

            $created++;
        }

        return response()->json([
            'imported' => $created,
            'summary' => $this->summary($event),
        ], 201);
    }

    public function update(UpdateGuestRequest $request, Event $event, EventGuest $guest): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $this->assertBelongsToEvent($event, $guest);

        $data = $request->validated();

        if (array_key_exists('rsvp_status', $data)) {
            $status = GuestRsvpStatus::from($data['rsvp_status']);
            $data['responded_at'] = $status->hasAnswered() ? ($guest->responded_at ?? now()) : null;
        }

        $guest->fill($data)->save();

        return (new GuestResource($guest->refresh()))->response();
    }

    public function destroy(Request $request, Event $event, EventGuest $guest): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $this->assertBelongsToEvent($event, $guest);

        $guest->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * @return array<string, int>
     */
    private function summary(Event $event): array
    {
        $guests = EventGuest::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->get();

        return [
            'total' => $guests->count(),
            'accepted' => $guests->filter(fn (EventGuest $g) => $g->rsvp_status === GuestRsvpStatus::ACCEPTED)->count(),
            'declined' => $guests->filter(fn (EventGuest $g) => $g->rsvp_status === GuestRsvpStatus::DECLINED)->count(),
            'maybe' => $guests->filter(fn (EventGuest $g) => $g->rsvp_status === GuestRsvpStatus::MAYBE)->count(),
            'pending' => $guests->filter(fn (EventGuest $g) => $g->rsvp_status === GuestRsvpStatus::PENDING)->count(),
            'seats_confirmed' => (int) $guests
                ->filter(fn (EventGuest $g) => $g->rsvp_status->countsTowardsAttendance())
                ->sum('seats'),
        ];
    }

    /**
     * @return list<array{name: string, email?: string|null, seats?: int}>
     */
    private function parseRaw(string $raw): array
    {
        $rows = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode(';', $line));

            $rows[] = [
                'name' => $parts[0] ?? '',
                'email' => $parts[1] ?? null,
                'seats' => isset($parts[2]) && is_numeric($parts[2]) ? (int) $parts[2] : 1,
            ];
        }

        return $rows;
    }

    private function newToken(): string
    {
        return Str::random(40);
    }

    private function assertBelongsToEvent(Event $event, EventGuest $guest): void
    {
        if ((int) $guest->event_id !== (int) $event->id
            || (string) $guest->company_id !== (string) $event->company_id) {
            throw EventException::guestNotFound();
        }
    }
}
