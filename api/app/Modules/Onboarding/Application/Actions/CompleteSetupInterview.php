<?php

declare(strict_types=1);

namespace App\Modules\Onboarding\Application\Actions;

use App\Core\Solutions\SolutionActivator;
use App\Core\Solutions\SolutionCatalogue;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Onboarding\Domain\Services\SetupInterviewPlanner;
use App\Modules\Onboarding\Infrastructure\Services\CompanyActivationSurfaceWriter;
use Psr\Log\LoggerInterface;

/**
 * Use Case : clôture de l'entretien de préparation (#7493) — traduit les
 * réponses en activations réelles, puis persiste l'état `completed`.
 *
 * Propriétés :
 *  - **idempotent** : un entretien déjà `completed` est un no-op strict
 *    (aucune nouvelle activation, aucune écriture) — le récapitulatif
 *    d'origine est rejoué tel quel ;
 *  - **fail-safe** : l'échec d'activation d'une solution n'est PAS bloquant
 *    pour l'entretien — la solution est tracée dans `failed` (remontée
 *    support), l'espace reste utilisable ;
 *  - **allowlisté** : le plan vient de `SetupInterviewPlanner` (outils bornés
 *    à `Company::HORIZONTAL_TOOLS`) et chaque solution est vérifiée contre
 *    `SolutionCatalogue::has()` avant activation (kill switch serveur) ;
 *  - les verticales passent par `SolutionActivator::activateWithDependencies`
 *    (idempotent, audité `solution.activated`) — le chemin canonique #6693.
 *
 * L'idempotence repose sur l'état PERSISTÉ (lecture fraîche), pas sur
 * l'instance reçue — même leçon que `AcknowledgeWelcomeScreen`.
 */
