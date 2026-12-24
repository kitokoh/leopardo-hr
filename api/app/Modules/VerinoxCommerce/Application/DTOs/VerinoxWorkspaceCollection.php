<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Application\DTOs;

use InvalidArgumentException;
use JsonSerializable;

final class VerinoxWorkspaceCollection implements JsonSerializable
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function __construct(
        private readonly string $status,
        private readonly array $items,
        private readonly ?string $reasonCode,
    ) {
        if ($status === 'available' && $reasonCode !== null) {
            throw new InvalidArgumentException('Available workspace data cannot include an unavailable reason.');
        }
        if ($status === 'unavailable' && ($reasonCode === null || $items !== [])) {
            throw new InvalidArgumentException('Unavailable workspace data must be empty and include a reason.');
        }
        if (! in_array($status, ['available', 'unavailable'], true)) {
            throw new InvalidArgumentException('Workspace data status is invalid.');
        }
    }

    /** @param list<mixed> $items */
    public static function services(array $items): self
    {
        return self::availableItems($items, ['id', 'name', 'service_type', 'status', 'renewal_at']);
    }

    /** @param list<mixed> $items */
    public static function mailboxes(array $items): self
    {
        return self::availableItems($items, ['address', 'status', 'quota_bytes', 'used_bytes']);
    }

    /** @param list<mixed> $items */
    public static function invoices(array $items): self
    {
        return self::availableItems($items, ['id', 'number', 'status', 'currency', 'total_minor', 'due_at', 'paid_at', 'pdf_available']);
    }

    public static function unavailable(string $reasonCode): self
    {
        if (preg_match('/^[a-z][a-z0-9_]{2,63}$/', $reasonCode) !== 1) {
            throw new InvalidArgumentException('Workspace unavailable reason code is invalid.');
        }

        return new self('unavailable', [], $reasonCode);
    }

    /** @return array{status: string, reason_code?: string, items: list<array<string, mixed>>} */
    public function jsonSerialize(): array
    {
        return array_filter([
            'status' => $this->status,
            'reason_code' => $this->reasonCode,
            'items' => $this->items,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  list<mixed>  $items
     * @param  list<string>  $allowedFields
     */
    private static function availableItems(array $items, array $allowedFields): self
    {
        $safeItems = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Workspace item includes fields outside the customer-safe contract.');
            }

            foreach (array_keys($item) as $field) {
                if (! is_string($field) || ! in_array($field, $allowedFields, true)) {
                    throw new InvalidArgumentException('Workspace item includes fields outside the customer-safe contract.');
                }
            }

            /** @var array<string, mixed> $item */
            $safeItems[] = $item;
        }

        return new self('available', $safeItems, null);
    }
}
