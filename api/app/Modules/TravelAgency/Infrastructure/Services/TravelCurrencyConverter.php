<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Infrastructure\Services;

use App\Modules\TravelAgency\Domain\Models\TravelCurrencyRate;
use App\Modules\TravelAgency\Domain\Support\TravelCurrencyPolicy;
use Carbon\CarbonImmutable;

/**
 * TRAVEL-805 (#6096) — Convertisseur multi-devise tenant-scoped.
 *
 * Service de conversion UNIQUE du module (#8168) : la boutique
 * (`TravelShopController`) et l'endpoint `currency-rates/convert` lisent le
 * même contrat canonique `from_currency` / `to_currency` / `rate_minor` /
 * [valid_from, valid_to]. Le service legacy `TravelCurrencyService`
 * (colonnes `base_currency` / `quote_currency` / `rate` flottant) a été
 * supprimé : un taux configuré via l'API est désormais visible partout.
 *
 * Conversion en math entière — aucun flottant intermédiaire. `rate_minor`
 * représente le ratio entre unités majeures multiplié par RATE_SCALE ; les
 * exposants ISO 4217 source et cible sont donc intégrés à la conversion.
 * La paire inverse utilise le taux entier stocké, sans représentation
 * flottante de `1 / rate`.
 *
 * Le taux applicable est celui dont la période [valid_from, valid_to]
 * contient la date demandée (valid_to NULL = période ouverte) ; la paire
 * directe prime sur la paire inverse. Échec 422 explicite si aucune période
 * ne couvre la date dans aucun des deux sens (fail-closed).
 */
final class TravelCurrencyConverter
{
    /**
     * Convertit un montant en unités mineures d'une devise vers une autre.
     *
     * @return array{amount_minor: int, currency: string, rate_minor: int, inverse: bool}
     *                                                                                    `rate_minor` est le taux entier STOCKÉ de la ligne utilisée ;
     *                                                                                    quand `inverse` est true, la conversion appliquée est
     *                                                                                    `amount_minor × RATE_SCALE / rate_minor` (pas de taux
     *                                                                                    inverse arrondi, qui serait mensonger).
     */
    public function convert(int $amountMinor, string $fromCurrency, string $toCurrency, ?string $date = null): array
    {
        $fromCurrency = strtoupper($fromCurrency);
        $toCurrency = strtoupper($toCurrency);

        $sourceExponent = TravelCurrencyPolicy::exponent($fromCurrency);
        $targetExponent = TravelCurrencyPolicy::exponent($toCurrency);
        if ($amountMinor < 0 || $sourceExponent === null || $targetExponent === null) {
            abort(422, 'Montant ou devise non pris en charge pour la conversion.');
        }

        if ($fromCurrency === $toCurrency) {
            return [
                'amount_minor' => $amountMinor,
                'currency' => $toCurrency,
                'rate_minor' => TravelCurrencyRate::RATE_SCALE,
                'inverse' => false,
            ];
        }

        [$rate, $inverse] = $this->resolveRateWithDirection($fromCurrency, $toCurrency, $date);

        // `rate_minor` est nullable dans le schéma historique (migration de
        // réparation #7452) ; la migration d'unification #8168 a backfillé
        // les lignes legacy. Une ligne sans taux entier reste inconvertible :
        // échec 422 explicite (fail-closed) — jamais de conversion à 0.
        $rateMinor = $rate->rate_minor;
        if ($rateMinor === null || $rateMinor < 1) {
            abort(422, 'Taux de change non renseigné pour cette période (rate_minor manquant).');
        }

        // `rate_minor` is the major-unit ratio × RATE_SCALE. Convert through
        // major units so currencies with exponent 0 or 3 retain the right
        // number of minor units on both sides.
        $converted = $inverse
            ? $this->roundedRatio(
                [$amountMinor, TravelCurrencyRate::RATE_SCALE, 10 ** $targetExponent],
                [$rateMinor, 10 ** $sourceExponent],
            )
            : $this->roundedRatio(
                [$amountMinor, $rateMinor, 10 ** $targetExponent],
                [TravelCurrencyRate::RATE_SCALE, 10 ** $sourceExponent],
            );

        return [
            'amount_minor' => $converted,
            'currency' => $toCurrency,
            'rate_minor' => $rateMinor,
            'inverse' => $inverse,
        ];
    }

