<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Domain\Services;

/**
 * #10066 — Grille de qualification des leads d'acquisition (0-100).
 *
 * ## Pourquoi ce service existe
 *
 * L'audit de qualification (2026-12-01) a constaté que le pipeline
 * `marketing_leads` disait *où en est* un lead (`new` → `contacted` →
 * `qualified` → `converted` / `rejected`) mais jamais *s'il vaut la peine*
 * d'être travaillé. Le champ `crm_leads.score` existait en base, avec
 * `default(0)`, et **aucune logique ne le calculait** : un champ manuel, donc
 * inutilisé. Résultat : un groupe de 5 000 salariés et une boutique de trois
 * personnes atterrissaient dans la même file, avec le même essai self-serve.
 *
 * ## Ce que ce service fait — et ne fait pas
 *
 * Il calcule un score **déterministe** à partir de six critères déclarés par
 * le prospect dans le formulaire. Aucune inférence, aucun modèle : deux appels
 * avec les mêmes entrées rendent le même score, et chaque point est
 * explicable au commercial qui lit la fiche.
 *
 * Il ne décide **pas** du statut du lead : le score est un signal d'aiguillage,
 * pas une transition de pipeline. Un score élevé sur un lead `rejected` reste
 * un score élevé — c'est le statut qui dit où en est la relation.
 *
 * ## Barème (voir `docs/GOTO_MARKET/QUALIFICATION_LEADS.md`)
 *
 * | Critère | Poids | Justification |
 * |---|---|---|
 * | Effectif | 30 | La cible entreprise commence à 500 salariés ; en dessous, le self-serve suffit. |
 * | Entités juridiques | 20 | Le multi-entités est le besoin qui déclenche un achat groupe. |
 * | Rôle du contact | 20 | On entre par le DAF, jamais par la DRH (REPOSITIONNEMENT_2026.md l. 124). |
 * | Secteur / verticale | 15 | Les verticales packagées se déploient sans projet. |
 * | Maturité (outil actuel) | 10 | Un outil en fin de vie crée une échéance réelle. |
 * | Échéance | 5 | Un projet daté se travaille ; « un jour » ne se travaille pas. |
 *
 * Seuils : `hot` ≥ 70, `warm` 40-69, `cold` < 40.
 */
final class LeadQualificationScorer
{
    public const BAND_HOT = 'hot';

    public const BAND_WARM = 'warm';

    public const BAND_COLD = 'cold';

    public const THRESHOLD_HOT = 70;

    public const THRESHOLD_WARM = 40;

    /**
     * Effectif → points. Les tranches reprennent celles du formulaire
     * (`front/web-surfaces/web-tenant-showcase/src/app/api/forms/demo/route.ts`), étendues au-delà de
     * `500+` : sans `1001-5000` et `5000+`, un groupe de 5 000 salariés était
     * indistinguable d'une PME de 600 — la cible entreprise était
     * statistiquement invisible dans nos propres données.
     *
     * @var array<string, int>
     */
    private const EMPLOYEE_POINTS = [
        '1-10' => 0,
        '11-50' => 4,
        '51-200' => 10,
        '201-500' => 18,
        '501-1000' => 24,
        '1001-5000' => 28,
        '5000+' => 30,
    ];

    /**
     * Entités juridiques → points. C'est le critère qui distingue un achat
     * groupe d'un abonnement d'équipe : consolider la paie de six sociétés
     * dans six pays n'est pas le même produit qu'un pointage de boutique.
     *
     * Les clés sont des chaînes (`'1'`, `'2-5'`…) et non des entiers : PHP
     * convertit `'1'` en `1` dans un littéral de tableau, ce que PHPStan
     * level 8 refuse pour un `array<string, int>`. Le tableau est donc déclaré
     * `array<int|string, int>` pour refléter la réalité du langage.
     *
     * @var array<int|string, int>
     */
    private const LEGAL_ENTITY_POINTS = [
        '1' => 0,
        '2-5' => 10,
        '6-20' => 16,
        '20+' => 20,
    ];

