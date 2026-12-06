<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Kenya (KE) — KES.
 *
 * Références légales (audit 2026-12) :
 *  - **PAYE** — Income Tax Act, barème MENSUEL :
 *     10 %  jusqu'à 24 000
 *     25 %  24 001 – 32 333
 *     30 %  32 334 – 500 000
 *     32,5 % 500 001 – 800 000
 *     35 %  au-delà de 800 000
 *    **Personal relief** : 2 400 KES/mois, imputée sur l'impôt brut.
 *  - **NSSF** — 6 % salarié / 6 % employeur, assiette plafonnée (Tier I
 *    jusqu'à 8 000 KES, Tier II de 8 001 à 72 000 KES depuis février 2025).
 *  - **SHIF** — Social Health Insurance Act 2023 : 2,75 % salarié.
 *  - **Housing Levy** — Affordable Housing Act 2024 : 1,5 % salarié /
 *    1,5 % employeur.
 *  - **NITA** — 50 KES salarié (contribution forfaitaire à la formation).
 *  - **Salaire minimum** — ~16 082 KES/mois (ouvrier général, Nairobi, 2024).
 *
 * Statut : PILOT — sources publiques (KRA, NSSF, SHA), non validées.
 */
class KenyaPayrollRules extends AbstractCountryRules
{
    /** Personal relief mensuelle (KES). */
    private const PERSONAL_RELIEF = 2400.0;

    /** Plafond mensuel de l'assiette NSSF Tier I + II (KES). */
    private const NSSF_CAP = 72000.0;

    public function countryCode(): string
    {
        return 'KE';
    }

    public function currency(): string
    {
        return 'KES';
    }

    public function minimumWage(): float
    {
        // Ouvrier général, Nairobi, 2024 : 16 082 KES/mois.
        return 16082.0;
    }

    /**
     * @return array<int, array{name: string, code: string, type: string, rate: float, cap: float|null}>
     */
    public function socialContributions(): array
    {
        return [
            ['name' => 'NSSF employee (Tier I+II)', 'code' => 'NSSF_KE_EMP', 'type' => 'employee', 'rate' => 6.0, 'cap' => self::NSSF_CAP],
            ['name' => 'NSSF employer (Tier I+II)', 'code' => 'NSSF_KE_PAT', 'type' => 'employer', 'rate' => 6.0, 'cap' => self::NSSF_CAP],
            ['name' => 'SHIF employee (Social Health Insurance)', 'code' => 'SHIF_KE_EMP', 'type' => 'employee', 'rate' => 2.75, 'cap' => null],
            ['name' => 'Housing Levy employee', 'code' => 'HOUSING_KE_EMP', 'type' => 'employee', 'rate' => 1.5, 'cap' => null],
            ['name' => 'Housing Levy employer', 'code' => 'HOUSING_KE_PAT', 'type' => 'employer', 'rate' => 1.5, 'cap' => null],
        ];
    }

    /**
     * Barème PAYE MENSUEL (Income Tax Act, premier barème).
     *
     * @return array<int, array{min: float, max: float|null, rate: float, fixed_deduction: float}>
     */
    protected function defaultTaxSlabs(): array
    {
        return [
            ['min' => 0,      'max' => 24000,  'rate' => 10,  'fixed_deduction' => 0],
            ['min' => 24001,  'max' => 32333,  'rate' => 25,  'fixed_deduction' => 0],
            ['min' => 32334,  'max' => 500000, 'rate' => 30,  'fixed_deduction' => 0],
            ['min' => 500001, 'max' => 800000, 'rate' => 32.5, 'fixed_deduction' => 0],
            ['min' => 800001, 'max' => null,   'rate' => 35,  'fixed_deduction' => 0],
        ];
    }

    public function calculateIncomeTax(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        // Le barème est MENSUEL : on l'applique directement au brut du mois,
        // sans annualisation (contrairement à SN/NG dont le barème est annuel).
        $tax = $this->calculateProgressiveTax(max(0.0, $grossTaxable), $this->taxSlabs());

        // Personal relief imputée sur l'impôt brut, plancher à 0.
        return round(max(0.0, $tax - self::PERSONAL_RELIEF), 2);
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        $nssfEmployee = $this->resolveContributionRate('NSSF_KE_EMP', 6.0);
        $nssfEmployer = $this->resolveContributionRate('NSSF_KE_PAT', 6.0);
        $shif = $this->resolveContributionRate('SHIF_KE_EMP', 2.75);
        $housingEmployee = $this->resolveContributionRate('HOUSING_KE_EMP', 1.5);
        $housingEmployer = $this->resolveContributionRate('HOUSING_KE_PAT', 1.5);

        $nssfBase = $this->capsEnabled() ? min($grossSalary, self::NSSF_CAP) : $grossSalary;

        return [
            'employee' => round(
                $nssfBase * $nssfEmployee / 100
                + $grossSalary * $shif / 100
                + $grossSalary * $housingEmployee / 100,
                2
            ),
            'employer' => round(
                $nssfBase * $nssfEmployer / 100
                + $grossSalary * $housingEmployer / 100,
                2
            ),
        ];
    }

    public function timezone(): string
    {
        return 'Africa/Nairobi';
    }

    /**
     * @return array<int, int>
     */
    public function weeklyRestDays(): array
    {
        return [6, 7];
    }

    /**
     * @return array<int, string>
     */
    public function supportedPayCycles(): array
    {
        return ['monthly'];
    }

    public function publicHolidaysSource(): string
    {
        return 'Kenyan public holidays are published in the Public Holidays Act (Cap 110); Islamic dates depend on moon sighting (PA2-COUNTRY-012).';
    }

    public function confidenceLevel(): string
    {
        return 'pilot';
    }

    public function language(): string
    {
        return 'en';
    }

    public function complianceWarning(): string
    {
        return 'Pilot ruleset for Kenya: PAYE bands, personal relief (KES 2,400), NSSF (6%/6%, capped), SHIF (2.75%), Housing Levy (1.5%/1.5%) and NITA (KES 50) are sourced from public KRA/NSSF/SHA guidance but are NOT validated locally. NITA is declared but not included in the social-charge total. Do not rely on this for statutory remittances without local validation.';
    }

    /**
     * Employment Act 2007 : 52 h/semaine sur 6 jours (45 h dans certains
     * secteurs).
     */
    public function overtimeThresholdWeeklyHours(): float
    {
        return 52.0;
    }

    /**
     * Employment Act s.27 : 1,5× le taux horaire normal en jour ouvrable,
     * 2× le repos hebdomadaire et les jours fériés.
     *
     * @return array<int, array{up_to_hours: float|null, multiplier: float}>
     */
    public function overtimeRateTiers(): array
    {
        return [
            ['up_to_hours' => null, 'multiplier' => 1.5],
        ];
    }

    /**
     * Employment Act s.35 : préavis de 28 jours pour un contrat mensuel,
     * 7 jours pour un contrat à la semaine.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 28.0;
    }

    /**
     * Employment Act s.35(5) : 15 jours de salaire par année de service
     * complétée (≈ 0,5 mois).
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return 0.5;
    }
}
