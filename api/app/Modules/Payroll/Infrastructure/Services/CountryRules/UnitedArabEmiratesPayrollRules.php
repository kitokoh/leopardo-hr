<?php

declare(strict_types=1);

namespace App\Modules\Payroll\Infrastructure\Services\CountryRules;

/**
 * Émirats arabes unis (AE) — AED.
 *
 * Références légales (audit 2026-12) :
 *  - **Aucun impôt fédéral sur le revenu des personnes physiques.** Le barème
 *    est une tranche unique à 0 % : le moteur doit produire 0, jamais un
 *    fallback vers un autre pays (règle §4.3 de la spec multi-marchés).
 *  - **GPSSA** (ressortissants GCC) — loi fédérale 7/1999 modifiée : 5 %
 *    salarié / 12,5 % employeur, assiette plafonnée à AED 50 000/mois
 *    (AED 60 000 depuis la réforme 2023 pour les nouveaux entrants ; la
 *    valeur retenue est la plus prudente, à confirmer localement).
 *  - **GOSI** (expatriés) — 2,5 % employeur au titre des accidents du travail
 *    uniquement ; aucune cotisation salariale.
 *  - **Indemnité de fin de service** — loi fédérale 33/2021 art. 51 :
 *    21 jours de salaire par an pour les 5 premières années, 30 jours au-delà,
 *    plafonnée à 2 ans de salaire total.
 *  - **WPS** (Wage Protection System) — le salaire doit être versé par virement
 *    via un agent financier agréé ; le non-respect expose à des sanctions
 *    (amendes, blocage du fichier de travail). Contrainte de PROCESS, pas de
 *    calcul : elle est exposée dans complianceWarning() pour que l'utilisateur
 *    ne confonde pas « bulletin correct » et « conformité WPS ».
 *  - **Salaire minimum** : aucun SMIG fédéral général. Certaines zones
 *    franches imposent un minimum propre ; retourner 0.0 est la réponse
 *    honnête, pas une approximation.
 *
 * Statut : PILOT — valeurs issues de sources publiques (MOHRE, GPSSA, GOSI),
 * non validées par un expert local. `verificationDate()` reste null.
 */
class UnitedArabEmiratesPayrollRules extends AbstractCountryRules
{
    /** Plafond mensuel de l'assiette GPSSA (AED). */
    private const GPSSA_CAP = 50000.0;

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
        // Aucun salaire minimum fédéral aux Émirats. Retourner 0.0 est
        // volontaire : inventer un montant serait pire que l'absence.
        return 0.0;
    }

    /**
     * @return array<int, array{name: string, code: string, type: string, rate: float, cap: float|null}>
     */
    public function socialContributions(): array
    {
        return [
            // GPSSA — ressortissants GCC. Le moteur ne distingue pas encore la
            // nationalité : ces lignes sont déclaratives (exposées au registre
            // et au simulateur), l'application par nationalité reste à câbler.
            ['name' => 'GPSSA employee (GCC nationals)', 'code' => 'GPSSA_AE_EMP', 'type' => 'employee', 'rate' => 5.0, 'cap' => self::GPSSA_CAP],
            ['name' => 'GPSSA employer (GCC nationals)', 'code' => 'GPSSA_AE_PAT', 'type' => 'employer', 'rate' => 12.5, 'cap' => self::GPSSA_CAP],
            // GOSI — expatriés : accidents du travail uniquement, employeur seul.
            ['name' => 'GOSI employer (expatriates, work injury)', 'code' => 'GOSI_AE_PAT', 'type' => 'employer', 'rate' => 2.5, 'cap' => null],
        ];
    }

    /**
     * Aucun impôt sur le revenu : une seule tranche à 0 %.
     *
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
        // Zéro par construction, pas par accident : le barème à 0 % le garantit
        // même si un override de base de données est injecté.
        return 0.0;
    }

    public function calculateSocialCharges(float $grossSalary): array
    {
        // Le moteur ne connaît pas la nationalité du salarié : on applique le
        // régime expatrié (GOSI employeur 2,5 %, aucune part salariale), qui
        // est le cas majoritaire de la main-d'œuvre aux Émirats. Le régime
        // GPSSA (nationaux) est déclaré mais non appliqué automatiquement —
        // l'appliquer à tort surtaxerait l'employeur de 12,5 %.
        $employerRate = $this->resolveContributionRate('GOSI_AE_PAT', 2.5);

        return [
            'employee' => 0.0,
            'employer' => round($grossSalary * $employerRate / 100, 2),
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
        // Semaine de travail lundi–vendredi depuis la réforme de 2022.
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
        return 'UAE federal public holidays are announced annually by the Cabinet; Islamic dates are subject to moon sighting and cannot be pre-computed reliably (PA2-COUNTRY-012).';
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
        return 'Pilot ruleset for the United Arab Emirates: there is no federal personal income tax, GPSSA/GOSI rates and the end-of-service gratuity formula are sourced from public MOHRE/GPSSA/GOSI guidance but are NOT locally validated. The Wage Protection System (WPS) requires salaries to be paid through an approved financial agent — a correct payslip does not by itself satisfy WPS. Nationality-based contribution regimes (GPSSA for GCC nationals vs GOSI for expatriates) are declared but not automatically applied. Do not rely on this for statutory compliance without local validation.';
    }

    /**
     * Loi fédérale 33/2021 : 48 h/semaine (ramené à 45 h dans certains
     * secteurs) ; les heures supplémentaires sont majorées de 25 % en jour et
     * 50 % de nuit, sauf accord plus favorable.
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

    /**
     * Loi fédérale 33/2021 art. 43 : préavis de 30 jours minimum pour un
     * contrat à durée indéterminée, 90 jours pour les postes de direction.
     */
    public function noticePeriodDays(float $yearsOfService, ?string $category = null): float
    {
        return 30.0;
    }

    /**
     * Indemnité de fin de service (art. 51) : 21 jours de salaire par an sur
     * les 5 premières années, 30 jours par an au-delà. Exprimée ici en
     * « mois de salaire par an » pour rester compatible avec le contrat du
     * moteur : 21 jours ≈ 0,7 mois ; 30 jours = 1,0 mois.
     */
    public function severanceMonthsPerYear(float $yearsOfService): float
    {
        return $yearsOfService <= 5.0 ? 0.7 : 1.0;
    }
}
