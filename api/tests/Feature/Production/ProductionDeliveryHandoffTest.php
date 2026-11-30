<?php

declare(strict_types=1);

namespace Tests\Feature\Production;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Events\ProductionReleased;
use App\Modules\Delivery\Domain\Models\Delivery;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;
use App\Modules\Production\Domain\Models\ProductionWorkOrder;
use App\Modules\Production\Domain\Models\ProductionWorkshop;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * BC-42 -> BC-26 (#10056) — passage de relais production -> livraison.
 *
 * Ce que ces tests prouvent, et rien de plus :
 *
 *  1. une production validee avec une adresse cree UNE livraison BC-26 de
 *     source `production`, referencee par l'ordre (`OF-...`) ;
 *  2. le rejeu de l'evenement ne cree pas de doublon (idempotence portee par
 *     l'unicite (company_id, source, source_reference)) ;
 *  3. une production sans adresse (retrait sur place) ne cree AUCUNE
 *     livraison — le listener n'invente pas d'adresse ;
 *  4. un tenant sans le module `delivery` ne recoit aucune ligne ;
 *  5. le type de livraison demande (`food`, `parcel`, ...) est conserve, et
 *     une valeur inconnue retombe sur `order` plutot que d'echouer.
 */
class ProductionDeliveryHandoffTest extends TestCase
{
    use RefreshTenantDatabase;

    private function company(bool $withDelivery = true): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'SN', 'currency' => 'XOF']);
        $company->setFeature('production', true);

        if ($withDelivery) {
            $company->setFeature('delivery', true);
        }

        $company->save();

        return $company;
    }

    private function principal(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    private function workshop(Company $company): ProductionWorkshop
    {
        /** @var ProductionWorkshop $workshop */
        $workshop = ProductionWorkshop::query()->create([
            'company_id' => $company->id,
            'name' => 'Atelier Test',
            'code' => 'TST',
            'is_active' => true,
        ]);

        return $workshop;
    }

    /**
     * Amene un ordre jusqu'a `released` par l'API reelle, et retourne son id.
     *
     * @param  array<string, mixed>  $orderRequestPayload
     */
    private function releaseThroughApi(Company $company, array $orderRequestPayload): int
    {
        $principal = $this->principal($company);
        $workshop = $this->workshop($company);

        $created = $this->postJson('/api/v1/production/order-requests', $orderRequestPayload)
            ->assertStatus(201);

        $orderRequestId = $created->json('data.order_request.id');

        $workOrderId = $this->postJson("/api/v1/production/order-requests/{$orderRequestId}/work-order", [
            'workshop_id' => $workshop->id,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/start")->assertOk();

        $taskId = $this->postJson("/api/v1/production/work-orders/{$workOrderId}/tasks", [
            'label' => 'Fabrication',
            'kind' => 'transformation',
            'is_required' => true,
            'assigned_employee_id' => $principal->id,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/tasks/{$taskId}/complete")
            ->assertOk();

        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/quality-checks", [
            'result' => 'passed',
            'checked_quantity' => 1,
            'rejected_quantity' => 0,
        ])->assertStatus(201);

        $this->postJson("/api/v1/production/work-orders/{$workOrderId}/release")->assertOk();

        return (int) $workOrderId;
    }

    public function test_released_production_creates_a_delivery(): void
    {
        $company = $this->company();

        $workOrderId = $this->releaseThroughApi($company, [
            'product_label' => 'Table sur mesure',
            'quantity' => 1,
            'customer_name' => 'Awa Diop',
            'customer_phone' => '+221770000000',
            'delivery_address' => '12 rue des Artisans',
            'delivery_city' => 'Dakar',
        ]);

        /** @var ProductionWorkOrder $workOrder */
        $workOrder = ProductionWorkOrder::query()->findOrFail($workOrderId);

        /** @var Delivery|null $delivery */
        $delivery = Delivery::query()
            ->where('company_id', $company->id)
            ->where('source', 'production')
            ->where('source_reference', $workOrder->reference)
            ->first();

        $this->assertNotNull($delivery, 'Une production validee avec adresse doit creer une livraison.');
        $this->assertSame('created', $delivery->status);
        $this->assertSame('order', $delivery->type);
        $this->assertSame('Awa Diop', $delivery->dropoff_contact);
        $this->assertSame('+221770000000', $delivery->dropoff_phone);
        $this->assertSame('12 rue des Artisans, Dakar', $delivery->dropoff_address);
        $this->assertSame('Table sur mesure', $delivery->pickup_contact);
    }

    public function test_replaying_the_event_does_not_duplicate_the_delivery(): void
    {
        $company = $this->company();

        $workOrderId = $this->releaseThroughApi($company, [
            'product_label' => 'Commode',
            'quantity' => 1,
            'customer_name' => 'Moussa Fall',
            'delivery_address' => 'Cite Keur Gorgui',
        ]);

        /** @var ProductionWorkOrder $workOrder */
        $workOrder = ProductionWorkOrder::query()->findOrFail($workOrderId);

        $this->assertSame(1, Delivery::query()->where('source', 'production')->count());

        // Rejeu du meme fait (retry de file, double dispatch) : aucune ligne
        // supplementaire, l'unicite (company, source, source_reference) tient.
        event(new ProductionReleased(
            companyId: (string) $workOrder->company_id,
            workOrderId: (int) $workOrder->id,
            reference: (string) $workOrder->reference,
            productId: null,
            productLabel: (string) $workOrder->product_label,
            quantity: 1.0,
            customerName: 'Moussa Fall',
            customerPhone: null,
            deliveryAddress: 'Cite Keur Gorgui',
            deliveryCity: null,
            deliveryType: 'order',
            releasedAt: null,
        ));

        // assertCount sur la collection : PHPStan ne peut pas replier le
        // resultat sur la valeur deja assertee plus haut (contrairement a
        // assertSame(1, count()) qu'il signale comme toujours vrai).
        $this->assertCount(1, Delivery::query()->where('source', 'production')->get());
        $this->assertSame('Cite Keur Gorgui', Delivery::query()->where('source', 'production')->value('dropoff_address'));
    }

    public function test_a_production_without_address_creates_no_delivery(): void
    {
        $company = $this->company();

        $this->releaseThroughApi($company, [
            'product_label' => 'Chaise',
            'quantity' => 1,
            'customer_name' => 'Retrait sur place',
        ]);

        $this->assertSame(0, Delivery::query()->where('source', 'production')->count());
    }

    public function test_a_tenant_without_the_delivery_module_gets_no_delivery(): void
    {
        $company = $this->company(withDelivery: false);

        $this->releaseThroughApi($company, [
            'product_label' => 'Table',
            'quantity' => 1,
            'customer_name' => 'Awa Diop',
            'delivery_address' => '12 rue des Artisans',
        ]);

        $this->assertSame(0, Delivery::query()->where('source', 'production')->count());
    }

    public function test_the_requested_delivery_type_is_preserved(): void
    {
        $company = $this->company();

        $workOrderId = $this->releaseThroughApi($company, [
            'product_label' => 'Plateau repas',
            'quantity' => 1,
            'customer_name' => 'Restaurant Chez Fatou',
            'delivery_address' => 'Almadies',
            'delivery_type' => 'food',
        ]);

        /** @var ProductionWorkOrder $workOrder */
        $workOrder = ProductionWorkOrder::query()->findOrFail($workOrderId);

        /** @var Delivery $delivery */
        $delivery = Delivery::query()
            ->where('source', 'production')
            ->where('source_reference', $workOrder->reference)
            ->firstOrFail();

        $this->assertSame('food', $delivery->type);
    }

    public function test_an_unknown_delivery_type_falls_back_to_order(): void
    {
        $company = $this->company();

        $workOrderId = $this->releaseThroughApi($company, [
            'product_label' => 'Piece speciale',
            'quantity' => 1,
            'customer_name' => 'Client B2B',
            'delivery_address' => 'Zone industrielle',
        ]);

        /** @var ProductionWorkOrder $workOrder */
        $workOrder = ProductionWorkOrder::query()->findOrFail($workOrderId);

        // L'evenement porte une valeur hors liste : le listener doit retomber
        // sur `order`, pas echouer et perdre la livraison.
        event(new ProductionReleased(
            companyId: (string) $workOrder->company_id,
            workOrderId: (int) $workOrder->id,
            reference: 'OF-2026-ZZZZZZ',
            productId: null,
            productLabel: 'Piece speciale',
            quantity: 1.0,
            customerName: 'Client B2B',
            customerPhone: null,
            deliveryAddress: 'Zone industrielle',
            deliveryCity: null,
            deliveryType: 'not-a-real-type',
            releasedAt: null,
        ));

        /** @var Delivery $delivery */
        $delivery = Delivery::query()
            ->where('source', 'production')
            ->where('source_reference', 'OF-2026-ZZZZZZ')
            ->firstOrFail();

        $this->assertSame('order', $delivery->type);
    }

    public function test_the_order_request_keeps_the_delivery_address(): void
    {
        $company = $this->company();
        $this->principal($company);

        $created = $this->postJson('/api/v1/production/order-requests', [
            'product_label' => 'Buffet',
            'quantity' => 1,
            'customer_name' => 'Awa Diop',
            'delivery_address' => 'Point E',
            'delivery_city' => 'Dakar',
            'delivery_type' => 'parcel',
        ])->assertStatus(201);

        /** @var ProductionOrderRequest $request */
        $request = ProductionOrderRequest::query()->findOrFail($created->json('data.order_request.id'));

        $this->assertSame('Point E', $request->delivery_address);
        $this->assertSame('Dakar', $request->delivery_city);
        $this->assertSame('parcel', $request->delivery_type);
    }
}
