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

    public function test_uae_applies_the_expatriate_gosi_regime_by_default(): void
    {
        $rules = new UnitedArabEmiratesPayrollRules;

        // Le moteur ne connaît PAS la nationalité du salarié : il applique le
        // régime EXPATRIÉ (GOSI employeur 2,5 %, aucune part salariale), qui est
        // le cas majoritaire de la main-d'œuvre aux Émirats — décision
        // documentée dans `UnitedArabEmiratesPayrollRules::calculateSocialCharges()`
        // (« l'appliquer à tort surtaxerait l'employeur de 12,5 % »).
        //
        // Le régime NATIONAL (GPSSA 5 % / 12,5 %, plafonné à 50 000) est
        // DÉCLARÉ dans `socialContributions()` mais volontairement non appliqué
        // automatiquement. Ce test verrouille donc le comportement réel, pas le
        // régime national : 80 000 × 2,5 % = 2 000 employeur, 0 salarié.
        $charges = $rules->calculateSocialCharges(80000.0);
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(2000.0, $charges['employer']);

        // Le régime national reste déclaré et plafonné à 50 000 AED.
        $gpssa = array_values(array_filter(
            $rules->socialContributions(),
            static fn (array $line): bool => $line['code'] === 'GPSSA_AE_EMP',
        ));
        self::assertCount(1, $gpssa);
        self::assertSame(50000.0, $gpssa[0]['cap']);
    }

    public function test_saudi_applies_the_expatriate_gosi_regime_by_default(): void
    {
        $rules = new SaudiArabiaPayrollRules;
        $charges = $rules->calculateSocialCharges(10000.0);

        // Même décision que pour AE : régime EXPATRIÉ appliqué par défaut
        // (2 % employeur, aucune part salariale). Le régime national
        // (9,75 % / 11,75 %) est déclaré mais non appliqué faute de connaître
        // la nationalité — cf. `SaudiArabiaPayrollRules::calculateSocialCharges()`.
        self::assertSame(0.0, $charges['employee']);
        self::assertSame(200.0, $charges['employer']);
    }

    public function test_nigeria_paye_follows_the_2025_tax_act(): void
    {
        $rules = new NigeriaPayrollRules;

        // Nigeria Tax Act 2025 (en vigueur au 1er janvier 2026) : la
        // Consolidated Relief Allowance est ABROGÉE, remplacée par la rent
        // relief (20 % du loyer annuel déclaré, plafonnée à 500 000 NGN) qui
        // n'est PAS automatique. Sans loyer déclaré, la base imposable est le
        // brut annuel.
        //
        // Brut mensuel 1 000 000 → annuel 12 000 000.
        //   0 %  ×    800 000 =        0
        //   15 % ×  2 200 000 =  330 000
        //   18 % ×  9 000 000 = 1 620 000
        //   total annuel      = 1 950 000 → /12 = 162 500.
        self::assertSame(162500.0, $rules->calculateIncomeTax(1000000.0));
    }

    /**
     * Couverture manquante : la rent relief du NTA 2025 (20 % du loyer annuel
     * déclaré, plafonnée à 500 000 NGN/an) n'était assertée nulle part.
     * Elle ne doit jamais être déduite sans déclaration de loyer.
     */
    public function test_nigeria_rent_relief_is_capped_at_500000(): void
    {
        $rules = new NigeriaPayrollRules;

        // Loyer annuel 10 000 000 → 20 % = 2 000 000, plafonné à 500 000.
        // Base imposable = 12 000 000 − 500 000 = 11 500 000.
        //   0 %  ×    800 000 =         0
        //   15 % ×  2 200 000 =   330 000
        //   18 % ×  8 500 000 = 1 530 000
        //   total annuel       = 1 860 000 → /12 = 155 000.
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
