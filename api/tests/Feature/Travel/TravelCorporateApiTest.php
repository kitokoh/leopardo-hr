<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Application\Actions\GenerateTripSeatsAction;
use App\Modules\TravelAgency\Domain\Enums\QuoteStatus;
use App\Modules\TravelAgency\Domain\Models\TravelClass;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use App\Modules\TravelAgency\Domain\Models\TravelQuote;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-803 (#6094) — Réservations de groupe / corporate.
 *
 * Couvre le critère d'acceptation : DEVIS respecté (même trajet, même
 * effectif, montant ≤ devis) et PLAFONDS corporate respectés (cumul des
 * réservations ouvertes ≤ crédit) ; taille minimale de groupe.
 */
class TravelCorporateApiTest extends TestCase
{
    use RefreshTenantDatabase;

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

    private function activateTravel(Company $company): void
    {
        $company->setFeature('travelagency', true);
        $company->save();
    }

    /**
     * Trajet publié (tarif 10 000/adulte) + compte corporate plafonné.
     *
     * @return array{trip: int, class: int, account: int}
     */
    private function fixtures(Company $company, int $creditLimit = 100000): array
    {
        return app(TenantManager::class)->withinTenant($company, function () use ($company, $creditLimit): array {
            $trip = TravelTrip::factory()->create(['status' => 'published', 'total_seats' => 60]);
            app(GenerateTripSeatsAction::class)->execute($trip);

            $class = TravelClass::factory()->create();
            TravelTripPrice::factory()->create([
                'trip_id' => $trip->id,
                'class_id' => $class->id,
                'adult_price_minor' => 10000,
            ]);

            $account = TravelCorporateAccount::factory()->create([
                'company_id' => $company->id,
                'name' => 'Compte corporate de référence',
                'credit_limit_minor' => $creditLimit,
            ]);

            return ['trip' => $trip->id, 'class' => $class->id, 'account' => $account->id];
        });
    }

    private function passengerPayload(int $classId): array
    {
        return ['full_name' => 'Passager corporate', 'age_category' => 'adult', 'class_id' => $classId];
    }

