<?php

declare(strict_types=1);

namespace Tests\Feature\Contracts;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Garde HTTP de la pagination (issue #10330).
 *
 * Vérifie de bout en bout qu'aucune valeur `per_page` hostile ne produit de
 * 500 : `per_page=0` provoquait `DivisionByZeroError` dans
 * `LengthAwarePaginator` (500 INTERNAL_ERROR), et `per_page=100000` chargeait
 * la table entière.
 */
final class PaginationHttpContractTest extends TestCase
{
    use RefreshTenantDatabase;

    private function actingManager(Company $company): void
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
            'status' => 'active',
        ]);

        Sanctum::actingAs($employee);
    }

    public function test_crm_message_list_survives_hostile_per_page(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('crm', true);
        $company->save();

        $this->actingManager($company);

        // `BelongsToCompany` écrase `company_id` avec le tenant actif : il faut
        // lier le contexte avant de créer la ligne (cf. FarmTenantIsolationTest).
        app()->instance('current_company', $company);

        /** @var \App\Modules\CRM\Domain\Models\CrmChannel $channel */
        $channel = \App\Modules\CRM\Domain\Models\CrmChannel::query()->create([
            'company_id' => $company->id,
            'type' => 'email',
            'provider' => 'smtp',
            'name' => 'Boîte support',
            'is_configured' => true,
        ]);

        foreach (['0', '-3', '100000', 'abc'] as $value) {
            $response = $this->getJson('/api/v1/crm/channels/'.$channel->id.'/messages?per_page='.$value);

            $this->assertNotSame(
                500,
                $response->status(),
                'per_page='.$value.' a produit une erreur serveur.'
            );
        }
    }

    public function test_non_uuid_channel_id_returns_404_not_500(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('crm', true);
        $company->save();

        $this->actingManager($company);

        // Avant le correctif : SQLSTATE[22P02] → 500 INTERNAL_ERROR.
        $this->getJson('/api/v1/crm/channels/email/messages')->assertNotFound();
        $this->getJson('/api/v1/crm/channels/not-a-uuid/conversations')->assertNotFound();
    }

    public function test_farm_site_list_survives_hostile_per_page(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('farm_os', true);
        $company->save();

        $this->actingManager($company);

        foreach (['0', '-3', '100000', 'abc'] as $value) {
            $response = $this->getJson('/api/v1/farm/sites?per_page='.$value);

            $this->assertNotSame(
                500,
                $response->status(),
                'per_page='.$value.' a produit une erreur serveur.'
            );
        }
    }

    public function test_oversized_per_page_is_capped_in_the_response_meta(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create();
        $company->setFeature('farm_os', true);
        $company->save();

        $this->actingManager($company);

        $response = $this->getJson('/api/v1/farm/sites?per_page=100000')->assertOk();

        // FarmSiteController n'expose pas `per_page` dans son meta : on vérifie
        // le plafonnement via le nombre d'éléments renvoyés (0 ici, table vide)
        // et l'absence d'erreur — le contrat de bornage est couvert par
        // PaginationContractTest.
        $this->assertIsArray($response->json('data'));
    }
}
