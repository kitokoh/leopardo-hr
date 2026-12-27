<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\TravelAgency\Domain\Models\TravelArticle;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-903 (#6106) — Likes / partages / notes.
 *
 * Couvre le critère d'acceptation : UN acteur = UN like par cible ;
 * une seule note par acteur/cible ; agrégats dérivés corrects.
 */
class TravelEngagementApiTest extends TestCase
{
    use RefreshTenantDatabase;

    private function principal(Company $company): Employee
    {
        /** @var Employee $employee */
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'role' => 'manager',
            'manager_role' => 'principal',
        ]);

        Sanctum::actingAs($employee);

        return $employee;
    }

    private function activateTravel(Company $company): void
    {
        $company->setFeature('travelagency', true);
        $company->save();
    }

    private function articleId(Company $company): int
    {
        return app(TenantManager::class)->withinTenant($company, function (): int {
            return TravelArticle::factory()->published()->create()->id;
        });
    }

    public function test_one_actor_one_like_per_target(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $articleId = $this->articleId($company);

        // Deux clics de like (idempotent) → toujours un seul like.
        $this->postJson("/api/v1/travel/community/articles/{$articleId}/like")->assertOk();
        $this->postJson("/api/v1/travel/community/articles/{$articleId}/like")->assertOk();

        $this->getJson("/api/v1/travel/community/articles/{$articleId}/engagement")
            ->assertOk()
            ->assertJsonPath('data.likes_count', 1);

        // Unlike → 0.
        $this->postJson("/api/v1/travel/community/articles/{$articleId}/unlike")->assertOk();
        $this->getJson("/api/v1/travel/community/articles/{$articleId}/engagement")
            ->assertOk()
            ->assertJsonPath('data.likes_count', 0);
    }

    public function test_rating_is_unique_per_actor_and_aggregated(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $articleId = $this->articleId($company);

        $this->postJson("/api/v1/travel/community/articles/{$articleId}/rate", ['stars' => 4])->assertOk();
        $this->postJson("/api/v1/travel/community/articles/{$articleId}/rate", ['stars' => 5])->assertOk();

        // Une seule note (mise à jour), moyenne = 5.0.
        // #9098 — le contrat annonce un DECIMAL : le serveur encode les
        // agregats avec `JSON_PRESERVE_ZERO_FRACTION` (#9544), donc `5.0` et
        // non `5`. Attendre l'entier ferait passer le test sur une reponse
        // qui casse les clients types (Dart `.as double`, TypeScript strict).
        $this->getJson("/api/v1/travel/community/articles/{$articleId}/engagement")
            ->assertOk()
            ->assertJsonPath('data.ratings_count', 1)
            ->assertJsonPath('data.rating_avg', 5.0);
    }

    public function test_share_is_traced(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $articleId = $this->articleId($company);

        $this->postJson("/api/v1/travel/community/articles/{$articleId}/share", ['channel' => 'whatsapp'])
            ->assertOk()
            ->assertJsonPath('data.shared', true);
    }

    public function test_engagement_aggregates_keep_all_ratings_and_exclude_another_company(): void
    {
        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        /** @var Company $otherCompany */
        $otherCompany = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->activateTravel($company);
        $this->principal($company);

        $articleId = $this->articleId($company);

        app(TenantManager::class)->withinTenant($company, function () use ($company, $otherCompany, $articleId): void {
            $now = now();
            $ratings = [];
            for ($index = 1; $index <= 65; $index++) {
                $ratings[] = [
                    'company_id' => $company->id,
                    'article_id' => $articleId,
                    'actor_type' => 'employee',
                    'actor_id' => 1000 + $index,
                    'rating' => (($index - 1) % 5) + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Same article identifier, foreign company: its rating must not
            // affect either aggregate returned inside this tenant.
            $ratings[] = [
                'company_id' => $otherCompany->id,
                'article_id' => $articleId,
                'actor_type' => 'employee',
                'actor_id' => 99999,
                'rating' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            DB::table('travel_ratings')->insert($ratings);
        });

        $this->getJson("/api/v1/travel/articles/{$articleId}/engagement")
            ->assertOk()
            ->assertJsonPath('data.ratings_count', 65)
            ->assertJsonPath('data.average_rating', 3.0);
    }
}
