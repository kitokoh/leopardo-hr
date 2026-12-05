<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Onboarding\Domain\Services\SetupInterviewPlanner;
use PHPUnit\Framework\TestCase;

/**
 * #7493 — moteur de mapping réponses d'entretien → plan d'activation.
 * Déterministe et sans effet de bord : testable en unité pure.
 */
class SetupInterviewPlannerTest extends TestCase
{
    private SetupInterviewPlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->planner = new SetupInterviewPlanner;
    }

    public function test_restaurateur_avec_employes_obtient_restaurant_et_outils_equipe(): void
    {
        $plan = $this->planner->plan([
            'company_type' => 'team',
            'team_size' => '11-50',
            'sector' => 'restaurant',
            'premises' => 'single',
            'scheduled_hours' => 'yes',
        ]);

        $this->assertSame(['restaurant'], $plan['solutions']);
        $this->assertContains('employees', $plan['tools']);
        $this->assertContains('attendance', $plan['tools']);
    }

    public function test_solo_ne_recoit_jamais_d_outil_d_equipe_hors_plancher(): void
    {
        $plan = $this->planner->plan([
            'company_type' => 'solo',
            'sector' => 'services',
            'priorities' => ['showcase', 'attendance', 'payroll'],
        ]);

        $this->assertSame([], $plan['solutions']);
        $this->assertNotContains('employees', $plan['tools']);
        $this->assertContains('showcase', $plan['tools']);
        // Plancher solo (#7423) : attendance/payroll restent accessibles.
        $this->assertContains('attendance', $plan['tools']);
        $this->assertContains('payroll', $plan['tools']);
    }

    public function test_les_priorites_activent_les_outils_horizontaux_correspondants(): void
    {
        $plan = $this->planner->plan([
            'company_type' => 'team',
            // `services` n'a AUCUNE verticale (contrairement à `commerce`,
            // mappé à `retail` depuis BOS-016 / #8331) — ce test vise les
            // outils horizontaux, pas le mapping sectoriel.
            'sector' => 'services',
            'priorities' => ['accounting', 'crm', 'cameras'],
        ]);

        // BOS-016 (#8205) : le secteur « commerce » active la solution Retail.
        // AUDIT PHASE 1 (2026-10-21) — l'attente était INCOHÉRENTE avec son
        // propre entrée : le plan est construit avec `sector => 'services'`
        // (juste au-dessus, commentaire inclus : « `services` n'a AUCUNE
        // verticale »), donc `solutions` ne peut pas valoir `['retail']`. Seul
        // le test voisin `test_commerce_active_la_solution_retail` passe
        // `sector => 'commerce'`. Le planner a raison ; l'assertion était une
        // copie restée d'un test de `commerce` — elle n'a jamais pu passer, et
        // elle faisait échouer la suite Feature ENTIÈRE (`php artisan test
        // --testsuite=Feature`), donc `Backend (PHP 8.4)` était rouge en
        // permanence. Le socle de ce test, ce sont les OUTILS horizontaux
        // (priorités `accounting`/`crm`/`cameras`), pas le mapping sectoriel —
        // qui reste couvert par le test dédié juste en dessous.
        $this->assertSame([], $plan['solutions']);
        foreach (['accounting', 'crm', 'cameras', 'employees', 'attendance'] as $tool) {
            $this->assertContains($tool, $plan['tools']);
        }
    }

    public function test_commerce_active_la_solution_retail(): void
    {
        // BOS-016 (#8331) : le secteur `commerce` active la verticale Retail.
        $plan = $this->planner->plan([
            'company_type' => 'team',
            'sector' => 'commerce',
        ]);

        $this->assertSame(['retail'], $plan['solutions']);
    }

    public function test_reponse_inconnue_ne_produit_jamais_d_activation(): void
    {
        $plan = $this->planner->plan([
            'sector' => 'inconnu',
            'priorities' => ['dynamite'],
            'hack' => 'restaurant',
        ]);

        $this->assertSame(['solutions' => [], 'tools' => []], $plan);
    }

    public function test_sanitize_rejette_les_cles_et_valeurs_hors_allowlist(): void
    {
        $result = $this->planner->sanitize([
            'sector' => 'restaurant',
            'company_type' => 'pirate',
            'inconnue' => 'x',
            'priorities' => ['payroll', 'dynamite'],
            'premises' => null,
        ]);

        $this->assertSame('restaurant', $result['answers']['sector']);
        $this->assertSame(['payroll'], $result['answers']['priorities']);
        $this->assertNull($result['answers']['premises']);
        $this->assertArrayNotHasKey('company_type', $result['answers']);
        $this->assertContains('company_type', $result['rejected']);
        $this->assertContains('inconnue', $result['rejected']);
    }

    /**
     * #7853 — `company_name` est une question en TEXTE LIBRE (2..120, trim),
     * zappable (`null`), et ne produit jamais d'activation.
     */
    public function test_sanitize_accepte_company_name_en_texte_libre_borne(): void
    {
        $result = $this->planner->sanitize([
            'company_name' => '  Boulangerie El Amel  ',
            'sector' => 'commerce',
        ]);

        $this->assertSame('Boulangerie El Amel', $result['answers']['company_name']);
        $this->assertSame([], $result['rejected']);

        // Question sautée : `null` accepté.
        $skipped = $this->planner->sanitize(['company_name' => null]);
        $this->assertNull($skipped['answers']['company_name']);
    }

    public function test_sanitize_rejette_company_name_hors_bornes_ou_non_chaine(): void
    {
        foreach ([['x'], 'A', str_repeat('a', 121), 42, '   '] as $invalid) {
            $result = $this->planner->sanitize(['company_name' => $invalid]);
            $this->assertContains('company_name', $result['rejected']);
            $this->assertArrayNotHasKey('company_name', $result['answers']);
        }
    }

    public function test_company_name_ne_produit_jamais_d_activation(): void
    {
        $plan = $this->planner->plan(['company_name' => 'restaurant']);

        $this->assertSame(['solutions' => [], 'tools' => []], $plan);
    }

    public function test_association_active_la_solution_fundraising(): void
    {
        // FUND-080 (#8400) : le secteur `association` (ONG, mutuelle,
        // entreprise citoyenne) active la verticale « Cagnottes solidaires ».
        $plan = $this->planner->plan([
            'company_type' => 'team',
            'sector' => 'association',
        ]);

        $this->assertSame(['fundraising'], $plan['solutions']);
    }

    public function test_sector_association_est_accepte_par_sanitize(): void
    {
        $result = $this->planner->sanitize(['sector' => 'association']);

        $this->assertSame(['sector' => 'association'], $result['answers']);
        $this->assertSame([], $result['rejected']);
    }

    /**
     * #9614 — les vitrines publiques Hôtellerie et Pharmacie envoient leur
     * visiteur vers l'inscription avec `?sector=hospitality|pharmacy`. Sans
     * entrée dans l'allowlist, `sanitize()` rejetterait la valeur en silence et
     * l'entretien reposerait la question du métier : la verticale ne serait
     * jamais activée alors que le visiteur vient de la déclarer.
     */
    public function test_secteurs_des_vitrines_publiques_activent_leur_verticale(): void
    {
        foreach (['hospitality' => 'hospitality', 'pharmacy' => 'pharmacy'] as $sector => $solution) {
            $plan = $this->planner->plan([
                'company_type' => 'team',
                'sector' => $sector,
            ]);

            $this->assertSame([$solution], $plan['solutions'], "secteur {$sector}");
        }
    }

    public function test_secteurs_des_vitrines_publiques_sont_acceptes_par_sanitize(): void
    {
        foreach (['hospitality', 'pharmacy'] as $sector) {
            $result = $this->planner->sanitize(['sector' => $sector]);

            $this->assertSame(['sector' => $sector], $result['answers'], "secteur {$sector}");
            $this->assertSame([], $result['rejected'], "secteur {$sector}");
        }
    }

    // ---------------------------------------------------------------------
    // #10205 — préréglages par audience commerciale (B2C / B2B)
    // ---------------------------------------------------------------------

    public function test_audience_b2c_sans_priorite_applique_vitrine_et_crm(): void
    {
        $plan = $this->planner->plan(['audience' => 'b2c']);

        $this->assertContains('showcase', $plan['tools']);
        $this->assertContains('crm', $plan['tools']);
        $this->assertNotContains('payroll', $plan['tools']);
    }

    public function test_audience_b2b_sans_priorite_applique_crm_comptabilite_paie(): void
    {
        $plan = $this->planner->plan(['audience' => 'b2b']);

        $this->assertContains('crm', $plan['tools']);
        $this->assertContains('accounting', $plan['tools']);
        $this->assertContains('payroll', $plan['tools']);
    }

    public function test_une_priorite_explicite_prime_sur_le_prereglage_d_audience(): void
    {
        // #10233 — `marketing` n'est PAS dans l'allowlist `priorities`
        // (`attendance|payroll|accounting|crm|cameras|showcase`) : le planner
        // l'ignorait, `$declaredPriorities` restait vide et le préréglage B2B
        // s'appliquait — le test ne pouvait donc jamais passer. On prend une
        // priorité réellement déclarable, `cameras`, absente du préréglage B2B
        // (crm + accounting + payroll) : elle prouve que le préréglage ne
        // complète pas une priorité explicite.
        $plan = $this->planner->plan([
            'audience' => 'b2b',
            'priorities' => ['cameras'],
        ]);

        $this->assertContains('cameras', $plan['tools']);
        // Le préréglage ne complète JAMAIS une priorité explicite.
        $this->assertNotContains('payroll', $plan['tools']);
        $this->assertNotContains('accounting', $plan['tools']);
        $this->assertNotContains('crm', $plan['tools']);
    }

    public function test_audience_inconnue_ou_absente_ne_change_rien(): void
    {
        $withoutAudience = $this->planner->plan(['company_type' => 'team', 'team_size' => '11-50']);
        $withUnknown = $this->planner->plan([
            'company_type' => 'team',
            'team_size' => '11-50',
            'audience' => 'enterprise',
        ]);

        $this->assertSame($withoutAudience, $withUnknown);
    }

    public function test_audience_b2c_solo_ne_recoit_aucun_outil_d_equipe(): void
    {
        $plan = $this->planner->plan(['audience' => 'b2c', 'company_type' => 'solo']);

        $this->assertNotContains('employees', $plan['tools']);
        $this->assertNotContains('attendance', $plan['tools']);
    }
}
