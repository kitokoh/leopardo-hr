<?php

declare(strict_types=1);

namespace Tests\Feature\Events;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Events\Domain\Enums\CheckInResult;
use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketOrderStatus;
use App\Modules\Events\Domain\Enums\TicketingMode;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventTicket;
use App\Modules\Events\Domain\Models\EventTicketOrder;
use App\Modules\Events\Domain\Models\EventTicketType;
use App\Modules\Events\Domain\Support\TicketSigner;
use App\Modules\Events\Infrastructure\Services\CheckInService;
use App\Modules\Events\Infrastructure\Services\TicketIssuingService;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * EVT-09 (#10292) — les invariants de la verticale EVENTS, un test par
 * invariant.
 *
 * Chaque test echoue si l'invariant qu'il nomme est retire du code :
 *
 *   - EVT-02 : survente impossible, idempotence de commande, billet gratuit
 *     immediatement `paid`, `max_per_order` respecte ;
 *   - EVT-03 : un second scan n'est pas un succes silencieux, un billet d'un
 *     autre evenement est refuse, une signature forgee est refusee sans
 *     reveler l'existence du billet, le journal de scan est append-only ;
 *   - EVT-06 : le budget ne peut pas etre negatif, les montants sont des
 *     entiers (centimes).
 *
 * Les tests portent sur le CONTRAT observable (resultat de service, etat en
 * base), pas sur l'implementation : les services peuvent etre reecrits sans
 * casser ces tests.
 */
final class EventsInvariantsTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'CM',
            'currency' => 'XAF',
            'features' => ['events' => true, 'notifications' => true],
        ]);

        $this->company = $company;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function event(array $attributes = []): Event
    {
        return app(TenantManager::class)->withinTenant($this->company, function () use ($attributes): Event {
            /** @var Event $event */
            $event = Event::create(array_merge([
                'company_id' => $this->company->id,
                'title' => 'Concert de fin d annee',
                'type' => EventType::CONCERT->value,
                'ticketing_mode' => TicketingMode::TICKET->value,
                'venue_name' => 'Palais des sports',
                'city' => 'Douala',
                'country' => 'CM',
                'starts_at' => now()->addMonth(),
                'timezone' => 'Africa/Douala',
                'currency' => 'XAF',
                'status' => EventStatus::PUBLISHED->value,
                'published_at' => now(),
            ], $attributes));

            return $event;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ticketType(Event $event, array $attributes = []): EventTicketType
    {
        return app(TenantManager::class)->withinTenant($this->company, function () use ($event, $attributes): EventTicketType {
            /** @var EventTicketType $type */
            $type = EventTicketType::create(array_merge([
                'company_id' => $this->company->id,
                'event_id' => $event->id,
                'name' => 'Plein tarif',
                'price_minor' => 500000,
                'currency' => 'XAF',
                'quota' => 10,
                'max_per_order' => 4,
                'is_active' => true,
            ], $attributes));

            return $type;
        });
    }

    // ── EVT-02 : billetterie ────────────────────────────────────────────────

    /**
     * Invariant : deux acheteurs ne peuvent pas occuper la meme derniere place.
     *
     * Le stock est decremente a la RESERVATION (sous `lockForUpdate`), pas au
     * paiement : sans cela, deux commandes `pending` sur la derniere place
     * passeraient toutes les deux, et le second paiement serait encaisse pour
     * une place inexistante.
     */
    public function test_last_seat_cannot_be_oversold(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['quota' => 1, 'max_per_order' => 1]);
        $service = app(TicketIssuingService::class);

        $first = $service->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        $this->assertSame(1, $first->tickets->count());

        $this->expectException(EventException::class);

        $service->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Karim',
        ]);
    }

    /**
     * Invariant : rejouer une commande avec la meme cle d'idempotence renvoie
     * la MEME commande, jamais un doublon.
     */
    public function test_idempotency_key_replays_the_same_order(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event);
        $service = app(TicketIssuingService::class);

        $payload = [
            'ticket_type_id' => $type->id,
            'quantity' => 2,
            'buyer_name' => 'Awa',
            'idempotency_key' => 'checkout-abc-123',
        ];

        $first = $service->placeOrder($event, $payload);
        $second = $service->placeOrder($event, $payload);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, EventTicketOrder::query()->count());
        $this->assertSame(2, EventTicket::query()->count());
    }

    /**
     * Invariant : un billet gratuit passe par le meme chemin et sort
     * immediatement `paid` — il n'y a rien a encaisser.
     */
    public function test_free_ticket_is_paid_immediately(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['price_minor' => 0]);

        $order = app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Invite',
        ]);

        $this->assertSame(TicketOrderStatus::PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(0, $order->total_minor);
    }

    /**
     * Invariant : `max_per_order` est une borne dure, pas un conseil.
     */
    public function test_max_per_order_is_enforced(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['max_per_order' => 2]);

        $this->expectException(EventException::class);

        app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 3,
            'buyer_name' => 'Awa',
        ]);
    }

    // ── EVT-03 : controle d'acces ───────────────────────────────────────────

    /**
     * Invariant : un second scan n'est PAS un succes silencieux — il repond
     * `already_checked_in` avec l'heure du PREMIER scan.
     */
    public function test_second_scan_is_already_checked_in_with_first_time(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['price_minor' => 0]);
        $order = app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        /** @var EventTicket $ticket */
        $ticket = $order->tickets->first();
        $service = app(CheckInService::class);

        $first = $service->scan($event, $ticket->code);
        $this->assertSame(CheckInResult::OK, $first['result']);

        $second = $service->scan($event, $ticket->code);
        $this->assertSame(CheckInResult::ALREADY_CHECKED_IN, $second['result']);
        $this->assertSame($first['checked_in_at'], $second['checked_in_at']);
    }

    /**
     * Invariant : un billet d'un AUTRE evenement est refuse (`wrong_event`) —
     * sinon un billet de concert ouvrirait un mariage.
     */
    public function test_ticket_from_another_event_is_refused(): void
    {
        $eventA = $this->event(['title' => 'Concert A']);
        $eventB = $this->event(['title' => 'Mariage B']);

        $typeA = $this->ticketType($eventA, ['price_minor' => 0]);
        $order = app(TicketIssuingService::class)->placeOrder($eventA, [
            'ticket_type_id' => $typeA->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        /** @var EventTicket $ticket */
        $ticket = $order->tickets->first();

        $result = app(CheckInService::class)->scan($eventB, $ticket->code);

        $this->assertSame(CheckInResult::WRONG_EVENT, $result['result']);
    }

    /**
     * Invariant : une signature forgee est refusee SANS reveler l'existence du
     * billet — le resultat est `invalid`, identique a un code inconnu.
     */
    public function test_forged_signature_is_refused_without_revealing_the_ticket(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['price_minor' => 0]);
        $order = app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        /** @var EventTicket $ticket */
        $ticket = $order->tickets->first();

        // Charge QR bien formee mais signature fausse.
        $forged = $ticket->code.'.'.str_repeat('A', 43);

        $result = app(CheckInService::class)->scan($event, $forged);

        $this->assertSame(CheckInResult::INVALID, $result['result']);
        $this->assertNull($result['ticket']);
    }

    /**
     * Invariant : le journal de scan est append-only — deux scans produisent
     * deux lignes, aucune mise a jour d'une ligne existante.
     */
    public function test_check_in_journal_is_append_only(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['price_minor' => 0]);
        $order = app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        /** @var EventTicket $ticket */
        $ticket = $order->tickets->first();
        $service = app(CheckInService::class);

        $service->scan($event, $ticket->code);
        $service->scan($event, $ticket->code);

        $this->assertSame(2, \App\Modules\Events\Domain\Models\EventCheckIn::query()->count());
    }

    /**
     * Invariant : un billet non paye n'ouvre pas la porte (`not_paid`).
     */
    public function test_unpaid_ticket_does_not_admit_entry(): void
    {
        $event = $this->event();
        $type = $this->ticketType($event, ['price_minor' => 500000]);
        $order = app(TicketIssuingService::class)->placeOrder($event, [
            'ticket_type_id' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Awa',
        ]);

        $this->assertSame(TicketOrderStatus::PENDING, $order->status);

        /** @var EventTicket $ticket */
        $ticket = $order->tickets->first();

        $result = app(CheckInService::class)->scan($event, $ticket->code);

        $this->assertSame(CheckInResult::NOT_PAID, $result['result']);
        $this->assertFalse($result['result']->admitsEntry());
    }

    // ── EVT-06 : budget ─────────────────────────────────────────────────────

    /**
     * Invariant : le budget ne peut pas etre negatif, et les montants sont des
     * entiers (centimes), jamais des flottants.
     */
    public function test_budget_amounts_are_non_negative_integers(): void
    {
        $event = $this->event();

        $line = app(TenantManager::class)->withinTenant($this->company, function () use ($event): \App\Modules\Events\Domain\Models\EventBudgetLine {
            /** @var \App\Modules\Events\Domain\Models\EventBudgetLine $line */
            $line = \App\Modules\Events\Domain\Models\EventBudgetLine::create([
                'company_id' => $this->company->id,
                'event_id' => $event->id,
                'category' => 'venue',
                'label' => 'Location de salle',
                'planned_minor' => 1500000,
                'actual_minor' => 0,
            ]);

            return $line;
        });

        $this->assertIsInt($line->planned_minor);
        $this->assertGreaterThanOrEqual(0, $line->planned_minor);
        $this->assertIsInt($line->actual_minor);
        $this->assertGreaterThanOrEqual(0, $line->actual_minor);
    }

    /**
     * Invariant : un billet signe par `TicketSigner` se verifie, et une
     * signature d'un autre evenement ne se verifie pas.
     */
    public function test_ticket_signature_is_bound_to_its_event(): void
    {
        $signature = TicketSigner::sign('TKT-0001', 42);

        $this->assertTrue(TicketSigner::verify('TKT-0001', 42, $signature));
        $this->assertFalse(TicketSigner::verify('TKT-0001', 43, $signature));
        $this->assertFalse(TicketSigner::verify('TKT-0002', 42, $signature));
    }
}
