<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * BC-28 CATALOG (C-RGPD #6889) — Une demande de devis B2B a été EFFACÉE
 * (droit d'effacement RGPD, canal : support tenant).
 *
 * L'événement ne porte AUCUNE PII en clair : ni le corps du message, ni
 * l'email de l'acheteur. Il transporte un **digest HMAC-SHA256** de l'email
 * (`buyerEmailDigest`), calculé par `PiiHmacLookupService` — le même digest
 * que celui utilisé pour la recherche exacte côté CRM (#5713). Le
 * consommateur recalcule le digest des leads candidats et supprime ceux qui
 * correspondent : l'effacement se propage sans qu'un email en clair ne
 * transite par le bus d'événements, les logs ou les traces.
 *
 * Consommé par CRM (suppression des leads BC-11 `b2b_catalog` liés au même
 * acheteur) — contrat cross-BC (pattern C-LEAD #6884).
 *
 * Référentiel : docs/architecture/event-catalogue.yaml
 * (`catalog.inquiry_erased` v1.1.0).
 */
class CatalogInquiryErased
{
    use Dispatchable;

    public function __construct(
        public readonly string $companyId,
        public readonly string $buyerEmailDigest,
        public readonly int $inquiryId,
    ) {}
}