final class CompleteSetupInterview
{
    public function __construct(
        private readonly SetupInterviewPlanner $planner,
        private readonly SolutionActivator $activator,
        private readonly SolutionCatalogue $catalogue,
        private readonly CompanyActivationSurfaceWriter $writer,
        private readonly SeedDefaultSteps $seedSteps,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @return array{
     *     status: string,
     *     already_completed: bool,
     *     completed_at: string,
     *     activated: array{
     *         solutions: list<string>,
     *         tools: list<string>,
     *         failed: list<string>,
     *         failed_details: list<array{code: string, reason: string}>
     *     }
     * }
     */
    public function execute(Company $company, ?int $actorId = null): array
    {
        // Lecture FRAÎCHE : l'instance du conteneur peut être antérieure à un
        // premier `complete` (piège documenté sur `AcknowledgeWelcomeScreen`).
        $fresh = Company::query()->find($company->id);
        $source = $fresh instanceof Company ? $fresh : $company;

        $metadata = $source->metadata ?? [];
        $interview = is_array($metadata['setup_interview'] ?? null) ? $metadata['setup_interview'] : [];

        if (($interview['status'] ?? null) === 'completed') {
            $activated = is_array($interview['activated'] ?? null) ? $interview['activated'] : [];

            return [
                'status' => 'completed',
                'already_completed' => true,
                'completed_at' => (string) ($interview['completed_at'] ?? ''),
                'activated' => [
                    'solutions' => array_values((array) ($activated['solutions'] ?? [])),
                    'tools' => array_values((array) ($activated['tools'] ?? [])),
                    'failed' => array_values((array) ($activated['failed'] ?? [])),
                    'failed_details' => array_values((array) ($activated['failed_details'] ?? [])),
                ],
            ];
        }

        $answers = is_array($interview['answers'] ?? null) ? $interview['answers'] : [];

        // #10205 — l'audience commerciale (B2C/B2B) vit sur
        // `companies.metadata.audience` (déclarée à l'inscription), pas dans
        // les réponses de l'entretien : on l'injecte pour que le plan applique
        // le préréglage du segment quand aucune priorité n'est déclarée.
        if (! isset($answers['audience'])) {
            $answers['audience'] = Company::normalizeAudience(
                is_string($metadata['audience'] ?? null) ? (string) $metadata['audience'] : null
            );
        }

        $plan = $this->planner->plan($answers);

        // Outils horizontaux — idempotents (`activateHorizontalTool` retourne
        // false si déjà actif) ; la persistance est faite en une fois à la fin.
        $tools = [];
        foreach ($plan['tools'] as $tool) {
            if ($source->activateHorizontalTool($tool)) {
                $tools[] = $tool;
            }
        }

        // Solutions verticales — chemin canonique, non bloquant en cas d'échec.
        $solutions = [];
        $failed = [];
        // RESTO-ONBOARDING — l'échec d'activation n'est plus AVALÉ : il reste
        // non bloquant pour l'entretien (l'espace demeure utilisable), mais il
        // est désormais JOURNALISÉ (alerte support) et REMONTÉ au client dans
        // `failed_details` — sans quoi l'utilisateur découvrait un espace sans
        // module, sans message ni trace exploitable.
        $failedDetails = [];
        foreach ($plan['solutions'] as $code) {
            if (! $this->catalogue->has($code)) {
                continue; // fail-closed : code hors catalogue, jamais activé
            }

            try {
                $result = $this->activator->activateWithDependencies($source, $code, $actorId);
                if (in_array($result['status'], ['activated', 'already_active'], true)) {
                    $solutions[] = $code;
                } else {
                    $failed[] = $code;
                    $failedDetails[] = ['code' => $code, 'reason' => 'status:'.$result['status']];
                }
            } catch (\Throwable $e) {
                // Non bloquant pour l'entretien : tracé pour le support.
                $failed[] = $code;
                $failedDetails[] = ['code' => $code, 'reason' => $e->getMessage()];

                $this->logger->error('setup_interview.solution_activation_failed', [
                    'company_id' => (string) $source->id,
                    'solution' => $code,
                    'actor_id' => $actorId,
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $completedAt = now()->toIso8601String();
        $activated = [
            'solutions' => $solutions,
            'tools' => $tools,
            'failed' => $failed,
            'failed_details' => $failedDetails,
        ];

        // #7853 — le nom d'entreprise n'est plus demandé à l'inscription : le
        // signup provisionne un nom PROVISOIRE (dérivé de l'e-mail) et
        // l'entretien pose la question `company_name` (texte libre, zappable,
        // déjà bornée 2..120 par SetupInterviewPlanner::sanitize). Si une
        // réponse est fournie et diffère du nom courant, la société est
        // renommée (champ `name`, même écriture qualifiée que metadata).
        //
        // DÉCISION : le SLUG existant n'est PAS réécrit. Il a été généré
        // race-safe au provisioning et sert déjà d'identifiant d'URLs
        // (liens d'accès, vitrines, deep links mobiles) : le changer ici
        // casserait des liens déjà distribués pour un bénéfice cosmétique nul.
        $requestedName = $answers['company_name'] ?? null;
        $newName = null;
        if (is_string($requestedName)) {
            $trimmedName = trim($requestedName);
            if ($trimmedName !== '' && $trimmedName !== (string) $source->name) {
                $newName = $trimmedName;
                $source->name = $trimmedName; // cohérence de l'instance en mémoire
            }
        }

        $metadata = $source->metadata ?? []; // relu : activateHorizontalTool a muté metadata.modules
        $interview['status'] = 'completed';
        $interview['answers'] = $answers;
        $interview['completed_at'] = $completedAt;
        $interview['activated'] = $activated;
        $metadata['setup_interview'] = $interview;

        // Écriture QUALIFIÉE unique des deux sources de vérité (metadata +
        // features) — autoritaire même si le save interne de l'activator a
        // ciblé un autre schéma sous `search_path` tenant. Porte aussi le
        // renommage éventuel (#7853, champ `name` uniquement — jamais le slug).
        $this->writer->persist((string) $source->id, $metadata, $source->features ?? [], $newName);

        // #7494 — la checklist d'onboarding est resynchronisée sur le profil
        // issu de l'entretien : les étapes génériques encore `pending` sans
        // rapport avec les modules actifs sont retirées, les étapes du profil
        // sont ajoutées (les actions déjà faites/sautées sont conservées).
        $this->seedSteps->execute((string) $source->id);

        return [
            'status' => 'completed',
            'already_completed' => false,
            'completed_at' => $completedAt,
            'activated' => $activated,
        ];
    }
}
