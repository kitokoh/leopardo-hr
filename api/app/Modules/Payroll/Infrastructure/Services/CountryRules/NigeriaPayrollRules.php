<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Nigeria (NG) — référentiel de paie « pilot » (#10299).
 *
 * Sources publiques (FIRS, PenCom, NHF), non validées par un fiscaliste local :
 *  - PAYE : barème progressif ANNUEL (PITA / loi de finances 2024) —
 *    7 % jusqu'à 300 000, 11 % 300 001–600 000, 15 % 600 001–1 100 000,
 *    19 % 1 100 001–1 600 000, 21 % 1 600 001–3 200 000, 24 % au-delà.
 *  - Consolidated Relief Allowance : max(200 000 NGN, 1 % du revenu brut)
 *    + 20 % du revenu brut, avant application du barème.
 *  - Pension : 8 % salarié / 10 % employeur (Pension Reform Act 2014).
 *  - NHF : 2,5 % salarié. NSITF : 1 % employeur. ITF : 1 % employeur
 *    (assujetti au-delà de 5 salariés ou 50 M NGN de CA).
 *  - Devise NGN, fuseau Africa/Lagos, repos samedi/dimanche.
 *  - Salaire minimum : 70 000 NGN/mois (National Minimum Wage Act 2024).
 *
 * Confidence : pilot — verificationDate() reste null.
 */
class NigeriaPayrollRules extends AbstractCountryRules
{
    public function countryCode(): string
    {
        return 'NG';
    }

    public function currency(): string
    {
        return 'NGN';
    }

    public function minimumWage(): float
    {
        // National Minimum Wage Act 2024 : 70 000 NGN/mois.
        return 70000.0;
    }

    public function socialContributions(): array
    {
        return [
            // Pension Reform Act 2014 : 8 % salarié / 10 % employeur.
            ['name' => 'Pension employee (PRA 2014)', 'code' => 'PENSION_NG_EMP', 'type' => 'employee', 'rate' => 8.0, 'cap' => null],
            ['name' => 'Pension employer (PRA 2014)', 'code' => 'PENSION_NG_PAT', 'type' => 'employer', 'rate' => 10.0, 'cap' => null],
            // National Housing Fund : 2,5 % salarié.
            ['name' => 'National Housing Fund employee', 'code' => 'NHF_NG_EMP', 'type' => 'employee', 'rate' => 2.5, 'cap' => null],
            // NSITF : 1 % employeur (accidents du travail).
            ['name' => 'NSITF employer', 'code' => 'NSITF_NG_PAT', 'type' => 'employer', 'rate' => 1.0, 'cap' => null],
            // ITF : 1 % employeur (assujetti au-delà de 5 salariés ou 50 M NGN).
            ['name' => 'ITF employer', 'code' => 'ITF_NG_PAT', 'type' => 'employer', 'rate' => 1.0, 'cap' => null],
        ];
    }

    protected function defaultTaxSlabs(): array
    {
        // Barème PAYE ANNUEL (PITA / loi de finances 2024).
        return [
            ['min' => 0, 'max' => 300000, 'rate' => 7, 'fixed_deduction' => 0],
            ['min' => 300001, 'max' => 600000, 'rate' => 11, 'fixed_deduction' => 0],
            ['min' => 600001, 'max' => 1100000, 'rate' => 15, 'fixed_deduction' => 0],
            ['min' => 1100001, 'max' => 1600000, 'rate' => 19, 'fixed_deduction' => 0],
            ['min' => 1600001, 'max' => 3200000, 'rate' => 21, 'fixed_deduction' => 0],
            ['min' => 3200001, 'max' => null, 'rate' => 24, 'fixed_deduction' => 0],
        ];
    }

    /**
     * Consolidated Relief Allowance : max(200 000, 1 % du brut) + 20 % du brut,
     * déduite du revenu annuel avant le barème.
     */
    public function effectiveAnnualTaxableBase(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        $annualGross = max(0.0, $grossTaxable) * $annualBasis;
        $cra = max(200000.0, 0.01 * $annualGross) + 0.20 * $annualGross;

        return max(0.0, $annualGross - $cra);
    }

    public function calculateIncomeTax(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        $annualTaxable = $this->effectiveAnnualTaxableBase($grossTaxable, $annualBasis, $grossForAbatement);
        $tax = $this->calculateProgressiveTax($annualTaxable, $this->taxSlabs());

        return round($tax / $annualBasis, 2);
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        $employee = $this->computeContribution($grossSalary, 'PENSION_NG_EMP', 8.0, null)
            + $this->computeContribution($grossSalary, 'NHF_NG_EMP', 2.5, null);
        $employer = $this->computeContribution($grossSalary, 'PENSION_NG_PAT', 10.0, null)
            + $this->computeContribution($grossSalary, 'NSITF_NG_PAT', 1.0, null)
            + $this->computeContribution($grossSalary, 'ITF_NG_PAT', 1.0, null);

        return [
            'employee' => round($employee, 2),
            'employer' => round($employer, 2),
        ];
    }

    public function timezone(): string
    {
        return 'Africa/Lagos';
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
        return 'Nigerian public holidays — published by the Federal Government (Public Holidays Act), Islamic and Christian dates.';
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
        return 'Pilot ruleset for Nigeria: PAYE bands (7 %–24 %), Consolidated Relief Allowance, Pension (8 % employee / 10 % employer), NHF (2.5 % employee), NSITF (1 % employer) and ITF (1 % employer) are sourced from FIRS/PenCom/NHF public guidance but are NOT validated by a local tax expert. Do not rely on this for statutory payroll compliance without local validation.';
    }

    /**
     * Labour Act : préavis d'un mois pour un contrat à durée indéterminée.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

    /**
     * Labour Act : indemnité de licenciement d'au moins 1 mois de salaire par
     * année de service (approximation pilote).
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return 1.0;
    }

    public function overtimeThresholdWeeklyHours(): float
    {
        return 40.0;
    }

    /**
     * @return array<int, array{up_to_hours: float|null, multiplier: float}>
     */
    public function overtimeRateTiers(): array
    {
        return [
            ['up_to_hours' => null, 'multiplier' => 1.5],
        ];
    }
}