    public function test_corporate_accounts_and_quotes_paginate_without_leaking_other_tenants(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);
        $fx = $this->fixtures($company);

        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'FR', 'currency' => 'EUR']);
        app(TenantManager::class)->withinTenant($other, function () use ($other): void {
            TravelCorporateAccount::factory()->create([
                'company_id' => $other->id,
                'name' => 'Compte autre tenant',
            ]);

            $trip = TravelTrip::factory()->create(['status' => 'published']);
            TravelQuote::factory()->create([
                'company_id' => $other->id,
                'trip_id' => $trip->id,
                'status' => QuoteStatus::DRAFT,
            ]);
        });

        $accounts = app(TenantManager::class)->withinTenant(
            $company,
            fn () => TravelCorporateAccount::factory()
                ->count(64)
                ->sequence(fn (\Illuminate\Database\Eloquent\Factories\Sequence $sequence) => [
                    'name' => 'Compte pagination '.$sequence->index,
                ])
                ->create([
                    'company_id' => $company->id,
                ]),
        );
        $quotes = app(TenantManager::class)->withinTenant(
            $company,
            fn () => TravelQuote::factory()->count(65)->create([
                'company_id' => $company->id,
                'corporate_account_id' => $fx['account'],
                'trip_id' => $fx['trip'],
                'class_id' => $fx['class'],
                'passengers_count' => 5,
            ]),
        );

        $accountIds = [];
        for ($page = 1; $page <= 3; $page++) {
            $response = $this->getJson('/api/v1/travel/corporate-accounts?per_page=25&page='.$page)->assertOk();
            $response->assertJsonPath('meta.current_page', $page)
                ->assertJsonPath('meta.last_page', 3)
                ->assertJsonPath('meta.per_page', 25)
                ->assertJsonPath('meta.total', 65);
            $response->assertJsonCount($page === 3 ? 15 : 25, 'data');
            $accountIds = array_merge($accountIds, array_column($response->json('data'), 'id'));
        }

        $expectedAccountIds = array_merge([$fx['account']], $accounts->modelKeys());
        sort($expectedAccountIds);
        sort($accountIds);
        self::assertSame($expectedAccountIds, $accountIds);

        $quoteIds = [];
        for ($page = 1; $page <= 3; $page++) {
            $response = $this->getJson('/api/v1/travel/corporate-quotes?status=draft&per_page=25&page='.$page)->assertOk();
            $response->assertJsonPath('meta.current_page', $page)
                ->assertJsonPath('meta.last_page', 3)
                ->assertJsonPath('meta.per_page', 25)
                ->assertJsonPath('meta.total', 65);
            $response->assertJsonCount($page === 3 ? 15 : 25, 'data');
            $quoteIds = array_merge($quoteIds, array_column($response->json('data'), 'id'));
        }

        $expectedQuoteIds = $quotes->modelKeys();
        sort($expectedQuoteIds);
        sort($quoteIds);
        self::assertSame($expectedQuoteIds, $quoteIds);
        self::assertCount(65, array_unique($quoteIds));
    }

    public function test_corporate_account_and_quote_form_requests_require_a_manager(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $account = app(TenantManager::class)->withinTenant(
            $company,
            fn (): TravelCorporateAccount => TravelCorporateAccount::factory()->create([
                'company_id' => $company->id,
            ]),
        );

        $this->putJson('/api/v1/travel/corporate-accounts/'.$account->id, ['name' => 'Compte modifié'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Compte modifié');

        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'employee',
            'manager_role' => null,
        ]);
        Sanctum::actingAs($employee);

        $this->putJson('/api/v1/travel/corporate-accounts/'.$account->id, ['name' => 'Modification interdite'])
            ->assertForbidden();
        $this->postJson('/api/v1/travel/corporate-accounts', [
            'name' => 'Compte interdit',
            'credit_limit_minor' => 100000,
        ])->assertForbidden();
        $this->postJson('/api/v1/travel/corporate-quotes', [])->assertForbidden();
    }

    public function test_quote_flow_and_group_booking_respect_quote_and_credit_limit(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fx = $this->fixtures($company);

        // Devis 6 passagers × 10 000 = 60 000.
        $quote = $this->postJson('/api/v1/travel/corporate-quotes', [
            'corporate_account_id' => $fx['account'],
            'trip_id' => $fx['trip'],
            'class_id' => $fx['class'],
            'passengers_count' => 6,
        ])->assertStatus(201)->json('data');

        $this->assertSame(60000, $quote['total_amount_minor']);
        $this->assertSame('draft', $quote['status']);

        // Acceptation du devis. #9098 — le statut attendu etait `accepted`,
        // qui N'EXISTE PAS dans `QuoteStatus` (draft|confirmed|booked|cancelled|
        // expired) : accepter un brouillon corporate le passe a `confirmed`
        // (`CorporateBookingService::acceptQuote()`), ce que le test ne pouvait
        // donc jamais constater.
        $this->postJson("/api/v1/travel/corporate-quotes/{$quote['id']}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', QuoteStatus::CONFIRMED->value);

        // Réservation groupée adossée au devis → 201, facturation différée.
        $passengers = array_fill(0, 6, $this->passengerPayload($fx['class']));
        $this->postJson('/api/v1/travel/bookings', [
            'trip_id' => $fx['trip'],
            'booking_source' => 'office',
            'idempotency_key' => 'corp-1',
            'corporate_account_id' => $fx['account'],
            'quote_id' => $quote['id'],
            'passengers' => $passengers,
        ])->assertStatus(201)
            ->assertJsonPath('data.billing_deferred', true)
            ->assertJsonPath('data.corporate_account_id', $fx['account']);
    }

    public function test_credit_limit_is_enforced(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fx = $this->fixtures($company, creditLimit: 50000);

        $passengers = array_fill(0, 6, $this->passengerPayload($fx['class']));

        // 6 × 10 000 = 60 000 > 50 000 → plafond dépassé → 422.
        $this->postJson('/api/v1/travel/bookings', [
            'trip_id' => $fx['trip'],
            'booking_source' => 'office',
            'idempotency_key' => 'corp-limit-1',
            'corporate_account_id' => $fx['account'],
            'passengers' => $passengers,
        ])->assertStatus(422);
    }

    public function test_min_group_size_is_enforced(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fx = $this->fixtures($company);

        $this->postJson('/api/v1/travel/bookings', [
            'trip_id' => $fx['trip'],
            'booking_source' => 'office',
            'idempotency_key' => 'corp-small-1',
            'corporate_account_id' => $fx['account'],
            'passengers' => [$this->passengerPayload($fx['class']), $this->passengerPayload($fx['class'])],
        ])->assertStatus(422);
    }

    public function test_quote_mismatch_is_rejected(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $fx = $this->fixtures($company);

        // Devis pour 6 passagers, accepté.
        $quote = $this->postJson('/api/v1/travel/corporate-quotes', [
            'corporate_account_id' => $fx['account'],
            'trip_id' => $fx['trip'],
            'class_id' => $fx['class'],
            'passengers_count' => 6,
        ])->assertStatus(201)->json('data');
        $this->postJson("/api/v1/travel/corporate-quotes/{$quote['id']}/accept")->assertOk();

        // Réservation avec SEULEMENT 4 passagers → devis non respecté → 422.
        $this->postJson('/api/v1/travel/bookings', [
            'trip_id' => $fx['trip'],
            'booking_source' => 'office',
            'idempotency_key' => 'corp-mismatch-1',
            'corporate_account_id' => $fx['account'],
            'quote_id' => $quote['id'],
            'passengers' => array_fill(0, 4, $this->passengerPayload($fx['class'])),
        ])->assertStatus(422);
    }
}
