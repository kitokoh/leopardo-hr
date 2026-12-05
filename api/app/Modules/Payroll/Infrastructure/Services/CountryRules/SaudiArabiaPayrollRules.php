<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Arabie saoudite (SA) — SAR.
 *
 * Références légales (audit 2026-12) :
 *  - **Aucun impôt sur le revenu des personnes physiques.** Barème à une
 *    tranche de 0 %.
 *  - **GOSI** — ressortissants saoudiens : 9,75 % salarié / 11,75 % employeur
 *    (retraite + SANED + accidents) ; expatriés : 2 % employeur au titre des
 *    accidents du travail uniquement.
 *  - **Mudad** — plateforme de protection des salaires : versement avant le
 *    10 du mois suivant, seuil de conformité 80 % des salaires payés à temps.
 *    Contrainte de PROCESS exposée dans complianceWarning().
 *  - **Indemnité de fin de service** — Code du travail saoudien art. 84 :
 *    ½ mois de salaire par an pour les 5 premières années, 1 mois par an
 *    au-delà ; le total est plafonné à 2 ans de salaire.
 *  - **Salaire minimum** — 4 000 SAR/mois pour les ressortissants saoudiens
 *    dans le secteur privé (décret 2020, dans le cadre de la saudisation).
 *    Les expatriés ne sont pas couverts par ce plancher : la valeur est donc
 *    documentée comme spécifique aux nationaux.
 *
 * Statut : PILOT — sources publiques (GOSI, HRSD/Mudad), non validées.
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
        // 4 000 SAR/mois — ressortissants saoudiens, secteur privé (2020).
        return 4000.0;
    }

    /**
     * @return array<int, array{name: string, code: string, type: string, rate: float, cap: float|null}>
     */
    public function socialContributions(): array
    {
        return [
            // GOSI — ressortissants saoudiens.
            ['name' => 'GOSI employee (Saudi nationals)', 'code' => 'GOSI_SA_EMP', 'type' => 'employee', 'rate' => 9.75, 'cap' => null],
            ['name' => 'GOSI employer (Saudi nationals)', 'code' => 'GOSI_SA_PAT', 'type' => 'employer', 'rate' => 11.75, 'cap' => null],
            // GOSI — expatriés : accidents du travail, employeur seul.
            ['name' => 'GOSI employer (expatriates, work injury)', 'code' => 'GOSI_SA_PAT_EXPAT', 'type' => 'employer', 'rate' => 2.0, 'cap' => null],
        ];
    }

    /**
     * @return array<int, array{min: float, max: float|null, rate: float, fixed_deduction: float}>
     */
    protected function defaultTaxSlabs(): array
    {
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
        // Régime expatrié appliqué par défaut (2 % employeur, aucune part
        // salariale) : c'est le cas majoritaire de la main-d'œuvre. Le régime
        // national (9,75 % / 11,75 %) est déclaré mais non appliqué
        // automatiquement, faute de connaître la nationalité du salarié.
        $employerRate = $this->resolveContributionRate('GOSI_SA_PAT_EXPAT', 2.0);

        return [
            'employee' => 0.0,
            'employer' => round($grossSalary * $employerRate / 100, 2),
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
        // Repos hebdomadaire vendredi/samedi.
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
        return 'Saudi public holidays follow the Hijri calendar (Eid al-Fitr, Eid al-Adha, National Day, Founding Day); Islamic dates depend on moon sighting and are announced by the authorities (PA2-COUNTRY-012).';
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
        return 'Pilot ruleset for Saudi Arabia: there is no personal income tax, GOSI rates and the end-of-service award formula are sourced from public GOSI/HRSD guidance but are NOT locally validated. Mudad (Wage Protection) requires salaries to be paid before the 10th of the following month and enforces an 80% on-time compliance threshold — a correct payslip does not by itself satisfy Mudad. Nationality-based GOSI regimes are declared but not automatically applied. Do not rely on this for statutory compliance without local validation.';
    }

    /**
     * Code du travail saoudien : 48 h/semaine (8 h/jour), ramené à 40 h
     * pendant le Ramadan pour les jeûneurs.
     */
    public function overtimeThresholdWeeklyHours(): float
    {
        return 48.0;
    }

    /**
     * Art. 107 : heures supplémentaires majorées de 50 % du salaire horaire
     * de base.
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
     * Art. 75 : préavis de 30 jours pour un contrat à durée indéterminée
     * (60 jours pour les contrats à durée déterminée).
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

    /**
     * Art. 84 : ½ mois par an sur les 5 premières années, 1 mois par an
     * au-delà. Exprimé en mois de salaire par an pour le contrat du moteur.
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return $yearsOfService <= 5.0 ? 0.5 : 1.0;
    }
}