    /**
     * Taux applicable à la date pour la paire DIRECTE uniquement (période
     * la plus récente si plusieurs). Conservé pour les appelants qui
     * exigent le sens exact (échec 422 si absent, pas de repli inverse).
     */
    public function resolveRate(string $fromCurrency, string $toCurrency, ?string $date = null): TravelCurrencyRate
    {
        $target = $this->targetDate($date);

        $rate = $this->rateQuery(strtoupper($fromCurrency), strtoupper($toCurrency), $target)->first();

        if (! $rate instanceof TravelCurrencyRate) {
            abort(422, "Aucun taux de conversion {$fromCurrency}→{$toCurrency} pour la date {$target}.");
        }

        return $rate;
    }

    /**
     * Taux applicable à la date, paire directe d'abord puis paire inverse.
     *
     * @return array{0: TravelCurrencyRate, 1: bool} (taux utilisé, inverse ?)
     */
    private function resolveRateWithDirection(string $fromCurrency, string $toCurrency, ?string $date): array
    {
        $target = $this->targetDate($date);

        $direct = $this->rateQuery($fromCurrency, $toCurrency, $target)->first();
        if ($direct instanceof TravelCurrencyRate) {
            return [$direct, false];
        }

        $inverse = $this->rateQuery($toCurrency, $fromCurrency, $target)->first();
        if ($inverse instanceof TravelCurrencyRate) {
            return [$inverse, true];
        }

        abort(422, "Aucun taux de conversion {$fromCurrency}→{$toCurrency} pour la date {$target}.");
    }

    private function targetDate(?string $date): string
    {
        return $date !== null
            ? CarbonImmutable::parse($date)->toDateString()
            : CarbonImmutable::today()->toDateString();
    }

    /**
     * Rounded integer division with factor cancellation before multiplication.
     * Overflows fail closed instead of silently turning into a float.
     *
     * @param  list<int>  $numeratorFactors
     * @param  list<int>  $denominatorFactors
     */
    private function roundedRatio(array $numeratorFactors, array $denominatorFactors): int
    {
        foreach ($numeratorFactors as $numeratorIndex => $numeratorFactor) {
            foreach ($denominatorFactors as $denominatorIndex => $denominatorFactor) {
                $divisor = $this->greatestCommonDivisor($numeratorFactor, $denominatorFactor);
                if ($divisor > 1) {
                    $numeratorFactors[$numeratorIndex] = intdiv($numeratorFactor, $divisor);
                    $denominatorFactors[$denominatorIndex] = intdiv($denominatorFactor, $divisor);
                    $numeratorFactor = $numeratorFactors[$numeratorIndex];
                }
            }
        }

        $numerator = $this->safeProduct($numeratorFactors);
        $denominator = $this->safeProduct($denominatorFactors);
        if ($denominator < 1) {
            abort(422, 'Taux de conversion non qualifiable.');
        }

        $quotient = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;
        $roundingThreshold = intdiv($denominator, 2) + ($denominator % 2);

        return $remainder >= $roundingThreshold ? $quotient + 1 : $quotient;
    }

    /** @param  list<int>  $factors */
    private function safeProduct(array $factors): int
    {
        $product = 1;
        foreach ($factors as $factor) {
            if ($factor < 0 || ($factor !== 0 && $product > intdiv(PHP_INT_MAX, $factor))) {
                abort(422, 'Montant converti hors limites.');
            }

            $product *= $factor;
        }

        return $product;
    }

    private function greatestCommonDivisor(int $left, int $right): int
    {
        while ($right !== 0) {
            [$left, $right] = [$right, $left % $right];
        }

        return abs($left);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<TravelCurrencyRate>
     */
    private function rateQuery(string $fromCurrency, string $toCurrency, string $target): \Illuminate\Database\Eloquent\Builder
    {
        return TravelCurrencyRate::query()
            ->where('from_currency', $fromCurrency)
            ->where('to_currency', $toCurrency)
            ->whereDate('valid_from', '<=', $target)
            ->where(function ($query) use ($target) {
                $query->whereNull('valid_to')->orWhereDate('valid_to', '>=', $target);
            })
            ->orderByDesc('valid_from');
    }
}
