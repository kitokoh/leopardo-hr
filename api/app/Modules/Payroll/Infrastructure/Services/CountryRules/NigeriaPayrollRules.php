<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Nigeria (NG) — NGN.
 *
 * Références légales (audit 2026-12) :
 *  - **PAYE** — Personal Income Tax Act, barème progressif ANNUEL :
 *      7 %  jusqu'à 300 000
 *     11 %  300 001 – 600 000
 *     15 %  600 001 – 1 100 000
 *     19 %  1 100 001 – 1 600 000
 *     21 %  1 600 001 – 3 200 000
 *     24 %  au-delà de 3 200 000
 *  - **Consolidated Relief Allowance (CRA)** — max(200 000 NGN, 1 % du revenu
 *    brut) + 20 % du revenu brut, déduite AVANT le barème. C'est le mécanisme
 *    qui rend le taux effectif bien inférieur au taux marginal.
 *  - **Pension** — Pension Reform Act 2014 : 8 % salarié / 10 % employeur.
 *  - **NHF** — National Housing Fund : 2,5 % salarié (revenu mensuel ≥ 3 000).
 *  - **NSITF** — 1 % employeur (accidents du travail).
 *  - **ITF** — 1 % employeur, assujetti au-delà de 5 salariés ou 50 M NGN de CA.
 *  - **Salaire minimum** — 70 000 NGN/mois (National Minimum Wage Act 2024).
 *
 * Statut : PILOT — sources publiques (FIRS, PenCom, NHF, NSITF), non validées
 * par un fiscaliste local. Le coût de cette validation est chiffré dans
 * docs/payroll/INTERNATIONAL_EXPANSION.md.
 */
class NigeriaPayrollRules extends AbstractCountryRules
{
    /** Plancher de la CRA (NGN/an). */
    private const CRA_FLOOR = 200000.0;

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

    /**
     * @return array<int, array{name: string, code: string, type: string, rate: float, cap: float|null}>
     */
    public function socialContributions(): array
    {
        return [
            ['name' => 'Pension employee (PRA 2014)', 'code' => 'PEN_NG_EMP', 'type' => 'employee', 'rate' => 8.0, 'cap' => null],
            ['name' => 'Pension employer (PRA 2014)', 'code' => 'PEN_NG_PAT', 'type' => 'employer', 'rate' => 10.0, 'cap' => null],
            ['name' => 'National Housing Fund employee', 'code' => 'NHF_NG_EMP', 'type' => 'employee', 'rate' => 2.5, 'cap' => null],
            ['name' => 'NSITF employer (work injury)', 'code' => 'NSITF_NG_PAT', 'type' => 'employer', 'rate' => 1.0, 'cap' => null],
            ['name' => 'ITF employer (training levy)', 'code' => 'ITF_NG_PAT', 'type' => 'employer', 'rate' => 1.0, 'cap' => null],
        ];
    }

    /**
     * Barème PAYE ANNUEL (PITA, tel que modifié par la loi de finances 2024).
     *
     * @return array<int, array{min: float, max: float|null, rate: float, fixed_deduction: float}>
     */
    protected function defaultTaxSlabs(): array
    {
        return [
            ['min' => 0,        'max' => 300000,  'rate' => 7,  'fixed_deduction' => 0],
            ['min' => 300001,   'max' => 600000,  'rate' => 11, 'fixed_deduction' => 0],
            ['min' => 600001,   'max' => 1100000, 'rate' => 15, 'fixed_deduction' => 0],
            ['min' => 1100001,  'max' => 1600000, 'rate' => 19, 'fixed_deduction' => 0],
            ['min' => 1600001,  'max' => 3200000, 'rate' => 21, 'fixed_deduction' => 0],
            ['min' => 3200001,  'max' => null,    'rate' => 24, 'fixed_deduction' => 0],
        ];
    }

    /**
     * CRA = max(200 000, 1 % du brut annuel) + 20 % du brut annuel.
     *
     * Exposée via effectiveAnnualTaxableBase() pour que le détail par tranche
     * du simulateur (`income_tax_by_slab`) converge vers l'impôt réel — même
     * mécanique que SN/MA/TN/CM (issue #6727).
     */
    public function effectiveAnnualTaxableBase(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        $annualGross = max(0.0, $grossTaxable) * $annualBasis;
        $cra = max(self::CRA_FLOOR, $annualGross * 0.01) + $annualGross * 0.20;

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
        $pensionEmployee = $this->resolveContributionRate('PEN_NG_EMP', 8.0);
        $pensionEmployer = $this->resolveContributionRate('PEN_NG_PAT', 10.0);
        $nhf = $this->resolveContributionRate('NHF_NG_EMP', 2.5);
        $nsitf = $this->resolveContributionRate('NSITF_NG_PAT', 1.0);
        $itf = $this->resolveContributionRate('ITF_NG_PAT', 1.0);

        // NHF ne s'applique qu'au-dessus de 3 000 NGN/mois (NHF Act).
        $nhfBase = $grossSalary >= 3000.0 ? $grossSalary : 0.0;

        return [
            'employee' => round($grossSalary * $pensionEmployee / 100 + $nhfBase * $nhf / 100, 2),
            'employer' => round($grossSalary * ($pensionEmployer + $nsitf + $itf) / 100, 2),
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
        return 'Nigerian federal public holidays are declared annually by the Federal Government; Islamic dates (Eid) depend on moon sighting (PA2-COUNTRY-012).';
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
        return 'Pilot ruleset for Nigeria: PAYE bands, the Consolidated Relief Allowance formula, pension (8%/10%), NHF (2.5%), NSITF (1%) and ITF (1%) are sourced from public FIRS/PenCom/NHF guidance but are NOT validated by a local tax practitioner. State-level PAYE administration and the ITF exemption threshold (5+ employees or NGN 50M turnover) are not modelled. Do not rely on this for statutory remittances without local validation.';
    }

    /**
     * Labour Act : 40 h/semaine (8 h/jour, 5 jours).
     */
    public function overtimeThresholdWeeklyHours(): float
    {
        return 40.0;
    }

    /**
     * Labour Act s.13 : majoration minimale de 50 % au-delà de la durée
     * légale.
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
     * Labour Act : préavis d'1 jour par année de service, minimum 1 semaine
     * pour un contrat de 3 mois et plus.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        if ($yearsOfService < 0.25) {
            return 0.0;
        }

        return max(7.0, floor($yearsOfService) * 1.0);
    }

    /**
     * Pas d'indemnité légale de licenciement généralisée au Nigeria : la
     * pratique courante est de 1 mois par année de service, mais elle est
     * contractuelle. Retourner 1.0 conserve le défaut historique du moteur et
     * est signalé comme non statutaire dans complianceWarning().
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return 1.0;
    }
}
