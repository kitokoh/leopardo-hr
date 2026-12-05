<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Kenya (KE) — référentiel de paie « pilot » (#10300).
 *
 * Sources publiques (KRA, NSSF, SHA), non validées par un expert local :
 *  - PAYE : 10 % jusqu'à 24 000 KES/mois, 25 % 24 001–32 333, 30 %
 *    32 334–500 000, 32,5 % 500 001–800 000, 35 % au-delà.
 *    Personal relief : 2 400 KES/mois.
 *  - NSSF : 6 % salarié / 6 % employeur, plafonné (Tier I et II).
 *  - SHIF : 2,75 % salarié (Social Health Insurance Act 2023).
 *  - Housing Levy : 1,5 % salarié / 1,5 % employeur (Affordable Housing Act 2024).
 *  - NITA : 50 KES salarié.
 *  - Devise KES, fuseau Africa/Nairobi, repos samedi/dimanche.
 *  - Salaire minimum : ~16 082 KES/mois (ouvrier général, Nairobi, 2024).
 *
 * Confidence : pilot — verificationDate() reste null.
 */
class KenyaPayrollRules extends AbstractCountryRules
{
    /** Personal relief mensuelle (KES). */
    private const PERSONAL_RELIEF_MONTHLY = 2400.0;

    /** Plafond NSSF mensuel (Tier I + II, KES). */
    private const NSSF_MONTHLY_CAP = 7200.0;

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
        // Ouvrier général, Nairobi, 2024 : ~16 082 KES/mois.
        return 16082.0;
    }

    public function socialContributions(): array
    {
        return [
            // NSSF : 6 % salarié / 6 % employeur, plafonné (Tier I et II).
            ['name' => 'NSSF employee', 'code' => 'NSSF_KE_EMP', 'type' => 'employee', 'rate' => 6.0, 'cap' => self::NSSF_MONTHLY_CAP],
            ['name' => 'NSSF employer', 'code' => 'NSSF_KE_PAT', 'type' => 'employer', 'rate' => 6.0, 'cap' => self::NSSF_MONTHLY_CAP],
            // SHIF : 2,75 % salarié (Social Health Insurance Act 2023).
            ['name' => 'SHIF employee', 'code' => 'SHIF_KE_EMP', 'type' => 'employee', 'rate' => 2.75, 'cap' => null],
            // Housing Levy : 1,5 % salarié / 1,5 % employeur (Affordable Housing Act 2024).
            ['name' => 'Housing Levy employee', 'code' => 'HOUSING_KE_EMP', 'type' => 'employee', 'rate' => 1.5, 'cap' => null],
            ['name' => 'Housing Levy employer', 'code' => 'HOUSING_KE_PAT', 'type' => 'employer', 'rate' => 1.5, 'cap' => null],
            // NITA : 50 KES salarié (forfait mensuel).
            ['name' => 'NITA employee', 'code' => 'NITA_KE_EMP', 'type' => 'employee', 'rate' => 0.0, 'cap' => null],
        ];
    }

    protected function defaultTaxSlabs(): array
    {
        // Barème PAYE MENSUEL (KRA).
        return [
            ['min' => 0, 'max' => 24000, 'rate' => 10, 'fixed_deduction' => 0],
            ['min' => 24001, 'max' => 32333, 'rate' => 25, 'fixed_deduction' => 0],
            ['min' => 32334, 'max' => 500000, 'rate' => 30, 'fixed_deduction' => 0],
            ['min' => 500001, 'max' => 800000, 'rate' => 32.5, 'fixed_deduction' => 0],
            ['min' => 800001, 'max' => null, 'rate' => 35, 'fixed_deduction' => 0],
        ];
    }

    public function calculateIncomeTax(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        // Barème mensuel : on applique directement sur le brut mensuel, puis
        // on déduit la personal relief mensuelle (2 400 KES), plancher 0.
        $tax = $this->calculateProgressiveTax($grossTaxable, $this->taxSlabs());

        return round(max(0.0, $tax - self::PERSONAL_RELIEF_MONTHLY), 2);
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        $employee = $this->computeContribution($grossSalary, 'NSSF_KE_EMP', 6.0, self::NSSF_MONTHLY_CAP)
            + $this->computeContribution($grossSalary, 'SHIF_KE_EMP', 2.75, null)
            + $this->computeContribution($grossSalary, 'HOUSING_KE_EMP', 1.5, null)
            + 50.0; // NITA forfaitaire
        $employer = $this->computeContribution($grossSalary, 'NSSF_KE_PAT', 6.0, self::NSSF_MONTHLY_CAP)
            + $this->computeContribution($grossSalary, 'HOUSING_KE_PAT', 1.5, null);

        return [
            'employee' => round($employee, 2),
            'employer' => round($employer, 2),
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
        return 'Kenyan public holidays — published by the Public Holidays Act (Cap 110), Islamic and Christian dates.';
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
        return 'Pilot ruleset for Kenya: PAYE bands (10 %–35 %) with a KES 2,400 monthly personal relief, NSSF (6 % employee / 6 % employer, capped), SHIF (2.75 % employee), Housing Levy (1.5 % employee / 1.5 % employer) and NITA (KES 50) are sourced from KRA/NSSF/SHA public guidance but are NOT validated by a local expert. Do not rely on this for statutory payroll compliance without local validation.';
    }

    /**
     * Employment Act 2007 : préavis de 28 jours (un mois) pour un contrat à
     * durée indéterminée.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 28.0;
    }

    /**
     * Employment Act 2007 s.35 : 15 jours de salaire par année de service
     * complète (≈ 0,5 mois).
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return 0.5;
    }

    public function overtimeThresholdWeeklyHours(): float
    {
        return 52.0;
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
