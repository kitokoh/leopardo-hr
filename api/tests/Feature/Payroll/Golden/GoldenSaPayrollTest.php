<?php

declare(strict_types=1);

namespace Tests\Feature\Payroll\Golden;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\SaudiArabiaPayrollRules;
use Tests\TestCase;

/**
 * Golden tests Arabie saoudite (SA) — expansion internationale #10296.
 *
 * Méthodologie : valeurs CALCULÉES À LA MAIN depuis docs/payroll/SA_COMPLIANCE.md.
 *
 * Règles (pilot) :
 *  - aucun impôt sur le revenu des personnes physiques ;
 *  - GOSI expatrié : 0 % salarié, 2 % employeur (accidents du travail) ;
 *  - indemnité de fin de service : ½ mois/an (5 premières années) puis 1 mois/an ;
 *  - week-end vendredi/samedi.
 */
class GoldenSaPayrollTest extends TestCase
{
    private function rules(): SaudiArabiaPayrollRules
    {
        return new SaudiArabiaPayrollRules;
    }

    public function test_golden_sa_no_income_tax_at_any_level(): void
    {
        foreach ([3_000.0, 10_000.0, 50_000.0, 500_000.0] as $gross) {
            $this->assertSame(0.0, $this->rules()->calculateIncomeTax($gross), 'Saudi Arabia levies no PIT on salaries');
        }
    }

    public function test_golden_sa_expatriate_gosi_2_percent(): void
    {
        // 10 000 SAR : salarié 0 %, employeur 2 % = 200,00.
        $charges = $this->rules()->calculateSocialCharges(10_000.0);
        $this->assertSame(0.0, $charges['employee']);
        $this->assertSame(200.0, $charges['employer']);

        // 3 000 SAR : 60,00.
        $low = $this->rules()->calculateSocialCharges(3_000.0);
        $this->assertSame(60.0, $low['employer']);

        // 50 000 SAR : 1 000,00.
        $high = $this->rules()->calculateSocialCharges(50_000.0);
        $this->assertSame(1_000.0, $high['employer']);
    }

    public function test_golden_sa_net_equals_gross(): void
    {
        $gross = 10_000.0;
        $charges = $this->rules()->calculateSocialCharges($gross);
        $tax = $this->rules()->calculateIncomeTax($gross - $charges['employee']);

        $this->assertSame(10_000.0, round($gross - $charges['employee'] - $tax, 2));
    }

    public function test_golden_sa_end_of_service_tiers(): void
    {
        // Labor Law art. 84 : ½ mois/an jusqu'à 5 ans, 1 mois/an au-delà.
        $this->assertSame(0.5, $this->rules()->severanceMonthsPerYear(3.0));
        $this->assertSame(0.5, $this->rules()->severanceMonthsPerYear(5.0));
        $this->assertSame(1.0, $this->rules()->severanceMonthsPerYear(8.0));
    }

    public function test_golden_sa_rules_metadata(): void
    {
        $rules = $this->rules();

        $this->assertSame('SA', $rules->countryCode());
        $this->assertSame('SAR', $rules->currency());
        $this->assertSame('Asia/Riyadh', $rules->timezone());
        // Week-end vendredi/samedi — spécificité du Golfe.
        $this->assertSame([5, 6], $rules->weeklyRestDays());
        $this->assertSame(['monthly'], $rules->supportedPayCycles());
        $this->assertSame(48.0, $rules->overtimeThresholdWeeklyHours());
        $this->assertSame('pilot', $rules->confidenceLevel());
        $this->assertSame('en', $rules->language());
        $this->assertSame('docs/payroll/SA_COMPLIANCE.md', $rules->complianceSource());
        $this->assertNull($rules->verificationDate());
        $this->assertNotEmpty($rules->complianceWarning());
        $this->assertCount(3, $rules->socialContributions());
        $this->assertSame(0.0, $rules->calculateBracketTax(10_000.0));
        $this->assertFalse($rules->thirteenthMonthMandatory());
    }
}
