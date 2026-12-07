<?php

declare(strict_types=1);

namespace Tests\Feature\Events;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketingMode;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventGuest;
use App\Modules\Events\Domain\Models\EventTicketType;
use App\Modules\Events\Infrastructure\Services\EventPublicationService;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Contrat HTTP des 9 controleurs de la verticale EVENTS (#10284 a #10291).
 *
 * ## Pourquoi ce fichier existe
 *
 * `ControllerCoverageRatchetTest` signalait ces 9 controleurs comme
 * « nouveaux controleurs sans aucun test » : la verticale a ete fusionnee
 * avec ses controleurs et ses services, mais seuls les services et la
 * surface publique etaient couverts. Un controleur non couvert, c'est une
 * route dont personne ne verifie ni l'authentification, ni le RBAC, ni
 * l'isolation tenant — exactement les trois proprietes qu'une fusion de
 * verticale casse en silence.
 *
 * ## Ce que ces tests mesurent
 *
 * Le contrat observable (code HTTP + payload), pas l'implementation :
 *
 *   - 401 anonyme sur chaque surface privee ;
 *   - 403 pour un employe sans role de gestion (deny-by-default) ;
 *   - 200/201 pour le responsable du tenant ;
 *   - 404 cross-tenant (un evenement d'une autre societe n'existe pas) ;
 *   - les invariants metier visibles par l'API (suppression refusee des
 *     qu'une commande payee existe, scan refuse = 422).
 */
final class EventsApiContractTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Company $otherCompany;

    private Employee $owner;

    private Employee $plainEmployee;

    private Event $event;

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

        /** @var Company $otherCompany */
        $otherCompany = Company::factory()->create([
            'country' => 'CM',
            'currency' => 'XAF',
            'features' => ['events' => true, 'notifications' => true],
        ]);
        $this->otherCompany = $otherCompany;

        $this->owner = Employee::factory()->manager()->create(['company_id' => $company->id]);
        $this->plainEmployee = Employee::factory()->create(['company_id' => $company->id]);

        $this->event = $this->makeEvent($company);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeEvent(Company $company, array $attributes = []): Event
    {
        return app(TenantManager::class)->withinTenant($company, function () use ($company, $attributes): Event {
            /** @var Event $event */
            $event = Event::create(array_merge([
                'company_id' => $company->id,
                'title' => 'Gala annuel',
                'type' => EventType::CORPORATE->value,
                'ticketing_mode' => TicketingMode::TICKET->value,
                'venue_name' => 'Salle des fetes',
                'city' => 'Douala',
                'country' => 'CM',
                'starts_at' => now()->addMonth(),
                'timezone' => 'Africa/Douala',
                'currency' => 'XAF',
                'status' => EventStatus::DRAFT->value,
            ], $attributes));

            return $event;
        });
    }

    /**
     * Un evenement ne se publie que s'il offre un moyen de participer
     * (billet actif ou RSVP) : on cree donc le type de billet AVANT.
     *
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

    /**
     * `json()` renvoie `mixed` : on isole la conversion en un point unique et
     * type, plutot que de caster `mixed` a chaque assertion (PHPStan max).
     */
    /**
     * @param  \Illuminate\Testing\TestResponse<\Illuminate\Http\JsonResponse>  $response
     */
    private function intAt(\Illuminate\Testing\TestResponse $response, string $key): int
    {
        $value = $response->json($key);
        $this->assertIsInt($value, $key.' doit etre un entier.');

        return $value;
    }

    /**
     * @param  \Illuminate\Testing\TestResponse<\Illuminate\Http\JsonResponse>  $response
     */
    private function stringAt(\Illuminate\Testing\TestResponse $response, string $key): string
    {
        $value = $response->json($key);
        $this->assertIsString($value, $key.' doit etre une chaine.');

        return $value;
    }

    private function publish(Event $event): Event
    {
        return app(TenantManager::class)->withinTenant(
            $this->company,
            fn (): Event => app(EventPublicationService::class)->publish($event),
        );
    }

    // ── Authentification et RBAC ────────────────────────────────────────────

    public function test_private_surface_rejects_anonymous_requests(): void
    {
        $this->getJson('/api/v1/events')->assertStatus(401);
        $this->postJson('/api/v1/events', ['title' => 'X'])->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id)->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/stats')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/guests')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/budget-lines')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/vendors')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/tasks')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/ticket-types')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/orders')->assertStatus(401);
        $this->getJson('/api/v1/events/'.$this->event->id.'/check-ins')->assertStatus(401);
    }

    public function test_plain_employee_cannot_create_or_manage_an_event(): void
    {
        Sanctum::actingAs($this->plainEmployee);

        // Lecture : tout membre du tenant.
        $this->getJson('/api/v1/events')->assertOk();
        $this->getJson('/api/v1/events/'.$this->event->id)->assertOk();

        // Ecriture : reservee au responsable (deny-by-default).
        $this->postJson('/api/v1/events', ['title' => 'Interdit'])->assertStatus(403);
        $this->patchJson('/api/v1/events/'.$this->event->id, ['title' => 'Interdit'])->assertStatus(403);
        $this->deleteJson('/api/v1/events/'.$this->event->id)->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/publish')->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/guests', ['name' => 'X'])->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/budget-lines', ['label' => 'X'])->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/vendors', ['name' => 'X'])->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/tasks', ['title' => 'X'])->assertStatus(403);
        $this->postJson('/api/v1/events/'.$this->event->id.'/ticket-types', ['name' => 'X'])->assertStatus(403);
    }

    public function test_plain_employee_can_scan_a_ticket(): void
    {
        // Le jour J, n'importe quel collaborateur tient la porte : le scan
        // n'exige aucun role, seulement l'appartenance au tenant.
        Sanctum::actingAs($this->plainEmployee);

        $this->postJson('/api/v1/events/'.$this->event->id.'/check-ins', ['code' => 'INCONNU'])
            ->assertStatus(422);
    }

    // ── Cycle de vie de l'evenement ─────────────────────────────────────────

    public function test_owner_creates_reads_updates_and_deletes_an_event(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events', [
            'title' => 'Mariage de Awa',
            'type' => 'wedding',
            'city' => 'Yaounde',
            'starts_at' => now()->addMonths(2)->toIso8601String(),
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.title', 'Mariage de Awa')
            ->assertJsonPath('data.status', EventStatus::DRAFT->value);

        $id = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$id)->assertOk()->assertJsonPath('data.id', $id);

        $this->patchJson('/api/v1/events/'.$id, ['title' => 'Mariage de Awa et Karim'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Mariage de Awa et Karim');

        $this->deleteJson('/api/v1/events/'.$id)->assertOk()->assertJsonPath('deleted', true);

        $this->getJson('/api/v1/events/'.$id)->assertStatus(404);
    }

    public function test_event_index_filters_by_status_and_search(): void
    {
        Sanctum::actingAs($this->owner);

        $this->makeEvent($this->company, ['title' => 'Concert prive', 'status' => EventStatus::PUBLISHED->value]);

        $this->getJson('/api/v1/events?status=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Concert prive');

        $this->getJson('/api/v1/events?search=gala')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Gala annuel');
    }

    public function test_publish_unpublish_and_archive_drive_the_public_page(): void
    {
        Sanctum::actingAs($this->owner);

        $this->ticketType($this->event);

        $published = $this->postJson('/api/v1/events/'.$this->event->id.'/publish')->assertOk();
        $slug = $this->stringAt($published, 'data.slug');
        $this->assertNotSame('', $slug);

        $this->getJson('/api/v1/public/events/'.$slug)->assertOk();

        $this->postJson('/api/v1/events/'.$this->event->id.'/unpublish')->assertOk();
        $this->getJson('/api/v1/public/events/'.$slug)->assertNotFound();

        $this->postJson('/api/v1/events/'.$this->event->id.'/publish')->assertOk();
        $this->postJson('/api/v1/events/'.$this->event->id.'/archive')
            ->assertOk()
            ->assertJsonPath('data.status', EventStatus::ARCHIVED->value);

        $this->getJson('/api/v1/public/events/'.$slug)->assertNotFound();
    }

    public function test_stats_expose_the_organiser_dashboard(): void
    {
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/events/'.$this->event->id.'/stats')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'event_id', 'status', 'capacity', 'tickets_issued', 'checked_in',
                'orders_paid', 'orders_pending', 'revenue_minor', 'currency',
                'guests_total', 'budget_planned_minor', 'budget_actual_minor',
                'tasks_total', 'tasks_done',
            ]])
            ->assertJsonPath('data.event_id', $this->event->id);
    }

    // ── Billetterie ─────────────────────────────────────────────────────────

    public function test_ticket_type_crud(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events/'.$this->event->id.'/ticket-types', [
            'name' => 'Plein tarif',
            'price_minor' => 500000,
            'quota' => 100,
            'max_per_order' => 4,
        ])->assertStatus(201);

        $typeId = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/ticket-types')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/events/'.$this->event->id.'/ticket-types/'.$typeId, [
            'name' => 'Tarif reduit',
            'price_minor' => 300000,
        ])->assertOk()->assertJsonPath('data.name', 'Tarif reduit');

        $this->deleteJson('/api/v1/events/'.$this->event->id.'/ticket-types/'.$typeId)->assertOk();

        $this->getJson('/api/v1/events/'.$this->event->id.'/ticket-types')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_order_lifecycle_issues_tickets_and_blocks_deletion(): void
    {
        Sanctum::actingAs($this->owner);

        // La billetterie n'ouvre qu'a la publication : un brouillon refuse
        // les commandes (409), c'est l'invariant EVT-02.
        $type = $this->ticketType($this->event);
        $this->publish($this->event);

        $order = $this->postJson('/api/v1/events/'.$this->event->id.'/orders', [
            'ticket_type_id' => $type->id,
            'quantity' => 2,
            'buyer_name' => 'Acheteur Test',
            'payment_method' => 'manual',
        ])->assertStatus(201);

        $orderId = $this->intAt($order, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/events/'.$this->event->id.'/orders/'.$orderId.'/mark-paid')
            ->assertOk();

        $this->getJson('/api/v1/events/'.$this->event->id.'/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Un evenement qui a encaisse de l'argent s'archive, il ne s'efface pas.
        $this->deleteJson('/api/v1/events/'.$this->event->id)->assertStatus(409);
    }

    public function test_order_can_be_cancelled(): void
    {
        Sanctum::actingAs($this->owner);

        $type = $this->ticketType($this->event);
        $this->publish($this->event);

        $orderId = $this->intAt(
            $this->postJson('/api/v1/events/'.$this->event->id.'/orders', [
                'ticket_type_id' => $type->id,
                'quantity' => 1,
                'buyer_name' => 'Acheteur Test',
            ])->assertStatus(201),
            'data.id',
        );

        $this->postJson('/api/v1/events/'.$this->event->id.'/orders/'.$orderId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    // ── Controle d'acces ────────────────────────────────────────────────────

    public function test_check_in_rejects_an_unknown_code_with_422(): void
    {
        Sanctum::actingAs($this->owner);

        $this->postJson('/api/v1/events/'.$this->event->id.'/check-ins', ['code' => 'EV-0000-AAAAAA'])
            ->assertStatus(422)
            ->assertJsonPath('data.admitted', false);

        $this->getJson('/api/v1/events/'.$this->event->id.'/check-ins')->assertOk();
    }

    // ── Invites et RSVP ─────────────────────────────────────────────────────

    public function test_guest_crud_and_bulk_import(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events/'.$this->event->id.'/guests', [
            'name' => 'Awa Ngo',
            'email' => 'awa@example.test',
            'seats' => 2,
        ])->assertStatus(201);

        $guestId = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/guests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total', 1);

        $this->patchJson('/api/v1/events/'.$this->event->id.'/guests/'.$guestId, [
            'name' => 'Awa Ngo Bell',
        ])->assertOk()->assertJsonPath('data.name', 'Awa Ngo Bell');

        $this->postJson('/api/v1/events/'.$this->event->id.'/guests/import', [
            'guests' => [
                ['name' => 'Invite Un', 'seats' => 1],
                ['name' => 'Invite Deux', 'seats' => 3],
            ],
        ])->assertStatus(201)->assertJsonPath('imported', 2);

        $this->getJson('/api/v1/events/'.$this->event->id.'/guests')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->deleteJson('/api/v1/events/'.$this->event->id.'/guests/'.$guestId)->assertOk();
    }

    public function test_guest_import_accepts_pasted_text(): void
    {
        Sanctum::actingAs($this->owner);

        $this->postJson('/api/v1/events/'.$this->event->id.'/guests/import', [
            'raw' => "Nom Un;un@example.test;2\nNom Deux",
        ])->assertStatus(201)->assertJsonPath('imported', 2);
    }

    // ── Checklist de production ─────────────────────────────────────────────

    public function test_task_crud_and_completion(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events/'.$this->event->id.'/tasks', [
            'title' => 'Reserver la salle',
            'priority' => 'high',
        ])->assertStatus(201);

        $taskId = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/events/'.$this->event->id.'/tasks/'.$taskId, ['is_done' => true])
            ->assertOk()
            ->assertJsonPath('data.is_done', true);

        $this->deleteJson('/api/v1/events/'.$this->event->id.'/tasks/'.$taskId)->assertOk();
    }

    // ── Budget et prestataires ──────────────────────────────────────────────

    public function test_budget_line_crud(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events/'.$this->event->id.'/budget-lines', [
            'label' => 'Traiteur',
            'category' => 'catering',
            'planned_minor' => 1500000,
            'actual_minor' => 1400000,
        ])->assertStatus(201);

        $lineId = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/budget-lines')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/events/'.$this->event->id.'/budget-lines/'.$lineId, [
            'actual_minor' => 1600000,
        ])->assertOk()->assertJsonPath('data.actual_minor', 1600000);

        $this->deleteJson('/api/v1/events/'.$this->event->id.'/budget-lines/'.$lineId)->assertOk();
    }

    public function test_vendor_crud(): void
    {
        Sanctum::actingAs($this->owner);

        $created = $this->postJson('/api/v1/events/'.$this->event->id.'/vendors', [
            'name' => 'Traiteur Le Bon Plat',
            'contact_name' => 'M. Fotso',
            'amount_minor' => 1500000,
        ])->assertStatus(201);

        $vendorId = $this->intAt($created, 'data.id');

        $this->getJson('/api/v1/events/'.$this->event->id.'/vendors')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson('/api/v1/events/'.$this->event->id.'/vendors/'.$vendorId, [
            'status' => 'confirmed',
        ])->assertOk()->assertJsonPath('data.status', 'confirmed');

        $this->deleteJson('/api/v1/events/'.$this->event->id.'/vendors/'.$vendorId)->assertOk();
    }

    // ── Isolation tenant ────────────────────────────────────────────────────

    public function test_cross_tenant_event_is_404_everywhere(): void
    {
        $foreign = $this->makeEvent($this->otherCompany, ['title' => 'Evenement B']);

        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/events/'.$foreign->id)->assertStatus(404);
        $this->patchJson('/api/v1/events/'.$foreign->id, ['title' => 'Pirate'])->assertStatus(404);
        $this->deleteJson('/api/v1/events/'.$foreign->id)->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/stats')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/guests')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/budget-lines')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/vendors')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/tasks')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/ticket-types')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/orders')->assertStatus(404);
        $this->getJson('/api/v1/events/'.$foreign->id.'/check-ins')->assertStatus(404);
    }

    public function test_tenant_without_the_events_flag_is_refused(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'CM',
            'currency' => 'XAF',
            'features' => ['notifications' => true],
        ]);

        $owner = Employee::factory()->manager()->create(['company_id' => $company->id]);

        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/events')->assertStatus(403);
    }

    // ── Surface publique ────────────────────────────────────────────────────

    public function test_public_order_and_rsvp_flow(): void
    {
        $type = $this->ticketType($this->event);
        $event = $this->publish($this->event);
        // Le RSVP public doit etre ouvert explicitement sur un evenement
        // billete (sinon la page publique n'expose pas de formulaire RSVP).
        app(TenantManager::class)->withinTenant($this->company, function () use ($event): void {
            $event->forceFill(['rsvp_public' => true])->save();
        });

        $order = $this->postJson('/api/v1/public/events/'.$event->slug.'/orders', [
            'ticket_type_key' => $type->id,
            'quantity' => 1,
            'buyer_name' => 'Visiteur Public',
        ])->assertStatus(201);

        $reference = $this->stringAt($order, 'data.reference');
        $this->assertNotSame('', $reference);

        $this->getJson('/api/v1/public/events/'.$event->slug.'/orders/'.$reference)->assertOk();

        $guest = app(TenantManager::class)->withinTenant($this->company, function () use ($event): EventGuest {
            /** @var EventGuest $guest */
            $guest = EventGuest::create([
                'company_id' => $this->company->id,
                'event_id' => $event->id,
                'name' => 'Invite RSVP',
                'seats' => 2,
                'rsvp_status' => 'pending',
                'rsvp_token' => str_repeat('a', 32),
            ]);

            return $guest;
        });

        $this->postJson('/api/v1/public/events/'.$event->slug.'/rsvp/'.$guest->rsvp_token, [
            'response' => 'accepted',
        ])->assertOk();
    }

    // ── Cablage des controleurs ─────────────────────────────────────────────

    /**
     * Chaque controleur de la verticale doit etre joignable par au moins une
     * route : un controleur ecrit mais jamais route est du code mort, et un
     * controleur route mais absent de ce fichier est une surface non testee.
     *
     * @return array<string, array{class-string}>
     */
    public static function eventControllers(): array
    {
        return [
            'event' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventController::class],
            'ticket type' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventTicketTypeController::class],
            'order' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventOrderController::class],
            'check-in' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventCheckInController::class],
            'guest' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventGuestController::class],
            'task' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventTaskController::class],
            'budget' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventBudgetController::class],
            'vendor' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventVendorController::class],
            'public' => [\App\Modules\Events\Interfaces\Api\V1\Controllers\EventPublicController::class],
        ];
    }

    /**
     * @param  class-string  $controller
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('eventControllers')]
    public function test_every_event_controller_is_wired_to_a_route(string $controller): void
    {
        $wired = collect(app('router')->getRoutes()->getRoutes())
            ->contains(fn ($route): bool => str_starts_with(
                (string) $route->getActionName(),
                $controller.'@',
            ));

        $this->assertTrue($wired, $controller.' n\'est cable a aucune route.');
    }

    public function test_public_order_on_unknown_slug_is_404(): void
    {
        $this->postJson('/api/v1/public/events/slug-inconnu/orders', [
            'ticket_type_key' => 1,
            'quantity' => 1,
            'buyer_name' => 'X',
        ])->assertStatus(404);
    }
}
