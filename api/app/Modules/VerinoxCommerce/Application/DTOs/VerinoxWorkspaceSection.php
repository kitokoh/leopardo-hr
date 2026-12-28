<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\DTOs;

enum VerinoxWorkspaceSection: string
{
    case Services = 'services';
    case Mailboxes = 'mailboxes';
    case Invoices = 'invoices';

    public function sourceKey(): string
    {
        return 'verinox.workspace.source.'.$this->value;
    }
}
