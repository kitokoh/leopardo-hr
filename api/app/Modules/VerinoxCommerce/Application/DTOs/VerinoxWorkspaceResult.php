<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\DTOs;

use InvalidArgumentException;

/** Internal adapter output. Only the validated collection reaches the API. */
final readonly class VerinoxWorkspaceResult
{
    /** @param list<mixed> $items */
    public function __construct(
        private string $sourceAccountId,
        private VerinoxWorkspaceSection $section,
        private array $items,
    ) {}

    public function forAccount(string $accountId, VerinoxWorkspaceSection $section): VerinoxWorkspaceCollection
    {
        if ($accountId === '' || $this->sourceAccountId !== $accountId || $this->section !== $section) {
            throw new InvalidArgumentException('Unexpected workspace source scope.');
        }

        return match ($section) {
            VerinoxWorkspaceSection::Services => VerinoxWorkspaceCollection::services($this->items),
            VerinoxWorkspaceSection::Mailboxes => VerinoxWorkspaceCollection::mailboxes($this->items),
            VerinoxWorkspaceSection::Invoices => VerinoxWorkspaceCollection::invoices($this->items),
        };
    }
}
