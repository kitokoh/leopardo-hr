<?php

declare(strict_types=1);

namespace Tests\Unit\Payroll;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\GhanaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\KenyaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\NigeriaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\SaudiArabiaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\UnitedArabEmiratesPayrollRules;
use PHPUnit\Framework\TestCase;

/**
 * Expansion internationale (#10296) — référentiels Golfe et Afrique anglophone.
 *
 * Ces tests verrouillent les valeurs publiées dans chaque classe pays. Ils ne
 * prouvent PAS la conformité légale (les cinq référentiels sont en `pilot`) :
 * ils prouvent que le moteur calcule ce que la classe déclare, et qu'aucun
 * pays ne retombe silencieusement sur un autre barème.
 */
class InternationalPayrollRulesTest extends TestCase
{
    public function test_gulf_countries_have_no_personal_income_tax(): void
    {
        foreach ([new UnitedArabEmiratesPayrollRules, new SaudiArabiaPayrollRules] as $rules) {
            $this->assertSame(0.0, $rules->calculateIncomeTax(50000.0), $rules->countryCode().' must not tax personal income');
            $this->assertSame(0.0, $rules->calculateIncomeTax(500000.0), $rules->countryCode().' must not tax personal income');
        }
    }

    public function test_uae_applies_expatriate_gosi_only(): void
    {
        $rules = new UnitedArabEmiratesPayrollRules;

        $this->assertSame('AE', $rules->countryCode());
        $this->assertSame('AED', $rules->currency());
        $this->assertSame('Asia/Dubai', $rules->timezone());
        $this->assertSame(0.0, $rules->minimumWage(), 'the UAE has no federal minimum wage');

        $charges = $rules->calculateSocialCharges(10000.0);
        $this->assertSame(0.0, $charges['employee'], 'expatriate regime has no employee contribution');
        $this->assertSame(250.0, $charges['employer'], '2.5% work-injury contribution');
    }

    public function test_uae_end_of_service_gratuity_tiers(): void
    {
        $rules = new UnitedArabEmiratesPayrollRules;

        $this->assertSame(0.7, $rules->severanceMonthsPerYear(3.0));
        $this->assertSame(1.0, $rules->severanceMonthsPerYear(8.0));
    }

    public function test_saudi_arabia_gosi_and_severance(): void
    {
        $rules = new SaudiArabiaPayrollRules;

        $this->assertSame('SA', $rules->countryCode());
        $this->assertSame('SAR', $rules->currency());
        $this->assertSame([5, 6], $rules->weeklyRestDays(), 'Friday/Saturday weekend');

        $charges = $rules->calculateSocialCharges(10000.0);
        $this->assertSame(0.0, $charges['employee']);
        $this->assertSame(200.0, $charges['employer'], '2% expatriate work-injury contribution');

        $this->assertSame(0.5, $rules->severanceMonthsPerYear(4.0));
        $this->assertSame(1.0, $rules->severanceMonthsPerYear(7.0));
    }

    /**
     * Nigeria Tax Act 2025, en vigueur au 1er janvier 2026 : la CRA est
     * ABOLIE et remplacée par la rent relief (20 % du loyer annuel, plafonnée
     * à 500 000 NGN). Barème 0 % jusqu'à 800 000 puis 15/18/21/23/25 %.
     *
     * Issue #10303 — le référentiel implémentait encore l'ancien PITA
     * (7→24 % + CRA), ce qui produisait un impôt faux pour tout salarié
     * nigérian depuis le 1er janvier 2026.
     */
    public function test_nigeria_paye_follows_nigeria_tax_act_2025(): void
    {
        $rules = new NigeriaPayrollRules;

        $this->assertSame('NG', $rules->countryCode());
        $this->assertSame('NGN', $rules->currency());
        $this->assertSame(70000.0, $rules->minimumWage());

        // Sans loyer déclaré, aucune rent relief : base = brut annuel.
        // Brut mensuel 1 000 000 NGN → 12 000 000/an.
        $this->assertSame(12000000.0, $rules->effectiveAnnualTaxableBase(1000000.0));

        // Impôt annuel sur 12 000 000 (NTA 2025) :
        //         800 000 ×  0 % =        0
        //       2 200 000 × 15 % =  330 000
        //       9 000 000 × 18 % = 1 620 000
        // total = 1 950 000 → 162 500/mois
        $this->assertSame(162500.0, $rules->calculateIncomeTax(1000000.0));
    }

