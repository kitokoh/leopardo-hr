<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Ghana (GH) — GHS.
 *
 * Références légales (audit 2026-12) :
 *  - **PAYE** — Income Tax Act 2015 (Act 896), barème progressif ANNUEL :
 *      5 %  jusqu'à 5 880
 *     10 %  5 881 – 14 880
 *     17,5 % 14 881 – 31 080
 *     25 %  31 081 – 55 080
 *     30 %  55 081 – 300 000
 *     35 %  au-delà de 300 000
 *  - **SSNIT** — 5,5 % salarié / 13 % employeur (18,5 % au total : 13,5 %
 *    Tier 1 géré par SSNIT, 5 % Tier 2 versé à un trustee privé).
 *  - **Salaire minimum** — 19,97 GHS/jour (2025), soit ~431 GHS/mois sur
 *    21,67 jours ouvrés moyens.
 *
 * Statut : PILOT — sources publiques (GRA, SSNIT/NPRA), non validées.
 */
class GhanaPayrollRules extends AbstractCountryRules
{
    public function countryCode(): string
    {
        return 'GH';
    }

    public function currency(): string
    {
        return 'GHS';
    }

    public function minimumWage(): float
    {
        // 19,97 GHS/jour × 21,67 jours ouvrés moyens ≈ 432,75 GHS/mois.
        return 432.75;
    }

    /**
     * @return array<int, array{name: string, code: string, type: string, rate: float, cap: float|null}>
     */
    public function socialContributions(): array
    {
        return [
            ['name' => 'SSNIT employee (Tier 1)', 'code' => 'SSNIT_GH_EMP', 'type' => 'employee', 'rate' => 5.5, 'cap' => null],
            ['name' => 'SSNIT employer (Tier 1)', 'code' => 'SSNIT_GH_PAT', 'type' => 'employer', 'rate' => 13.0, 'cap' => null],
        ];
    }

    /**
     * Barème PAYE ANNUEL (Act 896, tel que révisé).
     *
     * @return array<int, array{min: float, max: float|null, rate: float, fixed_deduction: float}>
     */
    protected function defaultTaxSlabs(): array
    {
        return [
            ['min' => 0,      'max' => 5880,   'rate' => 5,    'fixed_deduction' => 0],
            ['min' => 5881,   'max' => 14880,  'rate' => 10,   'fixed_deduction' => 0],
            ['min' => 14881,  'max' => 31080,  'rate' => 17.5, 'fixed_deduction' => 0],
            ['min' => 31081,  'max' => 55080,  'rate' => 25,   'fixed_deduction' => 0],
            ['min' => 55081,  'max' => 300000, 'rate' => 30,   'fixed_deduction' => 0],
            ['min' => 300001, 'max' => null,   'rate' => 35,   'fixed_deduction' => 0],
        ];
    }

    public function calculateIncomeTax(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        $annualTaxable = max(0.0, $grossTaxable) * $annualBasis;
        $tax = $this->calculateProgressiveTax($annualTaxable, $this->taxSlabs());

        return round($tax / $annualBasis, 2);
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        $employee = $this->resolveContributionRate('SSNIT_GH_EMP', 5.5);
        $employer = $this->resolveContributionRate('SSNIT_GH_PAT', 13.0);

        return [
            'employee' => round($grossSalary * $employee / 100, 2),
            'employer' => round($grossSalary * $employer / 100, 2),
        ];
    }

    public function timezone(): string
    {
        return 'Africa/Accra';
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
        return 'Ghanaian statutory public holidays are set by the Public Holidays Act 2001 (Act 601); Islamic dates depend on moon sighting (PA2-COUNTRY-012).';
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
        return 'Pilot ruleset for Ghana: PAYE bands and SSNIT rates (5.5%/13%) are sourced from public GRA/SSNIT guidance but are NOT validated locally. The Tier 2 (5%) and Tier 3 voluntary schemes are not modelled separately — the 13% employer rate is reported as a single line. Do not rely on this for statutory remittances without local validation.';
    }

    /**
     * Labour Act 2003 (Act 651) : 40 h/semaine pour la plupart des secteurs.
     */
    public function overtimeThresholdWeeklyHours(): float
    {
        return 40.0;
    }

    /**
     * Act 651 s.34 : majoration de 50 % en jour ouvrable, 100 % la nuit et
     * les jours fériés.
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
     * Act 651 s.17 : préavis d'1 mois pour un contrat mensuel, 2 semaines
     * pour un contrat à la semaine.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

    /**
     * Act 651 s.64 : indemnité de licenciement d'au moins 1 mois de salaire
     * par année de service.
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return 1.0;
    }
}
