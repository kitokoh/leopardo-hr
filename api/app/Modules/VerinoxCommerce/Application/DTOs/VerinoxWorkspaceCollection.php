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
        return self::availableItems($items, ['id', 'name', 'status'], ['service_type', 'renewal_at']);
    }

    /** @param list<mixed> $items */
    public static function mailboxes(array $items): self
    {
        return self::availableItems($items, ['address', 'status'], ['quota_bytes', 'used_bytes']);
    }

    /** @param list<mixed> $items */
    public static function invoices(array $items): self
    {
        return self::availableItems($items, ['id', 'number', 'status', 'currency', 'total_minor'], ['due_at', 'paid_at', 'pdf_available']);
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
     * @param  list<string>  $required
     * @param  list<string>  $optional
     */
    private static function availableItems(array $items, array $required, array $optional): self
    {
        $allowedFields = [...$required, ...$optional];
        $safeItems = [];
        foreach ($items as $item) {
            if (! is_array($item) || array_diff($required, array_keys($item)) !== []) {
                throw new InvalidArgumentException('Incomplete workspace item.');
            }

            foreach ($item as $field => $value) {
                if (! is_string($field) || ! in_array($field, $allowedFields, true) || ! self::validValue($field, $value)) {
                    throw new InvalidArgumentException('Invalid workspace field.');
                }
            }

            /** @var array<string, mixed> $item */
            $safeItems[] = $item;
        }

        return new self('available', $safeItems, null);
    }

    private static function validValue(string $field, mixed $value): bool
    {
        if ($value === null) {
            return in_array($field, ['renewal_at', 'due_at', 'paid_at', 'quota_bytes', 'used_bytes'], true);
        }

        if (in_array($field, ['total_minor', 'quota_bytes', 'used_bytes'], true)) {
            // Preserve exact amounts and counters through JavaScript JSON parsing.
            return is_int($value) && $value >= 0 && $value <= 9_007_199_254_740_991;
        }
        if ($field === 'pdf_available') {
            return is_bool($value);
        }
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 320
            || preg_match('/[\x00-\x1f\x7f]/u', $value) !== 0) {
            return false;
        }

        return match ($field) {
            'address' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'status', 'service_type' => preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $value) === 1,
            'currency' => $value === 'TRY',
            'renewal_at', 'due_at', 'paid_at' => self::validDate($value),
            default => true,
        };
    }

    private static function validDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d{1,6})?)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d))?$/D', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
