<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Core\Auth\Infrastructure\Services\PiiHmacLookupService;
use App\Events\CatalogInquiryErased;
use App\Modules\CRM\Domain\Models\CrmLead;

/**
 * BC-28 CATALOG (C-RGPD #6889) — consomme `catalog.inquiry_erased` :
 * propage l'effacement RGPD aux leads CRM BC-11 issus du catalogue
 * (source `b2b_catalog`, même acheteur) — les données acheteur ne
 * survivent pas à la demande dans un autre bounded context.
 *
 * L'événement ne porte que le DIGEST HMAC de l'email (jamais l'email en
 * clair). Le listener recalcule le digest de chaque lead candidat avec le
 * même service et supprime ceux qui correspondent : la comparaison reste
 * exacte, sans qu'aucune PII ne quitte le bounded context Catalog.
 *
 * Exécuté en synchronie dans le cycle de la requête tenant (contexte posé
 * par le middleware) ou de la commande de purge (withinTenant).
 */
class EraseCrmLeadsOnCatalogInquiryErased
{
    public function __construct(
        private readonly PiiHmacLookupService $pii,
    ) {}

    public function handle(CatalogInquiryErased $event): void
    {
        CrmLead::query()
            ->where('company_id', $event->companyId)
            ->where('source', 'b2b_catalog')
            ->whereNotNull('email')
            ->select(['id', 'email'])
            ->chunkById(500, function ($leads) use ($event): void {
                $ids = [];
                foreach ($leads as $lead) {
                    if ($this->pii->hash((string) $lead->email) === $event->buyerEmailDigest) {
                        $ids[] = $lead->id;
                    }
                }

                if ($ids !== []) {
                    CrmLead::query()->whereIn('id', $ids)->delete();
                }
            });
    }
}
