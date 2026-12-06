<?php

declare(strict_types=1);

namespace Tests\Feature\Payroll\Golden;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\NigeriaPayrollRules;
use Tests\TestCase;

/**
 * Golden tests Nigeria (NG) — expansion internationale #10296, corrigé #10303.
 *
 * Méthodologie : valeurs CALCULÉES À LA MAIN depuis docs/payroll/NG_COMPLIANCE.md.
 *
 * Règles (pilot) — **Nigeria Tax Act 2025**, en vigueur au 1er janvier 2026 :
 *  - barème annuel 0 % jusqu'à 800 000, puis 15/18/21/23/25 % ;
 *  - Consolidated Relief Allowance ABOLIE ;
 *  - rent relief = 20 % du loyer annuel, plafonnée à 500 000 NGN, non automatique ;
 *  - pension 8 %/10 %, NHF 2,5 %, NSITF 1 %, ITF 1 %.
 */
class GoldenNgPayrollTest extends TestCase
{
    private function rules(): NigeriaPayrollRules
    {
        return new NigeriaPayrollRules;
    }

    public function test_golden_ng_zero_band_up_to_800k(): void
    {
        // 60 000 NGN/mois → 720 000/an, sous le seuil de 800 000 : 0 %.
        $charges = $this->rules()->calculateSocialCharges(60_000.0);
        $this->assertSame(6_300.0, $charges['employee'], '8% pension + 2.5% NHF');
        $this->assertSame(7_200.0, $charges['employer'], '10% pension + 1% NSITF + 1% ITF');

        $tax = $this->rules()->calculateIncomeTax(60_000.0 - $charges['employee']);
        $this->assertSame(0.0, $tax, 'below the NGN 800,000 zero band');
        $this->assertSame(53_700.0, round(60_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ng_middle_income_300k(): void
    {
        // 300 000 NGN/mois : salarié 10,5 % = 31 500, employeur 12 % = 36 000.
        $charges = $this->rules()->calculateSocialCharges(300_000.0);
        $this->assertSame(31_500.0, $charges['employee']);
        $this->assertSame(36_000.0, $charges['employer']);

        // Assiette 268 500 → annuel 3 222 000 :
        //   800 000 × 0 %   = 0
        // 2 200 000 × 15 %  = 330 000
        //   222 000 × 18 %  = 39 960
        // total = 369 960 → 30 830/mois
        $tax = $this->rules()->calculateIncomeTax(300_000.0 - $charges['employee']);
        $this->assertSame(30_830.0, $tax);
        $this->assertSame(237_670.0, round(300_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ng_high_income_1m(): void
    {
        // 1 000 000 NGN/mois : salarié 10,5 % = 105 000, employeur 12 % = 120 000.
        $charges = $this->rules()->calculateSocialCharges(1_000_000.0);
        $this->assertSame(105_000.0, $charges['employee']);
        $this->assertSame(120_000.0, $charges['employer']);

        // Assiette 895 000 → annuel 10 740 000 :
        //   800 000 × 0 %   = 0
        // 2 200 000 × 15 %  = 330 000
        // 7 740 000 × 18 %  = 1 393 200
        // total = 1 723 200 → 143 600/mois
        $tax = $this->rules()->calculateIncomeTax(1_000_000.0 - $charges['employee']);
        $this->assertSame(143_600.0, $tax);
        $this->assertSame(751_400.0, round(1_000_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ng_rent_relief_is_capped_and_opt_in(): void
    {
        $rules = $this->rules();

        // Sans loyer déclaré : aucune rent relief.
        $this->assertSame(12_000_000.0, $rules->effectiveAnnualTaxableBase(1_000_000.0));

        // Loyer 1 500 000 → 20 % = 300 000 (sous le plafond).
        $this->assertSame(11_700_000.0, $rules->withAnnualRent(1_500_000.0)->effectiveAnnualTaxableBase(1_000_000.0));

        // Loyer 3 000 000 → 20 % = 600 000, PLAFONNÉ à 500 000.
        $this->assertSame(11_500_000.0, $rules->withAnnualRent(3_000_000.0)->effectiveAnnualTaxableBase(1_000_000.0));

        // La règle d'origine n'est pas mutée.
        $this->assertSame(12_000_000.0, $rules->effectiveAnnualTaxableBase(1_000_000.0));
    }

    public function test_golden_ng_rules_metadata(): void
    {
        $rules = $this->rules();

        $this->assertSame('NG', $rules->countryCode());
        $this->assertSame('NGN', $rules->currency());
        $this->assertSame('Africa/Lagos', $rules->timezone());
        $this->assertSame([6, 7], $rules->weeklyRestDays());
        $this->assertSame(['monthly'], $rules->supportedPayCycles());
        $this->assertSame(70_000.0, $rules->minimumWage(), 'National Minimum Wage Act 2024');
        $this->assertSame(40.0, $rules->overtimeThresholdWeeklyHours());
        $this->assertSame('pilot', $rules->confidenceLevel());
        $this->assertSame('en', $rules->language());
        $this->assertSame('docs/payroll/NG_COMPLIANCE.md', $rules->complianceSource());
        $this->assertNull($rules->verificationDate());
        $this->assertNotEmpty($rules->complianceWarning());
        $this->assertStringContainsString('Nigeria Tax Act 2025', $rules->complianceWarning());
        $this->assertCount(5, $rules->socialContributions());
        $this->assertCount(6, $rules->legalReferenceTaxSlabs());
        $this->assertSame(0.0, $rules->calculateBracketTax(500_000.0));
        $this->assertFalse($rules->thirteenthMonthMandatory());
    }
}
