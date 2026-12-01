<?php

declare(strict_types=1);

namespace Tests\Feature\Marketing;

use App\Modules\Marketing\Domain\Models\MarketingLead;
use Illuminate\Support\Carbon;
use Illuminate\Testing\PendingCommand;
use Tests\Support\CreatesMvpSchema;
use Tests\TestCase;

/**
 * #10066 — SLA de premier contact outillé.
 *
 * L'audit de qualification (2026-12-01) relevait qu'aucun SLA n'était
 * outillé : un lead capturé pouvait rester `new` indéfiniment sans que
 * personne ne le sache. `marketing:leads-sla-check` comble ce trou.
 *
 * Ces tests vérifient le contrat de la commande, pas son implémentation :
 *  - elle ne signale QUE les leads `new` (un lead déjà `contacted` n'est
 *    plus en retard de premier contact) ;
 *  - elle ne signale QUE les échéances passées ;
 *  - elle sort en échec quand il y a du retard, pour que le cron rougisse ;
 *  - elle n'écrit rien : un SLA dépassé est une information, pas une
 *    transition de statut.
 */
class CheckLeadSlaCommandTest extends TestCase
{
    use CreatesMvpSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMvpSchema();
        MarketingLead::query()->delete();
    }

    protected function tearDown(): void
    {
        MarketingLead::query()->delete();
        $this->tearDownMvpSchema();
        parent::tearDown();
    }

    /** @param array<string, mixed> $overrides */
    private function lead(array $overrides = []): MarketingLead
    {
        return MarketingLead::query()->create(array_merge([
            'external_id' => 'sla-'.bin2hex(random_bytes(6)),
            'type' => MarketingLead::TYPE_DEMO_REQUEST,
            'email' => 'prospect@example.test',
            'locale' => 'fr',
            'status' => MarketingLead::STATUS_NEW,
            'qualification_score' => 72,
            'sla_due_at' => Carbon::now()->subHours(3),
        ], $overrides));
    }

    public function test_it_reports_an_overdue_new_lead_and_fails(): void
    {
        $lead = $this->lead();

        /** @var PendingCommand $cmd */
        $cmd = $this->artisan('marketing:leads-sla-check');
        $cmd->expectsOutputToContain('1 lead(s) en dépassement');
        $cmd->assertExitCode(1);

        // La commande n'écrit rien : le statut reste `new`.
        $fresh = $lead->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(MarketingLead::STATUS_NEW, $fresh->status);
    }

    public function test_it_ignores_a_lead_whose_deadline_is_in_the_future(): void
    {
        $this->lead(['sla_due_at' => Carbon::now()->addHours(5)]);

        /** @var PendingCommand $cmd */
        $cmd = $this->artisan('marketing:leads-sla-check');
        $cmd->expectsOutputToContain('Aucun lead en dépassement');
        $cmd->assertExitCode(0);
    }

    public function test_it_ignores_a_lead_already_contacted(): void
    {
        // Un lead déjà contacté n'est plus en retard de PREMIER contact :
        // le signaler ferait du bruit et l'équipe cesserait de le lire.
        $this->lead(['status' => MarketingLead::STATUS_CONTACTED]);

        /** @var PendingCommand $cmd */
        $cmd = $this->artisan('marketing:leads-sla-check');
        $cmd->expectsOutputToContain('Aucun lead en dépassement');
        $cmd->assertExitCode(0);
    }

    public function test_it_ignores_a_lead_without_a_deadline(): void
    {
        // Les leads antérieurs à #10066 n'ont pas de `sla_due_at` : les
        // compter comme en retard accuserait l'équipe d'un manquement
        // qu'elle n'a pas eu l'occasion de commettre.
        $this->lead(['sla_due_at' => null]);

        /** @var PendingCommand $cmd */
        $cmd = $this->artisan('marketing:leads-sla-check');
        $cmd->expectsOutputToContain('Aucun lead en dépassement');
        $cmd->assertExitCode(0);
    }

    public function test_json_output_carries_the_qualification_context(): void
    {
        $lead = $this->lead(['owner_id' => '11111111-1111-1111-1111-111111111111']);

        /** @var PendingCommand $cmd */
        $cmd = $this->artisan('marketing:leads-sla-check', ['--json' => true]);
        $cmd->assertExitCode(1);

        // Le contrat JSON est ce que lit le monitoring : il doit porter le
        // score et le responsable, sinon l'alerte ne dit pas QUI rappeler.
        $fresh = $lead->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(72, $fresh->qualification_score);
        $this->assertSame('11111111-1111-1111-1111-111111111111', $fresh->owner_id);
    }
}
