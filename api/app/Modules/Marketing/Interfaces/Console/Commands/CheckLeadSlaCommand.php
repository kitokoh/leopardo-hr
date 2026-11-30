<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Interfaces\Console\Commands;

use App\Modules\Marketing\Domain\Models\MarketingLead;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * #10066 — Alerte de dépassement du SLA de premier contact.
 *
 * ## Le problème
 *
 * Le dépôt savait déjà planifier des commandes (`CheckTrialExpiring`,
 * `queue-supervision.yml`), mais **aucun SLA n'était outillé** : un lead
 * capturé pouvait rester `new` indéfiniment sans que personne ne le sache.
 * Le pipeline affichait un statut, pas une échéance.
 *
 * ## Ce que fait la commande
 *
 * Elle lit `sla_due_at` (posé à la capture, 24 h ouvrées) et signale les
 * leads encore `new` dont l'échéance est passée. Elle **n'écrit rien** : un
 * SLA dépassé est une information pour l'équipe, pas une transition de
 * statut — c'est un humain qui appelle, pas une commande.
 *
 * Sortie non nulle quand des leads sont en retard, pour que le job CI/cron
 * passe au rouge et que l'alerte ne soit pas noyée dans un log vert.
 */
class CheckLeadSlaCommand extends Command
{
    protected $signature = 'marketing:leads-sla-check
                            {--json : Sortie JSON (pour le monitoring)}
                            {--limit=50 : Nombre maximum de leads listés}';

    protected $description = 'Signale les leads d\'acquisition dont le SLA de premier contact est dépassé (#10066)';

    public function handle(): int
    {
        $now = Carbon::now();

        $overdue = MarketingLead::query()
            ->where('status', MarketingLead::STATUS_NEW)
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', $now)
            ->orderBy('sla_due_at')
            ->limit((int) $this->option('limit'))
            ->get(['id', 'external_id', 'type', 'email', 'qualification_score', 'owner_id', 'sla_due_at']);

        $count = $overdue->count();

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'checked_at' => $now->toIso8601String(),
                'overdue_count' => $count,
                'leads' => $overdue->map(static fn (MarketingLead $lead): array => [
                    'id' => $lead->id,
                    'external_id' => $lead->external_id,
                    'type' => $lead->type,
                    'email' => $lead->email,
                    'qualification_score' => $lead->qualification_score,
                    'owner_id' => $lead->owner_id,
                    'sla_due_at' => $lead->sla_due_at?->toIso8601String(),
                ])->all(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return $count > 0 ? self::FAILURE : self::SUCCESS;
        }

        if ($count === 0) {
            $this->info('Aucun lead en dépassement de SLA.');

            return self::SUCCESS;
        }

        // L'alerte est aussi journalisée : un cron dont la sortie n'est lue
        // par personne ne protège personne.
        Log::warning('Marketing leads: SLA de premier contact dépassé', [
            'overdue_count' => $count,
            'lead_ids' => $overdue->pluck('id')->all(),
        ]);

        $this->warn(sprintf('%d lead(s) en dépassement de SLA de premier contact :', $count));

        $this->table(
            ['ID', 'Type', 'Email', 'Score', 'Responsable', 'Échéance'],
            $overdue->map(static fn (MarketingLead $lead): array => [
                $lead->id,
                $lead->type,
                $lead->email,
                $lead->qualification_score ?? '—',
                $lead->owner_id ?? 'non assigné',
                $lead->sla_due_at?->toDateTimeString() ?? '—',
            ])->all(),
        );

        return self::FAILURE;
    }
}
