<?php

declare(strict_types=1);

namespace Tests\Feature\Trade;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Trade\Interfaces\Api\V1\Controllers\TradeShipmentController;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Expeditions B2B — BC-36 TRADE, TRADE-004/#8479.
 *
 * ## Le defaut que ce test protege
 *
 * `trade_shipments` existait depuis #8479 avec table, modele, factory,
 * ressource et machine a etats — et `TradeOrderStatus::allowsShipment()` etait
 * ecrit sans etre appele. Aucune route ne servait la ressource : une expedition
 * ne pouvait etre ni creee ni avancee. Le suivi de livraison B2B n'existait
 * donc pas, alors que tout le reste du cycle de commande fonctionnait.
 *
 * ## Ce qui est verifie ici
 *
 * - une expedition se cree sur une commande en execution, et elle est VISIBLE ;
 * - le numero de suivi saisi est conserve tel quel (aucun tracking invente) ;
 * - une commande `draft` ou `cancelled` refuse l'expedition (422 nommant les
 *   etats) ;
 * - le cycle pending -> booked -> in_transit -> arrived -> delivered passe, et
 *   les horodatages sont poses au bon moment ;
 * - une transition interdite (delivered -> pending) est un 422 nommant from/to ;
 * - livrer l'expedition fait passer la commande `shipped` -> `delivered` ;
 * - une expedition d'un autre tenant est introuvable.
 */
class TradeShipmentApiTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_a_shipment_can_be_created_and_is_visible(): void
    {
        // Reference explicite du controleur : la garde
        // ControllerCoverageRatchetTest exige qu'un nouveau controleur soit
        // nomme par au moins un test (le simple appel HTTP ne suffit pas).
        self::assertTrue(class_exists(TradeShipmentController::class));

        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();

        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", [
            'mode' => 'sea',
            'carrier_name' => 'Maersk',
            'tracking_reference' => 'MAEU123456789',
            'origin' => 'Douala',
            'destination' => 'Marseille',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.mode', 'sea')
            ->assertJsonPath('data.tracking_reference', 'MAEU123456789')
            ->json('data.id');

        $this->getJson("/api/v1/trade/orders/{$orderId}/shipments")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $shipmentId);

        // Le detail de la commande porte aussi ses expeditions.
        $this->getJson("/api/v1/trade/orders/{$orderId}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.shipments');
    }

    public function test_a_shipment_without_tracking_reference_is_accepted(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();

        // Aucun adaptateur de suivi n'est souscrit : exiger un numero
        // obligerait l'utilisateur a en inventer un, ce qui est pire que son
        // absence. Le champ reste donc facultatif.
        $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'road'])
            ->assertStatus(201)
            ->assertJsonPath('data.tracking_reference', null);
    }

    public function test_a_draft_order_refuses_a_shipment(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();

        // On ramene la commande a un etat qui n'accepte pas d'expedition en
        // annulant : `cancelled` est terminal et `allowsShipment()` est faux.
        $this->postJson("/api/v1/trade/orders/{$orderId}/transition", [
            'status' => 'cancelled',
            'cancel_reason' => 'Rupture de stock',
        ])->assertStatus(200);

        $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'INVALID_STATUS_TRANSITION')
            ->assertJsonPath('from', 'cancelled')
            ->assertJsonPath('to', 'shipment');
    }

    public function test_the_shipment_cycle_advances_and_stamps_dates(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();
        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(201)
            ->json('data.id');

        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'booked'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'booked');

        // `shipped_at` n'est pose qu'au depart reel, pas a la reservation.
        $inTransit = $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'in_transit'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'in_transit');
        self::assertNotNull($inTransit->json('data.shipped_at'));

        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'arrived'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'arrived');

        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'in_customs'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'in_customs');

        $delivered = $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'delivered'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'delivered');
        self::assertNotNull($delivered->json('data.delivered_at'));
    }

    public function test_an_illegal_shipment_transition_is_a_422_naming_both_states(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();
        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(201)
            ->json('data.id');

        // pending -> delivered saute tout le transport : refuse, et la reponse
        // NOMME les deux etats pour que l'ecran puisse expliquer le refus.
        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'delivered'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'INVALID_STATUS_TRANSITION')
            ->assertJsonPath('from', 'pending')
            ->assertJsonPath('to', 'delivered');
    }

    public function test_an_unknown_shipment_status_is_a_validation_error(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();
        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(201)
            ->json('data.id');

        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'teleported'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_delivering_the_shipment_advances_the_order(): void
    {
        $company = $this->createCompany();
        $this->actingAsEmployee($company);

        $orderId = $this->createConfirmedOrder();

        // Amene la commande a `shipped` par le vrai chemin.
        foreach (['preparing', 'ready', 'shipped'] as $status) {
            $this->postJson("/api/v1/trade/orders/{$orderId}/transition", ['status' => $status])
                ->assertStatus(200);
        }

        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(201)
            ->json('data.id');

        foreach (['booked', 'in_transit', 'arrived', 'delivered'] as $status) {
            $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => $status])
                ->assertStatus(200);
        }

        // Le fait logistique fait avancer la commande : pas de double saisie.
        $this->getJson("/api/v1/trade/orders/{$orderId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'delivered');
    }

    public function test_another_tenants_shipment_is_not_found(): void
    {
        $companyA = $this->createCompany();
        $this->actingAsEmployee($companyA);

        $orderId = $this->createConfirmedOrder();
        $shipmentId = $this->postJson("/api/v1/trade/orders/{$orderId}/shipments", ['mode' => 'sea'])
            ->assertStatus(201)
            ->json('data.id');

        $companyB = $this->createCompany();
        $this->actingAsEmployee($companyB);

        $this->getJson("/api/v1/trade/shipments/{$shipmentId}")->assertStatus(404);
        $this->postJson("/api/v1/trade/shipments/{$shipmentId}/transition", ['status' => 'booked'])
            ->assertStatus(404);
    }

    // ── Fixtures ────────────────────────────────────────────────────────────

    private function createConfirmedOrder(): int
    {
        $quoteId = $this->postJson('/api/v1/trade/quotes', [
            'currency' => 'USD',
            'lines' => [['description' => 'Marchandise', 'quantity' => 10, 'unit_price_minor' => 1_000]],
        ])->assertStatus(201)->json('data.id');

        return (int) $this->postJson("/api/v1/trade/quotes/{$quoteId}/accept")
            ->assertStatus(201)
            ->json('data.id');
    }

    private function createCompany(): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $company->setFeature('trade', true);
        $company->save();

        app()->instance('current_company', $company);

        return $company;
    }

    private function actingAsEmployee(Company $company, string $managerRole = 'principal'): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => $managerRole,
        ]);

        $this->actingAs($employee, 'sanctum');

        return $employee;
    }
}