    public function test_nigeria_rent_relief_replaces_consolidated_relief_allowance(): void
    {
        $rules = new NigeriaPayrollRules;

        // Loyer annuel 1 500 000 → relief = 20 % = 300 000 (sous le plafond).
        $withRent = $rules->withAnnualRent(1500000.0);
        $this->assertSame(11700000.0, $withRent->effectiveAnnualTaxableBase(1000000.0));
        // 330 000 + 8 700 000 × 18 % = 1 896 000 → 158 000/mois.
        $this->assertSame(158000.0, $withRent->calculateIncomeTax(1000000.0));

        // Loyer annuel 3 000 000 → 20 % = 600 000, PLAFONNÉ à 500 000.
        $capped = $rules->withAnnualRent(3000000.0);
        $this->assertSame(11500000.0, $capped->effectiveAnnualTaxableBase(1000000.0));
        // 330 000 + 8 500 000 × 18 % = 1 860 000 → 155 000/mois.
        $this->assertSame(155000.0, $capped->calculateIncomeTax(1000000.0));

        // La règle d'origine n'est pas mutée par withAnnualRent().
        $this->assertSame(12000000.0, $rules->effectiveAnnualTaxableBase(1000000.0));
    }

    public function test_nigeria_low_income_is_tax_free_under_the_zero_band(): void
    {
        $rules = new NigeriaPayrollRules;

        // 60 000 NGN/mois → 720 000/an, sous le seuil de 800 000 : 0 %.
        $this->assertSame(0.0, $rules->calculateIncomeTax(60000.0));
        // Exactement au seuil : toujours 0.
        $this->assertSame(0.0, $rules->calculateIncomeTax(800000.0 / 12));
    }

    public function test_nigeria_social_charges_split(): void
    {
        $rules = new NigeriaPayrollRules;
        $charges = $rules->calculateSocialCharges(100000.0);

        // Salarié : pension 8 % + NHF 2,5 % = 10,5 %.
        $this->assertSame(10500.0, $charges['employee']);
        // Employeur : pension 10 % + NSITF 1 % + ITF 1 % = 12 %.
        $this->assertSame(12000.0, $charges['employer']);
    }

    public function test_kenya_paye_is_monthly_with_personal_relief(): void
    {
        $rules = new KenyaPayrollRules;

        $this->assertSame('KE', $rules->countryCode());
        $this->assertSame('KES', $rules->currency());

        // Brut 50 000 KES :
        //   24 000 × 10 %  = 2 400
        //    8 333 × 25 %  = 2 083,25
        //   17 667 × 30 %  = 5 300,10
        // total brut = 9 783,35 − relief 2 400 = 7 383,35
        $this->assertSame(7383.35, $rules->calculateIncomeTax(50000.0));

        // Sous le seuil de la première tranche, la relief ramène l'impôt à 0.
        $this->assertSame(0.0, $rules->calculateIncomeTax(20000.0));
    }

    public function test_kenya_social_charges_respect_nssf_cap(): void
    {
        $rules = new KenyaPayrollRules;

        // Sous le plafond : 6 % + 2,75 % + 1,5 % = 10,25 % salarié.
        $low = $rules->calculateSocialCharges(50000.0);
        $this->assertSame(5125.0, $low['employee']);
        $this->assertSame(3750.0, $low['employer'], '6% NSSF + 1.5% housing');

        // Au-dessus du plafond NSSF (72 000) : la part NSSF est figée.
        $high = $rules->calculateSocialCharges(200000.0);
        $this->assertSame(4320.0 + 5500.0 + 3000.0, $high['employee']);
    }

    public function test_ghana_paye_and_ssnit(): void
    {
        $rules = new GhanaPayrollRules;

        $this->assertSame('GH', $rules->countryCode());
        $this->assertSame('GHS', $rules->currency());

        // Brut 10 000 GHS → 120 000/an.
        //   5 880 × 5 %     = 294
        //   9 000 × 10 %    = 900
        //  16 200 × 17,5 %  = 2 835
        //  24 000 × 25 %    = 6 000
        //  64 920 × 30 %    = 19 476
        // total = 29 505 → 2 458,75/mois
        $this->assertSame(2458.75, $rules->calculateIncomeTax(10000.0));

        $charges = $rules->calculateSocialCharges(10000.0);
        $this->assertSame(550.0, $charges['employee']);
        $this->assertSame(1300.0, $charges['employer']);
    }

    public function test_all_new_countries_are_pilot_and_never_claim_production(): void
    {
        $rules = [
            new UnitedArabEmiratesPayrollRules,
            new SaudiArabiaPayrollRules,
            new NigeriaPayrollRules,
            new KenyaPayrollRules,
            new GhanaPayrollRules,
        ];

        foreach ($rules as $rule) {
            $this->assertSame('pilot', $rule->confidenceLevel(), $rule->countryCode().' must stay pilot until locally validated');
            $this->assertNull($rule->verificationDate(), $rule->countryCode().' has no expert verification yet');
            $this->assertNotSame('', $rule->complianceWarning());
            $this->assertSame('en', $rule->language());
        }
    }

    public function test_each_country_exposes_its_own_code(): void
    {
        $expected = [
            UnitedArabEmiratesPayrollRules::class => 'AE',
            SaudiArabiaPayrollRules::class => 'SA',
            NigeriaPayrollRules::class => 'NG',
            KenyaPayrollRules::class => 'KE',
            GhanaPayrollRules::class => 'GH',
        ];

        foreach ($expected as $class => $code) {
            $this->assertSame($code, (new $class)->countryCode());
        }
    }
}
