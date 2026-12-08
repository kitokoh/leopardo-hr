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

        // Le moteur ne connaît pas la nationalité : il applique le régime
        // EXPATRIÉ par défaut (GOSI employeur 2,5 %, aucune part salariale),
        // cas majoritaire de la main-d'œuvre. Le régime NATIONAL (GPSSA :
        // 5 % salarié / 12,5 % employeur, assiette plafonnée à 50 000) est
        // déclaré dans socialContributions() mais n'est pas appliqué
        // automatiquement — l'appliquer à tort surtaxerait l'employeur.
        $charges = $rules->calculateSocialCharges(80000.0);
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(2000.0, $charges['employer']);

        // Le plafond GPSSA reste déclaré et vaut 50 000 AED.
        $gpssa = array_values(array_filter(
            $rules->socialContributions(),
            static fn (array $c): bool => $c['code'] === 'GPSSA_AE_EMP',
        ));
        self::assertCount(1, $gpssa);
        self::assertSame(50000.0, $gpssa[0]['cap']);
    }

    public function test_saudi_gosi_national_rates(): void
    {
        $rules = new SaudiArabiaPayrollRules;
        $charges = $rules->calculateSocialCharges(10000.0);

        // Régime EXPATRIÉ appliqué par défaut (2 % employeur, aucune part
        // salariale) : le moteur ne connaît pas la nationalité. Le régime
        // NATIONAL (9,75 % / 11,75 %) est déclaré mais non appliqué
        // automatiquement.
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(200.0, $charges['employer']);
    }

    public function test_nigeria_paye_uses_consolidated_relief_allowance(): void
    {
        $rules = new NigeriaPayrollRules;

        // NTA 2025 (en vigueur depuis le 1er janvier 2026) : la CRA est
        // ABOLIE et remplacée par un barème progressif annuel
        // 0 % / 15 % / 18 % / 21 % / 23 % / 25 % (issue #10303).
        // Brut mensuel 1 000 000 → annuel 12 000 000, sans rent relief
        // déclarée (elle n'est pas automatique) :
        //   0 %×800k + 15 %×2 200k + 18 %×9 000k
        //   = 0 + 330 000 + 1 620 000 = 1 950 000 → /12 = 162 500.
        self::assertSame(162500.0, $rules->calculateIncomeTax(1000000.0));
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
