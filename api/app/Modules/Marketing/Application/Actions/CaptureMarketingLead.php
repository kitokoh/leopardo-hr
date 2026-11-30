<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Application\Actions;

use App\Modules\Marketing\Domain\Contracts\MarketingLeadRepositoryInterface;
use App\Modules\Marketing\Domain\DTOs\CreateMarketingLeadDTO;
use App\Modules\Marketing\Domain\Models\MarketingLead;
use App\Modules\Marketing\Domain\Services\LeadQualificationScorer;
use Illuminate\Support\Carbon;

/**
 * PA2-MKT-007 — Persists a lead captured by the public vitrine forms
 * (signup, demo_request, newsletter, contact) into the durable
 * `marketing_leads` table, so the platform CRM pipeline (PA2-ADM-004) can
 * list/filter/qualify leads regardless of whether the best-effort
 * CRM/email webhook forwarding succeeded.
 *
 * Idempotent on `external_id`: a retried request from the web front-end
 * (e.g. after a network blip) updates the existing row instead of creating
 * a duplicate lead.
 *
 * #10066 — la capture **qualifie** désormais le lead au lieu de le stocker
 * brut : le score 0-100 est calculé par `LeadQualificationScorer` à partir du
 * `payload` du formulaire, et l'échéance de premier contact (24 h ouvrées)
 * est posée. Sans cela, le pipeline disait où en était un lead mais jamais
 * s'il valait la peine d'être travaillé, et un groupe de 5 000 salariés
 * arrivait dans la même file qu'une boutique de trois personnes.
 *
 * Le score n'est calculé qu'à la **création** : un rejeu idempotent ne doit
 * pas réécrire un score qu'un commercial aurait ajusté à la main.
 */
class CaptureMarketingLead
{
    /**
     * Délai de premier contact promis par la stratégie (SLA).
     *
     * 24 h **ouvrées** : un lead capturé le vendredi soir échoit le lundi
     * soir, pas le samedi. Le calcul saute samedi et dimanche — les jours
     * fériés ne sont pas modélisés, ce qui est une approximation assumée et
     * documentée dans `docs/GOTO_MARKET/QUALIFICATION_LEADS.md`.
     */
    private const SLA_BUSINESS_HOURS = 24;

    public function __construct(
        private readonly MarketingLeadRepositoryInterface $leads,
        private readonly LeadQualificationScorer $scorer,
    ) {}

    public function execute(CreateMarketingLeadDTO $dto): MarketingLead
    {
        $existing = MarketingLead::query()
            ->where('external_id', $dto->externalId)
            ->first();

        if ($existing) {
            return $existing;
        }

        $score = $this->scorer->score($dto->payload);

        return $this->leads->create(new CreateMarketingLeadDTO(
            externalId: $dto->externalId,
            type: $dto->type,
            email: $dto->email,
            locale: $dto->locale,
            country: $dto->country,
            page: $dto->page,
            source: $dto->source,
            campaign: $dto->campaign,
            ip: $dto->ip,
            referrer: $dto->referrer,
            payload: $dto->payload,
            crmForwarded: $dto->crmForwarded,
            emailForwarded: $dto->emailForwarded,
            capturedAt: $dto->capturedAt,
            qualificationScore: $score,
            slaDueAt: $this->slaDueAt($dto->capturedAt),
        ));
    }

    /**
     * Échéance de premier contact, en heures ouvrées.
     *
     * On part de l'instant de capture (ou de maintenant si l'appelant n'en
     * fournit pas) et on avance de 24 h en sautant les week-ends. Une boucle
     * heure par heure serait plus juste sur les jours fériés, mais coûterait
     * 24 itérations par lead pour un gain nul : le SLA est un signal
     * d'alerte, pas un contrat à la minute.
     */
    private function slaDueAt(?string $capturedAt): string
    {
        $start = $capturedAt !== null ? Carbon::parse($capturedAt) : Carbon::now();

        $due = $start->copy();
        $remaining = self::SLA_BUSINESS_HOURS;

        while ($remaining > 0) {
            $due->addHour();

            if (! $due->isWeekend()) {
                $remaining--;
            }
        }

        return $due->toIso8601String();
    }
}
