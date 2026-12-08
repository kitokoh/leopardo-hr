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

    /**
     * #10327 (2026-12-06) a remplacé le régime national par le régime
     * expatrié par défaut : le moteur ne connaît pas la nationalité du
     * salarié, et appliquer GPSSA à tort surtaxerait l'employeur de 12,5 %.
     * Ce test assertait encore l'ancien régime national (2 500 / 6 250) et
     * était donc rouge depuis #10327 — c'est le test qui était périmé, pas
     * l'implémentation.
     */
    public function test_uae_applies_expatriate_gosi_regime_by_default(): void
    {
        $rules = new UnitedArabEmiratesPayrollRules;

        // Régime EXPATRIÉ (GOSI 2,5 % employeur, aucune part salariale) :
        // 80 000 × 2,5 % = 2 000. Le régime national GPSSA (5 % / 12,5 %,
        // plafonné à 50 000) est déclaré mais jamais additionné.
        $charges = $rules->calculateSocialCharges(80000.0);
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(2000.0, $charges['employer']);
    }

    /**
     * Même bascule que l'UAE : #10327 applique le régime expatrié (2 %
     * employeur) par défaut, faute de connaître la nationalité. L'ancien
     * test assertait le régime national (975 / 1 175).
     */
    public function test_saudi_applies_expatriate_gosi_regime_by_default(): void
    {
        $rules = new SaudiArabiaPayrollRules;
        $charges = $rules->calculateSocialCharges(10000.0);

        // Régime EXPATRIÉ : 2 % employeur = 200, aucune part salariale.
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(200.0, $charges['employer']);
    }

    /**
     * #10303 a abrogé la Consolidated Relief Allowance au profit du Nigeria
     * Tax Act 2025 (en vigueur depuis le 2026-01-01) : barème progressif
     * 0/15/18/21/23/25 % et rent relief optionnelle. Ce test assertait
     * encore le calcul CRA de l'ancien PITA (170 666,67) et était rouge
     * depuis #10327.
     */
    public function test_nigeria_paye_uses_nta_2025_progressive_slabs(): void
    {
        $rules = new NigeriaPayrollRules;

        // Brut mensuel 1 000 000 → annuel 12 000 000, aucune rent relief
        // déclarée (elle n'est pas automatique).
        // Impôt annuel = 15 %×2 200k (800k→3M) + 18 %×9 000k (3M→12M)
        //   = 330 000 + 1 620 000 = 1 950 000 → /12 = 162 500.
        self::assertSame(162500.0, $rules->calculateIncomeTax(1000000.0));
    }

    /**
     * Couverture manquante : la rent relief du NTA 2025 (20 % du loyer
     * annuel, plafonnée à 500 000 NGN/an) n'était assertée nulle part.
     */
    public function test_nigeria_rent_relief_is_capped_at_500000(): void
    {
        $rules = new NigeriaPayrollRules;

        // Loyer annuel 10 000 000 → 20 % = 2 000 000, plafonné à 500 000.
        // Base imposable = 12 000 000 − 500 000 = 11 500 000.
        // Impôt annuel = 15 %×2 200k + 18 %×8 500k
        //   = 330 000 + 1 530 000 = 1 860 000 → /12 = 155 000.
        self::assertSame(
            155000.0,
            $rules->withAnnualRent(10000000.0)->calculateIncomeTax(1000000.0),
        );

        // Sans déclaration de loyer, aucun allègement : la rent relief n'est
        // pas automatique (contrat de bail + quittances exigés).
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
