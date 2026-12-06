<?php

declare(strict_types=1);

namespace Tests\Feature\Payroll\Golden;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\KenyaPayrollRules;
use Tests\TestCase;

/**
 * Golden tests Kenya (KE) — expansion internationale #10296.
 *
 * Méthodologie : valeurs CALCULÉES À LA MAIN depuis docs/payroll/KE_COMPLIANCE.md.
 *
 * Règles (pilot) :
 *  - PAYE mensuel 10/25/30/32,5/35 %, personal relief 2 400 KES/mois ;
 *  - NSSF 6 %/6 % plafonné à 72 000 KES de salaire ;
 *  - SHIF 2,75 % salarié (remplace le NHIF) ;
 *  - Housing Levy 1,5 %/1,5 %.
 */
class GoldenKePayrollTest extends TestCase
{
    private function rules(): KenyaPayrollRules
    {
        return new KenyaPayrollRules;
    }

    public function test_golden_ke_low_income_relief_wipes_tax(): void
    {
        // 20 000 KES : salarié 6 % + 2,75 % + 1,5 % = 10,25 % = 2 050.
        $charges = $this->rules()->calculateSocialCharges(20_000.0);
        $this->assertSame(2_050.0, $charges['employee']);
        $this->assertSame(1_500.0, $charges['employer'], '6% NSSF + 1.5% housing');

        // Assiette 17 950 → 10 % × 17 950 = 1 795 < relief 2 400 → 0.
        $tax = $this->rules()->calculateIncomeTax(20_000.0 - $charges['employee']);
        $this->assertSame(0.0, $tax);
        $this->assertSame(17_950.0, round(20_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ke_middle_income_50k(): void
    {
        // 50 000 KES : salarié 10,25 % = 5 125, employeur 7,5 % = 3 750.
        $charges = $this->rules()->calculateSocialCharges(50_000.0);
        $this->assertSame(5_125.0, $charges['employee']);
        $this->assertSame(3_750.0, $charges['employer']);

        // Assiette 44 875 :
        //   24 000 × 10 %   = 2 400
        //    8 333 × 25 %   = 2 083,25
        //   12 542 × 30 %   = 3 762,60
        // total brut = 8 245,85 − relief 2 400 = 5 845,85
        $tax = $this->rules()->calculateIncomeTax(50_000.0 - $charges['employee']);
        $this->assertSame(5_845.85, $tax);
        $this->assertSame(39_029.15, round(50_000.0 - $charges['employee'] - $tax, 2));
    }

    public function test_golden_ke_nssf_cap_at_72k(): void
    {
        // 200 000 KES : NSSF plafonné à 72 000 → 4 320 ; SHIF 5 500 ; Housing 3 000.
        $charges = $this->rules()->calculateSocialCharges(200_000.0);
        $this->assertSame(4_320.0 + 5_500.0 + 3_000.0, $charges['employee']);
        $this->assertSame(4_320.0 + 3_000.0, $charges['employer']);

        // Assiette 187 180 — barème MENSUEL (pas d'annualisation) :
        //   24 000 × 10 %   = 2 400
        //    8 333 × 25 %   = 2 083,25
        //  154 847 × 30 %   = 46 454,10
        // total = 50 937,35 − relief 2 400 = 48 537,35
        $tax = $this->rules()->calculateIncomeTax(200_000.0 - $charges['employee']);
        $this->assertSame(48_537.35, $tax);
    }

    public function test_golden_ke_rules_metadata(): void
    {
        $rules = $this->rules();

        $this->assertSame('KE', $rules->countryCode());
        $this->assertSame('KES', $rules->currency());
        $this->assertSame('Africa/Nairobi', $rules->timezone());
        $this->assertSame([6, 7], $rules->weeklyRestDays());
        $this->assertSame(['monthly'], $rules->supportedPayCycles());
        $this->assertSame(52.0, $rules->overtimeThresholdWeeklyHours());
        $this->assertSame('pilot', $rules->confidenceLevel());
        $this->assertSame('en', $rules->language());
        $this->assertSame('docs/payroll/KE_COMPLIANCE.md', $rules->complianceSource());
        $this->assertNull($rules->verificationDate());
        $this->assertNotEmpty($rules->complianceWarning());
        $this->assertCount(5, $rules->socialContributions());
        $this->assertSame(0.0, $rules->calculateBracketTax(50_000.0));
        $this->assertFalse($rules->thirteenthMonthMandatory());
    }
}
