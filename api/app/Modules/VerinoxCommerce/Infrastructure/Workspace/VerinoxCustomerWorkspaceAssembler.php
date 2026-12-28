<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Infrastructure\Workspace;

use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxWorkspaceSource;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxCustomerWorkspaceSnapshot;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceCollection;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceSection;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

final class VerinoxCustomerWorkspaceAssembler implements VerinoxCustomerWorkspaceReader
{
    /** @param Closure(VerinoxWorkspaceSection): ?VerinoxWorkspaceSource $resolve */
    public function __construct(
        private readonly Closure $resolve,
        private readonly LoggerInterface $logger,
    ) {}

    public function read(string $customerAccountId): VerinoxCustomerWorkspaceSnapshot
    {
        return new VerinoxCustomerWorkspaceSnapshot(
            $this->readSection($customerAccountId, VerinoxWorkspaceSection::Services),
            $this->readSection($customerAccountId, VerinoxWorkspaceSection::Mailboxes),
            $this->readSection($customerAccountId, VerinoxWorkspaceSection::Invoices),
        );
    }

    private function readSection(string $accountId, VerinoxWorkspaceSection $section): VerinoxWorkspaceCollection
    {
        try {
            $source = ($this->resolve)($section);
            if ($source === null) {
                return VerinoxWorkspaceCollection::unavailable(
                    $section === VerinoxWorkspaceSection::Invoices ? 'billing_not_configured' : 'provider_not_configured',
                );
            }

            return $source->read($accountId)->forAccount($accountId, $section);
        } catch (Throwable $error) {
            $this->logger->warning('verinox.workspace.section_unavailable', [
                'section' => $section->value,
                'exception' => $error::class,
            ]);

            return VerinoxWorkspaceCollection::unavailable('source_unavailable');
        }
    }
}
