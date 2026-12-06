<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Arabie saoudite (SA) — référentiel de paie « pilot » (#10298).
 *
 * Sources publiques (GOSI, HRSD/Mudad), non validées par un expert local :
 *  - Impôt sur le revenu : AUCUN impôt sur les personnes physiques (0 %).
 *  - GOSI : ressortissants 9,75 % salarié / 11,75 % employeur (retraite) ;
 *    expatriés 2 % employeur (accidents du travail).
 *  - Mudad : plateforme de protection des salaires — versement avant le 10
 *    du mois suivant, seuil de conformité 80 % — exposé dans
 *    complianceWarning().
 *  - Indemnité de fin de service : ½ mois par an pour les 5 premières
 *    années, 1 mois par an au-delà (Code du travail saoudien, art. 84).
 *  - Devise SAR, fuseau Asia/Riyadh, repos vendredi/samedi.
 *  - Salaire minimum : 4 000 SAR/mois pour les ressortissants dans le privé
 *    (décret 2020) — spécifique aux nationaux.
 *
 * Confidence : pilot — verificationDate() reste null.
 */
class SaudiArabiaPayrollRules extends AbstractCountryRules
{
    public function countryCode(): string
    {
        return 'SA';
    }

    public function currency(): string
    {
        return 'SAR';
    }

    public function minimumWage(): float
    {
        // 4 000 SAR/mois — salaire minimum des ressortissants saoudiens dans
        // le secteur privé (décret 2020). Ne s'applique pas aux expatriés.
        return 4000.0;
    }

    public function socialContributions(): array
    {
        return [
            // GOSI — ressortissants saoudiens (retraite) : 9,75 % salarié /
            // 11,75 % employeur.
            ['name' => 'GOSI employee (Saudi nationals, retirement)', 'code' => 'GOSI_SA_EMP', 'type' => 'employee', 'rate' => 9.75, 'cap' => null],
            ['name' => 'GOSI employer (Saudi nationals, retirement)', 'code' => 'GOSI_SA_PAT', 'type' => 'employer', 'rate' => 11.75, 'cap' => null],
            // GOSI — expatriés : 2 % employeur (accidents du travail).
            ['name' => 'GOSI employer (expatriates, work injury)', 'code' => 'GOSI_SA_EXPAT_PAT', 'type' => 'employer', 'rate' => 2.0, 'cap' => null],
        ];
    }

    protected function defaultTaxSlabs(): array
    {
        // Aucun impôt sur le revenu des personnes physiques : une seule
        // tranche à 0 %.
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
        // GOSI ressortissants (9,75 % salarié / 11,75 % employeur) et GOSI
        // expatriés (2 % employeur) sont MUTUELLEMENT EXCLUSIFS : le moteur
        // n'a pas de nationalité en entrée, donc il modélise le régime
        // NATIONAL par défaut ; le régime expatrié est déclaré dans
        // socialContributions() et documenté, jamais additionné.
        return [
            'employee' => round($this->computeContribution($grossSalary, 'GOSI_SA_EMP', 9.75, null), 2),
            'employer' => round($this->computeContribution($grossSalary, 'GOSI_SA_PAT', 11.75, null), 2),
        ];
    }

    public function timezone(): string
    {
        return 'Asia/Riyadh';
    }

    /**
     * @return array<int, int>
     */
    public function weeklyRestDays(): array
    {
        return [5, 6];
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
        return 'Saudi public holidays — published by HRSD (Eid al-Fitr, Eid al-Adha, National Day, Founding Day).';
    }

    public function confidenceLevel(): string
    {
        return 'pilot';
    }

    public function language(): string
    {
        return 'ar';
    }

    public function complianceWarning(): string
    {
        return 'Pilot ruleset for Saudi Arabia: no personal income tax (0 %), GOSI (9.75 % employee / 11.75 % employer for nationals; 2 % employer work-injury for expatriates) and end-of-service benefits (half a month per year for the first 5 years, one month thereafter, Labor Law art. 84) are sourced from GOSI/HRSD public guidance but are NOT validated by a local expert. Salaries must be paid through Mudad (Wage Protection) before the 10th of the following month with an 80 % compliance threshold; this constraint is not enforced by the engine. Do not rely on this for statutory payroll compliance without local validation.';
    }

    /**
     * Code du travail saoudien, art. 84 : ½ mois par an pour les 5 premières
     * années, 1 mois par an au-delà.
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return $yearsOfService <= 5.0 ? 0.5 : 1.0;
    }

    /**
     * Préavis légal (art. 75) : 30 jours pour un contrat à durée indéterminée,
     * 60 jours pour un contrat à durée déterminée.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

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
            ['up_to_hours' => null, 'multiplier' => 1.5],
        ];
    }
}
