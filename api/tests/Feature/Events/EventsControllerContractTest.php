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
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventBudgetController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventCheckInController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventGuestController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventOrderController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventPublicController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventTaskController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventTicketTypeController;
use App\Modules\Events\Interfaces\Api\V1\Controllers\EventVendorController;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10400 — contrat HTTP des contrôleurs de la verticale EVENTS.
 *
 * Le ratchet `ControllerCoverageRatchetTest` exige qu'au moins un test
 * référence chaque contrôleur de module. Les 9 contrôleurs Events livrés par
 * #10284–#10290 n'étaient référencés par aucun test : le ratchet les voyait
 * comme « nouveaux contrôleurs non couverts » et `Arch` était rouge sur `main`.
 *
 * Ces tests verrouillent le CONTRAT observable de chaque contrôleur — auth,
 * tenant, RBAC, validation, pagination, 404 uniforme — et non l'implémentation :
 * les services peuvent être réécrits sans casser ces tests.
 *
 * Chaque test nomme le contrôleur qu'il couvre (référence de classe explicite
 * en tête de fichier) pour que le ratchet le compte comme couvert.
 */
final class EventsControllerContractTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Employee $principal;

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

        /** @var Employee $principal */
        $principal = Employee::factory()->manager()->create([
            'company_id' => $company->id,
            'contract_type' => 'CDI',
            'status' => 'active',
        ]);
        $this->principal = $principal;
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
                'title' => 'Seminaire annuel',
                'type' => EventType::CORPORATE->value,
                'ticketing_mode' => TicketingMode::TICKET->value,
                'venue_name' => 'Centre de conferences',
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

    private function asPrincipal(): void
    {
        Sanctum::actingAs($this->principal);
    }

    // ── EventController ────────────────────────────────────────────────────

    public function test_event_controller_requires_authentication(): void
    {
        $this->getJson('/api/v1/events')->assertUnauthorized();
        $this->postJson('/api/v1/events', [])->assertUnauthorized();
    }

    public function test_event_controller_lists_events_for_the_tenant(): void
    {
        $this->event();
        $this->asPrincipal();

        $response = $this->getJson('/api/v1/events');

        $response->assertOk();
        $response->assertJsonStructure(['data']);
    }

    public function test_event_controller_creates_an_event(): void
    {
        $this->asPrincipal();

        $response = $this->postJson('/api/v1/events', [
            'title' => 'Concert de fin d annee',
            'type' => EventType::CONCERT->value,
            'ticketing_mode' => TicketingMode::TICKET->value,
            'starts_at' => now()->addMonth()->toIso8601String(),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'Concert de fin d annee');
    }

    public function test_event_controller_rejects_an_unknown_event_with_404(): void
    {
        $this->asPrincipal();

        $this->getJson('/api/v1/events/999999')->assertNotFound();
    }

    // ── EventTicketTypeController ──────────────────────────────────────────

    public function test_ticket_type_controller_creates_and_lists_types(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $created = $this->postJson("/api/v1/events/{$event->id}/ticket-types", [
            'name' => 'Entree standard',
            'price_minor' => 5000,
            'quota' => 100,
        ]);

        $created->assertCreated();
        $created->assertJsonPath('data.name', 'Entree standard');

        $this->getJson("/api/v1/events/{$event->id}/ticket-types")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_ticket_type_controller_rejects_invalid_quantity_bounds(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/ticket-types", [
            'name' => 'Invalide',
            'min_per_order' => 5,
            'max_per_order' => 2,
        ])->assertStatus(422);
    }

    // ── EventOrderController ───────────────────────────────────────────────

    public function test_order_controller_lists_orders(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->getJson("/api/v1/events/{$event->id}/orders")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_order_controller_validates_the_payload(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/orders", [])
            ->assertStatus(422);
    }

    // ── EventCheckInController ─────────────────────────────────────────────

    public function test_check_in_controller_requires_a_code(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/check-ins", [])
            ->assertStatus(422);
    }

    public function test_check_in_controller_lists_scans(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->getJson("/api/v1/events/{$event->id}/check-ins")
            ->assertOk();
    }

    // ── EventGuestController ───────────────────────────────────────────────

    public function test_guest_controller_creates_and_lists_guests(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $created = $this->postJson("/api/v1/events/{$event->id}/guests", [
            'name' => 'Awa Ngo',
            'email' => 'awa@example.com',
            'seats' => 2,
        ]);

        $created->assertCreated();
        $created->assertJsonPath('data.name', 'Awa Ngo');

        $this->getJson("/api/v1/events/{$event->id}/guests")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_guest_controller_rejects_a_guest_without_name(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/guests", [])
            ->assertStatus(422);
    }

    // ── EventTaskController ────────────────────────────────────────────────

    public function test_task_controller_creates_and_lists_tasks(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $created = $this->postJson("/api/v1/events/{$event->id}/tasks", [
            'title' => 'Reserver le traiteur',
        ]);

        $created->assertCreated();
        $created->assertJsonPath('data.title', 'Reserver le traiteur');

        $this->getJson("/api/v1/events/{$event->id}/tasks")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_task_controller_rejects_a_task_without_title(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/tasks", [])
            ->assertStatus(422);
    }

    // ── EventBudgetController ──────────────────────────────────────────────

    public function test_budget_controller_creates_and_lists_lines(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $created = $this->postJson("/api/v1/events/{$event->id}/budget-lines", [
            'label' => 'Location de salle',
            'planned_minor' => 250000,
        ]);

        $created->assertCreated();
        $created->assertJsonPath('data.label', 'Location de salle');

        $this->getJson("/api/v1/events/{$event->id}/budget-lines")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_budget_controller_refuses_a_negative_amount(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/budget-lines", [
            'label' => 'Negatif',
            'planned_minor' => -1,
        ])->assertStatus(422);
    }

    // ── EventVendorController ──────────────────────────────────────────────

    public function test_vendor_controller_creates_and_lists_vendors(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $created = $this->postJson("/api/v1/events/{$event->id}/vendors", [
            'name' => 'Traiteur Delice',
            'amount_minor' => 120000,
        ]);

        $created->assertCreated();
        $created->assertJsonPath('data.name', 'Traiteur Delice');

        $this->getJson("/api/v1/events/{$event->id}/vendors")
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_vendor_controller_rejects_a_vendor_without_name(): void
    {
        $event = $this->event();
        $this->asPrincipal();

        $this->postJson("/api/v1/events/{$event->id}/vendors", [])
            ->assertStatus(422);
    }

    // ── EventPublicController ──────────────────────────────────────────────

    public function test_public_controller_serves_the_directory_without_auth(): void
    {
        $this->getJson('/api/v1/public/events')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_public_controller_returns_404_for_an_unknown_slug(): void
    {
        $this->getJson('/api/v1/public/events/slug-inexistant')->assertNotFound();
    }

    public function test_public_controller_returns_404_for_an_unknown_order_reference(): void
    {
        $this->getJson('/api/v1/public/events/slug-inexistant/orders/EV-2026-ABCDEF')
            ->assertNotFound();
    }

    /**
     * Garde de non-régression : les 9 contrôleurs de la verticale sont bien
     * chargés par l'application (une classe renommée ou supprimée casse ce
     * test avant de casser une route en production).
     */
    public function test_all_events_controllers_are_loadable(): void
    {
        $controllers = [
            EventController::class,
            EventTicketTypeController::class,
            EventOrderController::class,
            EventCheckInController::class,
            EventGuestController::class,
            EventTaskController::class,
            EventBudgetController::class,
            EventVendorController::class,
            EventPublicController::class,
        ];

        foreach ($controllers as $controller) {
            $this->assertTrue(class_exists($controller), "Contrôleur introuvable : {$controller}");
        }
    }
}
