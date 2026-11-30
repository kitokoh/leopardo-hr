<?php

declare(strict_types=1);

namespace Tests\Unit\Marketing;

use App\Modules\Marketing\Domain\Services\LeadQualificationScorer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #10066 — la grille de qualification doit être **déterministe et bornée**.
 *
 * Ces tests verrouillent trois propriétés que l'audit reprochait au champ
 * `score` existant :
 *
 *  1. il n'était jamais calculé — ici, chaque critère produit des points ;
 *  2. il n'était pas borné — ici, le pire et le meilleur cas sont testés ;
 *  3. il n'était pas explicable — ici, `breakdown()` somme exactement au score.
 *
 * Test unitaire pur (pas de `TestCase` Laravel) : le scorer n'a aucune
 * dépendance, donc aucun besoin de base ni de conteneur.
 */
final class LeadQualificationScorerTest extends TestCase
{
    private LeadQualificationScorer $scorer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scorer = new LeadQualificationScorer();
    }

    public function test_a_null_payload_scores_zero(): void
    {
        // Un lead sans formulaire de qualification (newsletter) ne doit pas
        // recevoir un score inventé : 0 dit « on ne sait rien », ce qui est
        // l'information utile.
        $this->assertSame(0, $this->scorer->score(null));
        $this->assertSame(0, $this->scorer->score([]));
    }

    public function test_the_ideal_enterprise_lead_scores_one_hundred(): void
    {
        $score = $this->scorer->score([
            'employees' => '5000+',
            'legal_entities' => '20+',
            'role' => 'cfo',
            'sector' => 'travel',
            'current_tool' => 'legacy_onprem',
            'deadline' => 'immediate',
        ]);

        $this->assertSame(100, $score);
        $this->assertSame(LeadQualificationScorer::BAND_HOT, $this->scorer->band($score));
    }

    public function test_the_worst_case_scores_zero(): void
    {
        $score = $this->scorer->score([
            'employees' => '1-10',
            'legal_entities' => '1',
            'role' => 'other',
            'sector' => 'other',
            'current_tool' => 'none',
            'deadline' => 'none',
        ]);

        $this->assertSame(0, $score);
        $this->assertSame(LeadQualificationScorer::BAND_COLD, $this->scorer->band($score));
    }

    /**
     * Le cas que l'audit a mis en évidence : une PME de 600 salariés et un
     * groupe de 5 000 ne doivent plus être confondus. Avant #10066, les deux
     * tombaient dans la même tranche `500+`.
     */
    public function test_a_large_group_outranks_a_mid_size_company(): void
    {
        $base = [
            'legal_entities' => '1',
            'role' => 'manager',
            'sector' => 'retail',
            'current_tool' => 'spreadsheets',
            'deadline' => 'year',
        ];

        $midSize = $this->scorer->score($base + ['employees' => '501-1000']);
        $largeGroup = $this->scorer->score($base + ['employees' => '5000+']);

        $this->assertGreaterThan($midSize, $largeGroup);
    }

    /**
     * Le DAF doit battre la DRH : c'est la thèse du repositionnement
     * (« on entre par le DAF, jamais par la DRH »). Si ce test casse, la
     * grille contredit la stratégie.
     */
    public function test_a_cfo_outranks_an_hr_contact(): void
    {
        $base = [
            'employees' => '1001-5000',
            'legal_entities' => '2-5',
            'sector' => 'travel',
            'current_tool' => 'competitor',
            'deadline' => 'quarter',
        ];

        $cfo = $this->scorer->score($base + ['role' => 'cfo']);
        $daf = $this->scorer->score($base + ['role' => 'daf']);
        $hr = $this->scorer->score($base + ['role' => 'hr']);

        $this->assertSame($cfo, $daf, 'cfo et daf sont le même rôle métier dans deux langues');
        $this->assertGreaterThan($hr, $cfo);
    }

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function bandBoundaries(): array
    {
        return [
            'zero is cold' => [0, LeadQualificationScorer::BAND_COLD],
            'just below warm' => [39, LeadQualificationScorer::BAND_COLD],
            'warm floor' => [40, LeadQualificationScorer::BAND_WARM],
            'just below hot' => [69, LeadQualificationScorer::BAND_WARM],
            'hot floor' => [70, LeadQualificationScorer::BAND_HOT],
            'maximum' => [100, LeadQualificationScorer::BAND_HOT],
        ];
    }

    #[DataProvider('bandBoundaries')]
    public function test_band_boundaries(int $score, string $expected): void
    {
        $this->assertSame($expected, $this->scorer->band($score));
    }

    /**
     * Le score doit rester borné même si un appelant passe une valeur hors
     * barème : la validation HTTP la refuse, mais le service ne doit pas
     * dépendre d'elle pour rester dans 0-100.
     */
    public function test_unknown_values_contribute_nothing_and_the_score_stays_bounded(): void
    {
        $score = $this->scorer->score([
            'employees' => '999999',
            'legal_entities' => 'beaucoup',
            'role' => 'ceo-of-everything',
            'sector' => 'space',
            'current_tool' => 'quill',
            'deadline' => 'someday',
        ]);

        $this->assertSame(0, $score);
        $this->assertGreaterThanOrEqual(0, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

    /**
     * `breakdown()` doit sommer exactement au score : c'est ce qui permet au
     * commercial d'expliquer le chiffre au lieu de le subir.
     */
    public function test_breakdown_sums_to_the_score(): void
    {
        $payload = [
            'employees' => '1001-5000',
            'legal_entities' => '6-20',
            'role' => 'daf',
            'sector' => 'hospitality',
            'current_tool' => 'competitor_ending',
            'deadline' => 'quarter',
        ];

        $this->assertSame(
            $this->scorer->score($payload),
            array_sum($this->scorer->breakdown($payload)),
        );
    }

    /**
     * Déterminisme : deux appels avec les mêmes entrées rendent le même
     * score. Un score qui bouge tout seul rendrait tout tri de pipeline
     * instable.
     */
    public function test_scoring_is_deterministic(): void
    {
        $payload = [
            'employees' => '201-500',
            'legal_entities' => '2-5',
            'role' => 'founder',
            'sector' => 'trade',
            'current_tool' => 'spreadsheets',
            'deadline' => 'year',
        ];

        $this->assertSame($this->scorer->score($payload), $this->scorer->score($payload));
    }
}
