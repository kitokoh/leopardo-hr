<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Models\TravelCurrencyRate;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-805 (#6096) — Multi-devise.
 *
 * Taux par tenant avec périodes de validité ; conversion en math entière
 * (aucune perte d'arrondi) ; garde anti-chevauchement de périodes.
 */
class TravelCurrencyRateTest extends TestCase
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

    public function test_principal_creates_rate_and_converts_without_rounding_loss(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        // 1 EUR = 655,9570 XOF → rate_minor = 6559570.
        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6559570,
            'valid_from' => $today,
            'valid_to' => $tomorrow,
        ])->assertStatus(201)
            ->assertJsonPath('data.from_currency', 'EUR')
            ->assertJsonPath('data.rate_minor', 6559570);

        // 1,00 EUR = 100 minor → 655,957 XOF minor → arrondi 656
        // (XOF has zero minor-unit decimals).
        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=EUR&to=XOF&date='.$today)
            ->assertOk()
            ->assertJsonPath('data.amount_minor', 656)
            ->assertJsonPath('data.currency', 'XOF')
            ->assertJsonPath('data.rate_minor', 6559570);
    }

    public function test_converter_respects_three_decimal_currency_exponents_in_both_directions(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $today = now()->toDateString();

        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'KWD',
            'rate_minor' => 10000,
            'valid_from' => $today,
        ])->assertStatus(201);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=125&from=EUR&to=KWD&date='.$today)
            ->assertOk()
            ->assertJsonPath('data.amount_minor', 1250);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=1250&from=KWD&to=EUR&date='.$today)
            ->assertOk()
            ->assertJsonPath('data.amount_minor', 125);
    }

    public function test_converter_rejects_unsupported_currency(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=EUR&to=BTC')
            ->assertStatus(422);
    }

    public function test_convert_returns_identity_for_same_currency(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=12345&from=XOF&to=XOF')
            ->assertOk()
            ->assertJsonPath('data.amount_minor', 12345)
            ->assertJsonPath('data.rate_minor', TravelCurrencyRate::RATE_SCALE);
    }

    public function test_overlapping_periods_are_rejected(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $start = now()->addDay();
        $end = $start->copy()->addDays(10);
        $overlap = $start->copy()->addDays(5);
        $after = $end->copy()->addDay();

        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6559570,
            'valid_from' => $start->toDateString(),
            'valid_to' => $end->toDateString(),
        ])->assertStatus(201);

        // Une période incluse dans la première chevauche → 422.
        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6600000,
            'valid_from' => $overlap->toDateString(),
        ])->assertStatus(422);

        // Période strictement postérieure → acceptée.
        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6600000,
            'valid_from' => $after->toDateString(),
        ])->assertStatus(201);
    }

    public function test_latest_period_wins_for_the_date(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $oldStart = now()->subDays(10);
        $oldEnd = $oldStart->copy()->addDays(5);
        $newStart = $oldEnd->copy()->addDay();
        $oldDate = $oldStart->copy()->addDays(2);
        $newDate = $newStart->copy()->addDays(2);

        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6500000,
            'valid_from' => $oldStart->toDateString(),
            'valid_to' => $oldEnd->toDateString(),
        ])->assertStatus(201);

        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6600000,
            'valid_from' => $newStart->toDateString(),
        ])->assertStatus(201);

        // La date incluse dans l'ancienne période → ancien taux.
        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=EUR&to=XOF&date='.$oldDate->toDateString())
            ->assertOk()
            ->assertJsonPath('data.rate_minor', 6500000);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=EUR&to=XOF&date='.$newDate->toDateString())
            ->assertOk()
            ->assertJsonPath('data.rate_minor', 6600000);
    }

    public function test_convert_fails_when_no_rate_covers_the_date(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $start = now()->subDays(10);
        $end = now()->subDays(5);
        $uncoveredDate = now()->toDateString();

        $this->postJson('/api/v1/travel/currency-rates', [
            'from_currency' => 'EUR',
            'to_currency' => 'XOF',
            'rate_minor' => 6559570,
            'valid_from' => $start->toDateString(),
            'valid_to' => $end->toDateString(),
        ])->assertStatus(201);

        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=EUR&to=XOF&date='.$uncoveredDate)
            ->assertStatus(422);
    }

    public function test_rates_are_isolated_per_tenant(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        /** @var Company $other */
        $other = Company::factory()->create(['country' => 'CI', 'currency' => 'XOF']);
        app(TenantManager::class)->withinTenant($other, function (): void {
            TravelCurrencyRate::factory()->create([
                'from_currency' => 'USD',
                'to_currency' => 'XOF',
                'rate_minor' => 6000000,
                'valid_from' => now()->subDay()->toDateString(),
            ]);
        });

        // Le taux du tenant voisin n'est pas visible.
        $this->getJson('/api/v1/travel/currency-rates/convert?amount=100&from=USD&to=XOF&date='.now()->toDateString())
            ->assertStatus(422);
    }
}