    /**
     * Rôle → points. `cfo` / `daf` au sommet : le repositionnement dit
     * explicitement « on entre par le DAF, jamais par la DRH ». `hr` reste
     * utile (c'est l'utilisateur), mais ce n'est pas le déclencheur d'achat.
     *
     * @var array<string, int>
     */
    private const ROLE_POINTS = [
        'cfo' => 20,
        'daf' => 20,
        'founder' => 16,
        'manager' => 10,
        'operations' => 8,
        'hr' => 6,
        'other' => 0,
    ];

    /**
     * Verticale → points. Une verticale packagée se déploie sans projet
     * d'intégration ; « autre » demande une étude, donc coûte plus cher à
     * servir et rapporte moins vite.
     *
     * @var array<string, int>
     */
    private const SECTOR_POINTS = [
        'travel' => 15,
        'restaurant' => 15,
        'retail' => 15,
        'hospitality' => 15,
        'trade' => 15,
        'pharmacy' => 15,
        'mobility' => 15,
        'education' => 15,
        'healthcare' => 15,
        'construction' => 10,
        'logistics' => 10,
        'other' => 0,
    ];

    /**
     * Outil actuel → points. Un outil en fin de contrat crée une échéance
     * réelle ; « aucun outil » veut dire qu'il faut d'abord convaincre.
     *
     * @var array<string, int>
     */
    private const CURRENT_TOOL_POINTS = [
        'legacy_onprem' => 10,
        'competitor_ending' => 10,
        'competitor' => 6,
        'spreadsheets' => 4,
        'none' => 0,
    ];

    /**
     * Échéance → points.
     *
     * @var array<string, int>
     */
    private const DEADLINE_POINTS = [
        'immediate' => 5,
        'quarter' => 4,
        'year' => 2,
        'none' => 0,
    ];

    /**
     * Calcule le score 0-100 d'un lead à partir de son `payload` de capture.
     *
     * Les clés absentes valent 0 : un lead `newsletter` n'a pas de formulaire
     * de qualification, et lui inventer un score serait pire que de lui en
     * donner un faible. Le score reste donc honnête — il dit « on ne sait
     * rien de ce lead », ce qui est exactement l'information utile.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function score(?array $payload): int
    {
        if ($payload === null) {
            return 0;
        }

        $total = $this->pointsFor(self::EMPLOYEE_POINTS, $payload['employees'] ?? null)
            + $this->pointsFor(self::LEGAL_ENTITY_POINTS, $payload['legal_entities'] ?? null)
            + $this->pointsFor(self::ROLE_POINTS, $payload['role'] ?? null)
            + $this->pointsFor(self::SECTOR_POINTS, $payload['sector'] ?? null)
            + $this->pointsFor(self::CURRENT_TOOL_POINTS, $payload['current_tool'] ?? null)
            + $this->pointsFor(self::DEADLINE_POINTS, $payload['deadline'] ?? null);

        return max(0, min(100, $total));
    }

    /**
     * Bande de lecture du score. Sert à l'affichage et au tri du pipeline ;
     * ne change jamais le statut du lead.
     */
    public function band(int $score): string
    {
        if ($score >= self::THRESHOLD_HOT) {
            return self::BAND_HOT;
        }

        if ($score >= self::THRESHOLD_WARM) {
            return self::BAND_WARM;
        }

        return self::BAND_COLD;
    }

    /**
     * Décompose le score par critère, pour que le commercial puisse expliquer
     * le chiffre au lieu de le subir.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array<string, int>
     */
    public function breakdown(?array $payload): array
    {
        $payload ??= [];

        return [
            'employees' => $this->pointsFor(self::EMPLOYEE_POINTS, $payload['employees'] ?? null),
            'legal_entities' => $this->pointsFor(self::LEGAL_ENTITY_POINTS, $payload['legal_entities'] ?? null),
            'role' => $this->pointsFor(self::ROLE_POINTS, $payload['role'] ?? null),
            'sector' => $this->pointsFor(self::SECTOR_POINTS, $payload['sector'] ?? null),
            'current_tool' => $this->pointsFor(self::CURRENT_TOOL_POINTS, $payload['current_tool'] ?? null),
            'deadline' => $this->pointsFor(self::DEADLINE_POINTS, $payload['deadline'] ?? null),
        ];
    }

    /**
     * @param  array<int|string, int>  $table
     */
    private function pointsFor(array $table, mixed $value): int
    {
        if (! is_string($value)) {
            return 0;
        }

        return $table[$value] ?? 0;
    }
}
