<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\DTOs;

use JsonSerializable;

/** @implements JsonSerializable<array{services: array<string, mixed>, mailboxes: array<string, mixed>, invoices: array<string, mixed>}> */
final class VerinoxCustomerWorkspaceSnapshot implements JsonSerializable
{
    public function __construct(
        public readonly VerinoxWorkspaceCollection $services,
        public readonly VerinoxWorkspaceCollection $mailboxes,
        public readonly VerinoxWorkspaceCollection $invoices,
    ) {}

    /** @return array{services: array<string, mixed>, mailboxes: array<string, mixed>, invoices: array<string, mixed>} */
    public function jsonSerialize(): array
    {
        return [
            'services' => $this->services->jsonSerialize(),
            'mailboxes' => $this->mailboxes->jsonSerialize(),
            'invoices' => $this->invoices->jsonSerialize(),
        ];
    }
}
