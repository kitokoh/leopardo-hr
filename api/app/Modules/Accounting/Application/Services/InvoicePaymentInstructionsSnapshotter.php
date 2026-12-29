<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Services;

use App\Modules\Accounting\Domain\Models\AccountingDocument;
use App\Shared\Contracts\Payments\TenantPaymentProfileResolverInterface;

/** Captures tenant payout details in the encrypted metadata of an invoice. */
final class InvoicePaymentInstructionsSnapshotter
{
    public function __construct(
        private readonly TenantPaymentProfileResolverInterface $tenantPaymentProfiles,
    ) {}

    /** @return array<string, mixed> */
    public function snapshot(AccountingDocument $document): array
    {
        $metadata = is_array($document->metadata) ? $document->metadata : [];
        $metadata['payment_instructions'] = $this->tenantPaymentProfiles
            ->activePaymentInstructionsForCompany((string) $document->company_id);

        return $metadata;
    }
}
