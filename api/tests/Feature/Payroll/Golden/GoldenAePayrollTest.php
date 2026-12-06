<?php

declare(strict_types=1);

namespace Tests\Feature\Payroll\Golden;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\UnitedArabEmiratesPayrollRules;
use Tests\TestCase;

/**
 * Golden tests Émirats arabes unis (AE) — expansion internationale #10296.
 *
 * Méthodologie : chaque valeur est CALCULÉE À LA MAIN depuis
 * docs/payroll/AE_COMPLIANCE.md, pas reprise du code — une divergence est une
 * régression de conformité.
 *
 * Règles (pilot) :
 *  - aucun impôt sur le revenu des personnes physiques ;
 *  - GOSI expatrié : 0 % salarié, 2,5 % employeur (accidents du travail) ;
 *  - indemnité de fin de service : 21 jours/an (0,7 mois) puis 30 jours/an
 *    (1,0 mois) au-delà de 5 ans ;
 *  - pas de salaire minimum fédéral.
 */
class GoldenAePayrollTest extends TestCase
{
    private function rules(): UnitedArabEmiratesPayrollRules
    {
        return new UnitedArabEmiratesPayrollRules;
    }

    public function test_golden_ae_no_income_tax_at_any_level(): void
    {
        foreach ([3_000.0, 10_000.0, 50_000.0, 500_000.0] as $gross) {
            $this->assertSame(0.0, $this->rules()->calculateIncomeTax($gross), 'the UAE levies no PIT');
        }
    }

    public function test_golden_ae_expatriate_gosi_2_5_percent(): void
    {
        // 10 000 AED : salarié 0 %, employeur 2,5 % = 250,00.
        $charges = $this->rules()->calculateSocialCharges(10_000.0);
        $this->assertSame(0.0, $charges['employee']);
        $this->assertSame(250.0, $charges['employer']);

        // 3 000 AED : 75,00.
        $low = $this->rules()->calculateSocialCharges(3_000.0);
        $this->assertSame(0.0, $low['employee']);
        $this->assertSame(75.0, $low['employer']);

        // 50 000 AED : 1 250,00.
        $high = $this->rules()->calculateSocialCharges(50_000.0);
        $this->assertSame(1_250.0, $high['employer']);
    }

    public function test_golden_ae_net_equals_gross(): void
    {
        // Aucune retenue salariale : le net vaut le brut.
        $gross = 10_000.0;
        $charges = $this->rules()->calculateSocialCharges($gross);
        $tax = $this->rules()->calculateIncomeTax($gross - $charges['employee']);

        $this->assertSame(10_000.0, round($gross - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ae_end_of_service_gratuity_tiers(): void
    {
        // 21 jours/an = 0,7 mois pour les 5 premières années.
        $this->assertSame(0.7, $this->rules()->severanceMonthsPerYear(3.0));
        $this->assertSame(0.7, $this->rules()->severanceMonthsPerYear(5.0));
        // 30 jours/an = 1,0 mois au-delà.
        $this->assertSame(1.0, $this->rules()->severanceMonthsPerYear(8.0));
    }

    public function test_golden_ae_rules_metadata(): void
    {
        $rules = $this->rules();

        $this->assertSame('AE', $rules->countryCode());
        $this->assertSame('AED', $rules->currency());
        $this->assertSame('Asia/Dubai', $rules->timezone());
        $this->assertSame([6, 7], $rules->weeklyRestDays());
        $this->assertSame(['monthly'], $rules->supportedPayCycles());
        $this->assertSame(0.0, $rules->minimumWage(), 'no federal minimum wage');
        $this->assertSame(48.0, $rules->overtimeThresholdWeeklyHours());
        $this->assertSame('pilot', $rules->confidenceLevel());
        $this->assertSame('en', $rules->language());
        $this->assertSame('docs/payroll/AE_COMPLIANCE.md', $rules->complianceSource());
        $this->assertNull($rules->verificationDate());
        $this->assertNotEmpty($rules->complianceWarning());
        $this->assertCount(3, $rules->socialContributions());
        $this->assertSame(0.0, $rules->calculateBracketTax(10_000.0));
        $this->assertFalse($rules->thirteenthMonthMandatory());
    }
}
