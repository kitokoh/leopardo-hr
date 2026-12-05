<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Émirats arabes unis (AE) — référentiel de paie « pilot » (#10297).
 *
 * Sources publiques (MOHRE, GPSSA, GOSI), non validées par un expert local :
 *  - Impôt sur le revenu : AUCUN impôt fédéral sur les personnes physiques.
 *    Le barème est une tranche unique à 0 % — le moteur doit produire 0, pas
 *    un fallback.
 *  - GPSSA (ressortissants) : 5 % salarié / 12,5 % employeur, plafond
 *    AED 50 000/mois.
 *  - GOSI (expatriés) : 2,5 % employeur au titre des accidents du travail
 *    uniquement, aucune cotisation salariale.
 *  - Indemnité de fin de service : 21 jours de salaire par an pour les 5
 *    premières années, 30 jours au-delà (loi fédérale 33/2021, art. 51).
 *  - WPS : le salaire doit être versé via le Wage Protection System — exposé
 *    dans complianceWarning().
 *  - Devise AED, fuseau Asia/Dubai, semaine lun–ven, repos sam/dim.
 *  - Salaire minimum : aucun SMIG fédéral général — 0.0 documenté.
 *
 * Confidence : pilot — verificationDate() reste null.
 */
class UnitedArabEmiratesPayrollRules extends AbstractCountryRules
{
    /** Plafond mensuel GPSSA (AED). */
    private const GPSSA_MONTHLY_CAP = 50000.0;

    public function countryCode(): string
    {
        return 'AE';
    }

    public function currency(): string
    {
        return 'AED';
    }

    public function minimumWage(): float
    {
        // Aucun salaire minimum fédéral général aux Émirats arabes unis.
        return 0.0;
    }

    public function socialContributions(): array
    {
        return [
            // GPSSA — ressortissants émiratis (5 % salarié / 12,5 % employeur),
            // plafonné à AED 50 000 de salaire mensuel.
            ['name' => 'GPSSA employee (UAE nationals)', 'code' => 'GPSSA_AE_EMP', 'type' => 'employee', 'rate' => 5.0, 'cap' => self::GPSSA_MONTHLY_CAP],
            ['name' => 'GPSSA employer (UAE nationals)', 'code' => 'GPSSA_AE_PAT', 'type' => 'employer', 'rate' => 12.5, 'cap' => self::GPSSA_MONTHLY_CAP],
            // GOSI — expatriés : 2,5 % employeur (accidents du travail), aucune
            // cotisation salariale.
            ['name' => 'GOSI employer (expatriates, work injury)', 'code' => 'GOSI_AE_PAT', 'type' => 'employer', 'rate' => 2.5, 'cap' => null],
        ];
    }

    protected function defaultTaxSlabs(): array
    {
        // Aucun impôt sur le revenu des personnes physiques : une seule
        // tranche à 0 % (le moteur produit 0, jamais un fallback).
        return [
            ['min' => 0, 'max' => null, 'rate' => 0, 'fixed_deduction' => 0],
        ];
    }

    public function calculateIncomeTax(float $grossTaxable, float $annualBasis = 12, ?float $grossForAbatement = null): float
    {
        return 0.0;
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        // GPSSA (ressortissants) et GOSI (expatriés) sont MUTUELLEMENT
        // EXCLUSIFS : un salarié est soit national (GPSSA), soit expatrié
        // (GOSI). Le moteur n'a pas de nationalité en entrée, donc il modélise
        // le régime NATIONAL (GPSSA) par défaut ; le régime expatrié (GOSI
        // 2,5 % employeur) est déclaré dans socialContributions() et documenté
        // dans complianceWarning(), jamais additionné (ce serait un double
        // compte).
        return [
            'employee' => round($this->computeContribution($grossSalary, 'GPSSA_AE_EMP', 5.0, self::GPSSA_MONTHLY_CAP), 2),
            'employer' => round($this->computeContribution($grossSalary, 'GPSSA_AE_PAT', 12.5, self::GPSSA_MONTHLY_CAP), 2),
        ];
    }

    public function timezone(): string
    {
        return 'Asia/Dubai';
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
        return 'UAE public holidays — published by the UAE Cabinet (MOHRE), Islamic and Gregorian dates.';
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
        return 'Pilot ruleset for the United Arab Emirates: no federal personal income tax (0 %), GPSSA (5 % employee / 12.5 % employer, capped at AED 50,000/month) and GOSI expatriate work-injury contribution (2.5 % employer) are sourced from MOHRE/GPSSA/GOSI public guidance but are NOT validated by a local expert. Salaries must be paid through the Wage Protection System (WPS); this constraint is not enforced by the engine. Do not rely on this for statutory payroll compliance without local validation.';
    }

    /**
     * Loi fédérale 33/2021, art. 51 : 21 jours de salaire par an pour les 5
     * premières années, 30 jours au-delà. Exprimé en mois (21 j ≈ 0,7 mois,
     * 30 j ≈ 1 mois sur une base de 30 jours).
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return $yearsOfService <= 5.0 ? 0.7 : 1.0;
    }

    /**
     * Préavis légal (loi fédérale 33/2021) : 30 jours pour un contrat à durée
     * indéterminée, 90 jours pour un contrat à durée déterminée.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

    /**
     * Semaine de travail lundi–vendredi (résolution du Cabinet 2021).
     */
    public function overtimeThresholdWeeklyHours(): float
    {
        return 48.0;
    }

    /**
     * @return array<int, array{up_to_hours: float|null, multiplier: float}>
     */
    public function overtimeRateTiers(): array
    {
        return [
            ['up_to_hours' => null, 'multiplier' => 1.25],
        ];
    }
}
