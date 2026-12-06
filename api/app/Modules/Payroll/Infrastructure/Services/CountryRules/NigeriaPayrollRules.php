<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Nigeria (NG) — NGN.
 *
 * Références légales (audit 2026-12) :
 *  - **Nigeria Tax Act 2025 (NTA 2025)** — signé le 26 juin 2025, EN VIGUEUR
 *    depuis le 1er janvier 2026. Il abroge le Personal Income Tax Act (PITA)
 *    et remplace intégralement l'ancien mécanisme CRA + barème 7→24 %.
 *
 *    Barème progressif ANNUEL sur le revenu imposable :
 *        0 %  jusqu'à 800 000
 *       15 %  800 001 – 3 000 000
 *       18 %  3 000 001 – 12 000 000
 *       21 %  12 000 001 – 25 000 000
 *       23 %  25 000 001 – 50 000 000
 *       25 %  au-delà de 50 000 000
 *
 *  - **Consolidated Relief Allowance (CRA) : ABOLIE.** L'ancien
 *    max(200 000 ; 1 % du brut) + 20 % du brut n'existe plus. Ne jamais la
 *    réintroduire : c'est l'erreur corrigée par l'issue #10303.
 *
 *  - **Rent Relief** — remplace la CRA. Déduction de 20 % du loyer annuel
 *    effectivement payé, PLAFONNÉE à 500 000 NGN/an. Elle n'est PAS
 *    automatique : le salarié doit produire son contrat de bail et ses
 *    quittances. Le moteur ne l'applique donc que si l'employeur la déclare
 *    via withAnnualRent() — par défaut 0, aucun allègement.
 *
 *  - **Pension** — Pension Reform Act 2014 : 8 % salarié / 10 % employeur.
 *    La part salariale est déduite de l'assiette par le moteur
 *    (PaySlipValueCalculator passe le brut net de cotisations salariales),
 *    ce qui est conforme au NTA 2025 (la pension est une déduction admise).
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
    /** Plafond annuel de la rent relief (NGN/an) — NTA 2025. */
    private const RENT_RELIEF_CAP = 500000.0;

    /** Taux de la rent relief sur le loyer annuel effectivement payé. */
    private const RENT_RELIEF_RATE = 0.20;

    /**
     * Loyer annuel déclaré par le salarié (NGN). 0 = aucune déclaration,
     * donc aucun allègement — la rent relief n'est pas automatique.
     */
    private float $annualRent = 0.0;

    /**
     * Déclare le loyer annuel du salarié pour l'application de la rent relief
     * (NTA 2025). Retourne un clone : la règle partagée n'est pas mutée.
     */
    public function withAnnualRent(float $annualRent): static
    {
        $clone = clone $this;
        $clone->annualRent = max(0.0, $annualRent);

        return $clone;
    }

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
     * Barème PAYE ANNUEL — Nigeria Tax Act 2025, en vigueur au 1er janvier 2026.
     *
     * @return array<int, array{min: float, max: float|null, rate: float, fixed_deduction: float}>
     */
    protected function defaultTaxSlabs(): array
    {
        return [
            ['min' => 0,         'max' => 800000,   'rate' => 0,  'fixed_deduction' => 0],
            ['min' => 800001,    'max' => 3000000,  'rate' => 15, 'fixed_deduction' => 0],
            ['min' => 3000001,   'max' => 12000000, 'rate' => 18, 'fixed_deduction' => 0],
            ['min' => 12000001,  'max' => 25000000, 'rate' => 21, 'fixed_deduction' => 0],
            ['min' => 25000001,  'max' => 50000000, 'rate' => 23, 'fixed_deduction' => 0],
            ['min' => 50000001,  'max' => null,     'rate' => 25, 'fixed_deduction' => 0],
        ];
    }

    /**
     * Base imposable annuelle = brut annuel − rent relief.
     *
     * Rent relief = min(20 % du loyer annuel déclaré ; 500 000 NGN).
     * Aucune CRA : elle a été abolie par le NTA 2025.
     *
     * Exposée via effectiveAnnualTaxableBase() pour que le détail par tranche
     * du simulateur (`income_tax_by_slab`) converge vers l'impôt réel — même
     * mécanique que SN/MA/TN/CM (issue #6727).
     */
    public function effectiveAnnualTaxableBase(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        $annualGross = max(0.0, $grossTaxable) * $annualBasis;
        $rentRelief = min($this->annualRent * self::RENT_RELIEF_RATE, self::RENT_RELIEF_CAP);

        return max(0.0, $annualGross - $rentRelief);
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
        return 'Pilot ruleset for Nigeria, aligned on the Nigeria Tax Act 2025 in force since 1 January 2026: 0% up to NGN 800,000 then 15/18/21/23/25%, the Consolidated Relief Allowance is ABOLISHED, and rent relief (20% of annual rent, capped at NGN 500,000) replaces it. Rent relief is NOT automatic: it is applied only when the employer declares the employee\'s annual rent via withAnnualRent(). Pension (8%/10%), NHF (2.5%), NSITF (1%) and ITF (1%) are sourced from public PenCom/NHF/NSITF guidance but are NOT validated by a local tax practitioner. State-level PAYE administration and the ITF exemption threshold (5+ employees or NGN 50M turnover) are not modelled. Do not rely on this for statutory remittances without local validation.';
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
