<?php

declare(strict_types=1);

namespace Tests\Feature\Payroll\Golden;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\GhanaPayrollRules;
use Tests\TestCase;

/**
 * Golden tests Ghana (GH) — expansion internationale #10296.
 *
 * Méthodologie : valeurs CALCULÉES À LA MAIN depuis docs/payroll/GH_COMPLIANCE.md.
 *
 * Règles (pilot) :
 *  - PAYE annuel 5/10/17,5/25/30/35 % ;
 *  - SSNIT Tier 1 : 5,5 % salarié / 13 % employeur ;
 *  - Tier 2 (5 % employeur) NON modélisé — le coût employeur est sous-estimé.
 */
class GoldenGhPayrollTest extends TestCase
{
    private function rules(): GhanaPayrollRules
    {
        return new GhanaPayrollRules;
    }

    public function test_golden_gh_low_income_2k(): void
    {
        // 2 000 GHS : salarié 5,5 % = 110, employeur 13 % = 260.
        $charges = $this->rules()->calculateSocialCharges(2_000.0);
        $this->assertSame(110.0, $charges['employee']);
        $this->assertSame(260.0, $charges['employer']);

        // Assiette 1 890 → annuel 22 680 :
        //   5 880 × 5 %     = 294
        //   9 000 × 10 %    = 900
        //   7 800 × 17,5 %  = 1 365
        // total = 2 559 → 213,25/mois
        $tax = $this->rules()->calculateIncomeTax(2_000.0 - $charges['employee']);
        $this->assertSame(213.25, $tax);
        $this->assertSame(1_676.75, round(2_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_gh_middle_income_10k(): void
    {
        // 10 000 GHS : salarié 5,5 % = 550, employeur 13 % = 1 300.
        $charges = $this->rules()->calculateSocialCharges(10_000.0);
        $this->assertSame(550.0, $charges['employee']);
        $this->assertSame(1_300.0, $charges['employer']);

        // Assiette 9 450 → annuel 113 400 :
        //   5 880 × 5 %     = 294
        //   9 000 × 10 %    = 900
        //  16 200 × 17,5 %  = 2 835
        //  24 000 × 25 %    = 6 000
        //  58 320 × 30 %    = 17 496
        // total = 27 525 → 2 293,75/mois
        $tax = $this->rules()->calculateIncomeTax(10_000.0 - $charges['employee']);
        $this->assertSame(2_293.75, $tax);
        $this->assertSame(7_156.25, round(10_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_gh_high_income_50k(): void
    {
        // 50 000 GHS : salarié 2 750, employeur 6 500.
        $charges = $this->rules()->calculateSocialCharges(50_000.0);
        $this->assertSame(2_750.0, $charges['employee']);
        $this->assertSame(6_500.0, $charges['employer']);

        // Assiette 47 250 → annuel 567 000. Le barème plafonne la tranche
        // 30 % à 300 000 GHS/an ; au-delà, 35 %.
        //   5 880 × 5 %      = 294
        //   9 000 × 10 %     = 900
        //  16 200 × 17,5 %   = 2 835
        //  24 000 × 25 %     = 6 000
        // 244 920 × 30 %     = 73 476
        // 267 000 × 35 %     = 93 450
        // total = 176 955 → 14 746,25/mois
        $tax = $this->rules()->calculateIncomeTax(50_000.0 - $charges['employee']);
        $this->assertSame(14_746.25, $tax);
    }

    public function test_golden_gh_rules_metadata(): void
    {
        $rules = $this->rules();

        $this->assertSame('GH', $rules->countryCode());
        $this->assertSame('GHS', $rules->currency());
        $this->assertSame('Africa/Accra', $rules->timezone());
        $this->assertSame([6, 7], $rules->weeklyRestDays());
        $this->assertSame(['monthly'], $rules->supportedPayCycles());
        $this->assertSame(40.0, $rules->overtimeThresholdWeeklyHours());
        $this->assertSame('pilot', $rules->confidenceLevel());
        $this->assertSame('en', $rules->language());
        $this->assertSame('docs/payroll/GH_COMPLIANCE.md', $rules->complianceSource());
        $this->assertNull($rules->verificationDate());
        $this->assertNotEmpty($rules->complianceWarning());
        $this->assertCount(2, $rules->socialContributions());
        $this->assertSame(0.0, $rules->calculateBracketTax(10_000.0));
        $this->assertFalse($rules->thirteenthMonthMandatory());
    }
}
