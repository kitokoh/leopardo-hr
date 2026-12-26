<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Domain\Support;

use App\Modules\TravelAgency\Domain\Models\TravelTripPrice;

/**
 * Currency contract for Travel trip fares.
 *
 * Stored fare amounts are minor units. A supported currency has an explicit
 * ISO 4217 exponent; amounts are never converted or rescaled when written.
 * A fare set is bookable only when every row is valid and uses the same code.
 */
final class TravelCurrencyPolicy
{
    /** @var array<string, int> Currency code => ISO 4217 minor-unit exponent. */
    private const EXPONENTS = [
        'DZD' => 2,
        'MAD' => 2,
        'TND' => 3,
        'EUR' => 2,
        'USD' => 2,
        'GBP' => 2,
        'CAD' => 2,
        'XAF' => 0,
        'XOF' => 0,
        'TRY' => 2,
        'NGN' => 2,
        'GHS' => 2,
        'ZAR' => 2,
        'KES' => 2,
        'EGP' => 2,
        'SAR' => 2,
        'AED' => 2,
        'QAR' => 2,
        'KWD' => 3,
        'BHD' => 3,
        'OMR' => 3,
        'JPY' => 0,
        'CNY' => 2,
        'INR' => 2,
        'BRL' => 2,
        'ARS' => 2,
        'MXN' => 2,
        'CHF' => 2,
        'SEK' => 2,
        'NOK' => 2,
        'DKK' => 2,
        'PLN' => 2,
        'CZK' => 2,
        'HUF' => 2,
        'RON' => 2,
    ];

    /** @return list<string> */
    public static function supportedCurrencies(): array
    {
        return array_keys(self::EXPONENTS);
    }

    public static function exponent(string $currency): ?int
    {
        return self::EXPONENTS[$currency] ?? null;
    }

    public static function isSupported(string $currency): bool
    {
        return self::exponent($currency) !== null;
    }

    /**
     * Return the common currency for a complete, valid price set.
     * `null` means empty, mixed, unknown, or structurally invalid legacy data.
     *
     * @param  iterable<TravelTripPrice>  $prices
     */
    public static function commonPriceCurrency(iterable $prices): ?string
    {
        $currency = null;
        $count = 0;

        foreach ($prices as $price) {
            $candidate = $price->currency;
            if (! is_string($candidate)
                || ! self::isSupported($candidate)
                || $price->adult_price_minor < 1
                || ($price->child_price_minor !== null && $price->child_price_minor < 1)
                || ($currency !== null && $candidate !== $currency)
            ) {
                return null;
            }

            $currency = $candidate;
            $count++;
        }

        return $count > 0 ? $currency : null;
    }
}
