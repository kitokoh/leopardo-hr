<?php

declare(strict_types=1);

namespace Tests\Unit\Payroll;

use App\Modules\Payroll\Infrastructure\Services\CountryRules\GhanaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\KenyaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\NigeriaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\SaudiArabiaPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRules\UnitedArabEmiratesPayrollRules;
use App\Modules\Payroll\Infrastructure\Services\CountryRulesResolver;
use PHPUnit\Framework\TestCase;

/**
 * Expansion internationale du moteur de paie (#10296) — packs « pilot » :
 * AE (#10297), SA (#10298), NG (#10299), KE (#10300), GH (#10301).
 *
 * Volontairement SANS base de données (méthodologie golden F-03/F-13) : les
 * barèmes et cotisations sont lus depuis le code, pas depuis `tax_slabs`.
 */
class InternationalExpansionRulesUnitTest extends TestCase
{
    public function test_all_five_countries_are_resolvable(): void
    {
        $resolver = new CountryRulesResolver;

        foreach (['AE', 'SA', 'NG', 'KE', 'GH'] as $code) {
            self::assertTrue($resolver->supports($code), "{$code} doit être résolvable");
            self::assertSame($code, $resolver->resolve($code)->countryCode());
        }
    }

    public function test_gulf_countries_have_no_income_tax(): void
    {
        // AE et SA : aucun impôt sur le revenu des personnes physiques.
        self::assertSame(0.0, (new UnitedArabEmiratesPayrollRules)->calculateIncomeTax(50000.0));
        self::assertSame(0.0, (new SaudiArabiaPayrollRules)->calculateIncomeTax(50000.0));
    }

    public function test_currency_timezone_and_confidence(): void
    {
        $expected = [
            [new UnitedArabEmiratesPayrollRules, 'AED', 'Asia/Dubai'],
            [new SaudiArabiaPayrollRules, 'SAR', 'Asia/Riyadh'],
            [new NigeriaPayrollRules, 'NGN', 'Africa/Lagos'],
            [new KenyaPayrollRules, 'KES', 'Africa/Nairobi'],
            [new GhanaPayrollRules, 'GHS', 'Africa/Accra'],
        ];

        foreach ($expected as [$rules, $currency, $timezone]) {
            self::assertSame($currency, $rules->currency());
            self::assertSame($timezone, $rules->timezone());
            self::assertSame('pilot', $rules->confidenceLevel());
            self::assertNull($rules->verificationDate());
        }
    }

    public function test_uae_gpssa_is_capped_at_50000(): void
    {
        $rules = new UnitedArabEmiratesPayrollRules;

        // Régime NATIONAL (GPSSA) : 5 % salarié sur 50 000 plafonné = 2 500 ;
        // 12,5 % employeur = 6 250. Le régime expatrié (GOSI 2,5 %) est
        // mutuellement exclusif et n'est jamais additionné.
        $charges = $rules->calculateSocialCharges(80000.0);
        self::assertSame(2500.0, $charges['employee']);
        self::assertSame(6250.0, $charges['employer']);
    }

    public function test_saudi_gosi_national_rates(): void
    {
        $rules = new SaudiArabiaPayrollRules;
        $charges = $rules->calculateSocialCharges(10000.0);

        // Régime NATIONAL : 9,75 % salarié = 975 ; 11,75 % employeur = 1 175.
        // Le régime expatrié (2 %) est mutuellement exclusif.
        self::assertSame(975.0, $charges['employee']);
        self::assertSame(1175.0, $charges['employer']);
    }

    public function test_nigeria_paye_uses_consolidated_relief_allowance(): void
    {
        $rules = new NigeriaPayrollRules;

        // Brut mensuel 1 000 000 → annuel 12 000 000.
        // CRA = max(200 000, 1 % × 12 000 000 = 120 000) + 20 % × 12 000 000
        //     = 200 000 + 2 400 000 = 2 600 000.
        // Base imposable = 9 400 000.
        // Impôt annuel = 7 %×300k + 11 %×300k + 15 %×500k + 19 %×500k
        //   + 21 %×1 600k + 24 %×(9 400k−3 200k)
        //   = 21 000 + 33 000 + 75 000 + 95 000 + 336 000 + 1 488 000
        //   = 2 048 000 → /12 = 170 666,67.
        self::assertSame(170666.67, $rules->calculateIncomeTax(1000000.0));
    }

    public function test_kenya_paye_applies_personal_relief(): void
    {
        $rules = new KenyaPayrollRules;

        // Brut 30 000 : 10 %×24 000 + 25 %×6 000 = 2 400 + 1 500 = 3 900,
        // moins personal relief 2 400 = 1 500.
        self::assertSame(1500.0, $rules->calculateIncomeTax(30000.0));
    }

    public function test_ghana_paye_annual_bands(): void
    {
        $rules = new GhanaPayrollRules;

        // Brut mensuel 10 000 → annuel 120 000.
        // 5 %×5 880 + 10 %×9 000 + 17,5 %×16 200 + 25 %×24 000
        //   + 30 %×(120 000−55 080)
        // = 294 + 900 + 2 835 + 6 000 + 19 476 = 29 505 → /12 = 2 458,75.
        self::assertSame(2458.75, $rules->calculateIncomeTax(10000.0));
    }

    public function test_severance_tiers(): void
    {
        self::assertSame(0.7, (new UnitedArabEmiratesPayrollRules)->severanceMonthsPerYear(3.0));
        self::assertSame(1.0, (new UnitedArabEmiratesPayrollRules)->severanceMonthsPerYear(8.0));
        self::assertSame(0.5, (new SaudiArabiaPayrollRules)->severanceMonthsPerYear(3.0));
        self::assertSame(1.0, (new SaudiArabiaPayrollRules)->severanceMonthsPerYear(8.0));
    }

    public function test_weekly_rest_days(): void
    {
        self::assertSame([6, 7], (new UnitedArabEmiratesPayrollRules)->weeklyRestDays());
        self::assertSame([5, 6], (new SaudiArabiaPayrollRules)->weeklyRestDays());
        self::assertSame([6, 7], (new NigeriaPayrollRules)->weeklyRestDays());
        self::assertSame([6, 7], (new KenyaPayrollRules)->weeklyRestDays());
        self::assertSame([6, 7], (new GhanaPayrollRules)->weeklyRestDays());
    }
}
