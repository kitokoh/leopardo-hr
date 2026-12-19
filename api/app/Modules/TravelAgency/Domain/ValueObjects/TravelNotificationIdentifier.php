<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Domain\ValueObjects;

use App\Modules\TravelAgency\Domain\Models\TravelNotificationConsent;

/** Canonical storage key and compatibility lookup keys for a customer channel. */
final readonly class TravelNotificationIdentifier
{
    /**
     * @param  list<string>  $lookupCandidates
     */
    private function __construct(
        public string $normalized,
        public array $lookupCandidates,
    ) {}

    /**
     * Candidate forms support rows stored before identifiers were normalized.
     * New rows always use the canonical identifier in `normalized`.
     */
    public static function from(string $identifier, string $channel): self
    {
        $raw = trim($identifier);
        $normalized = $channel === TravelNotificationConsent::CHANNEL_MAIL
            ? strtolower($raw)
            : self::digits($raw);
        $candidates = array_values(array_unique(array_filter([$raw, $normalized], static fn (string $value): bool => $value !== '')));

        return new self($normalized, $candidates);
    }

    private static function digits(string $identifier): string
    {
        $digits = preg_replace('/[^0-9]/', '', $identifier);

        return is_string($digits) ? $digits : '';
    }
}
