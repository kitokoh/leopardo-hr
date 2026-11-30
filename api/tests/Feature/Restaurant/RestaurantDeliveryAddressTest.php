<?php

declare(strict_types=1);

namespace Tests\Feature\Restaurant;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantDelivery;
use App\Modules\RestaurantManager\Domain\Models\RestaurantDeliveryRider;
use App\Modules\RestaurantManager\Domain\Models\RestaurantDeliveryZone;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Livraison de NOURRITURE — adresse de destination (#10060).
 *
 * ## Le defaut que ce test protege
 *
 * `restaurant_orders` acceptait `order_type = 'delivery'` et
 * `RestaurantDelivery` savait suivre une course — mais la commande ne portait
 * AUCUNE adresse. Consequence mesuree dans le code :
 *
 *  - le formulaire public de commande n'avait aucun champ d'adresse, donc un
 *    client ne pouvait pas indiquer ou se faire livrer ;
 *  - `RestaurantMobileRiderService::present()` renvoyait `zone?->name` dans le
 *    champ `address` : le livreur partait avec le NOM D'UNE ZONE
 *    (« Plateau ») au lieu d'une destination.
 *
 * ## Ce qui est verifie ici
 *
 * - une commande de livraison conserve l'adresse saisie ;
 * - le livreur recoit cette adresse REELLE, pas le nom de la zone ;
 * - une commande a emporter n'a pas d'adresse et reste valide ;
 * - l'adresse survit a la creation de la course (elle est sur la commande).
 */
class RestaurantDeliveryAddressTest extends TestCase
{
    use RefreshTenantDatabase;

    private function company(): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $company->setFeature('restaurantmanager', true);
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
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    public function test_a_delivery_order_keeps_its_address(): void
    {
        $company = $this->company();
        $this->principal($company);

        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::factory()->create(['company_id' => $company->id]);

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'order_type' => 'delivery',
            'status' => 'ready',
            'currency' => 'XAF',
            'delivery_address' => 'Rue 12, Bonapriso, Douala',
            'delivery_instructions' => 'Portail bleu, appeler en arrivant',
        ]);

        $this->assertSame('Rue 12, Bonapriso, Douala', $order->delivery_address);
        $this->assertSame('Portail bleu, appeler en arrivant', $order->delivery_instructions);
    }

    public function test_the_rider_receives_the_real_address_not_the_zone_name(): void
    {
        $company = $this->company();
        $this->principal($company);

        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::factory()->create(['company_id' => $company->id]);

        /** @var RestaurantDeliveryZone $zone */
        $zone = RestaurantDeliveryZone::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'name' => 'Plateau',
            'fee_minor' => 1500,
        ]);

        /** @var RestaurantDeliveryRider $rider */
        $rider = RestaurantDeliveryRider::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $order = RestaurantOrder::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'order_type' => 'delivery',
            'status' => 'ready',
            'currency' => 'XAF',
            'delivery_address' => 'Rue 12, Bonapriso, Douala',
            'delivery_instructions' => 'Portail bleu',
        ]);

        /** @var RestaurantDelivery $delivery */
        $delivery = RestaurantDelivery::factory()->create([
            'company_id' => $company->id,
            'order_id' => $order->id,
            'zone_id' => $zone->id,
            'rider_id' => $rider->id,
            'status' => 'assigned',
        ]);

        // Le livreur se connecte avec SON compte employe : `riderFor()`
        // resout le livreur par `employee_id`, donc le lien doit exister.
        /** @var Employee $riderEmployee */
        $riderEmployee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
        ]);
        // `employee_id` est typee `int<0, max>|null` par le docblock du modele
        // (colonne non signee). On borne explicitement la valeur pour que le
        // contrat de type soit respecte — et on echoue si la base rend un id
        // negatif, ce qui serait un vrai defaut de donnees.
        $employeeId = (int) $riderEmployee->id;
        if ($employeeId < 0) {
            self::fail('employee_id negatif : donnee invalide en base');
        }
        $rider->employee_id = $employeeId;
        $rider->save();

        Sanctum::actingAs($riderEmployee);

        $this->getJson("/api/v1/restaurant/mobile/rider/deliveries/{$delivery->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.address', 'Rue 12, Bonapriso, Douala')
            ->assertJsonPath('data.delivery_instructions', 'Portail bleu');
    }

    public function test_a_takeaway_order_needs_no_address(): void
    {
        $company = $this->company();
        $this->principal($company);

        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::factory()->create(['company_id' => $company->id]);

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'order_type' => 'takeaway',
            'status' => 'ready',
            'currency' => 'XAF',
        ]);

        // L'absence d'adresse est un cas LEGITIME pour un retrait : la rendre
        // obligatoire rendrait la commande a emporter impossible.
        $this->assertNull($order->delivery_address);
    }

    public function test_the_address_survives_delivery_creation(): void
    {
        $company = $this->company();
        $this->principal($company);

        /** @var RestaurantBranch $branch */
        $branch = RestaurantBranch::factory()->create(['company_id' => $company->id]);

        /** @var RestaurantDeliveryZone $zone */
        $zone = RestaurantDeliveryZone::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'fee_minor' => 1500,
        ]);

        /** @var RestaurantOrder $order */
        $order = RestaurantOrder::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'order_type' => 'delivery',
            'status' => 'ready',
            'currency' => 'XAF',
            'delivery_address' => 'Akwa, Douala',
        ]);

        $this->postJson("/api/v1/restaurant/orders/{$order->id}/delivery", ['zone_id' => $zone->id])
            ->assertStatus(201);

        // L'adresse vit sur la COMMANDE : creer la course ne la deplace pas et
        // ne la perd pas.
        $order->refresh();
        $this->assertSame('Akwa, Douala', $order->delivery_address);
    }
}
